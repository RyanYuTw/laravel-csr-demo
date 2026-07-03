<?php

namespace App\Services\Ai;

interface AiClientInterface
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     */
    public function chat(array $messages): string;
}
