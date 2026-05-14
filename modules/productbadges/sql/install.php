<?php
/**
 * Scripts SQL de instalación del módulo productbadges.
 * Se ejecutan en el orden del array durante install().
 *
 * @author Asdin
 */

$sql = [];

// Tabla principal: definición de cada badge
$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'productbadges` (
    `id_productbadge` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    `background_color` VARCHAR(7)  NOT NULL DEFAULT \'#000000\',
    `text_color`       VARCHAR(7)  NOT NULL DEFAULT \'#ffffff\',
    `position`         VARCHAR(20) NOT NULL DEFAULT \'top-left\',
    `active`           TINYINT(1)  NOT NULL DEFAULT 1,
    `date_add`         DATETIME    NOT NULL,
    `date_upd`         DATETIME    NOT NULL,
    PRIMARY KEY (`id_productbadge`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabla de textos multilenguaje (patrón estándar _lang de PrestaShop)
$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'productbadges_lang` (
    `id_productbadge` INT(10) UNSIGNED NOT NULL,
    `id_lang`         INT(10) UNSIGNED NOT NULL,
    `text`            VARCHAR(255)     NOT NULL,
    PRIMARY KEY (`id_productbadge`, `id_lang`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

// Tabla de relación muchos a muchos: badge <-> producto
$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'productbadges_product` (
    `id_productbadge` INT(10) UNSIGNED NOT NULL,
    `id_product`      INT(10) UNSIGNED NOT NULL,
    PRIMARY KEY (`id_productbadge`, `id_product`),
    INDEX `idx_product` (`id_product`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

return $sql;
