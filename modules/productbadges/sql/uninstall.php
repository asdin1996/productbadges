<?php
/**
 * Scripts SQL de desinstalación del módulo productbadges.
 * Se ejecutan en orden inverso al de instalación para respetar
 * las claves foráneas si en el futuro se añadiesen.
 *
 * @author Asdin
 */

$sql = [];

// Primero la tabla de relaciones, luego las dependientes
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'productbadges_product`';
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'productbadges_lang`';
$sql[] = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'productbadges`';

return $sql;
