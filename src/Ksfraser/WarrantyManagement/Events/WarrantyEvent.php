<?php

namespace Ksfraser\WarrantyManagement\Events;

use Psr\EventDispatcher\StoppableEventInterface;

class WarrantyEvent implements StoppableEventInterface
{
    private string $name;
    private $data;
    private bool $propagationStopped = false;

    public function __construct(string $name, $data = null)
    {
        $this->name = $name;
        $this->data = $data;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getData()
    {
        return $this->data;
    }

    public function isPropagationStopped(): bool
    {
        return $this->propagationStopped;
    }

    public function stopPropagation(): void
    {
        $this->propagationStopped = true;
    }
}