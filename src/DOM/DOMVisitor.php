<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

/*
 * DOMVisitor.php
 *
 * Copyright 2013 Sergio Sáez <ssaezba@upv.edu.es>
 *
 * Licensed under the MIT License. See the LICENSE file of this package.
 *
 */

namespace Ssaezba\GrammarGen\DOM;

use \DOMElement;

/**
 * Invokes appropiate visit methods for each DOMElement in a tree
 */
class DOMVisitor
{

    const DEBUG = false;
    public $depth = 0;
    private $visitor;

    public function __construct($visitor)
    {
        $this->visitor = $visitor;
    }

    public function visit(DOMElement $node, string $prefix = "visit")
    {
        $this->depth++;
        $ucprefix = ucfirst($prefix);

        if (self::DEBUG) $this->debug("Entering", $node);

        $beforeMethod = "before{$ucprefix}";
        $defaultMethod = "default{$ucprefix}";
        $afterMethod = "after{$ucprefix}";
        $visitMethod = $prefix . ucfirst($node->tagName);

        if (method_exists($this->visitor, $beforeMethod)) {
            $this->visitor->$beforeMethod($node);
        } // endif

        if ($node->hasChildNodes()) {
            /* This allows child repeat to be modified */
            $node_repeat = array();
            foreach ($node->childNodes as $child) {
                $node_repeat[] = $child;
            } // endfor

            /* Visit children nodes */
            foreach ($node_repeat as $child) {
                $this->visit($child, $prefix);
            } // endfor
        } // endif

        if (method_exists($this->visitor, $visitMethod)) {
            if (self::DEBUG) $this->debug("Visiting", $node);

            $this->visitor->$visitMethod($node);
        } elseif (method_exists($this->visitor, $defaultMethod)) {
            $this->visitor->$defaultMethod($node);
        } // endif

        if (method_exists($this->visitor, $afterMethod)) {
            $this->visitor->$afterMethod($node);
        } // endif

        $this->depth--;
    }

    private function debug($str, $node)
    {
        echo str_repeat("   ", $this->depth);
        $name = ($node->hasAttribute("name")) ? $node->getAttribute("name") . "(" . $node->getAttribute("nodeId") . ")" : $node->getAttribute("nodeId");
        $info = ($node->hasAttribute("value")) ? $node->getAttribute("value") : "" ;
        echo "$str " . $node->tagName . " '$name' [$info]\n";
    }

}