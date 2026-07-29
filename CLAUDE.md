# Proyecto: App de nutrición

App web personal para registrar la dieta: **productos** (alimentos) con sus macros y
precio, y **comidas** (ocasiones) que agrupan productos con la cantidad consumida.
A partir de eso se calculan, por producto y por comida, calorías, proteínas y costo.

## Stack

- **Laravel 13** + **Filament v5** (panel de administración en `/admin`).
- **Docker vía Laravel Sail**, base de datos **MariaDB 11**, PHP **8.5**.
- Todo comando de PHP/Composer/Artisan se corre con `./vendor/bin/sail`.

## Cómo levantar / usar

```bash
# Levantar (exporta WWWUSER/WWWGROUP para que los archivos no queden como root)
export WWWUSER=$(id -u) WWWGROUP=$(id -g)
./vendor/bin/sail up -d

# Migrar + seed (crea el admin y productos de ejemplo)
./vendor/bin/sail artisan migrate --seed

# Tests
./vendor/bin/sail artisan test
```

- Panel: **http://localhost:8080/admin**
- Login: **admin@nutricion.test** / **password**

### Puertos (personalizados para no chocar con otros contenedores del equipo)

Definidos en `.env`. Si no hay conflicto, puedes volver a los por defecto de Sail.

| Servicio        | Host  | Contenedor |
|-----------------|-------|------------|
| App (`APP_PORT`)| 8080  | 80         |
| MariaDB (`FORWARD_DB_PORT`) | 3310 | 3306 |
| Vite (`VITE_PORT`) | 5175 | 5175   |

## Convenciones

- Nombres de tablas, columnas y modelos **en español** (`productos`, `comidas`,
  `detalle_comidas`, `plan_comidas`).
- Localización chilena: locale `es`, timezone `America/Santiago`, dinero en **CLP sin
  decimales** (ej. `$6.990`). El formato CLP se hace con `->money('CLP', locale: 'es_CL')`
  en las columnas de Filament.

## Decisiones de diseño

- **Precio actual único** por producto (sin historial de compras). Se guarda lo pagado
  (`precio_total`) por una `cantidad_comprada`.
- Macros (`calorias`, `proteinas`, `carbohidratos`, `grasas`) se guardan **directamente
  por una porción** (`tamano_porcion`), sin cantidad de referencia intermedia — evita el
  doble factor de escala que causaba resultados incorrectos. El precio sí usa una base
  distinta (`precio_total` / `cantidad_comprada`, ver más abajo). Calorías, proteínas y
  costo de cada detalle y de cada comida se **CALCULAN** con accessors
  (`app/Models/*.php`), **no se persisten**.
- `categoria` del producto = qué ES el alimento (proteína, carbohidrato…), una sola por
  producto y **nullable**. La ocasión de uso la da el slot del plan, no el producto.
- Una **comida es un plato reutilizable con nombre** ("Arroz con pollo") y **no tiene
  fecha**: la fecha vive en `plan_comidas`, que la referencia en un día + slot. Así el
  mismo plato se repite en varios días sin duplicar datos. `comidas.tipo` quedó como
  **momento sugerido opcional**: solo ordena las sugerencias del selector; el momento
  real lo define el `slot`.
- Los 5 momentos del día están en `PlanComida::SLOTS` (`desayuno`, `colacion_am`,
  `almuerzo`, `colacion_pm`, `cena`). La regla "1 desayuno, 1 almuerzo, 1 once/cena y
  2 colaciones" **la garantiza la base de datos** con el índice único
  `(user_id, fecha, slot)`, no la UI. El índice es **por usuario**: cada persona tiene su
  propio casillero de cada día+slot.
- `PlanComida::fecha` usa un `Attribute` propio que guarda `Y-m-d`, **no** el cast `date`
  de Eloquent: ese escribiría `Y-m-d H:i:s`, que MariaDB trunca pero SQLite (los tests)
  guarda literal, rompiendo el índice único y las búsquedas por fecha.
- Al mover un casillero sobre otro ocupado se **permutan los `comida_id`**, nunca las
  filas: mover filas chocaría con el índice único `(user_id, fecha, slot)`.
- App **multiusuario con contenido propio + universal**: `productos`, `comidas` y
  `plan_comidas` tienen `user_id`. En productos y comidas es **nullable**: `NULL` = ítem
  **universal** (sin dueño, visible para todos — ej. huevo, manzana; así los siembra el
  seeder, que corre sin sesión). Los planes **siempre** tienen dueño (no hay planes
  universales). El registro es **público** (`->registration()` en el panel); cualquiera
  crea su cuenta. `canAccessPanel()` sigue devolviendo `true` (no hay roles). No hay
  multi-tenancy de Filament: el aislamiento se hace por consulta, no por tenant.
  - **Dueño automático:** el trait `App\Models\Concerns\PerteneceAUsuario` (en `Producto` y
    `Comida`) asigna `user_id = auth()->id()` al crear si hay sesión, expone `usuario()`,
    `esUniversal()` y el scope `visiblesPara($userId)` (lo propio **+** lo universal).
    `PlanComida` hace lo mismo en su `booted()` pero sin universal.
  - **Solo lectura de lo universal:** `ProductoPolicy` / `ComidaPolicy` — `view` permite lo
    propio y lo universal; `update`/`delete` **solo lo propio**. Filament oculta los botones
    de editar/borrar en los universales automáticamente (auto-discovery de policies).
  - **Scoping:** `ProductoResource`/`ComidaResource::getEloquentQuery()`, el selector de
    productos del `DetallesRelationManager` y **todas** las consultas de
    `PlanificacionSemanal` filtran por `visiblesPara(auth()->id())` / `user_id`.
