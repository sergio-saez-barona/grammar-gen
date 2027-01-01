<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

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
