<?php

namespace App\Service;

final readonly class StoredFile
{
    public function __construct(
        public string $filename,
        public string $sha256,
        public int $size,
    ) {
    }
}
