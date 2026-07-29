@php
    $items = $this->lista();
    $resumen = $this->resumen();
@endphp

<x-filament-panels::page>
    <style>
        .compra-semanal {
            --cs-borde: #e4e4e7;
            --cs-borde-fuerte: #d4d4d8;
            --cs-fondo: #ffffff;
            --cs-fondo-2: #fafafa;
            --cs-texto: #18181b;
            --cs-texto-2: #71717a;
            --cs-acento: #d97706;
            --cs-acento-fondo: #fffbeb;
            --cs-acento-borde: #fcd34d;
        }

        .dark .compra-semanal {
            --cs-borde: #3f3f46;
            --cs-borde-fuerte: #52525b;
            --cs-fondo: #27272a;
            --cs-fondo-2: #1f1f23;
            --cs-texto: #fafafa;
            --cs-texto-2: #a1a1aa;
            --cs-acento: #fbbf24;
            --cs-acento-fondo: #3b2c09;
            --cs-acento-borde: #a16207;
        }

        .compra-semanal { color: var(--cs-texto); }
        .compra-semanal * { box-sizing: border-box; }

        /* ---------------------------------------------------------- barra */
        .cs-barra {
            display: flex; flex-wrap: wrap; align-items: center;
            justify-content: space-between; gap: .75rem; margin-bottom: 1rem;
        }
        .cs-nav { display: flex; align-items: center; gap: .375rem; flex-wrap: wrap; }
        .cs-btn {
            border: 1px solid var(--cs-borde); background: var(--cs-fondo);
            color: var(--cs-texto); border-radius: .5rem; padding: .4rem .7rem;
            font-size: .8rem; font-weight: 500; cursor: pointer; line-height: 1.2;
        }
        .cs-btn:hover { background: var(--cs-acento-fondo); border-color: var(--cs-acento-borde); }
        .cs-btn--icono { padding: .4rem .6rem; font-size: .9rem; }
        .cs-rango { font-size: .85rem; color: var(--cs-texto-2); padding: 0 .4rem; white-space: nowrap; }

        .cs-resumen { display: flex; flex-wrap: wrap; gap: .5rem; }
        .cs-stat {
            border: 1px solid var(--cs-borde); background: var(--cs-fondo);
            border-radius: .5rem; padding: .35rem .7rem; min-width: 6rem;
        }
        .cs-stat--fuerte { border-color: var(--cs-acento-borde); background: var(--cs-acento-fondo); }
        .cs-stat b { display: block; font-size: .95rem; font-weight: 600; line-height: 1.3; }
        .cs-stat--fuerte b { color: var(--cs-acento); }
        .cs-stat span {
            display: block; font-size: .65rem; color: var(--cs-texto-2);
            text-transform: uppercase; letter-spacing: .04em;
        }

        /* ---------------------------------------------------------- lista */
        .cs-lista {
            border: 1px solid var(--cs-borde); border-radius: .75rem;
            background: var(--cs-fondo); overflow: hidden;
        }
        .cs-cab, .cs-fila {
            display: grid;
            grid-template-columns: 2.25rem 1fr 7rem 8rem 7rem 7rem;
            align-items: center; gap: .5rem;
            padding: .55rem .85rem;
        }
        .cs-cab {
            font-size: .65rem; text-transform: uppercase; letter-spacing: .04em;
            color: var(--cs-texto-2); background: var(--cs-fondo-2);
            border-bottom: 1px solid var(--cs-borde); font-weight: 600;
        }
        .cs-fila { border-bottom: 1px solid var(--cs-borde); }
        .cs-fila:last-child { border-bottom: 0; }
        .cs-fila--omitido { opacity: .5; }

        .cs-check { width: 1.15rem; height: 1.15rem; cursor: pointer; accent-color: var(--cs-acento); }

        .cs-prod { display: flex; align-items: center; gap: .6rem; min-width: 0; }
        .cs-img {
            width: 2.4rem; height: 2.4rem; border-radius: .5rem; object-fit: cover;
            border: 1px solid var(--cs-borde); background: var(--cs-fondo-2); flex-shrink: 0;
        }
        .cs-prod-txt { min-width: 0; }
        .cs-prod-nombre { font-size: .85rem; font-weight: 600; line-height: 1.25; overflow-wrap: anywhere; }
        .cs-prod-cat { font-size: .65rem; color: var(--cs-texto-2); text-transform: capitalize; }
        .cs-fila--omitido .cs-prod-nombre { text-decoration: line-through; }

        .cs-col { font-size: .8rem; }
        .cs-col b { font-weight: 600; }
        .cs-col small { display: block; color: var(--cs-texto-2); font-size: .68rem; }
        .cs-col--num { text-align: right; }
        .cs-etq { display: none; font-size: .62rem; color: var(--cs-texto-2); text-transform: uppercase; letter-spacing: .03em; }

        /* En escritorio, los 4 datos caen directo en las columnas de la grilla. */
        .cs-datos-movil { display: contents; }

        /* -------------------------------------------------------- móvil */
        @media (max-width: 820px) {
            .cs-barra { flex-direction: column; align-items: stretch; }
            .cs-resumen { justify-content: space-between; }
            .cs-stat { flex: 1; min-width: 0; }
            .cs-cab { display: none; }
            .cs-fila {
                grid-template-columns: 2.25rem 1fr;
                grid-template-areas:
                    'check prod'
                    'check datos';
                row-gap: .35rem;
            }
            .cs-fila .cs-check-cell { grid-area: check; align-self: start; }
            .cs-fila .cs-prod { grid-area: prod; }
            .cs-datos-movil {
                grid-area: datos; display: flex; flex-wrap: wrap; gap: .4rem .9rem;
            }
            .cs-col { text-align: left !important; }
            .cs-etq { display: block; }
        }

        /* -------------------------------------------------------- vacío */
        .cs-vacio {
            border: 1px dashed var(--cs-borde-fuerte); border-radius: .75rem;
            padding: 1.75rem; text-align: center; color: var(--cs-texto-2); font-size: .9rem;
        }
        .cs-enlace { color: var(--cs-acento); text-decoration: underline; font-weight: 600; }
        .cs-nota { margin-top: .6rem; font-size: .72rem; color: var(--cs-texto-2); }
    </style>

    <div class="compra-semanal">
        {{-- ------------------------------------------------------- barra --}}
        <div class="cs-barra">
            <div class="cs-nav">
                <button type="button" class="cs-btn cs-btn--icono" wire:click="semanaAnterior" title="Semana anterior">&larr;</button>
                <button type="button" class="cs-btn" wire:click="irAHoy">Hoy</button>
                <button type="button" class="cs-btn cs-btn--icono" wire:click="semanaSiguiente" title="Semana siguiente">&rarr;</button>
                <span class="cs-rango">{{ $this->getSubheading() }}</span>
                @if ($resumen['omitidos'] > 0)
                    <button type="button" class="cs-btn" wire:click="incluirTodos"
                            title="Volver a marcar todos los productos de esta semana">
                        Incluir todo ({{ $resumen['omitidos'] }})
                    </button>
                @endif
            </div>

            <div class="cs-resumen">
                <div class="cs-stat cs-stat--fuerte">
                    <b>{{ $this->clp($resumen['gasto_real']) }}</b>
                    <span>gasto real</span>
                </div>
                <div class="cs-stat">
                    <b>{{ $this->clp($resumen['costo_proporcional']) }}</b>
                    <span>costo consumido</span>
                </div>
                <div class="cs-stat">
                    <b>{{ $resumen['paquetes'] }}</b>
                    <span>paquetes</span>
                </div>
                <div class="cs-stat">
                    <b>{{ $resumen['a_comprar'] }} / {{ $resumen['total'] }}</b>
                    <span>productos</span>
                </div>
            </div>
        </div>

        {{-- ------------------------------------------------------- lista --}}
        @if (count($items) === 0)
            <div class="cs-vacio">
                No hay nada planificado esta semana.
                <a class="cs-enlace" href="{{ \App\Filament\Pages\PlanificacionSemanal::getUrl() }}">
                    Arma tu plan semanal
                </a>
                y vuelve para ver la lista de compra.
            </div>
        @else
            <div class="cs-lista">
                <div class="cs-cab">
                    <div></div>
                    <div>Producto</div>
                    <div class="cs-col--num">Necesito</div>
                    <div class="cs-col--num">A comprar</div>
                    <div class="cs-col--num">Gasto real</div>
                    <div class="cs-col--num">Consumido</div>
                </div>

                @foreach ($items as $item)
                    <div class="cs-fila @if ($item['omitido']) cs-fila--omitido @endif" wire:key="cs-{{ $item['id'] }}">
                        <div class="cs-check-cell">
                            <input type="checkbox" class="cs-check"
                                   @checked(! $item['omitido'])
                                   wire:click="alternar({{ $item['id'] }})"
                                   title="{{ $item['omitido'] ? 'Volver a incluir' : 'Ya lo tengo: omitir' }}">
                        </div>

                        <div class="cs-prod">
                            <img class="cs-img" src="{{ $item['imagen'] }}" alt="">
                            <div class="cs-prod-txt">
                                <div class="cs-prod-nombre">{{ $item['nombre'] }}</div>
                                @if ($item['categoria'])
                                    <div class="cs-prod-cat">{{ \App\Models\Producto::CATEGORIAS[$item['categoria']] ?? $item['categoria'] }}</div>
                                @endif
                            </div>
                        </div>

                        <div class="cs-datos-movil">
                            <div class="cs-col cs-col--num">
                                <span class="cs-etq">Necesito</span>
                                <b>{{ $this->cantidad($item['cantidad']) }} {{ $item['unidad'] }}</b>
                            </div>

                            <div class="cs-col cs-col--num">
                                <span class="cs-etq">A comprar</span>
                                @if ($item['paquetes'] > 0)
                                    <b>{{ $item['paquetes'] }} {{ \Illuminate\Support\Str::plural('paquete', $item['paquetes']) }}</b>
                                    <small>{{ $item['paquetes'] }} × {{ $this->cantidad($item['cantidad_comprada']) }} {{ $item['unidad'] }}</small>
                                @else
                                    <b>—</b>
                                    <small>sin precio</small>
                                @endif
                            </div>

                            <div class="cs-col cs-col--num">
                                <span class="cs-etq">Gasto real</span>
                                <b>{{ $this->clp($item['gasto_real']) }}</b>
                            </div>

                            <div class="cs-col cs-col--num">
                                <span class="cs-etq">Consumido</span>
                                {{ $this->clp($item['costo_proporcional']) }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <p class="cs-nota">
                <b>Gasto real</b>: lo que pagas comprando paquetes completos.
                <b>Consumido</b>: el costo proporcional a lo que realmente ocupas (referencia).
                Desmarca lo que ya tengas en casa para quitarlo del total.
            </p>
        @endif
    </div>
</x-filament-panels::page>
