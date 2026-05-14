{*
 * Pestaña de badges en el formulario de edición de producto.
 * Guarda la asignación vía AJAX para evitar depender del submit del formulario de PS.
 *
 * Variables esperadas:
 *   $pb_all_badges   — array de todas las badges disponibles
 *   $pb_assigned_ids — array de IDs de badges ya asignados a este producto
 *   $pb_max_badges   — número máximo de badges configurado globalmente
 *   $pb_id_product   — ID del producto actual
 *   $pb_ajax_url     — URL del controlador AdminProductBadges
 *
 * @author Asdin
 *}

<div id="pb-tab-wrapper" style="padding: 10px 0;">

    <div id="pb-status" style="margin-bottom: 10px; display: none;"></div>

    {if $pb_all_badges}

        <p class="text-muted" style="margin-bottom: 12px;">
            {l s='Máximo visible en front office: %d badges por producto.' sprintf=[$pb_max_badges] mod='productbadges'}
            <span id="pb-counter" style="font-weight: bold; margin-left: 6px;"></span>
        </p>

        <div class="row">
            {foreach $pb_all_badges as $badge}
                <div class="col-xs-12 col-sm-6 col-md-4" style="margin-bottom: 10px;">
                    <div class="checkbox">
                        <label>
                            <input
                                class="pb-badge-checkbox"
                                type="checkbox"
                                value="{$badge.id_productbadge|intval}"
                                {if in_array($badge.id_productbadge, $pb_assigned_ids)}checked="checked"{/if}
                            >
                            <span style="
                                background-color: {$badge.background_color|escape:'html':'UTF-8'};
                                color: {$badge.text_color|escape:'html':'UTF-8'};
                                padding: 2px 10px;
                                border-radius: 3px;
                                font-size: 12px;
                                margin-left: 6px;
                            ">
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

        <div style="margin-top: 14px;">
            <button type="button" id="pb-save-btn" class="btn btn-primary">
                <i class="icon-save"></i>
                {l s='Guardar badges' mod='productbadges'}
            </button>
        </div>

    {else}
        <p class="alert alert-info">
            {l s='No hay badges creadas. Ve a Catálogo > Product Badges para crear una.' mod='productbadges'}
        </p>
    {/if}

</div>

<script>
(function () {
    var maxBadges  = {$pb_max_badges|intval};
    var idProduct  = {$pb_id_product|intval};
    var ajaxUrl    = '{$pb_ajax_url|escape:'javascript':'UTF-8'}';
    var checkboxes = document.querySelectorAll('.pb-badge-checkbox');
    var counter    = document.getElementById('pb-counter');
    var saveBtn    = document.getElementById('pb-save-btn');
    var status     = document.getElementById('pb-status');

    function getChecked() {
        return document.querySelectorAll('.pb-badge-checkbox:checked');
    }

    function updateLimit() {
        var checkedCount = getChecked().length;
        if (counter) {
            counter.textContent = '(' + checkedCount + ' / ' + maxBadges + ' {l s='seleccionadas' mod='productbadges'})';
        }
        checkboxes.forEach(function (cb) {
            if (!cb.checked && checkedCount >= maxBadges) {
                cb.disabled = true;
                cb.closest('.checkbox').style.opacity = '0.5';
            } else {
                cb.disabled = false;
                cb.closest('.checkbox').style.opacity = '1';
            }
        });
    }

    function showStatus(message, type) {
        status.className = 'alert alert-' + type;
        status.textContent = message;
        status.style.display = 'block';
        setTimeout(function () { status.style.display = 'none'; }, 3000);
    }

    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', updateLimit);
    });

    updateLimit();

    if (saveBtn) {
        saveBtn.addEventListener('click', function () {
            var selectedIds = Array.from(getChecked()).map(function (cb) { return cb.value; });
            var params = 'ajax=1&action=saveAssignment&id_product=' + idProduct;
            selectedIds.forEach(function (id) { params += '&badge_ids[]=' + encodeURIComponent(id); });

            saveBtn.disabled = true;

            fetch(ajaxUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                saveBtn.disabled = false;
                if (data.success) {
                    showStatus('{l s='Badges guardadas correctamente.' mod='productbadges'}', 'success');
                } else {
                    showStatus('{l s='Error al guardar las badges.' mod='productbadges'}', 'danger');
                }
            })
            .catch(function () {
                saveBtn.disabled = false;
                showStatus('{l s='Error de conexión.' mod='productbadges'}', 'danger');
            });
        });
    }
}());
</script>
