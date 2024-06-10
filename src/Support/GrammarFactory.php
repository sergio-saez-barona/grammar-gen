<?php

namespace ItiCps\IGrammar\Support;

use ItiCps\IGrammar\Contracts\GrammarInterface;
use ItiCps\IGrammar\Model\SyntaxNode;
use ItiCps\Support\Facades\Config;
use ItiCps\Support\Facades\Log;

class GrammarFactory implements GrammarInterface
{
    private string $model;
    private array $factories;
    private array $classes = [];

    public function __construct()
    {
        $this->factories = Config::load("grammar");
    }

    public function loadModel(string $model)
    {
        if (!isset($this->factories[$model])) {
            Log::critical("Grammar model '$model' not supported!");
        }

        $this->model = $model;
        $this->classes = $this->factories[$model];
    }

    public function create(string $element): object
    {
        if (!isset($this->classes[$element])) {
            Log::critical("Element '$element' not found in model '{$this->model}'!");
        }

        if (method_exists($this->classes[$element], "create")) {
            return $this->classes[$element]::create();
        } else {
            return new $this->classes[$element]();
        }
    }
}