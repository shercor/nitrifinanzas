<?php

namespace App\Filament\Pages;

use App\Models\Comida;
use App\Models\PlanComida;
use BackedEnum;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class PlanificacionSemanal extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Plan semanal';

    protected static ?string $title = 'Planificación semanal';

    protected static ?int $navigationSort = -1;

    protected string $view = 'filament.pages.planificacion-semanal';

    protected Width|string|null $maxContentWidth = Width::Full;

    /** Nombres fijos: evitan depender de los datos de locale del sistema. */
    private const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    private const DIAS_CORTOS = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

    private const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    /** Lunes de la semana en pantalla, en formato Y-m-d. */
    public string $inicioSemana = '';

    // Estado del selector de comida (modal).
    public bool $mostrandoSelector = false;

    public ?string $fechaSeleccionada = null;

    public ?string $slotSeleccionado = null;

    public string $busqueda = '';

    /** Memo por request; al ser private no lo serializa Livewire. */
    private ?Collection $memoComidas = null;

    public function mount(): void
    {
        $this->inicioSemana = Carbon::today()->startOfWeek(Carbon::MONDAY)->toDateString();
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

    private function lunes(): Carbon
    {
        return Carbon::parse($this->inicioSemana)->startOfWeek(Carbon::MONDAY);
    }

    // ---------------------------------------------------------------- navegación

    public function semanaAnterior(): void
    {
        $this->inicioSemana = $this->lunes()->subWeek()->toDateString();
    }

    public function semanaSiguiente(): void
    {
        $this->inicioSemana = $this->lunes()->addWeek()->toDateString();
    }

    public function irAHoy(): void
    {
        $this->inicioSemana = Carbon::today()->startOfWeek(Carbon::MONDAY)->toDateString();
    }

    // ------------------------------------------------------------------ selector

    public function abrirSelector(string $fecha, string $slot): void
    {
        $this->fechaSeleccionada = $fecha;
        $this->slotSeleccionado = $slot;
        $this->busqueda = '';
        $this->mostrandoSelector = true;
    }

    public function cerrarSelector(): void
    {
        $this->mostrandoSelector = false;
        $this->fechaSeleccionada = null;
        $this->slotSeleccionado = null;
        $this->busqueda = '';
    }

    public function asignar(int $comidaId): void
    {
        if (blank($this->fechaSeleccionada) || blank($this->slotSeleccionado)) {
            return;
        }

        $this->asignarEn($this->fechaSeleccionada, $this->slotSeleccionado, $comidaId);
        $this->cerrarSelector();
    }

    // -------------------------------------------------------------- casilleros

    /** Ocupa un casillero; el índice único (user_id, fecha, slot) reemplaza lo que hubiera. */
    public function asignarEn(string $fecha, string $slot, int $comidaId): void
    {
        if (! array_key_exists($slot, PlanComida::SLOTS)) {
            return;
        }

        // Solo se puede asignar una comida visible: propia o universal.
        if (! Comida::whereKey($comidaId)->visiblesPara(auth()->id())->exists()) {
            return;
        }

        PlanComida::updateOrCreate(
            ['user_id' => auth()->id(), 'fecha' => $fecha, 'slot' => $slot],
            ['comida_id' => $comidaId],
        );
    }

    public function quitar(int $planId): void
    {
        PlanComida::whereKey($planId)->where('user_id', auth()->id())->delete();
    }

    /**
     * Mueve un casillero a otro. Si el destino está ocupado, se intercambian
     * (se permutan las comidas, nunca las filas, para no chocar con el índice único).
     * Con $copiar el origen se mantiene.
     */
    public function mover(int $planId, string $fecha, string $slot, bool $copiar = false): void
    {
        if (! array_key_exists($slot, PlanComida::SLOTS)) {
            return;
        }

        $plan = PlanComida::where('user_id', auth()->id())->find($planId);

        if (! $plan) {
            return;
        }

        if ($copiar) {
            $this->asignarEn($fecha, $slot, $plan->comida_id);

            return;
        }

        $destino = PlanComida::where('user_id', auth()->id())
            ->where('fecha', $fecha)
            ->where('slot', $slot)
            ->first();

        if ($destino && $destino->id === $plan->id) {
            return; // soltado sobre sí mismo
        }

        if ($destino) {
            $comidaDestino = $destino->comida_id;
            $destino->update(['comida_id' => $plan->comida_id]);
            $plan->update(['comida_id' => $comidaDestino]);

            return;
        }

        $plan->update(['fecha' => $fecha, 'slot' => $slot]);
    }

    // ------------------------------------------------------------- acciones día

    public function limpiarDia(string $fecha): void
    {
        $borradas = PlanComida::where('user_id', auth()->id())->where('fecha', $fecha)->delete();

        if ($borradas > 0) {
            Notification::make()
                ->title('Día vaciado')
                ->success()
                ->send();
        }
    }

    public function copiarASemanaSiguiente(): void
    {
        $inicio = $this->lunes();

        $planes = PlanComida::where('user_id', auth()->id())
            ->whereBetween('fecha', [
                $inicio->toDateString(),
                $inicio->copy()->addDays(6)->toDateString(),
            ])->get();

        if ($planes->isEmpty()) {
            Notification::make()
                ->title('No hay nada que copiar en esta semana')
                ->warning()
                ->send();

            return;
        }

        foreach ($planes as $plan) {
            PlanComida::updateOrCreate(
                [
                    'user_id' => auth()->id(),
                    'fecha' => $plan->fecha->copy()->addWeek()->toDateString(),
                    'slot' => $plan->slot,
                ],
                ['comida_id' => $plan->comida_id],
            );
        }

        Notification::make()
            ->title($planes->count().' comidas copiadas a la semana siguiente')
            ->success()
            ->send();
    }

    // ----------------------------------------------------------------- lectura

    /** Comidas disponibles (propias + universales), con lo necesario para los totales. */
    private function comidas(): Collection
    {
        return $this->memoComidas ??= Comida::query()
            ->visiblesPara(auth()->id())
            ->with('detalles.producto')
            ->orderBy('nombre')
            ->get();
    }

    /** Biblioteca para arrastrar a la grilla. */
    public function biblioteca(): Collection
    {
        return $this->comidas();
    }

    /** Lista del modal: filtrada por búsqueda y con las sugeridas para el slot primero. */
    public function comidasParaSelector(): Collection
    {
        $comidas = $this->comidas();

        if (filled($this->busqueda)) {
            $aguja = mb_strtolower($this->busqueda);
            $comidas = $comidas->filter(
                fn (Comida $c) => str_contains(mb_strtolower($c->nombre), $aguja)
            );
        }

        if (filled($this->slotSeleccionado)) {
            $comidas = $comidas->sortByDesc(
                fn (Comida $c) => $c->tipo === $this->slotSeleccionado ? 1 : 0
            );
        }

        return $comidas->values();
    }

    /**
     * Estructura completa de la semana para la vista: 7 días × 5 slots,
     * con los totales de cada día y de la semana.
     */
    public function datosSemana(): array
    {
        $inicio = $this->lunes();
        $hoy = Carbon::today()->toDateString();

        $planes = PlanComida::query()
            ->where('user_id', auth()->id())
            ->with('comida.detalles.producto')
            ->whereBetween('fecha', [
                $inicio->toDateString(),
                $inicio->copy()->addDays(6)->toDateString(),
            ])
            ->get()
            ->keyBy(fn (PlanComida $p) => $p->fecha->toDateString().'|'.$p->slot);

        $dias = [];
        $semana = ['calorias' => 0.0, 'proteinas' => 0.0, 'costo' => 0.0, 'asignadas' => 0];

        for ($i = 0; $i < 7; $i++) {
            $fecha = $inicio->copy()->addDays($i);
            $clave = $fecha->toDateString();

            $slots = [];
            $totales = ['calorias' => 0.0, 'proteinas' => 0.0, 'costo' => 0.0, 'asignadas' => 0];

            foreach (array_keys(PlanComida::SLOTS) as $slot) {
                $plan = $planes->get($clave.'|'.$slot);
                $slots[$slot] = $plan;

                if (! $plan) {
                    continue;
                }

                $totales['calorias'] += $plan->calorias;
                $totales['proteinas'] += $plan->proteinas;
                $totales['costo'] += $plan->costo;
                $totales['asignadas']++;
            }

            foreach (['calorias', 'proteinas', 'costo', 'asignadas'] as $k) {
                $semana[$k] += $totales[$k];
            }

            $dias[] = [
                'fecha' => $clave,
                'nombre' => self::DIAS[$i],
                'corto' => self::DIAS_CORTOS[$i],
                'numero' => $fecha->day,
                'mes' => self::MESES[$fecha->month - 1],
                'esHoy' => $clave === $hoy,
                'slots' => $slots,
                'totales' => $totales,
            ];
        }

        // Promedio diario contando solo los días que tienen algo planificado.
        $diasConPlan = collect($dias)->filter(fn (array $d) => $d['totales']['asignadas'] > 0)->count();

        $semana['diasConPlan'] = $diasConPlan;
        $semana['promedioCalorias'] = $diasConPlan > 0 ? $semana['calorias'] / $diasConPlan : 0.0;

        return ['dias' => $dias, 'semana' => $semana];
    }

    // ---------------------------------------------------------------- formato

    public function clp(float $valor): string
    {
        return '$'.number_format($valor, 0, ',', '.');
    }

    public function numero(float $valor, int $decimales = 0): string
    {
        return number_format($valor, $decimales, ',', '.');
    }
}
