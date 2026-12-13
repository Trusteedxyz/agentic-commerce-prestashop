<?php

declare(strict_types=1);

namespace Trusteed\Enforcement;

/**
 * Tabla propia `PREFIX_trusteed_browser_signature`. Ni cookie ni sesión PHP: PrestaShop guarda su cookie
 * cifrada en el navegador del cliente y no usa `$_SESSION`; esto vive en la base de datos de la tienda.
 */
final class DbBrowserSignatureStore implements BrowserSignatureStore
{
    private const TABLE = _DB_PREFIX_ . 'trusteed_browser_signature';

    public static function createTableSql(): string
    {
        return 'CREATE TABLE IF NOT EXISTS `' . self::TABLE . '` ('
            . '`id_cart` INT UNSIGNED NOT NULL, '
            . '`id_shop` INT UNSIGNED NOT NULL, '
            . '`id_guest` INT UNSIGNED NOT NULL DEFAULT 0, '
            . '`id_customer` INT UNSIGNED NOT NULL DEFAULT 0, '
            . '`result` TEXT NULL, '
            . '`verified_at` INT UNSIGNED NULL, '
            . '`expires_at` INT UNSIGNED NULL, '
            . '`attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0, '
            . '`window_start` INT UNSIGNED NOT NULL DEFAULT 0, '
            . '`id_order` INT UNSIGNED NULL, '
            . '`used_source` VARCHAR(32) NULL, '
            . '`used_at` INT UNSIGNED NULL, '
            . 'PRIMARY KEY (`id_cart`, `id_shop`), '
            . 'KEY `idx_window_start` (`window_start`)'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    }

    public static function createTable(): bool
    {
        return (bool) \Db::getInstance()->execute(self::createTableSql());
    }

    /** Columnas e índice que añadió esta versión, para tablas ya creadas. Idempotente. */
    public static function migrate(): bool
    {
        $db = \Db::getInstance();
        $ok = self::createTable();
        // SHOW con executeS(): getRow() añade `LIMIT 1` y SHOW no lo admite (rompía la instalación).
        foreach (['id_order' => 'INT UNSIGNED NULL', 'used_source' => 'VARCHAR(32) NULL', 'used_at' => 'INT UNSIGNED NULL'] as $col => $def) {
            $row = $db->executeS('SHOW COLUMNS FROM `' . self::TABLE . '` LIKE \'' . $col . '\'', true, false);
            if (!is_array($row) || $row === []) {
                $ok = (bool) $db->execute('ALTER TABLE `' . self::TABLE . '` ADD COLUMN `' . $col . '` ' . $def) && $ok;
            }
        }
        $idx = $db->executeS('SHOW INDEX FROM `' . self::TABLE . '` WHERE Key_name = \'idx_window_start\'', true, false);
        if (!is_array($idx) || $idx === []) {
            $ok = (bool) $db->execute('ALTER TABLE `' . self::TABLE . '` ADD KEY `idx_window_start` (`window_start`)') && $ok;
        }

        return $ok;
    }

    public static function dropTable(): void
    {
        \Db::getInstance()->execute('DROP TABLE IF EXISTS `' . self::TABLE . '`');
    }

    public function find(int $cartId, int $shopId): ?array
    {
        $r = \Db::getInstance()->getRow(
            'SELECT * FROM `' . self::TABLE . '` WHERE `id_cart` = ' . (int) $cartId . ' AND `id_shop` = ' . (int) $shopId
        );
        if (!is_array($r) || !isset($r['id_cart'], $r['id_shop'], $r['id_guest'], $r['id_customer'], $r['attempts'], $r['window_start'])) {
            return null;
        }
        $decoded = isset($r['result']) && is_string($r['result']) ? json_decode($r['result'], true) : null;

        return [
            'cart'        => (int) $r['id_cart'],
            'shop'        => (int) $r['id_shop'],
            'guest'       => (int) $r['id_guest'],
            'customer'    => (int) $r['id_customer'],
            'result'      => is_array($decoded) ? $decoded : null,
            'verifiedAt'  => isset($r['verified_at']) ? (int) $r['verified_at'] : null,
            'expiresAt'   => isset($r['expires_at']) ? (int) $r['expires_at'] : null,
            'attempts'    => (int) $r['attempts'],
            'windowStart' => (int) $r['window_start'],
            'usedSource'  => isset($r['used_source']) && $r['used_source'] !== '' ? (string) $r['used_source'] : null,
            'usedAt'      => isset($r['used_at']) ? (int) $r['used_at'] : null,
            'orderId'     => isset($r['id_order']) ? (int) $r['id_order'] : null,
        ];
    }

    public function save(array $row): void
    {
        // htmlOK=true: sin él pSQL aplica strip_tags y alteraría un keyId con `<`.
        $json = $row['result'] === null ? 'NULL' : '\'' . pSQL((string) json_encode($row['result']), true) . '\'';
        $src  = ($row['usedSource'] ?? null) === null ? 'NULL' : '\'' . pSQL((string) $row['usedSource']) . '\'';
        $n    = static fn ($v): string => $v === null ? 'NULL' : (string) (int) $v;
        \Db::getInstance()->execute(
            'INSERT INTO `' . self::TABLE . '` (`id_cart`,`id_shop`,`id_guest`,`id_customer`,`result`,`verified_at`,`expires_at`,`attempts`,`window_start`,`id_order`,`used_source`,`used_at`) VALUES ('
            . (int) $row['cart'] . ',' . (int) $row['shop'] . ',' . (int) $row['guest'] . ',' . (int) $row['customer'] . ','
            . $json . ',' . $n($row['verifiedAt']) . ',' . $n($row['expiresAt']) . ',' . (int) $row['attempts'] . ',' . (int) $row['windowStart']
            . ',' . $n($row['orderId'] ?? null) . ',' . $src . ',' . $n($row['usedAt'] ?? null)
            . ') ON DUPLICATE KEY UPDATE `id_guest`=VALUES(`id_guest`),`id_customer`=VALUES(`id_customer`),`result`=VALUES(`result`),'
            . '`verified_at`=VALUES(`verified_at`),`expires_at`=VALUES(`expires_at`),`attempts`=VALUES(`attempts`),`window_start`=VALUES(`window_start`),'
            . '`id_order`=VALUES(`id_order`),`used_source`=VALUES(`used_source`),`used_at`=VALUES(`used_at`)'
        );
    }

    public function purge(int $now, int $windowSeconds, int $usedRetentionSeconds): void
    {
        \Db::getInstance()->execute(
            'DELETE FROM `' . self::TABLE . '` WHERE `window_start` < ' . (int) ($now - $windowSeconds)
            . ' AND (`expires_at` IS NULL OR `expires_at` < ' . (int) $now . ')'
            . ' AND (`used_at` IS NULL OR `used_at` < ' . (int) ($now - $usedRetentionSeconds) . ')'
        );
    }
}
