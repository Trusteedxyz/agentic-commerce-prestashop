<?php

declare(strict_types=1);

namespace Trusteed\AgentQuote;

/** Rechazo previsto de un presupuesto: estado HTTP y código que lee la API. */
final class QuoteError extends \RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message
    ) {
        parent::__construct($message);
    }
}
