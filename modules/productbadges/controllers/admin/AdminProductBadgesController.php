<?php
/**
 * Controlador de back office para la gestión de badges de producto.
 * Cubre el CRUD completo y la asignación de badges a productos.
 *
 * @author Asdin
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminProductBadgesController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap   = true;
        $this->table       = 'productbadges';
        $this->className   = 'ProductBadge';
        $this->identifier  = 'id_productbadge';
        $this->lang        = true;  // activa columnas _lang en HelperList
        $this->addRowAction('edit');
        $this->addRowAction('delete');

        parent::__construct();

        $this->meta_title = $this->l('Product Badges');

        // Columnas del listado
        $this->fields_list = [
            'id_productbadge' => ['title' => $this->l('ID'),       'align' => 'center', 'class' => 'fixed-width-xs'],
            'text'            => ['title' => $this->l('Texto'),     'lang'  => true],
            'position'        => ['title' => $this->l('Posición')],
            'active'          => ['title' => $this->l('Activo'),    'active' => 'status', 'align' => 'center', 'type' => 'bool'],
        ];
    }

    // -------------------------------------------------------------------------
    // Formulario de alta / edición
    // -------------------------------------------------------------------------

    public function renderForm(): string
    {
        $this->fields_form = [
            'legend' => ['title' => $this->l('Badge'), 'icon' => 'icon-tag'],
            'input'  => [
                [
                    'type'     => 'text',
                    'label'    => $this->l('Texto'),
                    'name'     => 'text',
                    'lang'     => true,
                    'required' => true,
                    'size'     => 255,
                ],
                [
                    'type'     => 'color',
                    'label'    => $this->l('Color de fondo'),
                    'name'     => 'background_color',
                    'required' => true,
                ],
                [
                    'type'     => 'color',
                    'label'    => $this->l('Color del texto'),
                    'name'     => 'text_color',
                    'required' => true,
                ],
                [
                    'type'    => 'select',
                    'label'   => $this->l('Posición'),
                    'name'    => 'position',
                    'options' => [
                        'query' => [
                            ['id' => 'top-left',  'name' => $this->l('Superior izquierda')],
                            ['id' => 'top-right', 'name' => $this->l('Superior derecha')],
                        ],
                        'id'   => 'id',
                        'name' => 'name',
                    ],
                ],
                [
                    'type'   => 'switch',
                    'label'  => $this->l('Activo'),
                    'name'   => 'active',
                    'values' => [
                        ['id' => 'on',  'value' => 1, 'label' => $this->l('Sí')],
                        ['id' => 'off', 'value' => 0, 'label' => $this->l('No')],
                    ],
                ],
            ],
            'submit' => ['title' => $this->l('Guardar')],
        ];

        return parent::renderForm();
    }

    // -------------------------------------------------------------------------
    // Validación server-side antes de guardar
    // -------------------------------------------------------------------------

    public function postProcess(): void
    {
        if (Tools::isSubmit('submitAdd' . $this->table)) {
            $bgColor   = Tools::getValue('background_color');
            $textColor = Tools::getValue('text_color');
            $position  = Tools::getValue('position');

            if (!ProductBadge::isValidHexColor($bgColor)) {
                $this->errors[] = $this->l('El color de fondo no es un valor hexadecimal válido (#rrggbb).');
            }
            if (!ProductBadge::isValidHexColor($textColor)) {
                $this->errors[] = $this->l('El color del texto no es un valor hexadecimal válido (#rrggbb).');
            }
            if (!in_array($position, ProductBadge::getAvailablePositions(), true)) {
                $this->errors[] = $this->l('La posición indicada no es válida.');
            }

            if (!empty($this->errors)) {
                return;
            }
        }

        parent::postProcess();
    }

    /**
     * Al borrar una badge también se eliminan sus asignaciones a productos.
     * PS llama a este método antes de ejecutar el delete del ObjectModel.
     */
    public function processDelete(): bool
    {
        $idBadge = (int) Tools::getValue($this->identifier);
        ProductBadge::deleteProductAssignments($idBadge);
        return parent::processDelete();
    }

    // -------------------------------------------------------------------------
    // Pestaña de asignación de badges a un producto
    // -------------------------------------------------------------------------

    /**
     * Renderiza el panel de asignación de badges a un producto.
     * Se accede desde el listado con el parámetro id_product.
     */
    public function renderAssignView(): string
    {
        $idProduct = (int) Tools::getValue('id_product');

        if (!$idProduct) {
            $this->errors[] = $this->l('Producto no encontrado.');
            return '';
        }

        if (Tools::isSubmit('submitAssignBadges')) {
            $this->processAssignment($idProduct);
        }

        $idLang         = (int) $this->context->language->id;
        $allBadges      = ProductBadge::getAll($idLang);
        $assignedIds    = ProductBadge::getAssignedIdsByProduct($idProduct);
        $product        = new Product($idProduct, false, $idLang);

        $this->context->smarty->assign([
            'all_badges'   => $allBadges,
            'assigned_ids' => $assignedIds,
            'product'      => $product,
            'form_action'  => $this->context->link->getAdminLink('AdminProductBadges') . '&assign=1&id_product=' . $idProduct,
        ]);

        return $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . $this->module->name . '/views/templates/admin/assign_badges.tpl'
        );
    }

    private function processAssignment(int $idProduct): void
    {
        $badgeIds = Tools::getValue('badge_ids', []);

        // Tools::getValue puede devolver string si solo se marca uno; normalizamos a array
        if (!is_array($badgeIds)) {
            $badgeIds = [$badgeIds];
        }

        if (ProductBadge::assignToProduct($idProduct, $badgeIds)) {
            $this->confirmations[] = $this->l('Asignación guardada correctamente.');
        } else {
            $this->errors[] = $this->l('Error al guardar la asignación.');
        }
    }

    public function initContent(): void
    {
        // Mostrar panel de asignación si se solicita explícitamente
        if (Tools::getValue('assign')) {
            $this->content .= $this->renderAssignView();
            $this->context->smarty->assign('content', $this->content);
            return;
        }

        parent::initContent();
    }
}
