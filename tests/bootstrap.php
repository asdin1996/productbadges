<?php
/**
 * Bootstrap de tests: stubs mínimos de las clases de PrestaShop
 * para que los tests corran sin instalación del framework.
 */

// Constante obligatoria para que ProductBadge.php no haga exit()
if (!defined('_PS_VERSION_')) {
    define('_PS_VERSION_', '1.7.8.0');
}

// Prefijo de tablas usado por los métodos SQL
if (!defined('_DB_PREFIX_')) {
    define('_DB_PREFIX_', 'ps_');
}

// ---------------------------------------------------------------------------
// Stub: ObjectModel
// ---------------------------------------------------------------------------
if (!class_exists('ObjectModel')) {
    abstract class ObjectModel
    {
        const TYPE_INT    = 1;
        const TYPE_BOOL   = 2;
        const TYPE_STRING = 3;
        const TYPE_FLOAT  = 4;
        const TYPE_DATE   = 5;
        const TYPE_HTML   = 6;
        const TYPE_NOTHING = 7;

        public static $definition = [];
    }
}

// ---------------------------------------------------------------------------
// Stub: Db
// ---------------------------------------------------------------------------
if (!class_exists('Db')) {
    class Db
    {
        /** @var Db|null */
        private static $instance = null;

        /**
         * Permite inyectar un mock desde los tests.
         *
         * @param Db $mock
         */
        public static function setInstance(Db $mock): void
        {
            self::$instance = $mock;
        }

        /**
         * Limpia la instancia singleton tras cada test para evitar contaminación.
         */
        public static function resetInstance(): void
        {
            self::$instance = null;
        }

        /**
         * Devuelve la instancia (real o mockeada).
         *
         * @return static
         */
        public static function getInstance(): static
        {
            if (self::$instance === null) {
                self::$instance = new static();
            }
            return self::$instance;
        }

        /** @return array|false */
        public function executeS(string $sql)
        {
            return [];
        }

        /** @return bool */
        public function execute(string $sql): bool
        {
            return true;
        }

        /** @return bool */
        public function insert(string $table, array $data, bool $nullValues = false, bool $useCache = true, int $type = 0, bool $addPrefix = true): bool
        {
            return true;
        }

        /** @return bool */
        public function delete(string $table, string $where = '', int $limit = 0, bool $useCache = true, bool $addPrefix = true): bool
        {
            return true;
        }
    }
}

// ---------------------------------------------------------------------------
// Stub: Configuration
// ---------------------------------------------------------------------------
if (!class_exists('Configuration')) {
    class Configuration
    {
        private static array $store = [];

        public static function get(string $key, $default = null)
        {
            return self::$store[$key] ?? $default;
        }

        public static function updateValue(string $key, $value): bool
        {
            self::$store[$key] = $value;
            return true;
        }

        public static function deleteByName(string $key): bool
        {
            unset(self::$store[$key]);
            return true;
        }
    }
}

// ---------------------------------------------------------------------------
// Carga de la clase bajo prueba
// ---------------------------------------------------------------------------
require_once __DIR__ . '/../modules/productbadges/classes/ProductBadge.php';
