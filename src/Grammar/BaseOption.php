<?php

namespace ItiCps\IGrammar\Grammar;

use ItiCps\IGrammar\Grammar\SyntaxTree\NextItem;
use ItiCps\IGrammar\Grammar\SyntaxTree\SyntaxItem;
use ItiCps\IGrammar\Model\Option;
use ItiCps\IGrammar\Contracts\GrammarElementInterface;
use ItiCps\Support\Facades\Log;

class BaseOption extends Option implements GrammarElementInterface
{
    use BaseElementTrait;

    function __construct()
    {
        parent::__construct();
    }

    public function computeSyntaxItem(): SyntaxItem
    {
        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $childSyntax = $child->computeSyntaxItem();
        if ($childSyntax->hasEmpty()) {
            Log::critical("Node inside an option cannot be empty (optionId '{$this->getNodeId()}')");
        }
        $syntaxItem = SyntaxItem::create();
        $syntaxItem->mergeSyntaxItem($childSyntax);
        $syntaxItem->setEmpty(true);

        $this->addNode($syntaxItem);

        return $syntaxItem;
    }

    public function computeNextItem(NextItem $selfItem): void
    {
        $this->getGrammar()->getSyntax()->addToNextItems($selfItem);

        /** @var GrammarElementInterface $child */
        $child = $this->getChild();
        $this->createChildNextItem($child, $selfItem);
    }

}
