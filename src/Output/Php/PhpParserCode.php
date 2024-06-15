<?php

namespace ItiCps\IGrammar\Output\php;

require_once "code-helpers.php";

use \DOMDocument;
use \DOMElement;

use ItiCps\IGrammar\Input\Type;
use ItiCps\IGrammar\Output\ebnf\ParserGrammar;
use ItiCps\IGrammar\Syntax\SyntaxTable;
use ItiCps\IGrammar\Syntax\TokenTypeItem;
use ItiCps\IGrammar\Syntax\TokenValueItem;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\Support\Facades\Log;
use ItiCps\Support\Facades\Config;
use ItiCps\Utilities\Str;

/**
 * Converts a DOM EBNF grammar back to ebnf format.
 */
class PhpParserCode
{
    use ParserConditions;
    use ParserChoiceCode;

    protected DOMDocument $dom; /* Original DOM */
    private TextBlock $methods;
    private TextBlock $members;
    private ParserGrammar $grammar;

    /** @var SyntaxTable */
    private SyntaxTable $syntax;

    private array $rules = [];
    private array $composedRules = [];
    private array $ruleType = [];
    private array $ruleIsReference = [];

    private array $imports = [];
    private array $objects = [];

    private string $currentVar = "";
    private string $currentType = "";
    private bool $ruleTypeIsBasic = false;
    private bool $ruleTypeIsImplicit = false;

    private string $aliasType = "";
    private array $basicTypes = ["bool", "int", "float", "string"];

    public function __construct(DOMDocument $dom, ParserGrammar $grammar)
    {
        $this->dom = $dom;
        $this->grammar = $grammar;
        $this->syntax = new SyntaxTable($dom);
    }

    public function process(): void
    {
        $this->members = CodeFactory::create("text-block");
        $this->methods = CodeFactory::create("text-block");

        $this->syntax->computeSyntax();

        $this->findInternalNodes();
        $this->findRuleTypes();

        $rules = $this->dom->getElementsByTagName(Type::RULE);

        foreach ($rules as $rule) {
            $this->visitRule($rule);
        } // endfor
    }

    public function addRules(TextBlock $place): void
    {
        asort($this->rules);
        foreach ($this->rules as $id => $rule) {
            $place->at("constants")->addConst($id)->setValue("\"{$rule}\"");
        }
    }

    public function addMembers(TextBlock $place): void
    {
        $place->addCommentLineSep("PARSER MEMBERS", 40);
        $place->appendContents($this->members);
    }

    public function addMethods(TextBlock $place): void
    {
        $place->addCommentLineSep("PARSER RULES", 40);
        $place->appendContents($this->methods);
    }

    public function addImports(TextBlock $place, string $modelNs): void
    {
        $classes = array_keys($this->imports);
        sort($classes);

        foreach ($classes as $import) {
            $place->addText("use {$modelNs}\\$import;");
        }

        $place->addEmptyLine();
    }

    public function addObjects(TextBlock $place): void
    {
        asort($this->objects);
        foreach ($this->objects as $object) {
            $name = str_replace("-", "_", $object);
            $type = ident_to_type($object);
            $place->at("constants")->addConst("c_{$name}")->setValue("\"{$type}\"");
        }
    }

    public function addClasses(string $namespace, TextBlock $place): void
    {
        asort($this->objects);
        $list = [];
        foreach ($this->objects as $object) {
            $name = str_replace("-", "_", $object);
            $index = strtoupper("c_{$name}");
            $value = ident_to_type(str_replace("-", "_", $object));
            $list[] = "Objects::$index => \\{$namespace}\\{$value}::class";
        }

        $place->addText("private \$classes = [");
        $place->addTab();
        $place->addText(implode(",\n", $list));
        $place->addUntab();
        $place->addText("];");

        $place->addEmptyLine();
    }

