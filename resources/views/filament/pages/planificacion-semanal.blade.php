@php
    use App\Models\PlanComida;

    $datos = $this->datosSemana();
    $dias = $datos['dias'];
    $semana = $datos['semana'];
    $slots = PlanComida::SLOTS;
    $slotsCortos = PlanComida::SLOTS_CORTOS;
    $biblioteca = $this->biblioteca();
@endphp

<x-filament-panels::page>
    <style>
        .plan-semanal {
            --ps-borde: #e4e4e7;
            --ps-borde-fuerte: #d4d4d8;
            --ps-fondo: #ffffff;
            --ps-fondo-2: #fafafa;
            --ps-texto: #18181b;
            --ps-texto-2: #71717a;
            --ps-acento: #d97706;
            --ps-acento-fondo: #fffbeb;
            --ps-acento-borde: #fcd34d;
            --ps-hoy: #fef3c7;
        }

        .dark .plan-semanal {
            --ps-borde: #3f3f46;
            --ps-borde-fuerte: #52525b;
            --ps-fondo: #27272a;
            --ps-fondo-2: #1f1f23;
            --ps-texto: #fafafa;
            --ps-texto-2: #a1a1aa;
            --ps-acento: #fbbf24;
            --ps-acento-fondo: #3b2c09;
            --ps-acento-borde: #a16207;
            --ps-hoy: #3f2d0a;
        }

        .plan-semanal { color: var(--ps-texto); }
        .plan-semanal * { box-sizing: border-box; }

        /* ---------------------------------------------------------- barra */
        .ps-barra {
            display: flex; flex-wrap: wrap; align-items: center;
            justify-content: space-between; gap: .75rem; margin-bottom: 1rem;
        }
        .ps-nav { display: flex; align-items: center; gap: .375rem; }
        .ps-btn {
            border: 1px solid var(--ps-borde); background: var(--ps-fondo);
            color: var(--ps-texto); border-radius: .5rem; padding: .4rem .7rem;
            font-size: .8rem; font-weight: 500; cursor: pointer; line-height: 1.2;
        }
        .ps-btn:hover { background: var(--ps-acento-fondo); border-color: var(--ps-acento-borde); }
        .ps-btn--icono { padding: .4rem .6rem; font-size: .9rem; }
        .ps-rango { font-size: .85rem; color: var(--ps-texto-2); padding: 0 .4rem; white-space: nowrap; }

        .ps-resumen { display: flex; flex-wrap: wrap; gap: .5rem; }
        .ps-stat {
            border: 1px solid var(--ps-borde); background: var(--ps-fondo);
            border-radius: .5rem; padding: .35rem .7rem; min-width: 6rem;
        }
        .ps-stat b { display: block; font-size: .95rem; font-weight: 600; line-height: 1.3; }
        .ps-stat span {
            display: block; font-size: .65rem; color: var(--ps-texto-2);
            text-transform: uppercase; letter-spacing: .04em;
        }

        /* --------------------------------------------------------- grilla */
        .ps-scroll { overflow-x: auto; padding-bottom: .5rem; }
        .ps-grid {
            display: grid;
            grid-template-columns: 6rem repeat(7, minmax(10rem, 1fr));
            gap: .375rem;
            min-width: 80rem;
        }

        .ps-esquina { }
        .ps-dia-cab {
            text-align: center; padding: .45rem .3rem; border-radius: .5rem;
            background: var(--ps-fondo-2); border: 1px solid var(--ps-borde);
            position: relative;
        }
        .ps-dia-cab--hoy { background: var(--ps-hoy); border-color: var(--ps-acento-borde); }
        .ps-dia-cab b { display: block; font-size: .8rem; font-weight: 600; }
        .ps-dia-cab span { display: block; font-size: .7rem; color: var(--ps-texto-2); }
        .ps-dia-limpiar {
            position: absolute; top: .2rem; right: .25rem; border: 0; background: transparent;
            color: var(--ps-texto-2); cursor: pointer; font-size: .8rem; line-height: 1;
            padding: .1rem .2rem; border-radius: .25rem; opacity: 0; transition: opacity .12s;
        }
        .ps-dia-cab:hover .ps-dia-limpiar { opacity: 1; }
        .ps-dia-limpiar:hover { color: #dc2626; background: var(--ps-fondo); }

        .ps-slot-cab {
            display: flex; align-items: center; font-size: .72rem; font-weight: 600;
            color: var(--ps-texto-2); text-transform: uppercase; letter-spacing: .03em;
            padding-right: .25rem;
        }

        .ps-celda {
            min-height: 5.75rem; border: 1px dashed var(--ps-borde-fuerte);
            border-radius: .625rem; background: var(--ps-fondo-2); padding: .3rem;
            display: flex; position: relative;
        }
        .ps-celda--llena { border-style: solid; border-color: var(--ps-borde); background: var(--ps-fondo); }
        .ps-celda--sobre {
            border-color: var(--ps-acento) !important; border-style: solid;
            background: var(--ps-acento-fondo);
        }

        .ps-agregar {
            flex: 1; border: 0; background: transparent; color: var(--ps-texto-2);
            cursor: pointer; border-radius: .5rem; font-size: 1.1rem; line-height: 1;
        }
        .ps-agregar:hover { background: var(--ps-acento-fondo); color: var(--ps-acento); }

        .ps-tarjeta {
            flex: 1; display: flex; flex-direction: column; gap: .2rem;
            cursor: grab; min-width: 0;
        }
        .ps-tarjeta:active { cursor: grabbing; }
        .ps-tarjeta-nombre {
            font-size: .78rem; font-weight: 600; line-height: 1.25; color: var(--ps-texto);
            padding-right: 1rem; overflow-wrap: anywhere;
        }
        .ps-tarjeta-prods {
            font-size: .66rem; color: var(--ps-texto-2); line-height: 1.3;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .ps-cifras { margin-top: auto; display: flex; flex-wrap: wrap; gap: .2rem; padding-top: .2rem; }
        .ps-chip {
            font-size: .65rem; border: 1px solid var(--ps-borde); border-radius: .3rem;
            padding: 0 .3rem; background: var(--ps-fondo-2); color: var(--ps-texto-2);
            white-space: nowrap;
        }
        .ps-chip--kcal { color: var(--ps-acento); border-color: var(--ps-acento-borde); }

        .ps-quitar {
            position: absolute; top: .2rem; right: .25rem; border: 0; background: transparent;
            color: var(--ps-texto-2); cursor: pointer; font-size: .85rem; line-height: 1;
            padding: .1rem .2rem; border-radius: .25rem; opacity: 0; transition: opacity .12s;
        }
        .ps-celda:hover .ps-quitar { opacity: 1; }
        .ps-quitar:hover { color: #dc2626; background: var(--ps-fondo-2); }

        .ps-total-dia {
            text-align: center; padding: .4rem .3rem; border-radius: .5rem;
            background: var(--ps-fondo-2); border: 1px solid var(--ps-borde); font-size: .7rem;
        }
        .ps-total-dia b { display: block; font-size: .8rem; font-weight: 600; }
        .ps-total-dia span { color: var(--ps-texto-2); }
        .ps-total-vacio { color: var(--ps-texto-2); }

        /* --------------------------------------------------------- móvil */
        .ps-movil { display: none; }
        @media (max-width: 900px) {
            .ps-escritorio { display: none; }
            .ps-movil { display: flex; flex-direction: column; gap: .75rem; }
            .ps-barra { flex-direction: column; align-items: stretch; }
            .ps-resumen { justify-content: space-between; }
            .ps-stat { flex: 1; min-width: 0; }
        }

        .ps-dia-movil {
            border: 1px solid var(--ps-borde); border-radius: .75rem;
            background: var(--ps-fondo); overflow: hidden;
        }
        .ps-dia-movil--hoy { border-color: var(--ps-acento-borde); }
        .ps-dia-movil-cab {
            display: flex; align-items: center; justify-content: space-between; gap: .5rem;
            padding: .55rem .75rem; background: var(--ps-fondo-2);
            border-bottom: 1px solid var(--ps-borde);
        }
        .ps-dia-movil--hoy .ps-dia-movil-cab { background: var(--ps-hoy); }
        .ps-dia-movil-cab b { font-size: .85rem; font-weight: 600; }
        .ps-dia-movil-cab small { color: var(--ps-texto-2); font-size: .7rem; }
        .ps-fila-movil {
            display: flex; align-items: center; gap: .6rem;
            padding: .5rem .75rem; border-bottom: 1px solid var(--ps-borde);
        }
        .ps-fila-movil:last-child { border-bottom: 0; }
        .ps-fila-slot {
            width: 5rem; flex-shrink: 0; font-size: .68rem; font-weight: 600;
            color: var(--ps-texto-2); text-transform: uppercase; letter-spacing: .03em;
        }
        .ps-fila-cuerpo { flex: 1; min-width: 0; }
        .ps-fila-vacia {
            border: 1px dashed var(--ps-borde-fuerte); border-radius: .5rem;
            background: transparent; color: var(--ps-texto-2); cursor: pointer;
            width: 100%; text-align: left; padding: .4rem .6rem; font-size: .78rem;
        }
        .ps-fila-nombre { font-size: .82rem; font-weight: 600; line-height: 1.25; }
        .ps-fila-prods { font-size: .68rem; color: var(--ps-texto-2); line-height: 1.3; }

        /* --------------------------------------------------- biblioteca */
        .ps-biblioteca {
            margin-top: 1rem; border: 1px solid var(--ps-borde); border-radius: .75rem;
            padding: .75rem; background: var(--ps-fondo);
        }
        .ps-biblioteca-cab {
            display: flex; align-items: baseline; justify-content: space-between;
            gap: .5rem; margin-bottom: .5rem; flex-wrap: wrap;
        }
        .ps-biblioteca-cab b { font-size: .8rem; font-weight: 600; }
        .ps-biblioteca-cab small { font-size: .7rem; color: var(--ps-texto-2); }
        .ps-biblioteca-lista { display: flex; gap: .4rem; overflow-x: auto; padding-bottom: .25rem; }
        .ps-pildora {
            flex: 0 0 auto; max-width: 14rem; border: 1px solid var(--ps-borde);
            border-radius: .5rem; padding: .35rem .6rem; background: var(--ps-fondo-2);
            cursor: grab; font-size: .75rem;
        }
        .ps-pildora:active { cursor: grabbing; }
        .ps-pildora b { display: block; font-weight: 600; line-height: 1.25; }
        .ps-pildora span { color: var(--ps-texto-2); font-size: .65rem; }
        @media (max-width: 900px) { .ps-biblioteca { display: none; } }

        .ps-vacio {
            border: 1px dashed var(--ps-borde-fuerte); border-radius: .75rem;
            padding: 1.25rem; text-align: center; color: var(--ps-texto-2); font-size: .85rem;
        }
        .ps-enlace { color: var(--ps-acento); text-decoration: underline; font-weight: 600; }

        /* -------------------------------------------------------- modal */
        .ps-modal-fondo {
            position: fixed; inset: 0; background: rgb(0 0 0 / .5); z-index: 50;
            display: flex; align-items: center; justify-content: center; padding: 1rem;
        }
        .ps-modal {
            background: var(--ps-fondo); border: 1px solid var(--ps-borde);
            border-radius: .75rem; width: 100%; max-width: 32rem; max-height: 80vh;
            display: flex; flex-direction: column; overflow: hidden;
        }
        .ps-modal-cab { padding: .85rem 1rem; border-bottom: 1px solid var(--ps-borde); }
        .ps-modal-cab b { display: block; font-size: .95rem; font-weight: 600; }
        .ps-modal-cab span { font-size: .75rem; color: var(--ps-texto-2); }
        .ps-buscador {
            width: 100%; margin-top: .6rem; padding: .45rem .65rem; font-size: .85rem;
            border: 1px solid var(--ps-borde); border-radius: .5rem;
            background: var(--ps-fondo-2); color: var(--ps-texto);
        }
        .ps-modal-lista { overflow-y: auto; padding: .5rem; }
        .ps-opcion {
            display: block; width: 100%; text-align: left; border: 1px solid transparent;
            background: transparent; border-radius: .5rem; padding: .5rem .6rem;
            cursor: pointer; color: var(--ps-texto);
        }
        .ps-opcion:hover { background: var(--ps-acento-fondo); border-color: var(--ps-acento-borde); }
        .ps-opcion b { display: block; font-size: .82rem; font-weight: 600; }
        .ps-opcion small { display: block; font-size: .68rem; color: var(--ps-texto-2); }
        .ps-modal-pie {
            padding: .6rem 1rem; border-top: 1px solid var(--ps-borde);
            display: flex; justify-content: space-between; align-items: center; gap: .5rem;
        }
        .ps-sugerido {
            font-size: .6rem; color: var(--ps-acento); border: 1px solid var(--ps-acento-borde);
            border-radius: .25rem; padding: 0 .25rem; margin-left: .35rem;
        }
    </style>

    <div
        class="plan-semanal"
        x-data="{
            arrastrando: null,
            sobre: null,
            iniciar(evento, tipo, id) {
                this.arrastrando = { tipo: tipo, id: id };
                evento.dataTransfer.setData('text/plain', tipo + ':' + id);
                evento.dataTransfer.effectAllowed = 'copyMove';
            },
            terminar() { this.arrastrando = null; this.sobre = null; },
            permitir(evento, clave) {
                if (! this.arrastrando) return;
                evento.preventDefault();
                evento.dataTransfer.dropEffect = (evento.altKey || evento.ctrlKey || evento.metaKey) ? 'copy' : 'move';
                this.sobre = clave;
            },
            soltar(evento, fecha, slot) {
                if (! this.arrastrando) return;
                evento.preventDefault();
                const copiar = evento.altKey || evento.ctrlKey || evento.metaKey;
                if (this.arrastrando.tipo === 'plan') {
                    this.$wire.mover(this.arrastrando.id, fecha, slot, copiar);
                } else {
                    this.$wire.asignarEn(fecha, slot, this.arrastrando.id);
                }
                this.terminar();
            },
        }"
        x-on:dragend.window="terminar()"
    >
        {{-- ------------------------------------------------------- barra --}}
        <div class="ps-barra">
            <div class="ps-nav">
                <button type="button" class="ps-btn ps-btn--icono" wire:click="semanaAnterior" title="Semana anterior">&larr;</button>
                <button type="button" class="ps-btn" wire:click="irAHoy">Hoy</button>
                <button type="button" class="ps-btn ps-btn--icono" wire:click="semanaSiguiente" title="Semana siguiente">&rarr;</button>
                <span class="ps-rango">{{ $this->getSubheading() }}</span>
                <button type="button" class="ps-btn" wire:click="copiarASemanaSiguiente"
                        title="Duplica todo lo planificado en la semana que viene">
                    Copiar a semana siguiente
                </button>
            </div>

            <div class="ps-resumen">
                <div class="ps-stat">
                    <b>{{ $this->numero($semana['calorias']) }}</b>
                    <span>kcal semana</span>
                </div>
                <div class="ps-stat">
                    <b>{{ $this->numero($semana['proteinas'], 1) }} g</b>
                    <span>proteína</span>
                </div>
                <div class="ps-stat">
                    <b>{{ $this->clp($semana['costo']) }}</b>
                    <span>costo semana</span>
                </div>
                <div class="ps-stat">
                    <b>{{ $this->numero($semana['promedioCalorias']) }}</b>
                    <span>kcal / día</span>
                </div>
                <div class="ps-stat">
                    <b>{{ $semana['asignadas'] }} / 35</b>
                    <span>casilleros</span>
                </div>
            </div>
        </div>

        {{-- --------------------------------------------------- escritorio --}}
        <div class="ps-escritorio">
            <div class="ps-scroll">
                <div class="ps-grid">
                    {{-- encabezado: los días son las columnas --}}
                    <div class="ps-esquina"></div>
                    @foreach ($dias as $dia)
                        <div class="ps-dia-cab @if ($dia['esHoy']) ps-dia-cab--hoy @endif" wire:key="cab-{{ $dia['fecha'] }}">
                            <b>{{ $dia['corto'] }} {{ $dia['numero'] }}</b>
                            <span>{{ $dia['mes'] }}</span>
                            @if ($dia['totales']['asignadas'] > 0)
                                <button type="button" class="ps-dia-limpiar"
                                        wire:click="limpiarDia('{{ $dia['fecha'] }}')"
                                        wire:confirm="¿Vaciar todas las comidas de {{ $dia['nombre'] }} {{ $dia['numero'] }}?"
                                        title="Vaciar el día">&times;</button>
                            @endif
                        </div>
                    @endforeach

                    {{-- una fila por slot --}}
                    @foreach ($slots as $slot => $etiqueta)
                        <div class="ps-slot-cab" wire:key="slotcab-{{ $slot }}">{{ $slotsCortos[$slot] }}</div>

                        @foreach ($dias as $dia)
                            @php
                                $plan = $dia['slots'][$slot];
                                $clave = $dia['fecha'].'|'.$slot;
                            @endphp

                            <div
                                class="ps-celda @if ($plan) ps-celda--llena @endif"
                                :class="{ 'ps-celda--sobre': sobre === '{{ $clave }}' }"
                                x-on:dragover="permitir($event, '{{ $clave }}')"
                                x-on:dragleave="if (sobre === '{{ $clave }}') sobre = null"
                                x-on:drop="soltar($event, '{{ $dia['fecha'] }}', '{{ $slot }}')"
                                wire:key="celda-{{ $clave }}"
                            >
                                @if ($plan)
                                    <div
                                        class="ps-tarjeta"
                                        draggable="true"
                                        x-on:dragstart="iniciar($event, 'plan', {{ $plan->id }})"
                                        title="{{ $plan->comida->resumen_productos ?: 'Sin productos' }}"
                                    >
                                        <div class="ps-tarjeta-nombre">{{ $plan->comida->nombre }}</div>
                                        @if ($plan->comida->resumen_productos)
                                            <div class="ps-tarjeta-prods">{{ $plan->comida->resumen_productos }}</div>
                                        @endif
                                        <div class="ps-cifras">
                                            <span class="ps-chip ps-chip--kcal">{{ $this->numero($plan->calorias) }} kcal</span>
                                            <span class="ps-chip">{{ $this->numero($plan->proteinas, 1) }} g</span>
                                            <span class="ps-chip">{{ $this->clp($plan->costo) }}</span>
                                        </div>
                                    </div>
                                    <button type="button" class="ps-quitar" draggable="false"
                                            wire:click="quitar({{ $plan->id }})"
                                            title="Quitar del plan">&times;</button>
                                @else
                                    <button type="button" class="ps-agregar"
                                            wire:click="abrirSelector('{{ $dia['fecha'] }}', '{{ $slot }}')"
                                            title="Asignar {{ $etiqueta }}">+</button>
                                @endif
                            </div>
                        @endforeach
                    @endforeach

                    {{-- totales por día --}}
                    <div class="ps-slot-cab">Total</div>
                    @foreach ($dias as $dia)
                        <div class="ps-total-dia" wire:key="total-{{ $dia['fecha'] }}">
                            @if ($dia['totales']['asignadas'] > 0)
                                <b>{{ $this->numero($dia['totales']['calorias']) }} kcal</b>
                                <span>{{ $this->numero($dia['totales']['proteinas'], 1) }} g · {{ $this->clp($dia['totales']['costo']) }}</span>
                            @else
                                <span class="ps-total-vacio">—</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- -------------------------------------------------------- móvil --}}
        <div class="ps-movil">
            @foreach ($dias as $dia)
                <div class="ps-dia-movil @if ($dia['esHoy']) ps-dia-movil--hoy @endif" wire:key="movil-{{ $dia['fecha'] }}">
                    <div class="ps-dia-movil-cab">
                        <div>
                            <b>{{ $dia['nombre'] }} {{ $dia['numero'] }}</b>
                            @if ($dia['esHoy']) <small>· hoy</small> @endif
                        </div>
                        <div style="text-align: right;">
                            @if ($dia['totales']['asignadas'] > 0)
                                <b>{{ $this->numero($dia['totales']['calorias']) }} kcal</b><br>
                                <small>{{ $this->numero($dia['totales']['proteinas'], 1) }} g · {{ $this->clp($dia['totales']['costo']) }}</small>
                            @else
                                <small>sin planificar</small>
                            @endif
                        </div>
                    </div>

                    @foreach ($slots as $slot => $etiqueta)
                        @php $plan = $dia['slots'][$slot]; @endphp
                        <div class="ps-fila-movil" wire:key="movilfila-{{ $dia['fecha'] }}-{{ $slot }}">
                            <div class="ps-fila-slot">{{ $slotsCortos[$slot] }}</div>
                            <div class="ps-fila-cuerpo">
                                @if ($plan)
                                    <div class="ps-fila-nombre">{{ $plan->comida->nombre }}</div>
                                    @if ($plan->comida->resumen_productos)
                                        <div class="ps-fila-prods">{{ $plan->comida->resumen_productos }}</div>
                                    @endif
                                    <div class="ps-cifras">
                                        <span class="ps-chip ps-chip--kcal">{{ $this->numero($plan->calorias) }} kcal</span>
                                        <span class="ps-chip">{{ $this->numero($plan->proteinas, 1) }} g</span>
                                        <span class="ps-chip">{{ $this->clp($plan->costo) }}</span>
                                    </div>
                                @else
                                    <button type="button" class="ps-fila-vacia"
                                            wire:click="abrirSelector('{{ $dia['fecha'] }}', '{{ $slot }}')">
                                        + Asignar {{ $etiqueta }}
                                    </button>
                                @endif
                            </div>
                            @if ($plan)
                                <button type="button" class="ps-btn ps-btn--icono"
                                        wire:click="abrirSelector('{{ $dia['fecha'] }}', '{{ $slot }}')"
                                        title="Cambiar">&#8635;</button>
                                <button type="button" class="ps-btn ps-btn--icono"
                                        wire:click="quitar({{ $plan->id }})" title="Quitar">&times;</button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        {{-- --------------------------------------------------- biblioteca --}}
        <div class="ps-biblioteca">
            <div class="ps-biblioteca-cab">
                <b>Mis comidas</b>
                <small>
                    Arrastra una comida a un casillero. Arrastra una tarjeta ya puesta para moverla
                    (mantén <kbd>Alt</kbd> o <kbd>Ctrl</kbd> para copiarla en vez de moverla).
                </small>
            </div>

            @if ($biblioteca->isEmpty())
                <div class="ps-vacio">
                    Todavía no hay comidas.
                    <a class="ps-enlace" href="{{ \App\Filament\Resources\Comidas\ComidaResource::getUrl('create') }}">
                        Crea la primera
                    </a>
                    y luego asígnala a los días.
                </div>
            @else
                <div class="ps-biblioteca-lista">
                    @foreach ($biblioteca as $comida)
                        <div
                            class="ps-pildora"
                            draggable="true"
                            x-on:dragstart="iniciar($event, 'comida', {{ $comida->id }})"
                            title="{{ $comida->resumen_productos ?: 'Sin productos' }}"
                            wire:key="bib-{{ $comida->id }}"
                        >
                            <b>{{ $comida->nombre }}</b>
                            <span>{{ $this->numero($comida->calorias_totales) }} kcal · {{ $this->clp($comida->costo_total) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- -------------------------------------------------------- modal --}}
        @if ($mostrandoSelector)
            <div class="ps-modal-fondo" wire:click.self="cerrarSelector"
                 x-on:keydown.escape.window="$wire.cerrarSelector()">
                <div class="ps-modal">
                    <div class="ps-modal-cab">
                        <b>Asignar comida</b>
                        <span>
                            {{ $slots[$slotSeleccionado] ?? '' }} ·
                            {{ \Illuminate\Support\Carbon::parse($fechaSeleccionada)->format('d-m-Y') }}
                        </span>
                        <input type="text" class="ps-buscador" placeholder="Buscar comida…"
                               wire:model.live.debounce.250ms="busqueda" autofocus>
                    </div>

                    <div class="ps-modal-lista">
                        @forelse ($this->comidasParaSelector() as $comida)
                            <button type="button" class="ps-opcion" wire:click="asignar({{ $comida->id }})"
                                    wire:key="opcion-{{ $comida->id }}">
                                <b>
                                    {{ $comida->nombre }}
                                    @if ($comida->tipo === $slotSeleccionado)
                                        <span class="ps-sugerido">sugerida</span>
                                    @endif
                                </b>
                                <small>
                                    {{ $this->numero($comida->calorias_totales) }} kcal ·
                                    {{ $this->numero($comida->proteinas_totales, 1) }} g proteína ·
                                    {{ $this->clp($comida->costo_total) }}
                                    @if ($comida->resumen_productos) — {{ $comida->resumen_productos }} @endif
                                </small>
                            </button>
                        @empty
                            <div class="ps-vacio">
                                No hay comidas que coincidan.
                                <a class="ps-enlace" href="{{ \App\Filament\Resources\Comidas\ComidaResource::getUrl('create') }}">
                                    Crear una comida
                                </a>
                            </div>
                        @endforelse
                    </div>

                    <div class="ps-modal-pie">
                        <a class="ps-enlace" style="font-size: .78rem;"
                           href="{{ \App\Filament\Resources\Comidas\ComidaResource::getUrl('create') }}">
                            + Nueva comida
                        </a>
                        <button type="button" class="ps-btn" wire:click="cerrarSelector">Cerrar</button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
