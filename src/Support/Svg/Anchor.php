<?php

namespace Ssaezba\Grammar\Support\Svg;

class Anchor extends BasicShape
{

    function __construct($itemId)
    {
        $this->id = $itemId;
        $this->shapeType = "a";
    }

}
