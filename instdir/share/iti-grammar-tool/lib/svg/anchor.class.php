<?php

	require_once("basicshapeabstract.class.php");

	class Anchor extends BasicShapeAbstract{

		function __construct($itemId){
			$this->id = $itemId;
			$this->shapeType = "a";
		}

	}

?>
