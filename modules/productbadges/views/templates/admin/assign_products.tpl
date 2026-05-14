{*
 * Template de asignación de productos a una badge.
 * Muestra todos los productos del catálogo con checkboxes.
 *
 * Variables esperadas:
 *   $all_products — array de todos los productos (id_product, name)
 *   $assigned_ids — array de IDs de productos ya asignados a esta badge
 *   $badge        — objeto ProductBadge
 *   $form_action  — URL de acción del formulario
 *
 * @author Asdin
 *}

<div class="panel">
    <div class="panel-heading">
        <i class="icon-tag"></i>
        {l s='Productos con la badge:' mod='productbadges'}
        <span style="
            background-color: {$badge->background_color|escape:'html':'UTF-8'};
            color: {$badge->text_color|escape:'html':'UTF-8'};
            padding: 2px 10px;
            border-radius: 3px;
            font-size: 13px;
            margin-left: 8px;
        ">
            {$badge->text|escape:'html':'UTF-8'}
        </span>
    </div>

    <form action="{$form_action|escape:'html':'UTF-8'}" method="post">
        <div class="panel-body">
            {if $all_products}
                <div class="row">
                    {foreach $all_products as $product}
                        <div class="col-xs-12 col-sm-6 col-md-4" style="margin-bottom: 8px;">
                            <div class="checkbox">
                                <label>
                                    <input
                                        type="checkbox"
                                        name="product_ids[]"
                                        value="{$product.id_product|intval}"
                                        {if in_array($product.id_product, $assigned_ids)}checked="checked"{/if}
                                    />
                                    {$product.name|escape:'html':'UTF-8'}
                                    <small class="text-muted">(#{$product.id_product|intval})</small>
                                </label>
                            </div>
                        </div>
                    {/foreach}
                </div>
            {else}
                <p class="alert alert-info">
                    {l s='No hay productos en el catálogo.' mod='productbadges'}
                </p>
            {/if}
        </div>

        <div class="panel-footer">
            <button type="submit" name="submitAssignProducts" class="btn btn-default pull-right">
                <i class="process-icon-save"></i>
                {l s='Guardar asignación' mod='productbadges'}
            </button>
            <a href="{$smarty.server.HTTP_REFERER|escape:'html':'UTF-8'}" class="btn btn-default">
                <i class="process-icon-cancel"></i>
                {l s='Cancelar' mod='productbadges'}
            </a>
        </div>
    </form>
</div>
