<?php


namespace ItiCps\IGrammar\Syntax;

use DOMElement;
use ItiCps\IGrammar\Input\Type;

trait SyntaxDebug
{
    public function printNodeSyntax(): void
    {
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->printSyntaxNode($rule, "syntax");
        }
    }

    public function printFirstSyntax(): void
    {
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $this->printSyntaxNode($rule, "firstItems");
        }
    }

    public function printNextSyntax(): void
    {
        $rules = $this->dom->getElementsByTagName(Type::RULE);
        foreach ($rules as $rule) {
            $nodeId = $rule->getAttribute("nodeId");
            echo "RULE: {$nodeId} -> " . $rule->getAttribute("name") . "\n";
            $this->printSyntaxNode($rule, "nextItems");
        }
    }

    public function printSyntaxNode(DOMElement $node, string $field, int $depth = 0): void
    {
        $nodeId = $node->getAttribute("nodeId");
        $name = ($node->tagName == Type::RULE) ?
            ("(" . $node->getAttribute("name") . ")") : ("'" . $node->getAttribute("value") . "'");

        echo str_repeat("   ", $depth) . "NODE: {$nodeId} {$name}\n";

        $info = $this->$field;
        $info[$nodeId]->dump($depth);

        if (!$node->hasChildNodes())
            return;

        foreach ($node->childNodes as $childNode) {
            $this->printSyntaxNode($childNode, $field,$depth + 1);
        }
    }


}