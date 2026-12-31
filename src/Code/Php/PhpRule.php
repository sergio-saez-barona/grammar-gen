<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\PhpFastCode\Facades\CodeFactory;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\GrammarGen\Grammar\BaseRule;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Support\Facades\Log;
use Ssaezba\AppSupport\Utilities\Str;
use Psr\Log\LogLevel;

class PhpRule extends BaseRule
{
    use PhpElementTrait;

    const builtInTypes = ["int", "bool", "float", "string"];

    static array $addedMembers = [];
    static array $addedMethods = [];

    function __construct()
    {
        parent::__construct();
    }

    public function getType(): string
    {
        $type = parent::getType();

        return (!$this->hasBuiltInType()) ? PhpHelper::identToType($type) : $type;
    }

    private function hasVarname(): bool {
        return !empty(parent::getVarname());
    }

    public function getVarname(): string
    {
        $varname = parent::getVarname();

        return (!$this->hasBuiltInType()) ? PhpHelper::identToMember($varname) : $varname;
    }

    public function addConstant(TextBlock $text): void
    {
        $text->addConst(parent::getName(), $this->getName(), true, true);
    }

    /**
     * Add any class declaration the rule can need
     * @param TextBlock $code
     * @return void
     */
    public function addMember(TextBlock $code): void
    {
        if ($this->hasVarname() && !$this->hasBuiltInType() &&
            !isset(self::$addedMembers[$this->getVarname()])) {
            $code->addSentence("protected ?{$this->getType()} \${$this->getVarname()} = null");

            self::$addedMembers[$this->getVarname()] = true;
        }
    }

    /**
     * Add access method for the required members
     * @param TextBlock $code
     * @return void
     */
    public function addAccessMethod(TextBlock $code): void
    {
        if ($this->hasVarname() && !$this->hasBuiltInType() &&
            !isset(self::$addedMethods[$this->getVarname()])) {
            /** @var PhpMethod $method */
            $method = $code->addMethod("get" . Str::ucfirst($this->getVarname()));
            $method->setReturn("?{$this->getType()}");
            $method->setVisibility("public");
            $method->addSentence("return \$this->{$this->getVarname()}");

            /** @var PhpMethod $method */
            $method = $code->addMethod("set" . Str::ucfirst($this->getVarname()));
            $method->setVisibility("protected");
            $method->addParameter("_{$this->getVarname()}", "?".$this->getType());
            $method->addSentence("\$this->{$this->getVarname()} = \$_{$this->getVarname()}");

            self::$addedMethods[$this->getVarname()] = true;
        }
    }

    /**
     * Add required type and use clause, if needed, to the provided array
     * @param array $types
     * @param string $modelNS
     * @return void
     */
    public function addImport(array &$types, string $modelNS): void
    {
        if ($this->isVoid()) {
            return;
        }
        if ($modelNS === "" && (!$this->hasBuiltInType() || $this->getAlias())) {
            Log::critical("Rule '{$this->getName()}' uses the model class '{$this->getType()}': the option --model is required");
        }
        if (!$this->hasBuiltInType()) {
            $types[$this->getType()] = "use {$modelNS}\\{$this->getType()}";
        } elseif ($this->getAlias()) {
            $alias = PhpHelper::identToType($this->getAlias());
            $types[$alias] = "use {$modelNS}\\{$alias}";
        }
    }

