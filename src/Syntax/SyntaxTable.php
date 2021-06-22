<?php


namespace IGrammar\Syntax;


class SyntaxTable
{
    private $rules = [];

    public function findRuleSyntax(string $name)
    {
        return $this->rules[$name] ?? null;
    }

    /**
     * @return array
     */
    public function getRules(): array
    {
        return $this->rules;
    }

}