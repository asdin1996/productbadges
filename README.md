# productbadges — Módulo PrestaShop 1.7

Módulo PrestaShop 1.7 para gestionar etiquetas visuales reutilizables en los productos del catálogo (p. ej. "NUEVO", "OFERTA", "EXCLUSIVO", "ÚLTIMAS UNIDADES").

---

## Requisitos

| Dependencia | Versión mínima | Verificar |
|---|---|---|
| PrestaShop | 1.7.8.x | Back office → Parámetros avanzados → Información |
| PHP | 7.4 | `php -v` |
| Composer | cualquiera | `composer --version` (solo para los tests) |
| MySQL / MariaDB | 5.7 / 10.3 | — |

---

## Inicio rápido

### 1. Clonar el repositorio

```bash
git clone https://github.com/asdin1996/productbadges.git
cd productbadges
```

### 2. Ejecutar los tests unitarios (sin PrestaShop)

Los tests no requieren ninguna instalación de PrestaShop ni base de datos.

```bash
composer install
composer test
```

Resultado esperado: **33 tests, 43 assertions, 0 failures**.

### 3. Copiar el módulo a PrestaShop

Copia el directorio `modules/productbadges/` dentro de la carpeta `modules/` de tu instalación de PrestaShop:

```bash
# Linux / macOS
cp -r modules/productbadges /ruta/a/prestashop/modules/

# Windows (PowerShell)
Copy-Item -Recurse modules\productbadges "C:\ruta\a\prestashop\modules\"
```

### 4. Instalar el módulo desde el back office

1. Accede al back office de PrestaShop.
2. Ve a **Módulos > Gestor de módulos**.
3. Busca **Product Badges**.
4. Haz clic en **Instalar**.

El módulo crea sus tres tablas (`ps_productbadges`, `ps_productbadges_lang`, `ps_productbadges_product`), registra los hooks necesarios y añade la pestaña **Product Badges** al menú de **Catálogo**.

### 5. Usar el módulo

- **Crear badges:** Catálogo → Product Badges → botón **Añadir**.
- **Asignar badges a productos:** en el listado de badges, botón **Asignar** junto a cada badge.
- **Configuración global:** Módulos → Gestor de módulos → Product Badges → **Configurar**.

### Desinstalar

Módulos → Gestor de módulos → Product Badges → **Desinstalar**.  
Se eliminan las tres tablas, todos los hooks y la pestaña de administración. No quedan rastros en la base de datos.

---

## Funcionalidades

### Gestión de badges
- Crear, editar y eliminar etiquetas desde el back office.
- Cada badge tiene: **texto** (traducible), **color de fondo** (hex), **color de texto** (hex), **posición** (esquina superior izquierda o derecha), estado **activo/inactivo**.

### Asignación a productos
- Asignar cualquier número de badges a cualquier producto (relación muchos a muchos).
- Una misma badge puede aplicarse a varios productos.

### Visualización en front office
- Las badges se renderizan como overlays posicionados en absoluto sobre la imagen del producto.
- Se muestran en: listado de categoría, resultados de búsqueda, página de inicio (si el tema activo soporta el hook) y ficha de producto.

### Configuración global
- Activar o desactivar el módulo de forma global.
- Controlar de forma independiente la visualización en listados y en fichas de producto.
- Establecer un número máximo de badges visibles por producto.

### Multilenguaje
- El texto de la badge se almacena por idioma activo (patrón estándar de tabla `_lang` en PrestaShop).
- Soporte mínimo para `es` e `en`.

