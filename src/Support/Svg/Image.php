<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Support\Svg;

class Image extends BasicShape
{

    function __construct($itemId)
    {
        $this->id = $itemId;
        $this->shapeType = "image";
    }

    public function setCoordinates($x, $y)
    {
        $this->x = $x;
        $this->y = $y;
    }

    public function setSize($width, $height)
    {
        $this->width = $width;
        $this->height = $height;
    }

}
