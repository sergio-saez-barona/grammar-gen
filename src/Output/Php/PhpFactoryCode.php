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
use Ssaezba\PhpFastCode\Php\PhpEnum;
use Ssaezba\PhpFastCode\Php\PhpMethod;
use Ssaezba\GrammarGen\Code\Php\PhpRule;
use Ssaezba\GrammarGen\Grammar\BaseGrammar;

class PhpFactoryCode extends PhpClassCode
{
    private array $types_l = [];

    public function __construct(BaseGrammar $grammar)
    {
        parent::__construct($grammar, "ModelFactory");

        $this->extractTypes();
    }

    public function generate(Directory $directory, string $namespace, string $modelNs): void
    {
        parent::init($directory, $namespace, true);

        // Model factory
        $this->addClasses($modelNs);
        $this->addFactoryMainCode();

        // Objects file
        $objectsFile = $directory->addFile("ModelObject", $namespace);

        /** @var PhpEnum $objectsText */
        $objectsText = $objectsFile->addClass("ModelObject");

        $this->addObjects($objectsText);
    }

    private function extractTypes(): void
    {
        /** @var PhpRule $rule */
        foreach ($this->grammar->getRules() as $rule) {
            if ($rule->isImplicit() || $rule->hasBuiltInType())
                continue;

            $this->types_l[$rule->getType()] = $rule->getType();
        }
    }

    private function addObjects(TextBlock $code): void
    {
        /** @var PhpRule $rule */
        foreach ($this->types_l as $type) {
            $code->addConst($type, $type, false, true);
        }
    }

    private function addClasses(string $modelNs): void
    {
        $this->body->addText("private array \$classes = [");
        /** @var PhpRule $rule */
        foreach ($this->types_l as $type) {
            $this->body->addText("    ModelObject::{$type} => \\{$modelNs}\\{$type}::class,");
        }
        $this->body->addText("];");
        $this->body->addNewLine();
    }

    private function addFactoryMainCode(): void
    {
        /** @var PhpMethod $method */
        $method = $this->body->addMethod("__construct");
        $method->setVisibility("public");
        $method->addText('parent::__construct($this->classes);');
    }

}