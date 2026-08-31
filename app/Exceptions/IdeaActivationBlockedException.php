<?php

namespace App\Exceptions;

use RuntimeException;

class IdeaActivationBlockedException extends RuntimeException
{
    public function __construct(string $message = 'Ide belum memenuhi activation gate.')
    {
        parent::__construct($message);
    }
}
