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

    public function appendList(CheckList $list): CheckList
    {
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

        return $this;
    }

    public function mergeList(CheckList $list): CheckList
    {
        // TODO: Esto está por hacer
        $items = $list->getNextNodes();

        $count = min(count($this->items), count($items));

        for ($i = 0; $i < $count; $i++) {
            $this->items[$i]->addItem($items[$i]);
        }

        return $this;
    }
}