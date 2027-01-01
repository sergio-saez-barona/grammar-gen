<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Support\Svg;

class Text extends BasicShape
{

    function __construct($itemId)
    {
        $this->id = $itemId;
        $this->shapeType = "text";
        $this->stroke = "none";
    }

    public function addText($text)
    {
        $this->components[] = htmlentities($text);
    }

    public function setCoordinates($x, $y)
    {
        $this->x = $x;
        $this->y = $y;
    }

    public function setTextFont($fontSize, $textLength, $textAnchor = "middle")
    {
        $this->fontSize = $fontSize;
        $this->textLength = $textLength;
    }

    public function setRotation($rotationAngles)
    {

        $rotation = "";

        if (sizeof($rotationAngles)) {
            foreach ($rotationAngles as $key => $value) {
                $rotation .= $value . ", ";
            }
        }

        $this->rotate = $rotation;

    }

}
