<?php
/**
 * Clase principal del módulo productbadges.
 * Gestiona la instalación, desinstalación, hooks y configuración global.
 *
 * @author Asdin
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

// Carga manual del modelo porque los módulos no usan el autoloader de PS por defecto
require_once __DIR__ . '/classes/ProductBadge.php';

class Productbadges extends Module
{
    // Claves de configuración global del módulo
    const CFG_ENABLED      = 'PRODUCTBADGES_ENABLED';
    const CFG_SHOW_LISTING = 'PRODUCTBADGES_SHOW_LISTING';
    const CFG_SHOW_PRODUCT = 'PRODUCTBADGES_SHOW_PRODUCT';
    const CFG_MAX_BADGES   = 'PRODUCTBADGES_MAX_BADGES';

    public function __construct()
    {
        $this->name                   = 'productbadges';
        $this->tab                    = 'front_office_features';
        $this->version                = '1.0.0';
        $this->author                 = 'Asdin';
        $this->need_instance          = 0;
        $this->bootstrap              = true;
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('Product Badges');
        $this->description = $this->l('Gestiona etiquetas visuales reutilizables para los productos del catálogo.');
    }

    // -------------------------------------------------------------------------
    // Instalación y desinstalación
    // -------------------------------------------------------------------------

    public function install(): bool
    {
        return parent::install()
            && $this->installSql()
            && $this->installTab()
            && $this->setDefaultConfig()
            && $this->registerHook('displayProductListingActions')
            && $this->registerHook('displayProductAdditionalInfo')
            && $this->registerHook('actionFrontControllerSetMedia')
            && $this->registerHook('displayAdminProductsExtra');
    }

    public function uninstall(): bool
    {
        return parent::uninstall()
            && $this->uninstallSql()
            && $this->uninstallTab()
            && $this->deleteConfig();
    }

    private function installSql(): bool
    {
        $sqlStatements = require __DIR__ . '/sql/install.php';
        foreach ($sqlStatements as $sql) {
            if (!Db::getInstance()->execute($sql)) {
                return false;
            }
        }
        return true;
    }

    private function uninstallSql(): bool
    {
        $sqlStatements = require __DIR__ . '/sql/uninstall.php';
        foreach ($sqlStatements as $sql) {
            if (!Db::getInstance()->execute($sql)) {
                return false;
            }
        }
        return true;
    }

    private function installTab(): bool
    {
        $tab             = new Tab();
        $tab->active     = 1;
        $tab->class_name = 'AdminProductBadges';
        $tab->id_parent  = (int) Tab::getIdFromClassName('AdminCatalog');
        $tab->module     = $this->name;

        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[$lang['id_lang']] = $this->l('Product Badges');
        }

        return (bool) $tab->add();
    }

    private function uninstallTab(): bool
    {
        $idTab = (int) Tab::getIdFromClassName('AdminProductBadges');
        if (!$idTab) {
            return true;
        }
        $tab = new Tab($idTab);
        return (bool) $tab->delete();
    }

    private function setDefaultConfig(): bool
    {
        return Configuration::updateValue(self::CFG_ENABLED, 1)
            && Configuration::updateValue(self::CFG_SHOW_LISTING, 1)
            && Configuration::updateValue(self::CFG_SHOW_PRODUCT, 1)
            && Configuration::updateValue(self::CFG_MAX_BADGES, 3);
    }

    private function deleteConfig(): bool
    {
        return Configuration::deleteByName(self::CFG_ENABLED)
            && Configuration::deleteByName(self::CFG_SHOW_LISTING)
            && Configuration::deleteByName(self::CFG_SHOW_PRODUCT)
            && Configuration::deleteByName(self::CFG_MAX_BADGES);
    }

    // -------------------------------------------------------------------------
    // Pantalla de configuración del módulo (back office)
    // -------------------------------------------------------------------------

    public function getContent(): string
    {
        $output = '';

        if (Tools::isSubmit('submitProductBadgesConfig')) {
            $output .= $this->processConfigForm();
        }

        return $output . $this->renderConfigForm();
    }

    private function processConfigForm(): string
    {
        $enabled     = (int) Tools::getValue(self::CFG_ENABLED);
        $showListing = (int) Tools::getValue(self::CFG_SHOW_LISTING);
        $showProduct = (int) Tools::getValue(self::CFG_SHOW_PRODUCT);
        $maxBadges   = (int) Tools::getValue(self::CFG_MAX_BADGES);

        // Validar que el máximo de badges sea un entero positivo razonable
        if ($maxBadges < 1 || $maxBadges > 10) {
            return $this->displayError($this->l('El número máximo de badges debe estar entre 1 y 10.'));
        }

        Configuration::updateValue(self::CFG_ENABLED, $enabled);
        Configuration::updateValue(self::CFG_SHOW_LISTING, $showListing);
        Configuration::updateValue(self::CFG_SHOW_PRODUCT, $showProduct);
        Configuration::updateValue(self::CFG_MAX_BADGES, $maxBadges);

        return $this->displayConfirmation($this->l('Configuración guardada correctamente.'));
    }

    private function renderConfigForm(): string
    {
        $helper                   = new HelperForm();
        $helper->module           = $this;
        $helper->identifier       = 'id_module';
        $helper->token            = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex     = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->show_cancel_button    = false;

        $helper->tpl_vars = [
            'fields_value' => [
                self::CFG_ENABLED      => Configuration::get(self::CFG_ENABLED),
                self::CFG_SHOW_LISTING => Configuration::get(self::CFG_SHOW_LISTING),
                self::CFG_SHOW_PRODUCT => Configuration::get(self::CFG_SHOW_PRODUCT),
                self::CFG_MAX_BADGES   => Configuration::get(self::CFG_MAX_BADGES),
            ],
        ];

        $form = [
            'form' => [
                'legend' => ['title' => $this->l('Configuración general'), 'icon' => 'icon-cogs'],
                'input'  => [
                    [
                        'type'    => 'switch',
                        'label'   => $this->l('Activar módulo'),
                        'name'    => self::CFG_ENABLED,
                        'values'  => [['id' => 'on', 'value' => 1, 'label' => $this->l('Sí')], ['id' => 'off', 'value' => 0, 'label' => $this->l('No')]],
                    ],
                    [
                        'type'    => 'switch',
                        'label'   => $this->l('Mostrar en listados'),
                        'name'    => self::CFG_SHOW_LISTING,
                        'values'  => [['id' => 'on', 'value' => 1, 'label' => $this->l('Sí')], ['id' => 'off', 'value' => 0, 'label' => $this->l('No')]],
                    ],
                    [
                        'type'    => 'switch',
                        'label'   => $this->l('Mostrar en ficha de producto'),
                        'name'    => self::CFG_SHOW_PRODUCT,
                        'values'  => [['id' => 'on', 'value' => 1, 'label' => $this->l('Sí')], ['id' => 'off', 'value' => 0, 'label' => $this->l('No')]],
                    ],
                    [
                        'type'  => 'text',
                        'label' => $this->l('Máximo de badges por producto'),
                        'name'  => self::CFG_MAX_BADGES,
                        'class' => 'fixed-width-sm',
                    ],
                ],
                'submit' => ['title' => $this->l('Guardar'), 'name' => 'submitProductBadgesConfig'],
            ],
        ];

        return $helper->generateForm([$form]);
    }

    // -------------------------------------------------------------------------
    // Hooks de front office
    // -------------------------------------------------------------------------

    /**
     * Carga los assets solo en páginas de categoría, búsqueda y ficha de producto.
     */
    public function hookActionFrontControllerSetMedia(): void
    {
        $controllersWithBadges = ['category', 'search', 'index', 'product'];

        if (!in_array($this->context->controller->php_self, $controllersWithBadges, true)) {
            return;
        }

        $this->context->controller->registerStylesheet(
            'productbadges-css',
            'modules/' . $this->name . '/views/css/productbadges.css',
            ['media' => 'all', 'priority' => 200]
        );
    }

    /**
     * Muestra badges en el listado de categoría y resultados de búsqueda.
     * El parámetro $params['product'] contiene el objeto/array del producto.
     */
    public function hookDisplayProductListingActions(array $params): string
    {
        if (!Configuration::get(self::CFG_ENABLED) || !Configuration::get(self::CFG_SHOW_LISTING)) {
            return '';
        }

        return $this->renderBadges($params['product']['id_product'] ?? 0);
    }

    /**
     * Muestra badges en la ficha de producto.
     * El parámetro $params['product']['id'] contiene el ID del producto.
     */
    public function hookDisplayProductAdditionalInfo(array $params): string
    {
        if (!Configuration::get(self::CFG_ENABLED) || !Configuration::get(self::CFG_SHOW_PRODUCT)) {
            return '';
        }

        return $this->renderBadges($params['product']['id'] ?? 0);
    }

    // -------------------------------------------------------------------------
    // Hooks de back office — asignación desde la ficha de producto
    // -------------------------------------------------------------------------

    /**
     * Añade una pestaña "Badges" en el formulario de edición de producto.
     */
    public function hookDisplayAdminProductsExtra(array $params): string
    {
        $idProduct   = (int) ($params['id_product'] ?? Tools::getValue('id_product'));
        $idLang      = (int) $this->context->language->id;
        $allBadges   = ProductBadge::getAll($idLang);
        $assignedIds = $idProduct ? ProductBadge::getAssignedIdsByProduct($idProduct) : [];

        $this->context->smarty->assign([
            'pb_all_badges'   => $allBadges,
            'pb_assigned_ids' => $assignedIds,
            'pb_max_badges'   => (int) Configuration::get(self::CFG_MAX_BADGES),
            'pb_id_product'   => $idProduct,
            'pb_ajax_url'     => $this->context->link->getAdminLink('AdminProductBadges'),
        ]);

        return $this->display(__FILE__, 'views/templates/admin/product_tab.tpl');
    }

    private function renderBadges(int $idProduct): string
    {
        if (!$idProduct) {
            return '';
        }

        $idLang  = (int) $this->context->language->id;
        $maxBadges = (int) Configuration::get(self::CFG_MAX_BADGES);
        $badges  = array_slice(ProductBadge::getByProduct($idProduct, $idLang), 0, $maxBadges);

        if (empty($badges)) {
            return '';
        }

        $this->context->smarty->assign('productbadges_badges', $badges);

        return $this->display(__FILE__, 'views/templates/hook/display_badges.tpl');
    }
}
