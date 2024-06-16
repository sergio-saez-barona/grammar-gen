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
class PhpTokenCode extends PhpClassCode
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
        $tokens = $this->grammar->getTokenDefinitions();
        asort($tokens);

        $i_token = 0;
        $code = $this->body->at("constants");

        /** @var PhpTokenDefinition $tokenDef */
        foreach ($tokens as $tokenDef) {
            if (!CheckGrammar::checkPredefinedToken($tokenDef->getName())) {
                $tokenDef->addConstant($code, $i_token);
                $i_token++;
            }
        }

        if ($i_token == 0) {
            $code->addCommentLine("No external tokens defined");
        }
    }

}
