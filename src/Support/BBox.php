<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

/*
 * BBox.php
 *
 * Copyright 2013 Sergio Sáez <ssaezba@upv.edu.es>
 *
 * Licensed under the MIT License. See the LICENSE file of this package.
 *
 */


namespace Ssaezba\GrammarGen\Support;

class BBox {
   public $width;
   public $baseline;
   public $bottom;

   public function __construct($width= 0, $baseline= 0, $bottom= 0) {
      $this->width= $width;
      $this->bottom= $baseline;
      $this->baseline= $bottom;
   }

   public function getHeight() {
      return $this->baseline + $this->bottom;
   }

   public function getWidth() {
      return $this->width;
   }

   public function getBaseline() {
      return $this->baseline;
   }

   public function getBottom() {
      return $this->bottom;
   }

   public function setWidth($width) {
      return $this->width= $width;
   }

   public function setBaseline($baseline) {
      return $this->baseline= $baseline;
   }

   public function setBottom($bottom) {
      return $this->bottom= $bottom;
   }

   public function addWidth($dist) {
      return $this->width += $dist;
   }

   public function addBaseline($dist) {
      return $this->baseline += $dist;
   }

   public function addBottom($dist) {
      return $this->bottom += $dist;
   }

   public function hJoin(BBox $b2, $sep=0) {
      $this->addWidth($sep + $b2->width);
      $this->setBaseline(max($this->baseline, $b2->getBaseline()));
      $this->setBottom(max($this->bottom, $b2->getBottom()));
   }

   public function vJoin(BBox $b2, $sep=0) {
      $this->setWidth(max($this->width, $b2->getWidth()));
      $this->addBottom($sep + $b2->getHeight());
   }
}

?>
