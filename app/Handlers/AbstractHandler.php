<?php

namespace App\Handlers;

abstract class AbstractHandler
{
    protected ?AbstractHandler $next = null;

    public function setNext(AbstractHandler $handler): AbstractHandler 
    {
        $this->next = $handler;

        return $handler;
    }

    public function handle(array $context): void
    {
        $this->validate($context);

        if ($this->next !== null) 
        {
            $this->next->handle($context);
        }
    }

    abstract protected function validate(array $context): void;
}