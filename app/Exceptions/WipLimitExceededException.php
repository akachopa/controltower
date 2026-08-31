<?php

namespace App\Exceptions;

use RuntimeException;

class WipLimitExceededException extends RuntimeException
{
    public function __construct(
        public readonly int $activeCount,
        public readonly int $limit,
        string $message = 'Sudah ada 2 development aktif. Pause atau selesaikan salah satu?',
    ) {
        parent::__construct($message);
    }
}
