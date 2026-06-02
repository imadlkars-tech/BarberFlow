<?php

namespace App\Events;

class AiInteractionLogged
{
    public function __construct(
        public readonly int $interactionId,
    ) {}
}