### Multitienda
- El módulo no rompe en una instalación multitienda.
- Las badges son globales (no por tienda) en esta versión — ver [Supuestos](#supuestos).

---

## Decisiones técnicas

### ObjectModel para la entidad badge
La clase `ProductBadge` extiende `ObjectModel`. Esto proporciona gestión automática de multilenguaje mediante `$definition['multilang'] = true` y la tabla `_lang`, validación de formularios integrada con `HelperForm` y una separación clara entre datos y lógica de controlador.

### AdminProductBadgesController para todo el CRUD
Toda la lógica del back office (listado, alta/edición, borrado, asignación a productos) reside en `AdminProductBadgesController`, usando `HelperList` y `HelperForm`. El fichero principal `productbadges.php` delega en este controlador a través de `getAdminLink()` y no contiene ningún renderizado de listas ni formularios.

### Sin dependencias de Composer
El autoloader de PrestaShop 1.7 es suficiente para las necesidades de este módulo. Evitar Composer mantiene el módulo autocontenido y elimina problemas de resolución de dependencias en entornos de hosting compartido.

### CSS/JS cargados solo donde se necesitan
Los assets se registran dentro de los callbacks de los hooks correspondientes, no de forma global, para evitar cargarlos en todas las páginas.

### Validación de colores en el servidor
Los inputs de color hex se validan con una expresión regular (`/^#[0-9A-Fa-f]{6}$/`) antes de almacenarse. Los valores no válidos son rechazados con un mensaje de error visible.

### pSQL() y sentencias preparadas
Todos los valores introducidos por el usuario se sanitizan con `pSQL()` antes de interpolarse en consultas. Todos los parámetros de tipo `id` se castean a `(int)` antes de usarse.

---

## Supuestos

- **Multitienda — badges globales:** Las badges y las asignaciones a productos son compartidas entre todas las tiendas. El módulo no rompe en un contexto multitienda, pero no se admiten conjuntos de badges específicos por tienda en esta versión.
- **Disponibilidad de hooks en el tema:** La visualización en la página de inicio y en los resultados de búsqueda depende de que el tema activo haya incluido `{hook h='displayProductListingActions'}` o equivalente. El tema Classic (incluido con PrestaShop 1.7) sí lo soporta.
- **Sin endpoint REST / webservice:** La gestión de badges es exclusivamente desde el back office.
- **Tests unitarios acotados al modelo:** La suite cubre `ProductBadge` (la única clase con lógica propia). Los flujos de back office y renderizado de front office se han verificado manualmente; requieren una instalación real de PrestaShop para ser cubiertos por tests de integración.

---

## Qué se ha dejado fuera

| Funcionalidad | Motivo |
|---|---|
| Configuración de badges por tienda | Fuera del alcance del presupuesto de tiempo; las badges globales cumplen el requisito de no romper en multitienda |
| Endpoint REST / webservice | No requerido en el enunciado |
| Tests de integración / E2E | Requieren instalación real de PrestaShop; fuera del alcance de un entorno sin servidor |
| Programación de badges por fecha (inicio/fin) | No está en el enunciado; sería el siguiente paso natural |
| Ordenación por arrastrar y soltar en la asignación por producto | Deseable, no requerido |

---

## Estructura de ficheros

```
modules/
└── productbadges/
    ├── productbadges.php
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
    │   │   ├── admin/
    │   │   └── hook/
    │   ├── css/
    │   │   └── productbadges.css
    │   └── js/
    │       └── productbadges.js
    └── translations/
        ├── es.php
        └── en.php
```

---

## Entorno de desarrollo con Claude Code

El proyecto incluye configuración completa para Claude Code CLI en el directorio `.claude/`.

### Agentes disponibles

| Agente | Fichero | Propósito |
|---|---|---|
| `calidad-codigo` | `.claude/agents/calidad-codigo.md` | Revisa un fichero PHP y emite un informe de seguridad, convenciones y calidad con puntuación |
| `unit-tests` | `.claude/agents/unit-tests.md` | Genera tests unitarios PHPUnit para una clase PHP, incluyendo stubs de PS y casos límite |

### Comandos slash

Disponibles dentro del chat de Claude Code (requiere reiniciar la sesión tras clonar el repositorio).

#### `/revisar`

Definido en `.claude/commands/revisar.md`. Invoca el agente `calidad-codigo` sobre un fichero concreto:

```
/revisar modules/productbadges/classes/ProductBadge.php
```

El argumento que escribas tras `/revisar` se pasa automáticamente al agente mediante la variable `$ARGUMENTS`. Sin argumento, el agente revisa los ficheros `.php` modificados en el último commit.

El comando **no se ejecuta en el terminal del sistema** — se escribe directamente en el chat de Claude Code, igual que cualquier otro mensaje.

### Hook automático de sintaxis

Configurado en `.claude/settings.json`. Se dispara automáticamente al guardar cualquier fichero `.php`:

- Ejecuta `php -l` para validar la sintaxis
- Notifica a Claude Code que invoque `/revisar` si se detectan problemas

No requiere `jq` ni dependencias externas — usa PHP como parser JSON, coherente con el stack del proyecto.

---

## Licencia

Entregado como parte de una evaluación técnica para Blinders Group. No se concede licencia para redistribución.
