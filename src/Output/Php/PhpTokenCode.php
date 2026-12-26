<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Output\Php;

use Ssaezba\PhpFastCode\Core\Directory;
use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\PhpFastCode\Php\PhpClass;
use Ssaezba\PhpFastCode\Php\PhpMember;
use Ssaezba\GrammarGen\Code\Php\PhpToken;
use Ssaezba\GrammarGen\Code\Php\PhpTokenDefinition;
use Ssaezba\GrammarGen\DOM\CheckGrammar;
use Ssaezba\GrammarGen\Code\Php\PhpGrammar;
use Ssaezba\GrammarGen\Grammar\BaseGrammar;
use Ssaezba\GrammarGen\Model\TokenDefinition;
use Ssaezba\AppSupport\Support\Facades\Log;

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
        // Sorted by location (asort compared the objects; ECore objects start with a random eId)
        self::sortByLocation($tokens);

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
