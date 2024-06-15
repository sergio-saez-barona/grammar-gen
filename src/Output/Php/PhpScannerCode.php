<?php

namespace ItiCps\IGrammar\Output\Php;

use ItiCps\Code\Core\Directory;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpMember;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\IGrammar\Code\Php\PhpTokenDefinition;
use ItiCps\IGrammar\DOM\CheckGrammar;
use ItiCps\IGrammar\Code\Php\PhpGrammar;
use ItiCps\IGrammar\Grammar\BaseGrammar;
use ItiCps\IGrammar\Model\TokenDefinition;
use ItiCps\Support\Facades\Log;

/**
 * It generates the lexer files
 */
class PhpScannerCode extends PhpBaseClass
{
    private array $symbols = [];
    private array $tokens = [];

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

    private function process(): void
    {
        $this->symbols = array_keys($this->grammar->getSymbols());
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
    }

    private function addSymbols(): void
    {
        $symbols_l = array_keys($this->grammar->getSymbols());

        /** @var PhpMember $symbolMember */
        $symbolMember = $this->body->at("members")->addMember("symbols");

        $symbols = array_map(PhpScannerCode::class . "::escape", $symbols_l);
        $symbolMember->setVisibility("protected")
            ->setValue("['" . implode("', '", $symbols) . "']");

    }

}