    /**
     * Add parse rule method
     * @param TextBlock $code
     * @return void
     */
    public function addParseMethod(TextBlock $code): void
    {
        Log::debug("CODE: Rule '{$this->getName()}'");
        Log::incTab(LogLevel::DEBUG);

        $nodeVar = $this->getRuleVariable();

        $text = "@rule:\n" . $this->getGrammar()->getTextGrammar()?->getRuleText(parent::getName());
        $code->addCommentBlock($text);

        /** @var PhpMethod $method */
        $method = $code->addMethod("parse{$this->getName()}");
        $method->setVisibility("private");

        $method->addSentence("\$stream = \$this->getStream()");
        $method->addNewLine();

        if ($this->isVoid()) {
            $method->setReturn("void");
            $objectNew = false;
        } elseif ($this->isReference()) {
            $method->addParameter($nodeVar, $this->getType());
            $objectNew = false;
        } else {
            // Return type
            $method->setReturn($this->getType());
            $objectNew = !$this->hasBuiltInType() && !$this->isImplicit();

            // Return code
            $footer = CodeFactory::createTextBlock();
            $footer->addEmptyLine();
            if ($this->hasBuiltInType()) {
                $footer->addSentence("return (". parent::getType() .")\${$nodeVar}");
            } else {
                $footer->addSentence("return \${$nodeVar}");
            }

            $method->getFooter()->appendContents($footer);

            // Variable initialization
            $initValue = $this->getInitValue();

            if ($initValue) {
                $method->addSentence("\${$nodeVar} = $initValue");
            }
        }

        if ($this->getVarname() && !$this->hasBuiltInType()) {
            $method->addSentence("\$this->set" . Str::ucfirst($this->getVarname()). "(\${$nodeVar})");
            if ($this->isVolatile()) {
                $footer = CodeFactory::createTextBlock();
                $footer->addSentence("\$this->set" . Str::ucfirst($this->getVarname()). "(null)");
                $method->getFooter()->prependContents($footer);
            }
            $method->addNewLine();
        }


        if (Config::get("code.options.parser-code")) {
            $freshObject = ($objectNew) ? "true" : "false";
            $ruleConst = $this->getIdentifier();
            $objectStr = (!$this->hasBuiltInType() && !$this->isVoid()) ? "\$$nodeVar" : "null";
            $typeName = $this->getType();

            $method->addText("\$this->beginRule({$ruleConst}, {$objectStr}, \"{$typeName}\", {$freshObject});");
            $method->addEmptyLine();

            /** @var TextBlock $footer */
            $footer = CodeFactory::createTextBlock();
            $footer->addNewLine();
            $footer->addText("\$this->endRule({$ruleConst}, {$objectStr}, \"{$typeName}\", {$freshObject});");

            $method->getFooter()->prependContents($footer);
        }

        $this->getChild()->addElementCode($method, $nodeVar);

        Log::decTab(LogLevel::DEBUG);
    }

    private function getIdentifier(): string
    {
        return "Rules::" . strtoupper(parent::getName());
    }

    /**
     * A rule without type creates no object and returns nothing
     */
    public function isVoid(): bool
    {
        return parent::getType() === "";
    }

    public function hasBuiltInType(): bool
    {
        return in_array(parent::getType(), self::builtInTypes);
    }

    /**
     * @return string
     */
    private function getInitValue(): string
    {
        $initValue = "";

        if ($this->hasBuiltInType()) {
            if ($this->getDefault()) {
                $defaultValue = ucfirst($this->getDefault());
                switch ($this->getType()) {
                    case "float":
                    case "int":
                        if ($this->getAlias()) {
                            $initValue = PhpHelper::identToType($this->getAlias()) . "::{$defaultValue}";
                        } else {
                            Log::critical("Error in rule '{$this->getName()}'. int|float default values require alias!");
                        }
                        break;
                    case "bool":
                        if ($this->getAlias()) {
                            $initValue = PhpHelper::identToType($this->getAlias()) . "::{$defaultValue}";
                        } elseif (in_array($this->getDefault(), ["true", "false"])) {
                            $initValue = $this->getDefault();
                        }
                        break;
                    case "string":
                        if ($this->getAlias()) {
                            $initValue = PhpHelper::identToType($this->getAlias()) . "::{$defaultValue}";
                        } else {
                            $initValue = "\"{$this->getDefault()}\"";
                        }
                        break;
                }
            }
        } else {
            if ($this->isImplicit()) {
                $initValue = "null";
            } else {
                if (Config::get("code.options.model-factory", false)) {
                    $initValue = "\$this->createObject(ModelObject::{$this->getType()})";
                } else {
                    $initValue = "{$this->getType()}::create()";
                }
            }
        }

        return $initValue;
    }

    /**
     * @return string
     */
    public function getRuleVariable(): string
    {
        if ($this->hasBuiltInType()) {
            return PhpHelper::identToVar($this->getName());
        } else {
            return PhpHelper::identToVar($this->getType());
        }
    }
}
