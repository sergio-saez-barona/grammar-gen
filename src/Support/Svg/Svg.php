<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Support\Svg;

class Svg
{
    protected $output;
    public $version = "1.1";
    public $namespace = "http://www.w3.org/2000/svg";
    public $xlink = "http://www.w3.org/1999/xlink";
    public $header = '<?xml version="1.0" standalone="no"?><!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">';
    public $fileName;

    // id of the SVG file:
    public $id;

    // viewBox coordinates:
    public $vbX1 = 0, $vbY1 = 0, $vbX2, $vbY2;

    // components of the SVG file, eg: basic shapes.
    public $components;

    // width and height of the SVG file:
    public $width, $height;

    function __construct()
    {

    }

    /**
     * @return mixed
     */
    public function getId()
    {
        return $this->id;
    }

    /**
     * @param mixed $id
     */
    public function setId($id): void
    {
        $this->id = $id;
    }

    private function getComponents()
    {
        $componentsRaw = '';

        if (sizeof($this->components)) {
            foreach ($this->components as $key => $component) {
                $componentsRaw .= str_replace("\n", "\n   ", $component);
            }
        }

        return $componentsRaw;
    }

    public function addComponent($componentObj)
    {
        $this->components[] = $componentObj->render();
    }

    public function render($inline = true)
    {

        // if no id was set, give a md5 id
        if (!isset($this->id)) {
            $this->id = md5(microtime());
        }

        // initialize viewBox:
        if ($this->vbX2 == 0) {
            $this->vbX2 = $this->width;
        }
        if ($this->vbY2 == 0) {
            $this->vbY2 = $this->height;
        }

        $publish = (!$inline) ? $this->header : "";

        $publish .= "\n" . '<svg id="' . $this->id . '" viewBox="' . $this->vbX1 . ' ' . $this->vbY1 . ' ' .
            $this->vbX2 . ' ' . $this->vbY2 . '" width="' . $this->width . '" height="' . $this->height .
            '" version="' . $this->version . '" xmlns="' . $this->namespace . '" xmlns:xlink="' .
            $this->xlink . '">';
        $publish .= "\n   " . $this->getComponents();
        $publish .= "\n</svg>";

        return $publish;
    }

    public function saveFile(string $fileNameWoExt)
    {
        $this->fileName = $fileNameWoExt . ".svg";
        $svgContent = $this->render(false);
        file_put_contents( $this->fileName, $svgContent);
    }

    /**
     * @return mixed
     */
    public function getFileName()
    {
        return $this->fileName;
    }

}
