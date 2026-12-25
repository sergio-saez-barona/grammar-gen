<?php

namespace Ssaezba\GrammarGen\Output\Php;

use Ssaezba\PhpFastCode\Core\Directory;
use Ssaezba\GrammarGen\Code\Php\PhpRule;
use Ssaezba\GrammarGen\Grammar\BaseGrammar;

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
        // Sorted by location (asort compared the objects; ECore objects start with a random eId)
        self::sortByLocation($rules_l);

        $code = $this->body->at("constants");

        /** @var PhpRule $rule */
        foreach ($rules_l as $rule) {
            $rule->addConstant($code);
        }
    }

}