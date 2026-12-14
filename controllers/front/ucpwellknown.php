<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/agentdiscovery.php';

/**
 * Trusteed — relevo `/.well-known/ucp` (ADR-077), controlador anterior a
 * `agentdiscovery` que se conserva por sus URL ya publicadas. Mismo camino:
 * copia byte a byte, sin 302 ni copia caducada.
 */
class TrusteedUcpwellknownModuleFrontController extends TrusteedAgentdiscoveryModuleFrontController
{
    protected function doc(): string
    {
        return 'ucp';
    }
}
