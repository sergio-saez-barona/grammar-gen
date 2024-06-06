<?php

namespace ItiCps\IGrammar\Svg;

class Anchor extends BasicShape
{

    function __construct($itemId)
    {
        $this->id = $itemId;
        $this->shapeType = "a";
    }

}
