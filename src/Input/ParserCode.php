<?php
/**
 * This file is part of ssaezba/grammar-gen.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\GrammarGen\Input;


use Ssaezba\AppSupport\Support\Facades\Log;

trait ParserCode
{
    protected static string $DEFAULT_META = "xis/ebnf v2.0 http://wiki.karmin.ch/ebnf/ gpl3";

    protected $counters = [];
    protected $catalog = [];

    protected function init()
    {
        $this->dom = new \DOMDocument();
    }

    protected function getNodeId(string $type): string
    {
        if (!isset($this->counters[$type])) {
            $this->counters[$type] = 0;
        }

        $this->counters[$type]++;

        $nodeId = sprintf("%s-%03d", $type, $this->counters[$type]);

        return $nodeId;
    }

    protected function createNode(string $type): \DOMElement
    {
        /** @var \DOMElement $node */
        $node = $this->dom->createElement($type);

        $nodeId = $this->getNodeId($type);
        $node->setAttribute('nodeId', $nodeId);
        $node->setIdAttribute("nodeId", true);

        $this->catalog[$nodeId] = $node;

        return $node;
    }

    /**
     * @return \DOMElement[]
     */
    public function getCatalog(): array
    {
        return $this->catalog;
    }

}