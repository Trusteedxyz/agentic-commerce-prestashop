<?php

declare(strict_types=1);

/**
 * PsContextStubs.php — minimal, test-configurable PrestaShop globals so the REAL
 * payment tools (which call MerchantContextGuard::enforce → \Context + \Configuration)
 * can be unit-tested without a live PrestaShop install.
 *
 * Tests set the authoritative merchant id via TestPsState::$merchantId and the
 * active shop via TestPsState::$shopId. MerchantResolver is NOT loaded here (it is
 * `if (!defined('_PS_VERSION_')) exit`-guarded and pulls more globals); instead the
 * guard falls back to \Configuration::get('TRUSTEED_CEL_MERCHANT_ID') when the
 * MerchantResolver class is absent, which these stubs satisfy.
 */

namespace {
    if (!class_exists('TestPsState')) {
        final class TestPsState
        {
            public static string $merchantId = '';
            public static int $shopId = 1;

            /**
             * Arbitrary Configuration key → value overrides, consulted after the
             * TRUSTEED_CEL_MERCHANT_ID special case so existing tests are
             * unaffected while the map is empty.
             *
             * @var array<string,string>
             */
            public static array $config = [];

            public static function reset(): void
            {
                self::$merchantId = '';
                self::$shopId = 1;
                self::$config = [];
            }
        }
    }

    if (!class_exists('Configuration')) {
        class Configuration
        {
            /** @return mixed */
            public static function get(string $key, $idLang = null, $idShopGroup = null, $idShop = null, $default = false)
            {
                // R2 (2026-09-26) — el caso especial sólo manda cuando un test
                // ha fijado `$merchantId`. Antes devolvía siempre la cadena
                // vacía, así que un test que ponía el identificador por
                // `$config` (los de UcpWellknownResolver) lo perdía.
                if ($key === 'TRUSTEED_CEL_MERCHANT_ID' && TestPsState::$merchantId !== '') {
                    return TestPsState::$merchantId;
                }
                if (array_key_exists($key, TestPsState::$config)) {
                    return TestPsState::$config[$key];
                }
                return $default;
            }

            /** @param mixed $values */
            public static function updateValue(string $key, $values, bool $html = false, $idShopGroup = null, $idShop = null): bool
            {
                TestPsState::$config[$key] = $values;
                return true;
            }

            public static function deleteByName(string $key): bool
            {
                unset(TestPsState::$config[$key]);
                return true;
            }
        }
    }

    if (!class_exists('Context')) {
        final class Context
        {
            public ?object $shop = null;

            /**
             * GHSA-2j2x-5q52-g48m issue 2 (D1) — ValidateOrderHook::
             * resolveAgentToken() reads the cookie fallback from
             * `\Context::getContext()->cookie`, mirroring real PS's
             * `Context::$cookie` (a `Cookie` object). Declared here (not set
             * dynamically by a test) because PHP 8.2+ deprecates creating an
             * undeclared property, which `failOnWarning="true"` in
             * phpunit.xml turns into a test failure.
             */
            public ?object $cookie = null;

            /**
             * R2 (2026-09-26) — `OrderEventsEmitter::resolvePreviousStateId()`
             * lee `Context::getContext()->language->id`, como en PS real
             * (`Context::$language`, un `Language`). Sin declararlo, los tests
             * de `tests/hooks` daban «Undefined property» y, con
             * `failOnWarning="true"`, fallaban en cuanto entraron en la suite.
             */
            public ?object $language = null;

            private static ?Context $instance = null;

            public static function getContext(): Context
            {
                if (self::$instance === null) {
                    self::$instance = new self();
                }
                self::$instance->shop = (object) ['id' => TestPsState::$shopId];
                self::$instance->language ??= (object) ['id' => 1];
                return self::$instance;
            }
        }
    }

    // ─── PS permission stubs (for testing the REAL PermissionGuard::hasAccess) ──

    if (!class_exists('TestPsPermissions')) {
        final class TestPsPermissions
        {
            /**
             * Permission token (e.g. "ADMINORDERS") → granted bool, keyed by the
             * fake tab id this stub assigns.
             *
             * @var array<string,bool>
             */
            public static array $granted = [];

            public static function reset(): void
            {
                self::$granted = [];
            }

            /** Grant a PS permission token for the test employee. */
            public static function grant(string $token): void
            {
                self::$granted[$token] = true;
            }
        }
    }

    if (!class_exists('Tab')) {
        final class Tab
        {
            /**
             * Maps the permission token to a deterministic non-zero tab id so the
             * guard's `Tab::getIdFromClassName()` path resolves. The token is
             * stashed in a registry so Access::isGranted can reverse-map it.
             *
             * @return int|false
             */
            public static function getIdFromClassName(string $className)
            {
                // Deterministic positive id derived from the token.
                $id = abs(crc32($className)) % 100000 + 1;
                TestTabRegistry::$idToToken[$id] = $className;
                return $id;
            }
        }
    }

    if (!class_exists('TestTabRegistry')) {
        final class TestTabRegistry
        {
            /** @var array<int,string> */
            public static array $idToToken = [];
        }
    }

    if (!class_exists('Access')) {
        final class Access
        {
            /** Mirrors the real PS Access::isGranted('ROLE_MOD_TAB_<CLASS>_READ', $profileId). */
            public static function isGranted(string $role, int $profileId): bool
            {
                if (preg_match('/\AROLE_MOD_TAB_([A-Z0-9]+)_(READ|CREATE|UPDATE|DELETE)\z/', $role, $m) !== 1) {
                    throw new \InvalidArgumentException('Invalid role slug: ' . $role);
                }
                return TestPsPermissions::$granted[$m[1] . ':' . $m[2]] ?? false;
            }
        }
    }

    if (!class_exists('Employee')) {
        final class Employee
        {
            public ?int $id_profile = 1;
            public ?int $id = null;

            public function __construct(int $id = 0)
            {
                $this->id = $id > 0 ? $id : null;
                $this->id_profile = $id > 0 ? 1 : null;
            }
        }
    }
}
