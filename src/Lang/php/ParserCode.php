<?php

namespace IGrammar\Lang\php;

require_once "code-helpers.php";

use \DOMDocument;
use \DOMElement;

use IGrammar\EBNF\Type;
use IGrammar\Grammar\CheckToken;
use IGrammar\Grammar\CheckTree;
use IGrammar\Grammar\CheckValue;
use IGrammar\Grammar\GrammarHelper;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Facades\CodeFactory;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\Support\Facades\Log;
use ItiCps\Support\Facades\Config;

/**
 * Converts a DOM EBNF grammar back to ebnf format.
 */
class ParserCode
{
    use ParserConditions;
    use ParserChoiceCode;

    /** @var DOMDocument $dom */
    private $dom; /* Original DOM */
    private $methods;
    private $grammar;
    private $debug;
    private $helper;

    private $composedRules = [];
    private $ruleType = [];
    private $ruleIsReference = [];

    private $imports = [];

    private $currentVar = "";
    private $implicitVar = "";
    private $currentType = "";
    private $ruleTypeIsBasic = false;
    private $aliasType = "";
    private $basicTypes = ["bool", "int", "float", "string"];

    public function __construct(DOMDocument $dom, ParserGrammar $grammar, bool $debug)
    {
        $this->dom = $dom;
        $this->grammar = $grammar;
        $this->helper = new GrammarHelper($dom);
        $this->debug = $debug;
    }

    public function process()
    {
        $this->methods = CodeFactory::create("text-block");

        $this->findInternalNodes();
        $this->findRuleTypes();

        $rules = $this->dom->getElementsByTagName(Type::RULE);

        foreach ($rules as $rule) {
            $this->visitRule($rule);
        } // endfor
    }

