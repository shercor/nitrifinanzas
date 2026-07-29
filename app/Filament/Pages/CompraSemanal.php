<?php

namespace App\Filament\Pages;

use App\Models\CompraOmision;
use App\Models\PlanComida;
use App\Models\Producto;
use BackedEnum;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Lista de compra de la semana: agrega los productos de todo lo planificado y
 * calcula cuántos paquetes hay que comprar y cuánto se gasta. El usuario puede
 * desmarcar lo que ya tiene en casa (se recuerda por semana en compra_omisiones).
 */
class CompraSemanal extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $navigationLabel = 'Compra semanal';

    protected static ?string $title = 'Compra semanal';

    protected static ?int $navigationSort = 0;

    protected string $view = 'filament.pages.compra-semanal';

    protected Width|string|null $maxContentWidth = Width::Full;

    private const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    /** Lunes de la semana en pantalla, en formato Y-m-d. */
    public string $inicioSemana = '';

    /** Memo por request; al ser private no lo serializa Livewire. */
    private ?array $memoLista = null;

    public function mount(): void
    {
        $this->inicioSemana = Carbon::today()->startOfWeek(Carbon::MONDAY)->toDateString();
    }

    private function lunes(): Carbon
    {
        return Carbon::parse($this->inicioSemana)->startOfWeek(Carbon::MONDAY);
    }

    public function getSubheading(): ?string
    {
        $inicio = $this->lunes();
        $fin = $inicio->copy()->addDays(6);

        return sprintf(
            '%d %s – %d %s %d',
            $inicio->day,
            self::MESES[$inicio->month - 1],
            $fin->day,
            self::MESES[$fin->month - 1],
            $fin->year,
        );
    }

    // ---------------------------------------------------------------- navegación

    public function semanaAnterior(): void
    {
        $this->inicioSemana = $this->lunes()->subWeek()->toDateString();
        $this->memoLista = null;
    }

    public function semanaSiguiente(): void
    {
        $this->inicioSemana = $this->lunes()->addWeek()->toDateString();
        $this->memoLista = null;
    }

    public function irAHoy(): void
    {
        $this->inicioSemana = Carbon::today()->startOfWeek(Carbon::MONDAY)->toDateString();
        $this->memoLista = null;
    }

    // ------------------------------------------------------------------ omisiones

    /** Marca / desmarca un producto de la compra de esta semana. */
    public function alternar(int $productoId): void
    {
        $omision = CompraOmision::where('user_id', auth()->id())
            ->where('inicio_semana', $this->inicioSemana)
            ->where('producto_id', $productoId)
            ->first();

        if ($omision) {
            $omision->delete();
        } else {
            // Solo tiene sentido omitir un producto presente en la lista de la semana.
            if (! $this->productosDeLaSemana()->contains($productoId)) {
                return;
            }

            CompraOmision::create([
                'user_id' => auth()->id(),
                'inicio_semana' => $this->inicioSemana,
                'producto_id' => $productoId,
            ]);
        }

        $this->memoLista = null;
    }

    /** Vuelve a marcar todo lo de la semana (borra las omisiones). */
    public function incluirTodos(): void
    {
        $borradas = CompraOmision::where('user_id', auth()->id())
            ->where('inicio_semana', $this->inicioSemana)
            ->delete();

        $this->memoLista = null;

        if ($borradas > 0) {
            Notification::make()->title('Se volvió a incluir todo')->success()->send();
        }
    }

    // ----------------------------------------------------------------- lectura

    /** IDs de los productos que aparecen en el plan de esta semana. */
    private function productosDeLaSemana(): Collection
    {
        return collect($this->lista())->pluck('id');
    }

    /**
     * Suma la cantidad necesaria de cada producto en todo lo planificado de la
     * semana y calcula, por producto, los paquetes a comprar, el gasto real
     * (paquetes completos) y el costo proporcional a lo consumido (referencia).
     *
     * @return array<int, array<string, mixed>>
     */
    public function lista(): array
    {
        if ($this->memoLista !== null) {
            return $this->memoLista;
        }

        $inicio = $this->lunes();

        $planes = PlanComida::query()
            ->where('user_id', auth()->id())
            ->with('comida.detalles.producto')
            ->whereBetween('fecha', [
                $inicio->toDateString(),
                $inicio->copy()->addDays(6)->toDateString(),
            ])
            ->get();

        // Acumula cantidad (en la unidad del producto) por producto.
        $porProducto = [];

        foreach ($planes as $plan) {
            foreach ($plan->comida?->detalles ?? [] as $detalle) {
                $producto = $detalle->producto;

                if (! $producto) {
                    continue; // producto eliminado: referencia rota
                }

                $porProducto[$producto->id] ??= ['producto' => $producto, 'cantidad' => 0.0];
                $porProducto[$producto->id]['cantidad'] += $detalle->cantidad;
            }
        }

        $omitidos = CompraOmision::where('user_id', auth()->id())
            ->where('inicio_semana', $this->inicioSemana)
            ->pluck('producto_id')
            ->all();

        $items = collect($porProducto)
            ->map(function (array $fila) use ($omitidos): array {
                /** @var Producto $p */
                $p = $fila['producto'];
                $cantidad = $fila['cantidad'];

                // Solo se puede comprar en paquetes completos.
                $paquetes = $p->cantidad_comprada > 0
                    ? (int) ceil($cantidad / $p->cantidad_comprada)
                    : 0;

                return [
                    'id' => $p->id,
                    'nombre' => $p->nombre,
                    'categoria' => $p->categoria,
                    'unidad' => $p->unidad,
                    'imagen' => $p->imagen
                        ? Storage::disk('public')->url($p->imagen)
                        : Producto::imagenPorDefectoUrl(),
                    'cantidad' => $cantidad,
                    'cantidad_comprada' => $p->cantidad_comprada,
                    'paquetes' => $paquetes,
                    'gasto_real' => $paquetes * $p->precio_total,
                    'costo_proporcional' => $p->costo_por_unidad * $cantidad,
                    'omitido' => in_array($p->id, $omitidos, true),
                ];
            })
            ->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        return $this->memoLista = $items;
    }

    /** Totales de la semana, contando solo lo que sigue marcado (a comprar). */
    public function resumen(): array
    {
        $items = collect($this->lista());
        $aComprar = $items->where('omitido', false);

        return [
            'gasto_real' => $aComprar->sum('gasto_real'),
            'costo_proporcional' => $aComprar->sum('costo_proporcional'),
            'paquetes' => $aComprar->sum('paquetes'),
            'a_comprar' => $aComprar->count(),
            'omitidos' => $items->where('omitido', true)->count(),
            'total' => $items->count(),
        ];
    }

    // ---------------------------------------------------------------- formato

    public function clp(float $valor): string
    {
        return '$'.number_format($valor, 0, ',', '.');
    }

    /** Cantidad con hasta 2 decimales, sin ceros de más (ej. 1200, 2,5). */
    public function cantidad(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 2, ',', '.'), '0'), ',');
    }
}
