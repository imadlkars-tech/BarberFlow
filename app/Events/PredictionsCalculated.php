<?php

namespace App\Events;

class PredictionsCalculated
{
    public function __construct(
        public readonly array $snapshotTypes,
    ) {}
}
