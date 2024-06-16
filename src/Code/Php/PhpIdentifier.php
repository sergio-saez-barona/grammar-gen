<?php

namespace ItiCps\IGrammar\Code\Php;

use ItiCps\Code\Core\TextBlock;
use ItiCps\IGrammar\Contracts\PhpCodeInterface;
use ItiCps\IGrammar\Grammar\BaseIdentifier;

class PhpIdentifier extends BaseIdentifier implements PhpCodeInterface
{
    use PhpElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    public function getValue(): string
    {
        return $this->identToType(parent::getValue());
    }

    public function addElementCode(TextBlock $code, string $nodeVar): void
    {
        /** @var PhpRule $rule */
        $rule = $this->getGrammar()->findInRules($this->getValue());

        $code->addCommentLine("*** IDENTIFIER {$this->getNodeId()} ***");
        if ($rule->isReference()) {
            $code->addSentence("\$this->parse{$this->getValue()}(\${$nodeVar})");
        } elseif ($this->getName()) {
            $code->addSentence("\$_". parent::getName() ." = \$this->parse{$this->getValue()}()");
        } else {
            $code->addSentence("\$this->parse{$this->getValue()}()");
        }
    }
}
