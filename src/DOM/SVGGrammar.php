<?php
/*
 * SVGGrammar.php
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

namespace Ssaezba\GrammarGen\DOM;


use App\Console;
use DOMElement;
use Ssaezba\GrammarGen\Input\Type;
use Ssaezba\GrammarGen\Support\BBox;
use Ssaezba\GrammarGen\Support\Svg\Anchor;
use Ssaezba\GrammarGen\Support\Svg\Group;
use Ssaezba\GrammarGen\Support\Svg\Line;
use Ssaezba\GrammarGen\Support\Svg\Path;
use Ssaezba\GrammarGen\Support\Svg\Polygon;
use Ssaezba\GrammarGen\Support\Svg\Rect;
use Ssaezba\GrammarGen\Support\Svg\Svg;
use Ssaezba\GrammarGen\Support\Svg\Text;

class SVGGrammar
{
    const HPAD = 12; // Horizontal separation
    const VPAD = 16; // Vertical separation
    const BOX_HEIGHT = 48; // Height of a normal identifier/tokenid box
    const BOX_VPADDING = 8;
    const BOX_HPADDING = 8;
    const FONT_SIZE = 14;
    const PATH_RADIX = 12;
    const RECT_RADIX = 8;

    const TERMINAL_COLOR = "#fa4";
    const TOKENID_COLOR = "#fd8";
    const IDENTIFIER_COLOR = "#fd8";

    private $nodeSizes = array();
    private $childNodeSizes = array();
    private $font;
    private $hreflink = "";
    private $svglinks = true;

    public function __construct($hreflink = "")
    {
        /** @var Console $console */
        $config = load_config("svg");

        $fontfile = $config["font"];
        $this->font = stream_resolve_include_path($fontfile);
        $this->hreflink = $hreflink;
    }

    public function render(DOMElement $node, $id, $inline = true, $svglinks = true)
    {
        $box = $this->getNodeSize($node, $id);

        $this->svglinks = $svglinks;

        // Create SVG graph
        $svg = new Svg();
        $svg->width = $box->getWidth();
        $svg->height = $box->getHeight();
        $svg->id = $id;

        $component = $this->renderNode($node, $id, 0, 0);
        $svg->addComponent($component);

        return $svg->render($inline);
    }

    private function renderNode(DOMElement $node, $id, $x, $y)
    {
        $component = null;
        $node_method = "render" . ucfirst($node->tagName);

        $size = $this->nodeSizes[$id];
        if (method_exists($this, $node_method)) {
            if ($node->hasChildNodes()) {
                $childrenSizes = $this->childNodeSizes[$id];
                $component = $this->$node_method($node, $id, $x, $y, $size, $childrenSizes);
            } else {
                $component = $this->$node_method($node, $id, $x, $y, $size, []);
            } // endif
        }

        return $component;
    }

    /* render methods */

    private function renderSyntax(DOMElement $node, $id, $x, $y, $size, $childrenSizes)
    {
        $nodeView = new Group("$id");

        $i_child = 0;
        $offset = $y + self::VPAD;
        $rh = 0; // Relative height. Separation between childs
        foreach ($node->childNodes as $child) {
            if ($child->tagName == Type::RULE) {
                $label = $child->getAttribute("name") . "::";

                $text = new Text("$id:label");
                $text->setCoordinates($x + self::HPAD / 2, $offset + self::VPAD * 0.4);
                $text->addText("$label (option)");
                $text->fontSize = self::FONT_SIZE * 0.8 . "pt";
                $nodeView->addComponent($text);

                $childSize = $childrenSizes[$i_child];

                $rect = new Rect("$id:box");
                $rect->setCoordinates($x + self::HPAD / 2, $offset + self::VPAD);
                $rect->setSize($childSize->getWidth() + self::HPAD, $childSize->getHeight());
                $rect->fill = "none";
                $rect->stroke = "#aaa";
                $rect->rx = $rect->ry = self::RECT_RADIX / 2;
                $nodeView->addComponent($rect);

                /* Render child view */
                $childView = $this->renderNode($child, $this->childId($id, $i_child), $x + self::HPAD, $offset + self::VPAD);
                $nodeView->addComponent($childView);

                $offset += $childSize->getHeight() + self::VPAD * 2;

            }

            $i_child++;
        } // endfor

        return $nodeView;

    }

    private function renderRule(DOMElement $node, $id, $x, $y, $size, $childrenSizes)
    {
        $nodeView = new Group("rule:$id");
        $nodeView->setStroke("black", "1px", "round", "none");
        $nodeView->fontSize = self::FONT_SIZE . "pt";
        $nodeView->style = "font-family: FreeSans, Sans-serif;";

        /* Add node decoration */
        $baseline = $childrenSizes[0]->getBaseline();
        list($x1, $y1) = array($x, $y + $baseline + self::VPAD);
        $points = array(
            array($x1, $y1 - 4),
            array($x1 + 8, $y1),
            array($x1 + 8, $y1 - 4),
            array($x1 + 16, $y1),
            array($x1 + 8, $y1 + 4),
            array($x1 + 8, $y1),
            array($x1, $y1 + 4)
        );
        $barrow = new Polygon("$id:barrow");
        $barrow->fill = "black";
        $barrow->setPoints($points);
        $nodeView->addComponent($barrow);

        list($x1, $y1) = array($x + $size->getWidth() - 16, $y + $baseline + self::VPAD);
        $points = array(
            array($x1, $y1 - 4),
            array($x1 + 8, $y1),
            array($x1 + 16, $y1 - 4),
            array($x1 + 16, $y1 + 4),
            array($x1 + 8, $y1),
            array($x1, $y1 + 4)
        );
        $earrow = new Polygon("$id:earrow");
        $earrow->fill = "black";
        $earrow->setPoints($points);
        $nodeView->addComponent($earrow);

        /* Has only one child, ask him to render itself */
        $childObj = $this->renderNode($node->firstChild, $this->childId($id, 0),
            $x + 16, $y + self::VPAD);
        $nodeView->addComponent($childObj);

        return $nodeView;
    }

    private function renderSequence(DOMElement $node, $id, $x, $y, $size, $childrenSizes)
    {
        $nodeView = new Group($id);

        $baseline = $size->getBaseline();

        /* Add node decoration */
        $i_child = 0;
        $offset = $x;
        foreach ($node->childNodes as $child) {
            $childY = $y + $baseline - $childrenSizes[$i_child]->getBaseline();
            $childView = $this->renderNode($child, $this->childId($id, $i_child), $offset, $childY);
            $offset += $childrenSizes[$i_child]->getWidth();
            $i_child++;
            $nodeView->addComponent($childView);

        } // endfor

        return $nodeView;
    }

    private function renderOption(DOMElement $node, $id, $x, $y, $size, $childrenSizes)
    {
        $nodeView = new Group($id);

        /* Add node decoration */
        if ($node->hasAttribute("name")) {
            $label = $node->getAttribute("name");

            $text = new Text("$id:name");
            $text->setCoordinates($x + self::PATH_RADIX, $y + self::VPAD * 0.75);
            $text->addText("$label (option)");
            $text->fontSize = self::FONT_SIZE * 0.75 . "pt";
            $nodeView->addComponent($text);
        }

        $baseline = $size->getBaseline() - $childrenSizes[0]->getBaseline();
        $r = self::PATH_RADIX;
        $h = $size->getBaseline();
        $w = $childrenSizes[0]->getWidth();
        $tw = $size->getWidth();
        $rh = $childrenSizes[0]->getBottom() + self::VPAD;

        $points = array(
            array('M', $x, $y + $h),
            array('h', $r * 2),
            array('m', $w, 0),
            array('h', $tw - $w - $r * 2),
            array('M', $x, $y + $h),
            array('q', $r, 0, $r, $r),
            array('v', $rh - 2 * $r),
            array('q', 0, $r, $r, $r),
            array('h', $tw - $r * 4),
            array('q', $r, 0, $r, -$r),
            array('v', -($rh - 2 * $r)),
            array('q', 0, -$r, $r, -$r)
        );

        $path = new Path("$id:path");
        $path->setPoints($points);
        $path->fill = "none";
        $nodeView->addComponent($path);

        /* Has only one child, ask him to render itself */
        $childObj = $this->renderNode($node->firstChild, $this->childId($id, 0),
            $x + $r * 2, $y + $baseline);
        $nodeView->addComponent($childObj);

        return $nodeView;
    }

    private function renderRepeat(DOMElement $node, $id, $x, $y, $size, $childrenSizes)
    {
        $nodeView = new Group($id);

        /* Add node decoration */
        if ($node->hasAttribute("name")) {
            $label = $node->getAttribute("name");

            $text = new Text("$id:name");
            $text->setCoordinates($x + self::PATH_RADIX, $y + self::VPAD * 0.75);
            $text->addText("$label (list)");
            $text->fontSize = self::FONT_SIZE * 0.75 . "pt";
            $nodeView->addComponent($text);
        }


        $baseline = $size->getBaseline() - $childrenSizes[0]->getBaseline();
        $r = self::PATH_RADIX;
        $h = $size->getBaseline();
        $w = $childrenSizes[0]->getWidth();
        $tw = $size->getWidth();
        $rb = $childrenSizes[0]->getBaseline() + self::VPAD;
        $rh = $childrenSizes[0]->getBottom() + self::VPAD;

        if ($node->getAttribute("min") == 0) {
            $hmargin = $r;
        } else {
            $hmargin = 0;
        }

        $points = array(
            array('M', $x, $y + $h),
            array('h', $r * 2 + $hmargin),
            array('m', $w, 0),
            array('h', $tw - $w - $r * 2),
            array('M', $x + $r * 2 + $hmargin, $y + $h),
            array('q', -$r, 0, -$r, -$r),
            array('v', -($rb - 2 * $r)),
            array('q', 0, -$r, $r, -$r),
            array('h', $tw - $r * 4 - $hmargin * 2),
            array('q', $r, 0, $r, $r),
            array('v', $rb - 2 * $r),
            array('q', 0, $r, -$r, $r)
        );

        $path = new Path("$id:upath");
        $path->setPoints($points);
        $path->fill = "none";
        $nodeView->addComponent($path);

        list($x1, $y1) = array($x + $size->getWidth() / 2, $y + 4);
        $points = array(
            array($x1, $y1 - 4),
            array($x1 - 8, $y1),
            array($x1, $y1 + 4)
        );
        $arrow = new Polygon("$id:backarrow");
        $arrow->fill = "black";
        $arrow->setPoints($points);
        $nodeView->addComponent($arrow);

        if ($node->getAttribute("min") == 0) {
            $points = array(
                array('M', $x, $y + $h),
                array('q', $r, 0, $r, $r),
                array('v', $rh - 2 * $r),
                array('q', 0, $r, $r, $r),
                array('h', $tw - $r * 4),
                array('q', $r, 0, $r, -$r),
                array('v', -($rh - 2 * $r)),
                array('q', 0, -$r, $r, -$r)
            );

            $path = new Path("$id:lpath");
            $path->setPoints($points);
            $path->fill = "none";
            $nodeView->addComponent($path);
        } // endif

        /* Has only one child, ask him to render itself */
        $childObj = $this->renderNode($node->firstChild, $this->childId($id, 0),
            $x + $r * 2 + $hmargin, $y + $baseline);
        $nodeView->addComponent($childObj);

        return $nodeView;
    }

    private function renderChoice(DOMElement $node, $id, $x, $y, $size, $childrenSizes)
    {
        $nodeView = new Group($id);

        $baseline = $size->getBaseline();

        $margin = self::PATH_RADIX * 2;
        $r = self::PATH_RADIX;

        $i_child = 0;
        $offset = $y + $baseline - $childrenSizes[0]->getBaseline();
        $h = 0;  // Vertical distance from baseline
        $rh = 0; // Relative height. Separation between curves
        $cw = $size->getWidth();
        foreach ($node->childNodes as $child) {
            $w = $childrenSizes[$i_child]->getWidth();
            if ($i_child > 0) {
                $rh = $childrenSizes[$i_child - 1]->getBottom() + $childrenSizes[$i_child]->getBaseline() + self::VPAD;
            }
            /* Render connecting path */
            switch ($i_child) {
                case 0:
                    $points = array(
                        array('M', $x, $y + $baseline),
                        array('h', $r * 2),
                        array('m', $w, 0),
                        array('h', $cw - $w - $r * 2)
                    );
                    break;
                case 1:
                    $points = array(
                        array('M', $x, $y + $baseline),
                        array('q', $r, 0, $r, $r),
                        array('v', $rh - 2 * $r),
                        array('q', 0, $r, $r, $r),
                        array('m', $w, 0),
                        array('h', $cw - $w - $r * 4),
                        array('q', $r, 0, $r, -$r),
                        array('v', -($rh - 2 * $r)),
                        array('q', 0, -$r, $r, -$r)
                    );
                    break;
                default:
                    $points = array(
                        array('M', $x + $r, $y + $baseline + $h - $r),
                        array('v', $rh),
                        array('q', 0, $r, $r, $r),
                        array('m', $w, 0),
                        array('h', $cw - $w - $r * 4),
                        array('q', $r, 0, $r, -$r),
                        array('v', -$rh),
                    );

            } // endswitch

            $path = new Path("$id:path$i_child");
            $path->setPoints($points);
            $path->fill = "none";
            $nodeView->addComponent($path);

            /* Render child view */
            $childView = $this->renderNode($child, $this->childId($id, $i_child), $x + $r * 2, $offset);
            $offset += $childrenSizes[$i_child]->getHeight() + self::VPAD;
            $i_child++;
            $nodeView->addComponent($childView);

            /* Update distance from baseline */
            $h += $rh;
        } // endfor

        return $nodeView;
    }

    private function renderGroup(DOMElement $node, $id, $x, $y, $size, $childrenSizes)
    {
        $nodeView = new Group($id);

        /* Add node decoration */
        if ($node->hasAttribute("name")) {
            $label = $node->getAttribute("name");
            $type = ($node->hasAttribute("type")) ? $node->getAttribute("type") : $node->tagName;

            $text = new Text("$id:name");
            $text->setCoordinates($x + self::HPAD, $y + self::VPAD * 0.75);
            $text->addText("$label ($type)");
            $text->fontSize = self::FONT_SIZE * 0.75 . "pt";
            $nodeView->addComponent($text);
        }

        if ($node->hasAttribute("type") and $node->getAttribute("type") == Type::RULE) {
            $rect = new Rect("$id:box");
            $rect->setCoordinates($x, $y);
            $rect->setSize($size->getWidth() - 2, $size->getHeight() - 2);
            $rect->fill = "none";
            $rect->stroke = "#aaa";
            $rect->rx = $rect->ry = self::RECT_RADIX / 2;
            $nodeView->addComponent($rect);
        }

        $baseline = $size->getBaseline();
        $h = $size->getBaseline() - $childrenSizes[0]->getBaseline();

        $line = new Line("$id:bline");
        $line->setCoordinates($x, $x + self::HPAD, $y + $baseline, $y + $baseline);
        $nodeView->addComponent($line);

        /* Has only one child, ask him to render itself */
        $childObj = $this->renderNode($node->firstChild, $this->childId($id, 0),
            $x + self::HPAD, $y + $h);
        $nodeView->addComponent($childObj);

        $line = new Line("$id:eline");
        $line->setCoordinates($x + $size->getWidth(), $x + $size->getWidth() - self::HPAD, $y + $baseline, $y + $baseline);
        $nodeView->addComponent($line);

        return $nodeView;
    }

    private function renderIdentifier(DOMElement $node, $id, $x, $y, $size)
    {

        $nodeView = new Group($id);

        if ($node->hasAttribute("name")) {
            $label = $node->getAttribute("name");

            $text = new Text("$id:name");
            $text->setCoordinates($x + self::HPAD, $y + self::VPAD * 0.6);
            $text->addText("$label");
            $text->fill = "#666";
            $text->fontSize = self::FONT_SIZE * 0.75 . "pt";
            $nodeView->addComponent($text);
        }

        $label = $node->getAttribute("value");

        $baseline = $size->getBaseline();
        $margin = self::HPAD / 2;

        /* Add node decoration */
        $line = new Line("$id:bline");
        $line->setCoordinates($x, $x + $margin, $y + $baseline, $y + $baseline);
        $nodeView->addComponent($line);

        if ($this->svglinks) {
            $container = $link = new Anchor("$id:link");
            $link->href = "{$this->hreflink}#rule-$label";
            $link->objClass = "link";
        } else {
            $container = $nodeView;
        }

        $rect = new Rect("$id:box");
        $rect->setCoordinates($x + $margin, $y + $baseline - (self::BOX_VPADDING * 2 + self::FONT_SIZE) / 2);
        $rect->setSize($size->getWidth() - $margin * 2, self::BOX_VPADDING * 2 + self::FONT_SIZE);
        $rect->fill = self::IDENTIFIER_COLOR;
        //$rect->rx= $rect->ry= self::RECT_RADIX;
        $container->addComponent($rect);

        $text = new Text("$id:text");
        $text->setCoordinates($x + self::BOX_HPADDING + $margin, $y + $baseline - self::BOX_VPADDING + self::FONT_SIZE * 0.95);
        $text->addText($label);
        $container->addComponent($text);

        if ($this->svglinks) {
            $nodeView->addComponent($link);
        }

        $line = new Line("$id:eline");
        $line->setCoordinates($x + $size->getWidth(), $x + $size->getWidth() - $margin, $y + $baseline, $y + $baseline);
        $nodeView->addComponent($line);

        return $nodeView;
    }

    private function renderTokenId(DOMElement $node, $id, $x, $y, $size)
    {

        $nodeView = new Group($id);

        if ($node->hasAttribute("name")) {
            $label = $node->getAttribute("name");

            $text = new Text("$id:name");
            $text->setCoordinates($x + self::HPAD, $y + self::VPAD * 0.6);
            $text->addText("$label");
            $text->fill = "#666";
            $text->fontSize = self::FONT_SIZE * 0.75 . "pt";
            $nodeView->addComponent($text);
        }

        $label = $node->getAttribute("value");

        $baseline = $size->getBaseline();
        $margin = self::HPAD / 2;

        /* Add node decoration */
        $line = new Line("$id:bline");
        $line->setCoordinates($x, $x + $margin, $y + $baseline, $y + $baseline);
        $nodeView->addComponent($line);

        if ($this->svglinks) {
            $container = $link = new Anchor("$id:link");
            $lc_label = strtolower($label);
            $link->href = "{$this->hreflink}#tokendef-$lc_label";
            $link->objClass = "link";
        } else {
            $container = $nodeView;
        }

        $hh = self::BOX_VPADDING + self::FONT_SIZE / 2;
        $w = $size->getWidth() - $margin * 2;
        $vi = self::BOX_HPADDING / 2;
        list($x1, $y1) = array($x + $margin, $y + $baseline);
        $points = array(
            array($x1, $y1),
            array($x1 + $vi, $y1 - $hh),
            array($x1 + $w - $vi, $y1 - $hh),
            array($x1 + $w, $y1),
            array($x1 + $w - $vi, $y1 + $hh),
            array($x1 + $vi, $y1 + $hh)
        );
        $shape = new Polygon("$id:shape");
        $shape->fill = self::TOKENID_COLOR;
        $shape->setPoints($points);
        $container->addComponent($shape);

        $text = new Text("$id:text");
        $text->setCoordinates($x + self::BOX_HPADDING + $margin, $y + $baseline - self::BOX_VPADDING + self::FONT_SIZE);
        $text->addText($label);
        $container->addComponent($text);

        if ($this->svglinks) {
            $nodeView->addComponent($link);
        }

        $line = new Line("$id:eline");
        $line->setCoordinates($x + $size->getWidth(), $x + $size->getWidth() - $margin, $y + $baseline, $y + $baseline);
        $nodeView->addComponent($line);

        return $nodeView;
    }

    private function renderTerminal(DOMElement $node, $id, $x, $y, $size)
    {
        $nodeView = new Group($id);

        $label = $node->getAttribute("value");

        $baseline = $size->getBaseline();
        $margin = self::HPAD / 2;

        /* Add node decoration */
        $line = new Line("$id:bline");
        $line->setCoordinates($x, $x + $margin, $y + $baseline, $y + $baseline);
        $nodeView->addComponent($line);

        $rect = new Rect("$id:box");
        $rect->setCoordinates($x + $margin, $y);
        $rect->setSize($size->getWidth() - $margin * 2, self::BOX_VPADDING * 2 + self::FONT_SIZE);
        $rect->fill = self::TERMINAL_COLOR;
        $rect->rx = $rect->ry = self::RECT_RADIX;
        $nodeView->addComponent($rect);

        $text = new Text("$id:text");
        $text->setCoordinates($x + self::BOX_HPADDING + $margin, $y + self::BOX_VPADDING + self::FONT_SIZE * 0.9);
        $text->addText($label);
        $nodeView->addComponent($text);

        $line = new Line("$id:eline");
        $line->setCoordinates($x + $size->getWidth(), $x + $size->getWidth() - $margin, $y + $baseline, $y + $baseline);
        $nodeView->addComponent($line);

        return $nodeView;
    }

    /* getSize methods */
    private function getNodeSize(DOMElement $node, $id)
    {
        $node_method = "getSize" . ucfirst($node->tagName);

        if (!method_exists($this, $node_method)) {
            return new BBox();
        }

        if ($node->hasChildNodes()) {
            $childrenSizes = array();
            $i_child = 0;
            foreach ($node->childNodes as $child) {
                $childrenSizes[] = $this->getNodeSize($child, $this->childId($id, $i_child));
                $i_child++;
            } // endfor

            $this->childNodeSizes[$id] = $childrenSizes;

            $size = $this->$node_method($node, $id, $childrenSizes);
        } else {
            $size = $this->$node_method($node, $id, []);
        } // endif

        $this->nodeSizes[$id] = $size;

        return $size;
    }

    private function getSizeSyntax(DOMElement $node, $id, $childrenSizes)
    {
        $box = clone array_shift($childrenSizes);

        $box->addBaseline(self::VPAD * 2);

        foreach ($childrenSizes as $childBox) {
            if ($childBox->getHeight() > 0)
                $box->vJoin($childBox, self::VPAD * 2);
        }

        $box->addWidth(self::HPAD * 2);

        return $box;
    }

    private function getSizeRule(DOMElement $node, $id, $childrenSizes)
    {
        /* Has only one child */
        $box = clone $childrenSizes[0];
        $box->addWidth(16 * 2); // Arrows
        $box->addBaseline(self::VPAD);
        $box->addBottom(self::VPAD);

        return $box;
    }

    private function getSizeOption(DOMElement $node, $id, $childrenSizes)
    {
        /* Has only one child */
        $box = clone $childrenSizes[0];
        $box->addWidth(self::PATH_RADIX * 4);
        $box->addBottom(self::VPAD + self::PATH_RADIX);

        if ($node->hasAttribute("name")) {
            $box->addBaseline(self::VPAD * 1.5);
        }

        return $box;
    }

    private function getSizeRepeat(DOMElement $node, $id, $childrenSizes)
    {
        /* Has only one child */
        $box = clone $childrenSizes[0];
        $box->addBaseline(self::VPAD / 2 + self::PATH_RADIX);
        $box->addWidth(self::PATH_RADIX * 4);

        if ($node->getAttribute("min") == 0) {
            // Adds vertical space for the skip option
            $box->addBottom(self::VPAD + self::PATH_RADIX);
            $box->addWidth(self::PATH_RADIX * 2);
        }

        if ($node->hasAttribute("name")) {
            $box->addBaseline(self::VPAD);
        }

        return $box;
    }

    private function getSizeSequence(DOMElement $node, $id, $childrenSizes)
    {
        $box = new BBox();
        foreach ($childrenSizes as $childBox) {
            $box->hJoin($childBox, 0);
        }

        return $box;
    }

    private function getSizeChoice(DOMElement $node, $id, $childrenSizes)
    {
        $box = clone array_shift($childrenSizes);

        foreach ($childrenSizes as $childBox) {
            $box->vJoin($childBox, self::VPAD);
        }

        $box->addWidth(self::PATH_RADIX * 4);

        return $box;
    }

    private function getSizeGroup(DOMElement $node, $id, $childrenSizes)
    {
        /* Has only one child */
        $box = clone $childrenSizes[0];
        $box->addBaseline(self::VPAD);
        $box->addBottom(self::VPAD);
        $box->addWidth(self::HPAD * 2);

        if ($node->hasAttribute("name")) {
            $box->addBaseline(self::VPAD / 2);
        }

        return $box;
    }

    private function getSizeLeafNode(DOMElement $node, $id)
    {
        $text = $node->getAttribute("value");
        list($left, , $right,) = imagettfbbox(self::FONT_SIZE, 0, $this->font, $text);
        $textWidth = $right - $left;
        $textHeight = self::FONT_SIZE;
        $box = new BBox($textWidth + self::BOX_HPADDING * 2 + self::HPAD,
            self::BOX_VPADDING + $textHeight / 2, self::BOX_VPADDING + $textHeight / 2);

        return $box;
    }

    private function getSizeIdentifier(DOMElement $node, $id)
    {
        $box = $this->getSizeLeafNode($node, $id);

        if ($node->hasAttribute("name")) {
            $box->addBaseline(self::VPAD);
        }

        return $box;
    }

    private function getSizeTokenId(DOMElement $node, $id)
    {
        $box = $this->getSizeLeafNode($node, $id);

        if ($node->hasAttribute("name")) {
            $box->addBaseline(self::VPAD);
        }

        return $box;
    }

    private function getSizeTerminal(DOMElement $node, $id)
    {
        return $this->getSizeLeafNode($node, $id);
    }

    /* Internal methods */

    private function childId($parentId, $childIndex)
    {
        return "$parentId:$childIndex";
    }

    private function dispatchChildNodes(DOMElement $node, $parentId, $method)
    {
        $results = array();
        if ($node->hasChildNodes()) {
            $i_child = 0;
            foreach ($node->childNodes as $child) {
                $result[] = $this->dispatch($child, $this->childId($parentId, $i_child), $method);
                $i_child++;
            } // endfor
        } // endif

        return $result;
    }

    private function dispatch(DOMElement $node, $id, $method)
    {

        $node_method = $method . ucfirst($node->tagName);
        $default_method = "default" . ucfirst($method);

        if (method_exists($this, $node_method)) {
            return $this->$node_method($node, $id);
        } elseif (method_exists($this, $default_method)) {
            return $this->$default_method($node, $id);
        } // endif

        return null;
    }


} // end SVGGrammar
