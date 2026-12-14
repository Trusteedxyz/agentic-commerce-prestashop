<?php

declare(strict_types=1);

namespace Trusteed\AgentQuote;

interface QuotePort
{
    /**
     * @param array<string,mixed> $input Salida de QuoteInput::normalize.
     * @return array<string,mixed> Presupuesto en céntimos, sin `tax_cents` ni `quote_hash`.
     * @throws QuoteError
     */
    public function quote(array $input): array;
}
