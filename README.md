# 🥗 Nutrición

App web personal para llevar el control de la dieta: **productos** (alimentos) con
sus macros y precio, y **comidas** (platos) que agrupan productos con la cantidad
consumida. A partir de eso se calculan automáticamente, por producto y por comida,
las **calorías, proteínas y el costo**.

Incluye además una **planificación semanal** en formato calendario, con
arrastrar y soltar, para organizar qué comida va en cada momento del día
(desayuno, colaciones, almuerzo y cena) a lo largo de la semana.

## Índice

- [Características](#características)
- [Stack](#stack)
- [Requisitos previos](#requisitos-previos)
- [Instalación](#instalación)
- [Uso diario](#uso-diario)
- [Tests](#tests)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Convenciones](#convenciones)
- [Puertos](#puertos)
- [Roadmap](#roadmap)

## Características

- 📦 **Productos** — alimentos con macros por porción (calorías, proteínas,
  carbohidratos, grasas), precio de compra, categoría, unidad de medida, imagen y
  link de referencia opcionales.
- 🍽️ **Comidas** — platos reutilizables ("Arroz con pollo") que agrupan productos
  con la cantidad usada de cada uno; el costo y los macros del plato se calculan
  solos.
- 📅 **Planificación semanal** — grilla de 7 días x 5 momentos del día
  (desayuno, colación AM, almuerzo, colación PM, cena) donde se asignan comidas
  por drag & drop (o tocando, en móvil). Un mismo plato puede repetirse en
  distintos días sin duplicar datos.
- 💰 **Cálculo automático de costos y macros**, sin datos duplicados ni
  desincronizados: todo se deriva por *accessors*, nunca se persiste un total.
- 🇨🇱 Pensado para Chile: moneda CLP sin decimales, locale `es` y timezone
  `America/Santiago`.

## Stack

- [Laravel 13](https://laravel.com) + [Filament v5](https://filamentphp.com) (panel
  de administración).
- PHP 8.5, base de datos MariaDB 11.
- [Laravel Sail](https://laravel.com/docs/sail) (Docker) para desarrollo local.
- PHPUnit para tests.

## Requisitos previos

- [Docker](https://www.docker.com/) y Docker Compose.
- No se necesita PHP ni Composer instalados localmente: todo corre dentro de los
  contenedores de Sail.

## Instalación

```bash
# 1. Clonar el repo
git clone git@github.com:shercor/nitrifinanzas.git
cd nitrifinanzas

# 2. Copiar el archivo de entorno y generar la app key
cp .env.example .env

# 3. Instalar dependencias de PHP (usando la imagen de Composer, sin PHP local)
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  composer install --ignore-platform-reqs

# 4. Levantar los contenedores
export WWWUSER=$(id -u) WWWGROUP=$(id -g)
./vendor/bin/sail up -d

# 5. Generar la app key
./vendor/bin/sail artisan key:generate

# 6. Migrar y poblar la base de datos (crea el usuario admin y productos de ejemplo)
./vendor/bin/sail artisan migrate --seed

# 7. Enlazar el storage público (para las imágenes de productos)
./vendor/bin/sail artisan storage:link
```

Listo. La app queda disponible en **http://localhost:8080/admin**.

**Login por defecto:**

| Campo    | Valor                    |
|----------|---------------------------|
| Email    | `admin@nutricion.test`   |
| Password | `password`               |

> App de un solo usuario: no hay registro público ni multi-tenancy.

## Uso diario

```bash
# Levantar el proyecto
export WWWUSER=$(id -u) WWWGROUP=$(id -g)
./vendor/bin/sail up -d

# Apagar
./vendor/bin/sail down

# Ejecutar artisan / composer dentro del contenedor
./vendor/bin/sail artisan <comando>
./vendor/bin/sail composer <comando>

# Ver logs
./vendor/bin/sail logs -f
```

## Tests

```bash
./vendor/bin/sail artisan test
```

Cubren los cálculos de macros/costo (`CalculosTest`), la planificación semanal
(`PlanSemanalTest`) y un humo del panel de Filament (`AdminPanelTest`).

## Estructura del proyecto

```
app/
├── Filament/
│   ├── Pages/PlanificacionSemanal.php     # Página del calendario semanal (Livewire)
│   └── Resources/
│       ├── Productos/                     # CRUD de productos (Form/Table/Pages)
│       └── Comidas/                       # CRUD de comidas + relación con productos
├── Models/
│   ├── Producto.php
│   ├── Comida.php
│   ├── DetalleComida.php                  # Pivote: producto + cantidad dentro de una comida
│   └── PlanComida.php                     # Asigna una comida a una fecha + slot del día
resources/views/filament/pages/            # Vista + CSS del calendario semanal
database/
├── migrations/
└── seeders/                               # Seeders idempotentes (usuario admin, productos, comidas)
tests/Feature/
```

## Convenciones

- Nombres de tablas, columnas y modelos **en español**
  (`productos`, `comidas`, `detalle_comidas`, `plan_comidas`).
- Precio y macros se guardan por unidad de compra/porción; los totales
  (calorías, proteínas, costo) se **calculan al vuelo**, nunca se persisten.
- Los 5 momentos del día están centralizados en `PlanComida::SLOTS`, y la regla
  de un casillero por combinación fecha+slot la garantiza un índice único en la
  base de datos.

Ver [`CLAUDE.md`](CLAUDE.md) para el detalle completo de las decisiones de diseño.

## Puertos

Personalizados en `.env` para no chocar con otros proyectos corriendo en Docker
en la misma máquina. Si no hay conflicto, se pueden volver a los valores por
defecto de Sail.

| Servicio | Variable            | Host  | Contenedor |
|----------|---------------------|-------|------------|
| App      | `APP_PORT`          | 8080  | 80         |
| MariaDB  | `FORWARD_DB_PORT`   | 3310  | 3306       |
| Vite     | `VITE_PORT`         | 5175  | 5175       |

## Roadmap

- [ ] Widget de resumen semanal en el dashboard (gasto y calorías/proteínas de la semana).
- [ ] Gasto por categoría de producto.
