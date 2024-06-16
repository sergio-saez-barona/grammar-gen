<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\IGrammar\Grammar\BaseRule;
use ItiCps\Support\Facades\Config;
use ItiCps\Utilities\Str;

class PhpRule extends BaseRule
{
    use PhpElementTrait;

    const builtInTypes = ["int", "bool", "float", "string"];

    function __construct()
    {
        parent::__construct();
    }

    public function getType(): string
    {
        $type = parent::getType();

        return (!$this->hasBuiltInType()) ? $this->identToType($type) : $type;
    }

    public function addConstant(TextBlock $text): void
    {
        $text->addConst($this->getName())->setValue("\"{$this->getName()}\"");
    }

    /**
     * Add any class declaration the rule can need
     * @param TextBlock $code
     * @return void
     */
    public function addMember(TextBlock $code): void
    {
        if ($this->getVarname()) {
            $code->addSentence("private {$this->getType()} \${$this->getVarname()}");
        }
    }

    /**
     * Add access method for the required members
     * @param TextBlock $code
     * @return void
     */
    public function addAccessMethod(TextBlock $code): void
    {
        if ($this->getVarname()) {
            /** @var PhpMethod $method */
            $method = $code->addMethod("get" . Str::ucfirst($this->getVarname()));
            $method->setReturn($this->getType());
            $method->setVisibility("public");
            $method->addSentence("return \$this->{$this->getVarname()}");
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
        if (!$this->isReference() && !$this->hasBuiltInType()) {
            $types[$this->getType()] = "use {$modelNS}\\{$this->getType()}";
        }
    }

    /**
     * Add parse rule method
     * @param TextBlock $code
     * @return void
     */
    public function addParseMethod(TextBlock $code): void
    {
        $nodeVar = "_" . lcfirst($this->getType());

        /** @var PhpMethod $method */
        $method = $code->addMethod("parse{$this->getName()}");
        $method->setVisibility("private");

        $method->addSentence("\$stream = \$this->getStream()");
        $method->addNewLine();

        if ($this->isReference()) {
            $method->addParameter($nodeVar, $this->getType());
            $objectNew = false;
        } else {
            // Return type
            $method->setReturn($this->getType());
            $objectNew = !$this->hasBuiltInType() && !$this->isImplicit();

            // Return code
            $footer = CodeFactory::createTextBlock();
            $footer->addEmptyLine();
            $footer->addSentence("return \${$nodeVar}");

            $method->getFooter()->appendContents($footer);

            // Variable initialization
            $initValue = $this->getInitValue();

            if ($initValue) {
                $method->addSentence("\${$nodeVar} = $initValue");
                $method->addNewLine();
            }
        }

        if (Config::get("code.options.parser-code")) {
            $freshObject = ($objectNew) ? "true" : "false";
            $ruleConst = $this->getIdentifier();
            $objectStr = (!$this->hasBuiltInType()) ? "\$$nodeVar" : "null";
            $typeName = $this->getType();

            $method->addText("\$this->beginRule({$ruleConst}, {$objectStr}, \"{$typeName}\", {$freshObject});");
            $method->addEmptyLine();

            /** @var TextBlock $footer */
            $footer = CodeFactory::createTextBlock();
            $footer->addEmptyLine();
            $footer->addText("\$this->endRule({$ruleConst}, {$objectStr}, \"{$typeName}\", {$freshObject});");

            $method->getFooter()->prependContents($footer);
        }

        $method->addCommentLine("*** RULE {$this->getNodeId()} ***");
        $this->getChild()->addElementCode($method, $nodeVar);

    }

    private function getIdentifier(): string
    {
        return "Rules::" . strtoupper(parent::getName());
    }

    private function hasBuiltInType(): bool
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
                        $initValue = "{$this->getAlias()}::{$defaultValue}";
                        break;
                    case "bool":
                        if ($this->getAlias()) {
                            $initValue = "{$this->getAlias()}::{$defaultValue}";
                        } elseif (in_array($this->getDefault(), ["true", "false"])) {
                            $initValue = $this->getDefault();
                        }
                        break;
                    case "string":
                        if ($this->getAlias()) {
                            $initValue = "{$this->getAlias()}::{$defaultValue}";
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
                $initValue = "{$this->getType()}::create()";
            }
        }

        return $initValue;
    }
}
