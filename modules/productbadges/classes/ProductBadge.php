<?php
/**
 * Modelo ObjectModel para las badges de producto.
 *
 * @author Asdin
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class ProductBadge extends ObjectModel
{
    /** @var string */
    public $background_color;

    /** @var string */
    public $text_color;

    /** @var string top-left | top-right */
    public $position;

    /** @var int */
    public $active;

    /** @var string */
    public $date_add;

    /** @var string */
    public $date_upd;

    /** @var string Texto multidioma (tabla _lang) */
    public $text;

    public static $definition = [
        'table'     => 'productbadges',
        'primary'   => 'id_productbadge',
        'multilang' => true,
        'fields'    => [
            'background_color' => ['type' => self::TYPE_STRING, 'validate' => 'isColor',       'size' => 7,   'required' => true],
            'text_color'       => ['type' => self::TYPE_STRING, 'validate' => 'isColor',       'size' => 7,   'required' => true],
            'position'         => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 20,  'required' => true],
            'active'           => ['type' => self::TYPE_BOOL,   'validate' => 'isBool'],
            'date_add'         => ['type' => self::TYPE_DATE,   'validate' => 'isDate'],
            'date_upd'         => ['type' => self::TYPE_DATE,   'validate' => 'isDate'],
            'text'             => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 255, 'required' => true],
        ],
    ];

    /** @return string[] */
    public static function getAvailablePositions(): array
    {
        return ['top-left', 'top-right'];
    }

    /**
     * Validación adicional sobre isColor de PS, que acepta hex de 3 y 6 dígitos.
     * Este módulo solo almacena formato #rrggbb de 6 dígitos.
     */
    public static function isValidHexColor(string $color): bool
    {
        return (bool) preg_match('/^#[0-9A-Fa-f]{6}$/', $color);
    }

    /**
     * @param int $idLang
     * @return array
     */
    public static function getAll(int $idLang): array
    {
        $sql = 'SELECT pb.`id_productbadge`, pb.`background_color`, pb.`text_color`,
                       pb.`position`, pb.`active`, pbl.`text`
                FROM `' . _DB_PREFIX_ . 'productbadges` pb
                LEFT JOIN `' . _DB_PREFIX_ . 'productbadges_lang` pbl
                    ON pb.`id_productbadge` = pbl.`id_productbadge`
                    AND pbl.`id_lang` = ' . (int) $idLang . '
                ORDER BY pb.`id_productbadge` ASC';

        return Db::getInstance()->executeS($sql) ?: [];
    }

    /**
     * @param int $idProduct
     * @param int $idLang
     * @return array
     */
    public static function getByProduct(int $idProduct, int $idLang): array
    {
        $sql = 'SELECT pb.`id_productbadge`, pb.`background_color`,
                       pb.`text_color`, pb.`position`, pbl.`text`
                FROM `' . _DB_PREFIX_ . 'productbadges` pb
                INNER JOIN `' . _DB_PREFIX_ . 'productbadges_lang` pbl
                    ON pb.`id_productbadge` = pbl.`id_productbadge`
                    AND pbl.`id_lang` = ' . (int) $idLang . '
                INNER JOIN `' . _DB_PREFIX_ . 'productbadges_product` pbp
                    ON pb.`id_productbadge` = pbp.`id_productbadge`
                WHERE pbp.`id_product` = ' . (int) $idProduct . '
                    AND pb.`active` = 1
                ORDER BY pb.`id_productbadge` ASC';

        return Db::getInstance()->executeS($sql) ?: [];
    }

    /**
     * @param int $idProduct
     * @return int[]
     */
    public static function getAssignedIdsByProduct(int $idProduct): array
    {
        $sql = 'SELECT `id_productbadge`
                FROM `' . _DB_PREFIX_ . 'productbadges_product`
                WHERE `id_product` = ' . (int) $idProduct;

        return array_column(Db::getInstance()->executeS($sql) ?: [], 'id_productbadge');
    }

    /**
     * Reemplaza la asignación de badges de un producto.
     * Usa transacción para evitar estado inconsistente si el insert falla tras el delete.
     *
     * @param int   $idProduct
     * @param int[] $badgeIds
     * @return bool
     */
    public static function assignToProduct(int $idProduct, array $badgeIds): bool
    {
        // Sanear el array antes de usarlo — evita inserciones silenciosas de 0
        $badgeIds = array_filter(array_map('intval', $badgeIds));

        $db    = Db::getInstance();
        $table = _DB_PREFIX_ . 'productbadges_product';

        $db->execute('START TRANSACTION');

        if (!$db->delete($table, '`id_product` = ' . (int) $idProduct)) {
            $db->execute('ROLLBACK');
            return false;
        }

        if (empty($badgeIds)) {
            $db->execute('COMMIT');
            return true;
        }

        $rows = [];
        foreach ($badgeIds as $idBadge) {
            $rows[] = ['id_productbadge' => $idBadge, 'id_product' => (int) $idProduct];
        }

        if (!$db->insert($table, $rows)) {
            $db->execute('ROLLBACK');
            return false;
        }

        $db->execute('COMMIT');
        return true;
    }

    /**
     * @param int $idBadge
     * @return bool
     */
    public static function deleteProductAssignments(int $idBadge): bool
    {
        return (bool) Db::getInstance()->delete(
            _DB_PREFIX_ . 'productbadges_product',
            '`id_productbadge` = ' . (int) $idBadge
        );
    }
}
