<?php
/*
 * DOMVisitor.php
 *
 * Copyright 2013 Sergio Saez <ssaez@disca.upv.es>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston,
 * MA 02110-1301, USA.
 *
 *
 */

namespace IGrammar\DOM;

use \DOMElement;

/**
 * Invokes appropiate visit methods for each DOMElement in a tree
 */
class DOMVisitor
{

    const DEBUG = false;
    private $visitor;

    public $depth = 0;

    public function __construct($visitor)
    {
        $this->visitor = $visitor;
    }

    public function visit(DOMElement $node)
    {
        $this->depth++;

        if (self::DEBUG) $this->debug("Entering", $node);

        if (method_exists($this->visitor, "beforeVisit")) {
            $this->visitor->beforeVisit($node);
        } // endif

        if ($node->hasChildNodes()) {
            /* This allows child repeat to be modified */
            $node_repeat = array();
            foreach ($node->childNodes as $child) {
                $node_repeat[] = $child;
            } // endfor

            /* Visit children nodes */
            foreach ($node_repeat as $child) {
                $this->visit($child);
            } // endfor
        } // endif

        $method = "visit" . ucfirst($node->tagName);
        if (method_exists($this->visitor, $method)) {
            if (self::DEBUG) $this->debug("Visiting", $node);

            $this->visitor->$method($node);
        } elseif (method_exists($this->visitor, "defaultVisit")) {
            $this->visitor->defaultVisit($node);
        } // endif

        if (method_exists($this->visitor, "afterVisit")) {
            $this->visitor->afterVisit($node);
        } // endif

        $this->depth--;
    }

    private function debug($str, $node)
    {
        echo str_repeat("   ", $this->depth);
        $name = ($node->hasAttribute("name")) ? $node->getAttribute("name") : $node->getAttribute("value");
        echo "$str " . $node->tagName . " '$name'\n";
    }

}