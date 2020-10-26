<?php

namespace IGrammar\Lang;

abstract class CodeBuilder
{
    abstract function run (\DOMDocument $dom);
}