    protected function processNode(DOMElement $node, ...$args)
    {
        $method = "visit" . ucfirst($node->tagName);
        if (method_exists($this, $method)) {
            return $this->$method($node, ...$args);
        } else {
            Log::critical("Method " . __CLASS__ . ".{$method} not implemented");
            return null;
        } // endif
    }

    protected function visitRule(DOMElement $node): void
    {
        $userDefined = $node->hasAttribute("custom");

        $ruleName = $node->getAttribute("name");

        $ruleId = rule_to_string($ruleName);

        $this->rules[$ruleName] = $ruleId;
        $functionName = "parse{$ruleId}";

        $text = "@rule:\n" . $this->grammar->getRuleText($ruleName);
        $this->methods->addCommentBlock($text);

        /** @var PhpMethod $code */
        $code = $this->methods->addMethod($functionName, !$userDefined);
        $code->setVisibility("protected");
        $code->setReturn("void");

        if ($userDefined) {
            if (isset($this->ruleType[$ruleName])) {
                $type = $this->ruleType[$ruleName];
                $typeName = (in_array($type, $this->basicTypes)) ? $type : ident_to_type($type);

                if (!$node->hasAttribute("reference") &&
                    !$node->hasAttribute("varname")) {

                    $code->setReturn($typeName);
                } else {
                    $varName = ident_to_varname($type);
                    $code->addParameter($varName, $typeName);
                }
            }
            $code->setPrefix("abstract");
            return;
        }

        $code->addText("\$stream = \$this->getStream();");
        $code->addEmptyLine();

        $this->currentType = "";
        $this->aliasType = "";
        $this->currentVar = "";
        $implicitVar = "";
        $this->ruleTypeIsBasic = false;
        $this->ruleTypeIsImplicit = $node->hasAttribute("implicit");

        $objectStr = "null";
        $objectNew = false;
        $this->choiceLevel = 0;

        if (isset($this->ruleType[$ruleName])) {
            $type = $this->ruleType[$ruleName];
            $this->currentType = $type;

            // $varName = ident_to_varname($ruleName);
            $varName = ident_to_varname($type);

            $basicType = in_array($type, $this->basicTypes);
            if ($basicType) {
                $typeName = $type;
                $this->currentVar = ident_to_varname($ruleName);
                $this->ruleTypeIsBasic = true;
            } else {
                $typeName = ident_to_type($type);
                $this->imports[$typeName] = true;

                if (!$node->hasAttribute("implicit")) {
                    $this->currentVar = $varName;
                    if ($node->hasAttribute('varname')) {
                        $memberName = ident_to_member($node->getAttribute('varname'));
                        $this->currentVar = "this->{$memberName}";
                        $this->members->addText("protected {$typeName} \${$memberName};");
                    }
                } else {
                    $implicitVar = $varName;
                }
            }

            if (!$node->hasAttribute("reference")) {
                if ($node->hasAttribute("alias")) {
                    $this->aliasType = ident_to_type($node->getAttribute("alias"));
                    $this->imports[$this->aliasType] = true;
                    $this->currentVar = ident_to_varname($this->aliasType);
                }

                // Method return type
                if (!$node->hasAttribute('varname')) {
                    $code->setReturn($typeName);

                    /** @var TextBlock $footer */
                    $footer = CodeFactory::createTextBlock();
                    $footer->addEmptyLine();
                    if ($implicitVar) {
                        $footer->addText("return \${$implicitVar};");
                    } else {
                        $footer->addText("return \${$this->currentVar};");
                    }

                    $code->getFooter()->appendContents($footer);
                }

                switch ($type) {
                    case "float":
                    case "int":
                        if ($node->hasAttribute("default")) {
                            $defaultValue = ident_to_type($node->getAttribute("default"));
                            $code->addText("\${$this->currentVar} = {$this->aliasType}::{$defaultValue};");
                            $code->addEmptyLine();
                        }
                        break;
                    case "bool":
                        if ($node->hasAttribute("default")) {
                            $defaultValue = $node->getAttribute("default");
                            if ($this->aliasType) {
                                $defaultValue = ident_to_type($defaultValue);
                                $code->addText("\${$this->currentVar} = {$this->aliasType}::{$defaultValue};");
                            } elseif (in_array($defaultValue, ["true", "false"])) {
                                $code->addText("\${$this->currentVar} = $defaultValue;");
                            }
                            $code->addEmptyLine();
                        }
                        break;
                    case "string":
                        if ($node->hasAttribute("default")) {
                            $defaultValue = $node->getAttribute("default");
                            if ($this->aliasType) {
                                $defaultValue = ident_to_type($defaultValue);
                                $code->addText("\${$this->currentVar} = {$this->aliasType}::{$defaultValue};");
                            } else {
                                $code->addText("\${$this->currentVar} = \"$defaultValue\";");
                            }
                            $code->addEmptyLine();
                        }
                        break;
                    default:
                        if (!$node->hasAttribute("implicit")) {
                            $this->createObjectCode($code, $this->currentVar, $typeName);

                            $objectStr = "\${$this->currentVar}";
                            $objectNew = true;

                            $code->addEmptyLine();
                        } else {
                            $code->addText("\${$implicitVar} = null;");
                            $code->addEmptyLine();

                            $objectStr = "\${$implicitVar}";
                        }
                        break;
                }
            } else {
                $varName = ident_to_varname($type);
                $this->currentVar = $varName;
                $code->addParameter($varName, $typeName);
                $objectStr = "\${$this->currentVar}";
            }
        } else {
            $this->currentVar = "";
            if ($node->hasAttribute('varname')) {
                $this->currentVar = "this->" . ident_to_member($node->getAttribute('varname'));
            }
            $objectStr = "\${$this->currentVar}";
        }

        if (Config::get("code.options.parser-code")) {
            $freshObject = ($objectNew) ? "true" : "false";
            $ruleConst = $this->identToRule($ruleName);
            $code->addText("\$this->beginRule({$ruleConst}, {$objectStr}, \"{$typeName}\", {$freshObject});");
            $code->addEmptyLine();

            /** @var TextBlock $footer */
            $footer = CodeFactory::createTextBlock();
            $footer->addEmptyLine();
            $footer->addText("\$this->endRule({$ruleConst}, {$objectStr}, \"{$typeName}\", {$freshObject});");

            $code->getFooter()->prependContents($footer);
        }

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                try {
                    $childCode = $this->processNode($node->firstChild);
                } catch (\Exception $exception) {
                    Log::critical("In rule '{$ruleName}'\n\t" . $exception->getMessage());
                }
                $code->appendContents($childCode);
            } else {
                Log::alert("Rule with multiple child nodes");
            }
        } else {
            Log::alert("Rule without child node");
        }

    }

    protected function visitGroup(DOMElement $node): TextBlock
    {
        /** @var TextBlock $groupCode */
        $groupCode = CodeFactory::create("text-block");

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                $childCode = $this->processNode($node->firstChild);
                $groupCode->appendContents($childCode);
            } else {
                Log::alert("Group with multiple child nodes");
            }
        } else {
            Log::alert("Group without child node");
        }

        return $groupCode;
    }

    protected function visitSequence(DOMElement $node): TextBlock
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        if ($node->hasChildNodes()) {
            $index = 0;
            foreach ($node->childNodes as $childNode) {
                if ($index > 0) {
                    $code->addEmptyLine();
                }
                // consumeIfTerminal only applies to the first child
                $childCode = $this->processNode($childNode);
                $code->appendContents($childCode);
                $index++;
            }
        } else {
            Log::alert("Sequence without child node");
        }

        return $code;
    }

    protected function visitRepeat(DOMElement $node): TextBlock
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $min_repeat = $node->getAttribute("min");

        $repeatSyntax = $this->syntax->findNodeSyntax($node);
        $condition = $this->getSyntaxCondition($repeatSyntax);

        if ($min_repeat == 0) {
            $repeatCode = $code->addWhile($condition);
        } else {
            $repeatCode = $code->addDo($condition);
        }

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                $childCode = $this->processNode($node->firstChild);

                $repeatCode->appendContents($childCode);
            } else {
                Log::alert("Repeat with multiple child nodes");
            }
        } else {
            Log::alert("Repeat without child node");
        }

        return $code;
    }

    protected function visitOption(DOMElement $node): TextBlock
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $optionSyntax = $this->syntax->findNodeSyntax($node);

        $condition = $this->getSyntaxCondition($optionSyntax);

        $optionCode = $code->addIf($condition);

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                if ($this->isChoiceDirectDescendant($node->firstChild)) {
                    $this->typeChecked = true;
                }

                $childCode = $this->processNode($node->firstChild);

                $this->typeChecked = false;

                $optionCode->appendContents($childCode);
            } else {
                Log::alert("Option with multiple child nodes");
            }
        } else {
            Log::alert("Option without child node");
        }

        return $code;
    }

    protected function visitChoice(DOMElement $node): TextBlock
    {
        $choiceSyntax = $this->syntax->findNodeSyntax($node);

        $code = $this->getChoiceCode($choiceSyntax);

        return $code;
    }

    protected function visitIdentifier(DOMElement $node): TextBlock
    {
        $nameCode = $this->getNameCode($node);

        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        $ruleName = $node->getAttribute("value");
        $functionName = "parse" . rule_to_string($ruleName);

        if ($this->ruleIsReference[$ruleName] ?? false) {
            $code->addText("\$this->{$functionName}(\${$this->currentVar});");
        } else {
            $code->addText("{$nameCode}\$this->{$functionName}();");
            $this->addAssignCode($node, $code);
        }

        return $code;
    }

    protected function visitTokenid(DOMElement $node): TextBlock
    {
        $nameCode = $this->getNameCode($node);

        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        $token = $node->getAttribute("value");

        $code->addText("{$nameCode}\$stream->expect(Token::{$token})->value;");
        $this->addAssignCode($node, $code);

        return $code;
    }

    protected function visitTerminal(DOMElement $node, $consumeIfTerminal = false): TextBlock
    {
        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        $nameCode = $this->getNameCode($node);

        $text = $node->getAttribute("value");
        if (trim($text, "A..Za..z0..9_") == "") {
            $code->addText("{$nameCode}\$stream->expect(Token::IDENT, " . $this->identToKeyword($text) . ");");
        } else {
            $code->addText("{$nameCode}\$stream->expect(Token::SYMBOL, '{$text}');");
        }
        $this->addAssignCode($node, $code);

        if ($node->hasAttribute("name") && $this->currentType) {
            switch ($this->currentType) {
                case "int":
                    if ($this->aliasType) {
                        $defaultValue = ident_to_type($node->getAttribute("name"));
                        $code->addText("\${$this->currentVar} = {$this->aliasType}::{$defaultValue};");
                    }
                    break;
                case "bool":
                    $defaultValue = $node->getAttribute("name");
                    if ($this->aliasType) {
                        $defaultValue = ident_to_type($defaultValue);
                        $code->addText("\${$this->currentVar} = {$this->aliasType}::{$defaultValue};");
                    } elseif (in_array($defaultValue, ["true", "false"])) {
                        $code->addText("\${$this->currentVar} = {$defaultValue};");
                    }
                    break;
                default:
                    $code->addText("// {$this->currentType}");
            }
        }

        return $code;
    }

    protected function visitUserdef(DOMElement $node): TextBlock
    {
        $nameCode = $this->getNameCode($node);

        $text = trim($node->getAttribute("value"), " ");

        return new TextBlock();
    }

    protected function convertType(TokenTypeItem $token): string
    {
        switch ($token->getType()) {
            case TokenTypeItem::TOKENID:
                if ($token->hasMultipleValues()) {
                    debug_print_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
                    Log::critical("Implementation error. Trying to convert multiple types");
                }

                $value = $token->getValueItems()[0];

                // The TokenID value is expected to the name of an existing Token
                $text = "Token::{$value->getValue()}";
                break;
            case TokenTypeItem::KEYWORD:
                $text = "Token::IDENT";
                break;
            default:
                $text = "Token::{$token->getType()}";
        }

        return $text;
    }

    protected function convertValue(string $type, TokenValueItem $value): string
    {
        switch ($type) {
            case TokenTypeItem::KEYWORD:
                return $this->identToKeyword($value->getValue());
            case TokenTypeItem::SYMBOL:
                return "'{$value->getValue()}'";
            case TokenTypeItem::TOKENID:
                return "Token::{$value->getValue()}";
            default:
                // For debug purposes
                return "<{$value->getValue()}>";
        }
    }

    private function findRuleTypes(): void
    {
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            /** @var DOMElement $rule */
            if ($rule->hasAttribute("type")) {
                $this->ruleType[$rule->getAttribute("name")] = $rule->getAttribute("type");
                $this->ruleIsReference[$rule->getAttribute("name")] =
                    $rule->hasAttribute("reference");
            }
        }
    }

    private function findInternalNodes(): void
    {
        $identifiers = $this->dom->getElementsByTagName(Type::IDENTIFIER);
        foreach ($identifiers as $identifier) {
            $this->markRule($identifier);
        }
    }

    private function markRule(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if ($parent->tagName == Type::RULE) {
            $this->composedRules[$parent->getAttribute("name")] = true;
            return;
        }

        $this->markRule($parent);
    }

    private function identToRule($ident): string
    {
        return "Rules::" . strtoupper($ident);
    }

    private function identToKeyword($ident): string
    {
        return "Keywords::K_" . strtoupper(trim($ident, '"'));
    }

    private function identToObject($ident): string
    {
        $name = strtoupper(str_replace("-", "_", $ident));
        return "Objects::C_{$name}";
    }

    private function getNameCode(DOMElement $node): string
    {
        $codeText = "";
        if ($node->hasAttribute("name") && $this->currentType != "bool") {
            if (!$this->aliasType || $this->ruleTypeIsImplicit) {
                $codeText = "\$" . ident_to_varname($node->getAttribute("name")) . " = ";
            }
        }

        return $codeText;
    }

    private function addAssignCode(DOMElement $node, TextBlock $code): void
    {
        if ($node->hasAttribute("name") && $this->currentVar && !$this->ruleTypeIsBasic) {
            $name = $node->getAttribute("name");
            $varName = ident_to_varname($name);
            if ($node->hasAttribute("multiple")) {
                if ($node->hasAttribute("check")) {
                    $index = ident_to_type($node->getAttribute("check"));
                    $cond = "!is_null(\${$this->currentVar}->findIn" .
                        ident_to_uc_member(name_to_plural($name)) . "(\${$varName}->get{$index}()))";
                    $then = $code->addIf($cond);
                    $then->addText("\$this->uniquenessError(\${$varName}, \"" . name_to_plural($name) . "\", \${$varName}->get{$index}());");
                }
                $methodName = "addTo" . ident_to_uc_member(name_to_plural($name));
            } else {
                $methodName = "set" . ident_to_uc_member($name);
            }

            $codeText = "\${$this->currentVar}->{$methodName}(\${$varName});";
            $code->addText($codeText);
        }
    }

    private function createObjectCode(TextBlock $code, string $varName, string $typeName): TextBlock
    {


        if (Config::get("code.options.model-factory", false)) {
            $typeId = Str::capsCase2Slug($typeName);
            $this->objects[$typeId] = $typeId;
            $name = $this->identToObject($typeId);
            $code->addText("/** @var $typeName \${$varName} */");
            $code->addText("\${$varName} = \$this->createObject($name);");
            $code->addIf("!(\${$varName} instanceof $typeName)")
                ->addText("\$this->modelError(\${$varName}, '$typeName');");
        } else {
            $code->addText("\${$varName} = {$typeName}::create();");
        }

        return $code;
    }
}
