<?php
namespace Demo;

use Demo\Model\Entry;
use Demo\Parser\Parser;
use Ssaezba\ParserSupport\ModelCheckTrait;
use Ssaezba\ParserSupport\ScannerBase;

class ConfigParser extends Parser
{
    // beginRule()/endRule() call the optional beginRule<Rule>(), endRule<Rule>() and check<Type>() methods
    use ModelCheckTrait;

    protected function init(): void
    {
        $this->initRuleStack();
    }

    protected function getScanner(): ScannerBase
    {
        if (is_null($this->scanner)) {
            $this->setScanner(new ConfigScanner());
        }
        return $this->scanner;
    }

    // Semantic check called at the end of every rule that creates an Entry
    protected function checkEntry(Entry $entry): void
    {
        if ($entry->isRequired() && $entry->getValue() === "") {
            $entry->semanticError("Required entry '{$entry->getKey()}' cannot be empty");
        }
    }
}

