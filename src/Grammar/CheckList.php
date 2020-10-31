<?php


namespace IGrammar\Grammar;


use ItiCps\Support\Facades\Log;

class CheckList
{
    /** @var CheckItem[] $items */
    private $items = [];
    private $terminal = false;
    private $valid = true;

    /**
     * CheckList constructor.
     */
    public function __construct(CheckItem $item = null)
    {
        if (!is_null($item)) {
            $this->addItem($item);
        }
    }


    public function addItem(CheckItem $item)
    {
        $this->items[] = $item;
        if ($item->isTerminal()) {
            $this->terminal = true;
        }
        if (!$item->isValid()) {
            $this->valid = false;
        }
    }

    /**
     * @return CheckItem[]
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /**
     * @return bool
     */
    public function isTerminal(): bool
    {
        return $this->terminal;
    }

    /**
     * @return bool
     */
    public function isValid(): bool
    {
        return $this->valid;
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
        foreach ($list->getItems() as $item) {
            $this->addItem($item);
        }

        return $this;
    }

    public function mergeList(CheckList $list): CheckList
    {
        $items = $list->getItems();

        $count = min(count($this->items), count($items));

        for ($i = 0; $i < $count; $i++) {
            $this->items[$i]->addItem($items[$i]);
        }

        return $this;
    }
}