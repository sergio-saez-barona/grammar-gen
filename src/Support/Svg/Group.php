<?php

namespace ItiCps\IGrammar\Support\Svg;

class Group extends BasicShape
{

    function __construct($itemId = "scene")
    {
        $this->id = $itemId;
        $this->shapeType = "g";
    }

}
