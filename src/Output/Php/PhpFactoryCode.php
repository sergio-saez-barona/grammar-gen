<?php

namespace ItiCps\IGrammar\Output\Php;

use ItiCps\Code\Core\Directory;
use ItiCps\Code\Core\TextBlock;
use ItiCps\Code\Php\PhpClass;
use ItiCps\Code\Php\PhpEnum;
use ItiCps\Code\Php\PhpMethod;
use ItiCps\IGrammar\Code\Php\PhpRule;
use ItiCps\IGrammar\Grammar\BaseGrammar;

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
        $objectsText = $objectsFile->addEnum("ModelObject");
        $objectsText->setScalarType(PhpEnum::String);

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
            $code->addCase($type, $type);
        }
    }

    private function addClasses(string $modelNs): void
    {
        $this->body->addText("private array \$classes = [");
        /** @var PhpRule $rule */
        foreach ($this->types_l as $type) {
            $this->body->addText("    ModelObject::{$type} => {$modelNs}\\{$type}::class,");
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