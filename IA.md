# Uso de IA en este proyecto

## 1. Herramientas utilizadas

| Herramienta | Versión / Modelo | Modo de uso | Aprox. % del trabajo |
|---|---|---|---|
| Claude Code CLI | claude-sonnet-4-6 | Terminal en VS Code | 80% |
| Ninguna | — | Yo mismo, sin IA | 20% |

## 2. Configuración del proyecto

### CLAUDE.md
Sí. Ver [CLAUDE.md](CLAUDE.md). Contiene convenciones de PrestaShop, requisitos de seguridad, flujo de commits y referencia a los agentes.

### settings.json u otra configuración equivalente
No se modificaron permisos ni modelo activo. Se usó la configuración por defecto de Claude Code.

## 3. Skills personalizadas

Ninguna. No se usaron skills de comunidad ni propias.

## 4. Slash commands personalizados

Ninguno.

## 5. Sub-agentes invocados

Se usaron sub-agentes dentro del flujo de desarrollo:

- **calidad-codigo** (`.claude/agents/calidad-codigo.md`): revisión de `ProductBadge.php` antes del commit. Detectó dos errores críticos (ver sección 8).
- **unit-tests** (`.claude/agents/unit-tests.md`): generación de la suite de tests unitarios para `ProductBadge.php`.

## 6. MCPs (Model Context Protocol)

| MCP | Para qué lo usaste | ¿Qué te aportó? |
|---|---|---|
| filesystem | — | No se usó |
| github | — | No se usó |
| context7 | — | No se usó; con más tiempo lo habría usado para verificar los hooks exactos de PS 1.7.8.x y evitar suposiciones sobre `displayProductListingActions` |

## 7. Prompts importantes

### Prompt 1
- **Herramienta:** Claude Code CLI
- **Prompt:** "Vamos a desarrollar el módulo productbadges para PrestaShop 1.7.8.11 siguiendo 
estas condiciones:

- PHP 7.4, sin Composer, sin librerías JS externas
- Convenciones estrictas de PS: pSQL(), _DB_PREFIX_, ObjectModel, HelperForm/HelperList, 
  hooks registrados y desregistrados en install()/uninstall()

Antes de empezar configura el proyecto con:
1. Un agente calidad-codigo en .claude/agents/ que revise seguridad y 
   convenciones PS tras cada fichero PHP, con /revisar como slash command
2. Un agente unit-tests en .claude/agents/ que genere tests PHPUnit 9 
   con stubs de PS sin instalación activa, con /testear como slash command"
- **Qué generó:** Toda la estructura del proyecto, los ficheros de agentes, y el arranque del flujo de desarrollo por commits.
- **Qué hice con el output:** Acepté la estructura propuesta y fui aprobando

### Prompt 2
- **Herramienta:** Claude Code CLI (sub-agente calidad-codigo)
- **Prompt:** Revisión de `ProductBadge.php` antes del commit.
- **Qué generó:** Informe de calidad con 2 errores críticos y 7 advertencias. Puntuación 7/10.
- **Qué hice con el output:** Corregí los dos errores críticos (prefijo de tabla y saneado del array) y apliqué la advertencia sobre transacciones antes de hacer el commit.

### Prompt 3
- **Herramienta:** Claude Code CLI (sub-agente unit-tests)
- **Prompt:** Generación de tests unitarios para `ProductBadge.php`.
- **Qué generó:** `tests/bootstrap.php`, `tests/Unit/ProductBadgeTest.php`, `composer.json` y `phpunit.xml` con 20 métodos de test.
- **Qué hice con el output:** Revisé cada test manualmente para verificar que los asserts son correctos y que los mocks reflejan el comportamiento real de la implementación.

## 8. Errores de la IA que detecté

### Error 1 — Tablas sin `_DB_PREFIX_` en `delete()` e `insert()`
- **Qué generó la IA (mal):** En `assignToProduct` y `deleteProductAssignments` usó `Db::getInstance()->delete('productbadges_product', ...)` sin el prefijo.
- **Por qué estaba mal:** `Db::delete()` e `Db::insert()` en PS 1.7 **no añaden el prefijo automáticamente** (a diferencia de `executeS` donde lo añades tú con la constante). Sin prefijo la tabla no existe y la operación falla silenciosamente en producción.
- **Cómo lo corregiste:** Cambiado a `_DB_PREFIX_ . 'productbadges_product'` en ambos métodos.

### Error 2 — `$badgeIds` sin saneado previo al bucle
- **Qué generó la IA (mal):** El bucle `foreach ($badgeIds as $idBadge)` casteaba con `(int)` dentro pero no filtraba el array antes de iterar. Un valor `"texto"` se convierte en `0` y se insertaría silenciosamente.
- **Por qué estaba mal:** Insertar un ID `0` en la tabla de relaciones es un dato corrupto que puede bloquear asignaciones futuras y es difícil de detectar en producción.
- **Cómo lo corregiste:** Añadido `$badgeIds = array_filter(array_map('intval', $badgeIds))` antes del bucle para descartar cualquier valor que no sea un entero positivo.

### Error 3 — `assignToProduct` sin transacción
- **Qué generó la IA (mal):** El primer borrador de la función hacía `delete` e `insert` como operaciones independientes.
- **Por qué estaba mal:** Si el `insert` falla después del `delete`, el producto queda sin ninguna badge asignada sin que se haya producido ningún error visible.
- **Cómo lo corregiste:** Envuelto en `START TRANSACTION` / `COMMIT` / `ROLLBACK` explícitos usando `Db::getInstance()->execute()`.

## 9. Partes que NO usé IA

- **Revisión final de los tests:** Verifiqué manualmente que cada `expects($this->exactly(N))` coincide con las llamadas reales de la implementación (especialmente en el flujo de transacciones de `assignToProduct`).
- **Decisión sobre la posición de las badges:** Opté por no usar una override de template y confiar en CSS + el hook `displayProductListingActions`. Esto lo decidí yo basándome en conocimiento del tema Classic de PS 1.7.
- **Estructura de los commits:** El orden y el contenido de cada commit fue decisión mía, no delegada a la IA.

## 10. Reflexión final

- **¿Qué te ahorró la IA?** El scaffolding inicial (estructura de ficheros, convenciones de `ObjectModel`, `HelperForm`, `HelperList`) que de otro modo requeriría 30-40 minutos. También la generación de los tests unitarios, que en un módulo PS suelen ser tediosos por los stubs necesarios.
- **¿En qué me entorpeció o me llevó por mal camino?** El olvido del prefijo de tabla en `delete()`/`insert()` es un error clásico de la IA con PrestaShop que habría pasado a producción si no se revisa. También generó demasiados comentarios en el código en el primer borrador, que tuve que limpiar.
- **¿Qué cambiaría de mi flujo?** Activaría el MCP de context7 con la documentación oficial de PrestaShop desde el principio para evitar suposiciones sobre APIs y hooks.
