<?php


namespace IGrammar\Grammar;


use ItiCps\Support\Facades\Log;

class CheckTree
{
    private $terminal = false;
    private $optional = false;
    private $valid = true;

    private $children = [];

    public function mergeNode(CheckNode $node)
    {
        if (!empty($this->children)) {
            /** @var CheckNode $child */
            foreach ($this->children as &$child) {
                $index = $child->mergeToken($node, $token, $value);
                if ($index !== false) {
                    return $child;
                }
            }
        }

        $child = new CheckNode($node, $token, $value);
        $this->children[] = $child;

        return $child;

    }

    public function mergeTree(CheckTree $tree): CheckTree
    {
        $last = $this;

        $nodes = $list;
        while ($nodes = $nodes->getNextNodes() && !empty($next)) {
            $last = $next[0];
            if ($last->hasMultipleNodes()) {
                Log::critical("It cannot be append a list to an already merged list");
            }
        }

        return $this;
    }

    private function mergeSublists(NextNode $left, NextNode $right)
    {
        /** @var CheckNode[] $r_list */
        $r_list = $right->getNextNodes();

        if (count($r_list) == 1) {
            // There is only one node as a root in the right list
            $r_item = $r_list[0];
            $r_token = $r_item->getToken();
            $r_values = $r_item->getValues();
            $r_nodes = $r_item->getNodes();
            $r_children = $r_item->getNextNodes();

            if (count($r_values) == 0) {
                // The right item has no values
                $left = $left->mergeNextNode($r_nodes[0], $r_token, null);

                // If there are multiple children after the first node them to
                if (count($r_children) > 0) {
                    foreach ($r_children as $r_child) {
                        $this->mergeSublists($left, $r_child);
                    }
                }
            } else {
                foreach () {

                }
            }
        } else {
            // There are multiple nodes as a root on the right list
            Log::critical("NOT SUPPORTED YET. It cannot be merged a list with multiple tokens");
        }
    }

    /**
     * @return bool
     */
    public function isTerminal(): bool
    {
        return $this->terminal;
    }

    /**
     * @param bool $terminal
     * @return CheckTree
     */
    public function setTerminal(bool $terminal): CheckTree
    {
        $this->terminal = $terminal;
        return $this;
    }

    /**
     * @return bool
     */
    public function isOptional(): bool
    {
        return $this->optional;
    }

    /**
     * @param bool $optional
     * @return CheckTree
     */
    public function setOptional(bool $optional): CheckTree
    {
        $this->optional = $optional;
        return $this;
    }

    /**
     * @return array
     */
    public function getChildren(): array
    {
        return $this->children;
    }

    public function hasMultipleChildren(): bool
    {
        return count($this->children) > 1;
    }

    // TODO

    /**
     * @param CheckTree $list
     * @return bool true indicates that the list is already terminal.
     *              No more lists are necessary to be appended.
     */
    public function appendTree(CheckTree $list): bool
    {
        if ($this->isTerminal()) {
            // If the list is already terminal you do not need to append more nodes
            return true;
        }

        if ($this->hasMultipleNodes() or $list->hasMultipleNodes()) {
            Log::critical("It cannot be append already merged lists");
        }

        $last = $this;
        while ($next = $last->getNextNodes() && !empty($next)) {
            $last = $next[0];
            if ($last->hasMultipleNodes()) {
                Log::critical("It cannot be append a list to an already merged list");
            }
        }

        $last->setNextNodes($list->getNextNodes());

        if ($list->isTerminal()) {
            $this->isTerminal();
        }

        return $this->isTerminal();
    }
    
}