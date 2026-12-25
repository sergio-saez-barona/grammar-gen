<?php

namespace Ssaezba\GrammarGen\Support\Svg;

class Circle extends BasicShape
{

    function __construct($itemId)
    {
        $this->id = $itemId;
        $this->shapeType = "circle";
    }

    public function setCoordinates($cx, $cy)
    {
        $this->centerX = $cx;
        $this->centerY = $cy;
    }

    public function setRadius($radius)
    {
        $this->radius = $radius;
    }

}
