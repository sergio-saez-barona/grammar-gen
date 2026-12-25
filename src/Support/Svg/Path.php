<?php

namespace Ssaezba\GrammarGen\Support\Svg;

class Path extends BasicShape
{

    function __construct($itemId)
    {
        $this->id = $itemId;
        $this->shapeType = "path";
    }

    public function setPoints($points)
    {

        $pointsString = "";

        if (sizeof($points)) {
            foreach ($points as $point) {
                if (is_array($point))
                    $pointsString .= implode(" ", $point) . " ";
                else
                    $pointsString .= $point . " ";
            }
        }

        $this->path = $pointsString;

    }

}
