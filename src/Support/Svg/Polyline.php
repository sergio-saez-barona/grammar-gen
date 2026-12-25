<?php

namespace Ssaezba\GrammarGen\Support\Svg;

class Polyline extends BasicShape
{

    function __construct($itemId)
    {
        $this->id = $itemId;
        $this->shapeType = "polyline";
    }

    public function setPoints($points)
    {

        $pointsString = "";

        if (sizeof($points)) {

            foreach ($points as $key => $point) {
                $pointsString .= $point[0] . "," . $point[1] . " ";
            }

        }

        $this->points = $pointsString;

    }

}
