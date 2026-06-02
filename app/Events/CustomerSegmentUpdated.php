<?php

namespace App\Events;

class CustomerSegmentUpdated
{
    public function __construct(
        public readonly int    $userId,
        public readonly string $oldSegment,
        public readonly string $newSegment,
    ) {}
}
