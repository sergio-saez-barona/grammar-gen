<?php

namespace ItiCps\IGrammar\Output\php;

// require_once "code-helpers.php";

use ItiCps\Code\Core\Directory;
use ItiCps\IGrammar\Grammar\BaseGrammar;
use ItiCps\IGrammar\DOM\EBNFGrammar;
use ItiCps\Support\Facades\Config;

/**
 * Converts a DOM EBNF grammar back to ebnf format.
 */
class PhpParserCode extends PhpClassCode
{

    public function __construct(BaseGrammar $grammar, EBNFGrammar $parserGrammar)
    {
        parent::__construct($grammar, "Parser");

        $grammar->setTextGrammar($parserGrammar);
    }

    public function generate(Directory $directory, string $namespace, string $modelNs): void
    {
        parent::init($directory, $namespace, true);
        $this->body->setAbstract(true);

        // If we are going to use an external factory for the model objects,
        //  we need to import the base classes anyway.
        $this->grammar->addImports($this->file->at("imports"), $modelNs);

        $this->addParserPrologCode();

        $this->grammar->addMembers($this->body->at("members"));

        $methods = $this->body->at("methods");
        $this->grammar->addMainRule($methods);
        $this->grammar->addMethods($methods);
    }

    private function addParserPrologCode(): void
    {
        // Methods to be implemented
        $prolog = $this->body->at("prolog");
        if (Config::get("code.options.parser-code")) {
            $prolog->addText("abstract protected function beginRule(string \$rule, ?object \$object, string \$typeName, bool \$isNew);");
            $prolog->addText("abstract protected function endRule(string \$rule, ?object \$object, string \$typeName, bool \$isNew);");
        }

        if (Config::get("code.options.model-factory")) {
            $prolog->addText("abstract protected function createObject(string \$classname) : object;");
        }
    }

}
