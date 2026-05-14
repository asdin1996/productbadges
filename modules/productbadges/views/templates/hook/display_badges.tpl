{*
 * Template de visualización de badges sobre la imagen del producto.
 * Se renderiza como overlay posicionado en absoluto dentro del contenedor
 * de imagen del tema. Requiere position:relative en el contenedor padre.
 *
 * Variables esperadas:
 *   $productbadges_badges — array de badges a mostrar (ya limitado por CFG_MAX_BADGES)
 *
 * @author Asdin
 *}

{if $productbadges_badges}
    <div class="productbadges-wrapper">
        {foreach $productbadges_badges as $badge}
            <span
                class="productbadges-badge productbadges-{$badge.position|escape:'html':'UTF-8'}"
                style="
                    background-color: {$badge.background_color|escape:'html':'UTF-8'};
                    color: {$badge.text_color|escape:'html':'UTF-8'};
                "
            >
                {$badge.text|escape:'html':'UTF-8'}
            </span>
        {/foreach}
    </div>
{/if}
