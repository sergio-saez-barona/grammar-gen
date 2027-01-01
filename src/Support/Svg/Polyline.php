<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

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
