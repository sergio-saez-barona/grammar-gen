<?php

/*
 * SourceGrammar.php
 *
 * @author Sergio Saez <ssaez@disca.upv.es>
 *
 */

namespace IGrammar\Lang\php;

use IGrammar\EBNF\Type;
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

    public function __construct(DOMDocument $dom)
    {
        $this->dom = $dom;
        $this->process = new DOMVisitor($this);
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

    private static function escape($str) {
        return addcslashes($str, "'\\");
    }

    public function addSymbols(TextBlock $place) {
        /** @var PhpMember $symbolMember */
        $symbolMember = $place->at("members")->addMember("symbols");

        $symbols = array_map(ScannerCode::class . "::escape", $this->symbols);
        $symbolMember->setVisibility("protected")
            ->setValue("['" . implode("', '",  $symbols) . "']");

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

}
