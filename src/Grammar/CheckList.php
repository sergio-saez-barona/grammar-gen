<?php


namespace IGrammar\Grammar;


use ItiCps\Support\Facades\Log;

class CheckList
{
    use NextNode;

    private $terminal = false;
    private $valid = true;

    /**
     * @return bool
     */
    public function isTerminal(): bool
    {
        return $this->terminal;
    }

    /**
     * @param bool $terminal
     * @return CheckList
     */
    public function setTerminal(bool $terminal): CheckList
    {
        $this->terminal = $terminal;
        return $this;
    }

    /**
     * @param CheckList $list
     * @return bool true indicates that the list is already terminal.
     *              No more lists are necessary to be appended.
     */
    public function appendList(CheckList $list): bool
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

    private function mergeSublists(CheckList $left, CheckList $right)
    {
        $l_node = $left->getNextNodes();

    }

    public function mergeList(CheckList $list): CheckList
    {
        $last = $this;
        $nodes = $list;
        while ($next = $nodes->getNextNodes() && !empty($next)) {
            $last = $next[0];
            if ($last->hasMultipleNodes()) {
                Log::critical("It cannot be append a list to an already merged list");
            }
        }

        return $this;
    }
}