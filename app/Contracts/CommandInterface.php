<?php

namespace App\Contracts;

interface CommandInterface
{
    public function execute(): mixed;    

    public function undo(): void;

    public function histroyPayload(): array;
}
