<?php

namespace App\Services\Ai;

use RuntimeException;
use Throwable;

class GeminiAnalysisException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $providerStatus = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, previous: $previous);
    }
}
