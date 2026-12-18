<?php

declare(strict_types=1);

namespace Trusteed\Service;

if (!defined('_PS_VERSION_')) {
    exit;
}

/** Ajustes de 2.3.18 (cotización, descubrimiento y tools de lectura): todos apagados. */
final class AgentSurfaceFlags
{
    public const DEFAULTS = [
        'TRUSTEED_AGENT_QUOTE_ENABLED'     => '0',
        'TRUSTEED_AGENT_DISCOVERY_ENABLED' => '0',
        'TRUSTEED_WEBMCP_STOREFRONT_TOOLS' => '0',
        'TRUSTEED_WEBMCP_BRIDGE_ENABLED'   => '0',
        // 2.3.21: sin script de upgrade; ausente se lee como apagado.
        'TRUSTEED_WEBMCP_NETWORK_TOOLS'    => '0',
    ];

    /** Sólo crea lo que falta: reinstalar o actualizar no pisa lo que el comercio encendió. */
    public static function installDefaults(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            if (\Configuration::get($key) === false) {
                \Configuration::updateValue($key, $value);
            }
        }
    }

    /** Guardado del interruptor del back office: sólo el `'1'` exacto enciende. @param mixed $posted */
    public static function saveDiscovery($posted): void
    {
        \Configuration::updateValue('TRUSTEED_AGENT_DISCOVERY_ENABLED', $posted === '1' ? '1' : '0');
    }

    /** Interruptor «Puente WebMCP»: sólo el `'1'` exacto enciende. @param mixed $posted */
    public static function saveBridge($posted, string $moduleVersion = ''): void
    {
        \Configuration::updateValue('TRUSTEED_WEBMCP_BRIDGE_ENABLED', $posted === '1' ? '1' : '0');
        self::reportAfterSave($moduleVersion);
    }

    /** Interruptor «Catálogo y puntuación para agentes de navegador»: sólo el `'1'` exacto enciende. @param mixed $posted */
    public static function saveNetworkTools($posted, string $moduleVersion = ''): void
    {
        \Configuration::updateValue('TRUSTEED_WEBMCP_NETWORK_TOOLS', $posted === '1' ? '1' : '0');
        self::reportAfterSave($moduleVersion);
    }

    /** Avisa a Trusteed del nuevo valor (reporte firmado). Nunca lanza: el guardado ya está hecho. */
    private static function reportAfterSave(string $moduleVersion): void
    {
        if ($moduleVersion !== '' && class_exists('Trusteed\\Enforcement\\CapabilitiesReporter')) {
            \Trusteed\Enforcement\CapabilitiesReporter::reportNow($moduleVersion);
        }
    }

    /** Desinstalación: los ajustes y el slug que dejó el reporte de capacidades. */
    public static function delete(): void
    {
        foreach ([...array_keys(self::DEFAULTS), 'TRUSTEED_STORE_SLUG', 'TRUSTEED_UCP_WELLKNOWN_CACHE'] as $key) {
            \Configuration::deleteByName($key);
        }
    }
}
