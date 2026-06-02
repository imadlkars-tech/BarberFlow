<?php

namespace App\Events;

class RecommendationsGenerated
{
    public function __construct(
        public readonly int $userId,
        public readonly int $count,
    ) {}
}
