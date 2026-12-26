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
use Ssaezba\PhpFastCode\Php\PhpMember;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\GrammarGen\Code\Php\PhpTokenDefinition;
use Ssaezba\GrammarGen\Grammar\BaseGrammar;

/**
 * It generates the lexer files
 */
class PhpScannerCode extends PhpClassCode
{
    public function __construct(BaseGrammar $grammar)
    {
        parent::__construct($grammar, "Scanner");
    }

    public function generate(Directory $directory, string $namespace): void
    {
        parent::init($directory, $namespace, true);
        $this->body->setAbstract(true);

        $this->addScannerMainCode();
        $this->addSymbols();
        $this->addExternalTokens();
    }

    private function addScannerMainCode(): void
    {
        /** @var PhpMethod $method */
        $method = $this->body->addMethod("__construct");
        $method->setVisibility("public");
        $method->addText('parent::__construct($this->symbols);');
    }

    private static function escape($str): string
    {
        return addcslashes($str, "'\\");
    }

    private function addExternalTokens(): void
    {
        $code = $this->body->addMethod("addExternalTokens");
        $code->setVisibility("protected");

        /** @var PhpTokenDefinition $tokenDef */
        foreach ($this->grammar->getTokenDefinitions() as $tokenDef) {
            $tokenDef->addDefinition($code);
        }

        if (count($this->grammar->getTokenDefinitions()) == 0) {
            $code->addCommentLine("No external tokens defined");
        }

    }

    private function addSymbols(): void
    {
        $symbols_l = array_keys($this->grammar->getSymbols());

        /** @var PhpMember $symbolMember */
        $symbolMember = $this->body->at("members")->addMember("symbols", "array");
        $symbolMember->setVisibility("protected");

        $symbols = array_map(PhpScannerCode::class . "::escape", $symbols_l);
        $symbolMember->setValue("['" . implode("', '", $symbols) . "']");

    }

}
