<?php

/*
 * SourceGrammar.php
 *
 * @author Sergio Saez <ssaez@disca.upv.es>
 *
 */

namespace IGrammar\Lang\php;

use IGrammar\DOM\CheckGrammar;
use IGrammar\Input\Type;
use IGrammar\DOM\DOMVisitor;
use DOMDocument;
use DOMElement;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Php\PhpMember;

/**
 * It generates the lexer files
 */
class ScannerCode
{
    private $dom; /* Original DOM */
    private $keywords = [];
    private $symbols = [];
    private $rules = [];
    private $tokens = [];

    public function __construct(DOMDocument $dom)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
    }

    private static function escape($str)
    {
        return addcslashes($str, "'\\");
    }

    public function process()
    {
        $terminals = $this->dom->getElementsByTagName(Type::TERMINAL);
        foreach ($terminals as $terminal) {
            $this->process->visit($terminal);
        }

        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->process->visit($rule);
        } // endfor

        $tokendefs = $this->dom->getElementsByTagName(Type::TOKENDEF);
        foreach ($tokendefs as $tokendef) {
            $this->process->visit($tokendef);
        } // endfor
    }

    public function getLexer()
    {
        $text = "\n";
        $text .= 'private $keywords = ' . "[\"" . implode("\", \n\t\"", $this->keywords) . "\"];\n";
        $text .= "\n";
        $text .= 'private $symbols = ' . "[\"" . implode("\", \"", $this->symbols) . "\"];\n";

        return $text;
    }

    public function addKeywords(TextBlock $place)
    {
        sort($this->keywords);
        foreach ($this->keywords as $keyword) {
            $place->at("constants")->addConst("k_{$keyword}")->setValue("\"{$keyword}\"");
        }

        // $text = 'public $keywords = ' . "[\"" . implode("\", \n\t\"", $this->keywords) . "\"];\n";
        // $place->addText($text);
    }

    public function addTokens(TextBlock $place)
    {
        $i_token = 0;
        foreach ($this->tokens as $info) {
            if (!CheckGrammar::checkPredefinedToken($info['name'])) {
                $value = "self::USERDEF + {$i_token}";
                $place->at("constants")->addConst("{$info['name']}")->setValue("{$value}");
                $i_token++;
            }
        }
    }

    public function addExternalTokens(TextBlock $place)
    {

        $code = $place->addMethod("addExternalTokens");
        $code->setVisibility("protected");

        foreach ($this->tokens as $token => $info) {
            $name = $info['name'];
            $regex = $info['regex'];
            if ($regex[0] != "^") {
                $regex = "^$regex";
            }
            $modifier = "";
            if (isset($info['modifier'])) {
                $modifier = $info['modifier'];
            }

            if (CheckGrammar::checkPredefinedToken($name)) {
                $code->addCommentLine("Redefining the '$name' token");
                $code->addText("\$this->getToken(Token::{$name})->setRegex('/{$regex}/{$modifier}');");
            } else {
                $label = str_replace("_", "-", $name);
                $code->addText("Token::addName(Token::{$name}, \"$label\");");
                $code->addText("\$this->addToken(Token::{$name}, '/{$regex}/{$modifier}');");
            }
            $code->addEmptyLine();
        }
    }

    public function addSymbols(TextBlock $place)
    {
        /** @var PhpMember $symbolMember */
        $symbolMember = $place->at("members")->addMember("symbols");

        $symbols = array_map(ScannerCode::class . "::escape", $this->symbols);
        $symbolMember->setVisibility("protected")
            ->setValue("['" . implode("', '", $symbols) . "']");

    }

    public function getParser()
    {
        $text = "";
        foreach ($this->rules as $ruleName) {
            $functionName = "parse" . $this->ruleToString($ruleName);
            $text .= "    public function $functionName () {\n";
            $text .= "        \$stream = &\$this->getStream();\n";
            $text .= "        \n";
            $text .= "    }\n";
            $text .= "\n";
        }

        return $text;
    }

    public function visitTerminal(DOMElement $node)
    {
        $text = $node->getAttribute("value");
        if (preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $text)) {
            $this->keywords[$text] = $text;
        } else {
            $this->symbols[$text] = $text;
        }
    }

    public function visitRule(DOMElement $node)
    {
        $text = $node->getAttribute("name");
        $this->rules[] = $text;
    }

    public function visitTokendef(DOMElement $node)
    {
        $key = $node->getAttribute("name");
        $this->tokens[$key]["name"] = $key;

        $value = $node->getAttribute("value");
        $this->tokens[$key]["regex"] = $value;

        if ($node->hasAttribute("modifier")) {
            $modifier = $node->getAttribute("modifier");
            $this->tokens[$key]["modifier"] = $modifier;
        }
    }

    private function ruleToString($str)
    {

        $id = preg_replace("/([A-Z][a-z])/", " \\1", $str);
        $id = str_replace("-", " ", $id);
        $id = str_replace("_", " ", $id);
        $id = trim($id);
        $id = ucwords($id);
        $id = str_replace(" ", "", $id);

        return $id;
    }

}
