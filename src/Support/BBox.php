<?php
/*
 * BBox.php
 *
 * Copyright 2013 Sergio Saez <ssaez@disca.upv.es>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston,
 * MA 02110-1301, USA.
 *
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
