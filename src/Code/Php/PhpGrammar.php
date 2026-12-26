<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Code\Php;

use Ssaezba\PhpFastCode\Core\TextBlock;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\GrammarGen\Grammar\BaseGrammar;
use Ssaezba\AppSupport\Support\Facades\Config;
use Ssaezba\AppSupport\Utilities\Str;

class PhpGrammar extends BaseGrammar
{
    function __construct()
    {
        parent::__construct();

        app()->instance("grammar", $this);
    }

    public function addMainRule(TextBlock $code): void
    {
        $firstRule = $this->getFirstRule();

        $code->addCommentLineSep("MAIN RULE", 40);
        $method = $code->addMethod("parseMainRule");
        $method->setVisibility("public");

        $method->addText("\$stream = \$this->getStream();");
        $method->addEmptyLine();

        $prefix = ($firstRule->getVarname()) ? "\$this->{$firstRule->getVarname()} = " : "";

        $method->addText("{$prefix}\$this->parse{$firstRule->getName()}();");
        $method->addEmptyLine();

        $method->addText("\$stream->expect(Token::EOF);");
    }

    public function addImports(TextBlock $code, string $modelNS): void
    {
        $types = [];
        foreach ($this->getRules() as $rule) {
            $rule->addImport($types, $modelNS);

        }

        asort($types);

        foreach ($types as $use) {
            $code->addSentence($use);
        }

        $code->addNewLine();
    }

    public function addMembers(TextBlock $code): void
    {
        $code->addCommentLineSep("PARSER MEMBERS", 40);

        foreach ($this->getRules() as $rule) {
            $rule->addMember($code);
        }

        if (Config::get("code.options.model-factory")) {
            $code->addText("private ?ModelFactory \$factory =  null;");
        }
    }

    public function addMethods(TextBlock $code): void
    {
        $code->addCommentLineSep("ACCESS METHODS", 40);

        /** @var PhpRule $rule */
        foreach ($this->getRules() as $rule) {
            $this->currentRule = $rule;
            $rule->addAccessMethod($code);
        }

        if (Config::get("code.options.model-factory")) {
            $this->addFactoryMethods($code);
        }

        $code->addCommentLineSep("PARSER RULES", 40);

        foreach ($this->getRules() as $rule) {
            $this->currentRule = $rule;
            $rule->addParseMethod($code);
        }

        // Just in case
        $this->currentRule = null;
    }

    private function addFactoryMethods(TextBlock $code): void
    {
        /** @var PhpMethod $method */
        $method = $code->addMethod("getModelFactory");
        $method->setVisibility("public");
        $method->setReturn("ModelFactory");

        $ifCode = $method->addIf("is_null(\$this->factory)");
        $ifCode->addSentence("\$this->factory = new ModelFactory()");

        $method->addSentence("return \$this->factory");

        /** @var PhpMethod $method */
        $method = $code->addMethod("createObject");
        $method->setVisibility("private");
        $method->setReturn("object");
        $method->addParameter("key", "string");

        $method->addSentence("return \$this->getModelFactory()->createObject(\$key)");

    }
}