- `imagen` y `link_referencia` en `productos` son **opcionales**. La imagen se sube al
  disco `public` (`storage/app/public/productos`, requiere `storage:link`) y se recorta a
  cuadrado en el editor de Filament (`imageAspectRatio('1:1')` +
  `automaticallyOpenImageEditorForAspectRatio()`); en las tablas se muestra con
  `ImageColumn` (`object-fit: cover` por defecto en Filament, nunca se estira). Si no hay
  imagen, se usa `Producto::imagenPorDefectoUrl()` — punto único de extensión para cuando
  se agreguen íconos predeterminados seleccionables. `link_referencia` se abre solo tras
  confirmar en un modal (`Action::requiresConfirmation()` en `ProductosTable`), avisando
  que se sale del sitio.

## Estructura Filament v5

Cada recurso vive en `app/Filament/Resources/<Recurso>/` y separa:
- `Schemas/<Recurso>Form.php` — el formulario.
- `Tables/<Recurso>Table.php` — la tabla.
- `Pages/` — List/Create/Edit.
- `RelationManagers/` — p. ej. `DetallesRelationManager` (productos de una comida).

La **planificación semanal** no es un recurso sino una página Livewire:
`app/Filament/Pages/PlanificacionSemanal.php` +
`resources/views/filament/pages/planificacion-semanal.blade.php`.

La **compra semanal** es otra página Livewire (`app/Filament/Pages/CompraSemanal.php` +
`resources/views/filament/pages/compra-semanal.blade.php`, CSS propio con prefijo
`.cs-*`). Agrega los productos de todo lo planificado de la semana (del usuario actual) y
calcula, por producto:
- **cantidad necesaria** (suma de `detalle.cantidad`),
- **paquetes a comprar** = `ceil(cantidad / cantidad_comprada)` (solo se compra entero),
- **gasto real** = `paquetes × precio_total` (lo que pagas en el super),
- **costo consumido** = `cantidad × costo_por_unidad` (proporcional, de referencia).

El usuario **desmarca** con checkbox lo que ya tiene en casa; eso se **recuerda por
semana** en la tabla `compra_omisiones` (`user_id` + `inicio_semana` (lunes, `Y-m-d`) +
`producto_id`, único). Una fila = producto omitido esa semana; su ausencia = a comprar.
`CompraOmision::inicio_semana` usa el mismo `Attribute` `Y-m-d` que `PlanComida::fecha`,
por el mismo motivo (SQLite en los tests). Los totales suman solo lo que sigue marcado.

El panel **no tiene un tema Filament propio**, así que el CSS compilado de Filament no
incluye utilidades de Tailwind arbitrarias (`grid-cols-7` y compañía no existen ahí). Por
eso la vista del plan trae su **CSS plano propio** con prefijo `.ps-*` y variables que
cambian bajo `.dark`. Si algún día se agrega un tema (`make:filament-theme`), ese CSS se
puede migrar a utilidades.

El drag & drop usa la **API nativa de HTML5** con Alpine (sin librerías): arrastrar mueve,
con <kbd>Alt</kbd>/<kbd>Ctrl</kbd> copia. En móvil no hay arrastre — la grilla se cambia
por una lista apilada por día y se asigna tocando (`@media (max-width: 900px)`).

Las opciones de los `Select` (categorías, unidades, tipos) están centralizadas como
constantes en los modelos: `Producto::CATEGORIAS`, `Producto::UNIDADES`, `Comida::TIPOS`.

## Buenas prácticas aplicadas (y desvíos respecto del brief original)

- **Bootstrap sin PHP local:** el proyecto se creó con la imagen Docker `composer`
  (no había PHP/Composer en la máquina).
- **Driver `mariadb`** (nativo de Laravel 11+) en vez de `mysql`.
- **`$fillable` explícito** en los modelos en vez de `$guarded = []` (seguridad de mass
  assignment).
- **`$casts` numéricos** en los modelos y **guardas contra división por cero / producto
  ausente** en los accessors.
- **Eager loading** para evitar N+1: `ComidaResource::getEloquentQuery()` y las tablas
  cargan `detalles.producto` / `producto`.
- **Índices** en `productos.categoria` y `comidas.fecha` (consultas por categoría / semana).
- **Tests en PHPUnit nativo** (sin agregar Pest, respetando "no agregar paquetes extra").
  Cubren los cálculos (3) y un humo del panel de Filament (4).
- **Seeders idempotentes** (`updateOrCreate` / `firstOrCreate`).

## Mejoras siguientes (opcional)

- Widget de resumen semanal en el dashboard: gasto y calorías/proteínas de la semana.
- Gasto por categoría (agrupar el costo de los detalles por `producto.categoria`).
