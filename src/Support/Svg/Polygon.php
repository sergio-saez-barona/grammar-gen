<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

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
