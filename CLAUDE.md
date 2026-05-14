# CLAUDE.md — productbadges (Módulo PrestaShop 1.7)
## Contexto del proyecto

Módulo PrestaShop 1.7 llamado `productbadges`, desarrollado como prueba técnica para Blinders Group.
Plataforma objetivo: **PrestaShop 1.7.8.11**, PHP 7.4 / 8.1.

El módulo permite a los gestores de tienda crear etiquetas visuales (p. ej. "NUEVO", "OFERTA", "EXCLUSIVO") y asignarlas a productos del catálogo. Las badges se renderizan como overlays sobre la imagen del producto.

## Estructura del repositorio

```
modules/
└── productbadges/
    ├── productbadges.php          ← Clase principal del módulo
    ├── config.xml
    ├── logo.png
    ├── sql/
    │   ├── install.php
    │   └── uninstall.php
    ├── controllers/
    │   └── admin/
    │       └── AdminProductBadgesController.php
    ├── views/
    │   ├── templates/
    │   ├── css/
    │   └── js/
    └── translations/
```

## Convenciones de PrestaShop — seguir siempre

- Usar `Db::getInstance()->execute(pSQL(...))` o sentencias preparadas. Nunca interpolación directa en SQL.
- Escapar la salida en plantillas Smarty con `{$var|escape:'html':'UTF-8'}`. Nunca `{$var}` sin escapar para datos del usuario.
- Usar `$this->l('texto')` para cada cadena visible en back office o front office.
- Usar `_DB_PREFIX_` en todos los nombres de tabla.
- Registrar y desregistrar hooks en `install()` / `uninstall()`. Eliminar todas las tablas propias en `uninstall()`. Desregistrar las pestañas de administración en `uninstall()`.
- `bootstrap = true` en el fichero principal del módulo.
- El nombre de la clase del módulo debe coincidir exactamente con el nombre del directorio (`Productbadges`).
- La lógica CRUD del back office va en `AdminProductBadgesController`, no en `productbadges.php`.
- Cargar CSS/JS solo en las páginas donde se necesitan (`registerStylesheet` / `registerJavascript` dentro del hook correspondiente, comprobando el controlador activo).
- Usar `ObjectModel` para la entidad badge y la tabla de relación producto-badge.
- Multitienda: usar comprobaciones `Shop::isFeatureActive()` donde corresponda; no hardcodear el ID de tienda.
- Multilenguaje: el texto de la badge se almacena por idioma en una tabla `_lang` (patrón estándar de PS).

## Funcionalidades a implementar

### Back office
- [ ] CRUD de badges (listado + formulario alta/edición) mediante `AdminProductBadgesController` con `HelperList` + `HelperForm`.
- [ ] Campos: texto (multilenguaje), color de fondo (hex), color de texto (hex), posición (`top-left` | `top-right`), toggle activo/inactivo.
- [ ] Pantalla de asignación de badges a productos (relación muchos a muchos).
- [ ] Pantalla de configuración del módulo (`getContent()`): activar globalmente, mostrar en listados, mostrar en ficha de producto, número máximo de badges por producto.

### Front office
- [ ] `hookDisplayProductListingActions` (o equivalente) — badges en categoría y búsqueda.
- [ ] Hook de nivel de imagen en la ficha de producto.
- [ ] Respetar los flags de configuración (mostrar en listado / mostrar en ficha).
- [ ] CSS con overlay posicionado sobre la imagen del producto (`position: absolute`).

### Base de datos (creada al instalar, eliminada al desinstalar)
- `ps_productbadges` — definiciones de badges
- `ps_productbadges_lang` — textos multilenguaje
- `ps_productbadges_product` — tabla join muchos a muchos (badge_id, product_id)

## Requisitos de seguridad (no negociables)

- Todos los inputs del usuario (texto, colores, IDs) sanitizados con `pSQL()` antes de llegar a la BD.
- Los valores de color validados como hex válidos en el servidor antes de almacenar.
- Sin `eval()`, sin `system()`, sin `include`/`require` dinámico con datos del usuario.
- CSRF: confiar en el sistema de tokens de PrestaShop; no deshabilitarlo.
- Toda la salida en plantillas Smarty escapada.

## Estilo de código

- Compatible con PHP 7.4 (sin union types, sin named arguments, sin match expressions salvo que el objetivo sea 8.1+).
- Sin dependencias de Composer salvo justificación.
- Sin librerías JS externas más allá de jQuery (ya cargado por PrestaShop).
- Funciones cortas y con una sola responsabilidad. Sin código comentado.
- Preferir type hints explícitos en las firmas de función.

## Flujo de trabajo

1. Configuración inicial (`.gitignore`, `config.xml`, agentes)
2. Scripts SQL (`sql/install.php`, `sql/uninstall.php`)
3. Modelo de datos (`classes/ProductBadge.php`)
4. Clase principal (`productbadges.php`)
5. Controlador de administración (`AdminProductBadgesController.php`)
6. Templates de administración
7. Templates de front office y hooks
8. Assets CSS y JS
9. Traducciones
10. Tests unitarios

## Agentes disponibles en .claude/agents/

| Agente | Fichero | Cuándo invocarlo |
|---|---|---|
| Calidad de código | `calidad-codigo.md` | Tras escribir o modificar cualquier fichero PHP |
| Tests unitarios | `unit-tests.md` | Tras completar una clase o método nuevo |

## Comandos útiles durante el desarrollo

```powershell
# Limpiar caché de PrestaShop (desde la raíz de PS)
php bin/console cache:clear

# Comprobar sintaxis PHP de un fichero
php -l modules/productbadges/productbadges.php
```

## Qué evitar

- No mezclar lógica de administración en `productbadges.php` más allá de la delegación en `getContent()`.
- No hardcodear IDs de tienda o de idioma.
- No dejar hooks, tablas ni pestañas de administración huérfanas tras la desinstalación.
- No usar `Tools::getValue()` sin sanitizar el resultado antes de las consultas a BD.
