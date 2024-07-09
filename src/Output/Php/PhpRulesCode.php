<?php

namespace ItiCps\IGrammar\Output\Php;

use ItiCps\Code\Core\Directory;
use ItiCps\IGrammar\Code\Php\PhpRule;
use ItiCps\IGrammar\Grammar\BaseGrammar;

class PhpRulesCode extends PhpClassCode
{
    public function __construct(BaseGrammar $grammar)
    {
        parent::__construct($grammar, "Rules");
    }

    public function generate(Directory $directory, string $namespace): void
    {
        parent::init($directory, $namespace, false);

        $this->addRules();
    }

    public function addRules(): void
    {
        $rules_l = $this->grammar->getRules();
        asort($rules_l);

        $code = $this->body->at("constants");

        /** @var PhpRule $rule */
        foreach ($rules_l as $rule) {
            $rule->addConstant($code);
        }
    }

}