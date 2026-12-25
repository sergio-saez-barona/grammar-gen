<?php

namespace Ssaezba\GrammarGen\Support\Svg;

class Polygon extends BasicShape
{

    function __construct($itemId)
    {
        $this->id = $itemId;
        $this->shapeType = "polygon";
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
