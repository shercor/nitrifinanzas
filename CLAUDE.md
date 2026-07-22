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
  `detalle_comidas`).
- Localización chilena: locale `es`, timezone `America/Santiago`, dinero en **CLP sin
  decimales** (ej. `$6.990`). El formato CLP se hace con `->money('CLP', locale: 'es_CL')`
  en las columnas de Filament.

## Decisiones de diseño

- **Precio actual único** por producto (sin historial de compras). Se guarda lo pagado
  (`precio_total`) por una `cantidad_comprada`.
- Macros y precio se guardan **por una cantidad de referencia** (`porcion_nutricional`).
  Calorías, proteínas y costo de cada porción y de cada comida se **CALCULAN** con
  accessors (`app/Models/*.php`), **no se persisten**.
- `categoria` del producto = qué ES el alimento (proteína, carbohidrato…), una sola por
  producto y **nullable**. La ocasión de uso la da la comida (`tipo`), no el producto.
- App de **un solo usuario**: `User` implementa `FilamentUser::canAccessPanel()` (devuelve
  `true`); solo existe el admin. No hay multi-tenancy.

## Estructura Filament v5

Cada recurso vive en `app/Filament/Resources/<Recurso>/` y separa:
- `Schemas/<Recurso>Form.php` — el formulario.
- `Tables/<Recurso>Table.php` — la tabla.
- `Pages/` — List/Create/Edit.
- `RelationManagers/` — p. ej. `DetallesRelationManager` (productos de una comida).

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
