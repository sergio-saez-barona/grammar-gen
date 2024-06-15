<?php

namespace ItiCps\IGrammar\Output\Php;

use ItiCps\Code\Core\Directory;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpMember;
use ItiCps\IGrammar\Code\Php\PhpToken;
use ItiCps\IGrammar\Code\Php\PhpTokenDefinition;
use ItiCps\IGrammar\DOM\CheckGrammar;
use ItiCps\IGrammar\Code\Php\PhpGrammar;
use ItiCps\IGrammar\Grammar\BaseGrammar;
use ItiCps\IGrammar\Model\TokenDefinition;
use ItiCps\Support\Facades\Log;

/**
 * It generates the lexer files
 */
class PhpTokenCode extends PhpBaseClass
{
    private array $tokens = [];

    public function __construct(BaseGrammar $grammar)
    {
        parent::__construct($grammar, "Token");
    }

    public function generate(Directory $directory, string $namespace): void
    {
        parent::init($directory, $namespace, true);
        $this->addTokens();
    }

    public function addTokens(): void
    {
        $tokens_l = array_keys($this->grammar->getTokenDefinitions());
        sort($tokens_l);

        $i_token = 0;
        $text = $this->body->at("constants");

        /** @var PhpTokenDefinition $tokenDef */
        foreach ($tokens_l as $key) {
            $tokenDef = $this->grammar->findInTokenDefinitions($key);
            if (!CheckGrammar::checkPredefinedToken($tokenDef->getName())) {
                $tokenDef->addConstant($text, $i_token);
                $i_token++;
            }
        }
    }

}
