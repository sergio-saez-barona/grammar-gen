<?php

namespace ItiCps\IGrammar\Svg;

class Group extends BasicShape
{

    function __construct($itemId = "scene")
    {
        $this->id = $itemId;
        $this->shapeType = "g";
    }

}
