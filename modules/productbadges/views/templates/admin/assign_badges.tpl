{*
 * Template de asignación de badges a un producto.
 * Muestra un listado de todas las badges con checkboxes para seleccionar las activas.
 *
 * Variables esperadas:
 *   $all_badges   — array de todas las badges disponibles
 *   $assigned_ids — array de IDs ya asignados al producto
 *   $product      — objeto Product
 *   $form_action  — URL de acción del formulario
 *
 * @author Asdin
 *}

<div class="panel">
    <div class="panel-heading">
        <i class="icon-tag"></i>
        {l s='Asignar badges al producto: %s' sprintf=[$product->name] mod='productbadges'}
    </div>

    <form action="{$form_action|escape:'html':'UTF-8'}" method="post">
        <div class="panel-body">
            {if $all_badges}
                <div class="row">
                    {foreach $all_badges as $badge}
                        <div class="col-xs-12 col-sm-6 col-md-4" style="margin-bottom: 10px;">
                            <div class="checkbox">
                                <label>
                                    <input
                                        type="checkbox"
                                        name="badge_ids[]"
                                        value="{$badge.id_productbadge|intval}"
                                        {if in_array($badge.id_productbadge, $assigned_ids)}checked="checked"{/if}
                                    />
                                    {* Vista previa de la badge con sus colores reales *}
                                    <span
                                        class="productbadges-preview"
                                        style="
                                            background-color: {$badge.background_color|escape:'html':'UTF-8'};
                                            color: {$badge.text_color|escape:'html':'UTF-8'};
                                            padding: 2px 8px;
                                            border-radius: 3px;
                                            font-size: 12px;
                                            margin-left: 6px;
                                        "
                                    >
                                        {$badge.text|escape:'html':'UTF-8'}
                                    </span>
                                    {if !$badge.active}
                                        <span class="label label-warning" style="margin-left: 4px;">
                                            {l s='Inactiva' mod='productbadges'}
                                        </span>
                                    {/if}
                                </label>
                            </div>
                        </div>
                    {/foreach}
                </div>
            {else}
                <p class="alert alert-info">
                    {l s='No hay badges creadas todavía. Crea una desde el listado principal.' mod='productbadges'}
                </p>
            {/if}
        </div>

        <div class="panel-footer">
            <button type="submit" name="submitAssignBadges" class="btn btn-default pull-right">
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
