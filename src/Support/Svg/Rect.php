<?php

namespace Ssaezba\GrammarGen\Support\Svg;

class Rect extends BasicShape
{

    function __construct($itemId)
    {
        $this->id = $itemId;
        $this->shapeType = "rect";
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