    public function visitRule(DOMElement $node)
    {
        $ruleName = $node->getAttribute("name");

        $functionName = "parse" . rule_to_string($ruleName);

        $text = "@rule:\n" . $this->grammar->getRuleText($ruleName);

        $this->methods->addCommentBlock($text);
        /** @var PhpMethod $code */
        $code = $this->methods->addMethod($functionName);
        $code->setVisibility("public");

        if ($this->debug) {
            if (isset($this->composedRules[$ruleName])) {
                $code->addText("Log::debug(\"BEGIN: {$ruleName}\");");
            } else {
                $code->addText("Log::debug(\"RULE: {$ruleName}\");");
            }
            $code->addText("Log::incTab(LogLevel::DEBUG);");
            $code->addEmptyLine();
        }

        $code->addText("\$stream = \$this->getStream();");
        $code->addEmptyLine();

        $this->currentType = "";
        $this->aliasType = "";
        $this->ruleTypeIsBasic = false;

        if (isset($this->ruleType[$ruleName])) {
            $type = $this->ruleType[$ruleName];
            $this->currentType = $type;

            $debug = "'{$this->currentType}'";
            if ($node->hasAttribute("varname"))
                $debug .= " var=" . $node->getAttribute("varname");
            if ($node->hasAttribute("default"))
                $debug .= " default=" . $node->getAttribute("default");
            if ($node->hasAttribute("reference"))
                $debug .= " reference";
            if ($node->hasAttribute("implicit"))
                $debug .= " implicit";

            // $code->addText("// Type: {$debug}");
            // $code->addEmptyLine();

            $varName = ident_to_varname($ruleName);

            $basicType = in_array($type, $this->basicTypes);
            $this->currentVar = "";
            if ($basicType) {
                $typeName = $type;
                $this->currentVar = $varName;
                $this->ruleTypeIsBasic = true;
            } else {
                $typeName = ident_to_type($type);
                $this->imports[$typeName] = true;

                if (!$node->hasAttribute("implicit")) {
                    $this->currentVar = $varName;
                    if ($node->hasAttribute('varname')) {
                        $this->currentVar = "this->" . ident_to_varname($node->getAttribute('varname'));
                    }
                } else {
                    $this->implicitVar = $varName;
                }
            }

            if (!$node->hasAttribute("reference")) {
                // Method return type
                if (!$node->hasAttribute('varname')) {
                    $code->setReturn($typeName);

                    /** @var TextBlock $footer */
                    $footer = CodeFactory::createTextBlock();
                    $footer->addEmptyLine();
                    $footer->addText("return \${$varName};");

                    $code->getFooter()->prependContents($footer);
                }

                if ($node->hasAttribute("alias")) {
                    $this->aliasType = ident_to_type($node->getAttribute("alias"));
                    $this->imports[$this->aliasType] = true;
                }

                switch ($type) {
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
                    case "float":
                        break;
                    default:
                        if (!$node->hasAttribute("implicit")) {
                            $code->addText("\${$this->currentVar} = new {$typeName}();");
                            if (Config::get("code.options.pre-process", false)) {
                                $code->addEmptyLine();
                                $code->addText("\$this->preProcess(\${$this->currentVar});");
                            }
                            $code->addEmptyLine();

                            if (Config::get("code.options.post-process", false)) {
                                /** @var TextBlock $footer */
                                $footer = CodeFactory::createTextBlock();
                                $footer->addEmptyLine();
                                $footer->addText("\$this->postProcess(\${$this->currentVar});");

                                $code->getFooter()->prependContents($footer);
                            }
                        } else {
                            $code->addText("\${$this->implicitVar} = null;");
                            $code->addEmptyLine();
                        }
                        break;
                }
            } else {
                $varName = ident_to_varname($type);
                $this->currentVar = $varName;
                $code->addParameter($varName, $typeName);
            }
        } else {
            $this->currentVar = "";
            if ($node->hasAttribute('varname')) {
                $this->currentVar = "this->" . ident_to_varname($node->getAttribute('varname'));
            }
        }

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                $childCode = $this->processNode($node->firstChild);
                $code->appendContents($childCode);
            } else {
                Log::alert("Rule with multiple child nodes");
            }
        } else {
            Log::alert("Rule without child node");
        }

        if ($this->debug) {
            $code->addText("Log::decTab(LogLevel::DEBUG);");
            if (isset($this->composedRules[$ruleName])) {
                $code->addText("Log::debug(\"END: {$ruleName}\");");
            }
        }

    }

    public
    function processNode(DOMElement $node, ...$args)
    {
        $method = "visit" . ucfirst($node->tagName);
        if (method_exists($this, $method)) {
            return $this->$method($node, ...$args);
        } else {
            Log::critical("Method " . __CLASS__ . ".{$method} not implemented");
            return null;
        } // endif
    }

    public
    function addMethods(TextBlock $place)
    {
        $place->addCommentLineSep("PARSER RULES", 40);
        $place->appendContents($this->methods);
    }

    public
    function addImports(TextBlock $place, string $modelNs)
    {
        $classes = array_keys($this->imports);
        sort($classes);

        foreach ($classes as $import) {
            $place->addText("use {$modelNs}\\$import;");
        }

        $place->addEmptyLine();
    }

    public
    function visitGroup(DOMElement $node, $consumeIfTerminal = false)
    {
        /** @var TextBlock $groupCode */
        $groupCode = CodeFactory::create("text-block");

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                $childCode = $this->processNode($node->firstChild, $consumeIfTerminal);
                $groupCode->appendContents($childCode);
            } else {
                Log::alert("Group with multiple child nodes");
            }
        } else {
            Log::alert("Group without child node");
        }

        return $groupCode;
    }

    public
    function visitSequence(DOMElement $node, $consumeIfTerminal = false)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        if ($node->hasChildNodes()) {
            $index = 0;
            foreach ($node->childNodes as $childNode) {
                $childCode = $this->processNode($childNode, ($consumeIfTerminal && $index == 0));
                $code->appendContents($childCode);
                $index++;
            }
        } else {
            Log::alert("Sequence without child node");
        }

        return $code;
    }

    public
    function visitRepeat(DOMElement $node)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $min_repeat = $node->getAttribute("min");

        $checkList = $this->helper->findFirstLeaf($node->firstChild);
        $token = $checkList->getTokens()[0];

        $childIsChoice = false;
        if ($min_repeat == 0) {
            $childIsChoice = $this->isChoiceDirectDescendant($node->firstChild);

            $consumeTerminal = !$checkList->hasMultipleChildren() && $token->isTerminal()
                && !$this->isFirstTerminalRequired($node);

            $condition = $this->getCondition($checkList, false, $consumeTerminal);;

            $repeatCode = $code->addWhile($condition);
        } else {
            $consumeTerminal = false;
            $condition = $this->getCondition($checkList, false, $consumeTerminal);;

            $repeatCode = $code->addDo($condition);
        }

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                if ($childIsChoice) {
                    $this->choiceTested = true;
                }
                $childCode = $this->processNode($node->firstChild, $consumeTerminal);

                $this->choiceTested = false;

                $repeatCode->appendContents($childCode);
            } else {
                Log::alert("Repeat with multiple child nodes");
            }
        } else {
            Log::alert("Repeat without child node");
        }

        $code->addNewLine();

        return $code;
    }

    public
    function visitOption(DOMElement $node)
    {
        /** @var TextBlock $childCode */
        $code = CodeFactory::create("text-block");

        $checkList = $this->helper->findFirstLeaf($node->firstChild);

        /** @var CheckToken $token */
        $token = $checkList->getTokens()[0];
        $consumeTerminal = !$checkList->hasMultipleChildren() && $token->isTerminal()
            && !$this->isFirstTerminalRequired($node);

        $condition = $this->getCondition($checkList, false, $consumeTerminal);

        $optionCode = $code->addIf($condition);

        if ($node->hasChildNodes()) {
            if (count($node->childNodes) == 1) {
                if ($this->isChoiceDirectDescendant($node->firstChild)) {
                    $this->choiceTested = true;
                }
                $childCode = $this->processNode($node->firstChild, $consumeTerminal);

                $this->choiceTested = false;

                $optionCode->appendContents($childCode);
            } else {
                Log::alert("Option with multiple child nodes");
            }
        } else {
            Log::alert("Option without child node");
        }

        $code->addNewLine();

        return $code;
    }

    public
    function visitChoice(DOMElement $node)
    {
        $childList = $this->helper->findFirstLeaf($node);

        $code = $this->codeChoiceList($childList);

        return $code;
    }

    public
    function visitIdentifier(DOMElement $node)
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
        $code->addEmptyLine();

        return $code;
    }

    public
    function visitTokenid(DOMElement $node, $consumeIfTerminal = false)
    {
        $nameCode = $this->getNameCode($node);

        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        $token = $node->getAttribute("value");

        if (!$consumeIfTerminal) {
            $code->addText("{$nameCode}\$stream->expect(Token::{$token})->value;");
            $this->addAssignCode($node, $code);
        }
        $code->addEmptyLine();

        return $code;
    }

    public
    function visitTerminal(DOMElement $node, $consumeIfTerminal = false)
    {
        /** @var TextBlock $code */
        $code = CodeFactory::create("text-block");

        $nameCode = $this->getNameCode($node);

        if (!$consumeIfTerminal) {
            $text = $node->getAttribute("value");
            if (trim($text, "A..Za..z0..9_") == "") {
                $code->addText("{$nameCode}\$stream->expect(Token::IDENT, " . $this->identToKeyword($text) . ");");
            } else {
                $code->addText("{$nameCode}\$stream->expect(Token::SYMBOL, '{$text}');");
            }
            $this->addAssignCode($node, $code);
        }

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

        $code->addEmptyLine();

        return $code;
    }

    public
    function visitUserdef(DOMElement $node)
    {
        $nameCode = $this->getNameCode($node);

        $text = trim($node->getAttribute("value"), " ");

        return new TextBlock();
    }

    private
    function findInternalNodes()
    {
        $identifiers = $this->dom->getElementsByTagName(Type::IDENTIFIER);
        foreach ($identifiers as $identifier) {
            $this->markRule($identifier);
        }
    }

    private
    function findRuleTypes()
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

    private
    function markRule(DOMElement $element)
    {
        $parent = $element->parentNode;
        if ($parent->tagName == Type::RULE) {
            $this->composedRules[$parent->getAttribute("name")] = true;
            return;
        }

        $this->markRule($parent);
    }

    private
    function convertValue(string $type, string $value)
    {
        switch ($type) {
            case "IDENT":
                return $this->identToKeyword($value);
            case "SYMBOL":
                return "'{$value}'";
            case "TOKEN":
                return "Token::{$value}";
            default:
                return $value;
        }
    }

    private
    function identToKeyword($ident)
    {
        return "Keywords::K_" . strtoupper(trim($ident, '"'));
    }

    private
    function getNameCode(DOMElement $node)
    {
        $codeText = "";
        if ($node->hasAttribute("name") && !$this->aliasType && $this->currentType != "bool") {
            $codeText = "\$" . ident_to_varname($node->getAttribute("name")) . " = ";
        }

        return $codeText;
    }

    private
    function addAssignCode(DOMElement $node, TextBlock $code)
    {
        if ($node->hasAttribute("name") && $this->currentVar && !$this->ruleTypeIsBasic) {
            $varName = ident_to_varname($node->getAttribute("name"));
            if ($node->hasAttribute("multiple")) {
                if ($node->hasAttribute("check")) {
                    $index = ident_to_type($node->getAttribute("check"));
                    $cond = "!is_null(\${$this->currentVar}->findIn" .
                        ident_to_uc_member(name_to_plural($varName)) . "(\${$varName}->get{$index}()))";
                    $then = $code->addIf($cond);
                    $then->addText("throw new \Exception(\$this->getLocationString(\${$varName}) . \": An entry '{\${$varName}->get{$index}()}' already exists in the '" .
                        name_to_plural($varName) . "' list\");");
                }
                $methodName = "addTo" . ident_to_uc_member(name_to_plural($varName));
            } else {
                $methodName = "set" . ident_to_uc_member($varName);
            }

            $codeText = "\${$this->currentVar}->{$methodName}(\${$varName});";
            $code->addText($codeText);
        }
    }
}
