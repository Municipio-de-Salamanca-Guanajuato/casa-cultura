@extends('layouts.carcasa')

@section('title', 'Inicio')

@section('styles')
    <style>
        /* Panel de inicio: colores por rol (cada medida usa siempre el mismo color en tarjeta y gráfica) */
        .panel-inicio {
            --surface-1: #ffffff;
            --text-primary: #191919;
            --text-secondary: #666666;
            --grid: #e7e7e7;
            --borde: rgba(11, 11, 11, 0.10);
            --serie-alumnos: #008a17;
            --serie-inscripciones: #257de0;
            --serie-inscripciones-hoy: #1757ac;
            --serie-rentas: #6a4ce2;
            --sube: #006c10;
            --baja: #dc3c3d;
            color: var(--text-primary);
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
        }

        .panel-inicio .panel-titulo {
            font-size: 1.9rem;
            font-weight: 700;
            margin: 0;
        }

        .panel-inicio .panel-sub {
            color: var(--text-secondary);
            margin: 0;
        }

        .panel-inicio .etiqueta-resumen {
            display: inline-block;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #1757ac;
            background: #e8f1fc;
            border-radius: 999px;
            padding: .2rem .6rem;
        }

        .panel-inicio .periodos .btn {
            font-size: .85rem;
        }

        .panel-inicio .tarjeta {
            background: var(--surface-1);
            border: 1px solid var(--borde);
            border-radius: 12px;
            padding: 1.25rem;
            height: 100%;
        }

        .panel-inicio .tarjeta-icono {
            width: 2.4rem;
            height: 2.4rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #f1f4f9;
            font-size: 1.15rem;
        }

        .panel-inicio .tarjeta-titulo {
            font-weight: 700;
            margin: .75rem 0 0;
        }

        .panel-inicio .tarjeta-sub,
        .panel-inicio .grafica-sub {
            color: var(--text-secondary);
            font-size: .85rem;
            margin: 0;
        }

        .panel-inicio .numero {
            font-size: 2.2rem;
            font-weight: 700;
            line-height: 1.1;
            margin-top: .75rem;
        }

        .panel-inicio .nota {
            color: var(--text-secondary);
            font-size: .8rem;
        }

        .panel-inicio .cambio {
            font-size: .75rem;
            font-weight: 700;
            border-radius: 999px;
            padding: .15rem .5rem;
            white-space: nowrap;
        }

        .panel-inicio .cambio.sube {
            color: var(--sube);
            background: #e6f4e8;
        }

        .panel-inicio .cambio.baja {
            color: var(--baja);
            background: #fdecec;
        }

        .panel-inicio .cambio.igual {
            color: var(--text-secondary);
            background: #f1f1f1;
        }

        .panel-inicio .mini {
            width: 110px;
            height: 44px;
        }

        .panel-inicio .grafica-titulo {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 0;
        }

        .panel-inicio .lienzo {
            position: relative;
            height: 260px;
        }

        .panel-inicio .vacio {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            font-size: .9rem;
            pointer-events: none;
        }

        .panel-inicio .leyenda li {
            display: flex;
            align-items: center;
            gap: .5rem;
            padding: .3rem 0;
            font-size: .9rem;
        }

        .panel-inicio .punto {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            flex: none;
        }

        .panel-inicio .leyenda .valor,
        .panel-inicio .espacio .valor {
            margin-left: auto;
            color: var(--text-secondary);
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .panel-inicio .dona {
            position: relative;
            width: 180px;
            height: 180px;
            flex: none;
        }

        .panel-inicio .dona-centro {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }

        .panel-inicio .dona-centro b {
            font-size: 1.8rem;
            line-height: 1;
        }

        .panel-inicio .espacio {
            margin-bottom: 1rem;
        }

        .panel-inicio .espacio .progress {
            height: 8px;
            background: #eef2f7;
        }

        .panel-inicio .espacio .progress-bar {
            background: var(--serie-rentas);
            border-radius: 4px;
        }
    </style>
@endsection

@section('content')
    @php
        $t = $tarjetas;
        $nombrePeriodo = ['hoy' => 'hoy', '7' => 'los últimos 7 días', '30' => 'los últimos 30 días'][$periodo];
        $ventana = 'Últimos ' . $diasGrafica . ' días';
        // Insignia de cambio contra el periodo anterior
        $insignia = function (?int $cambio) {
            if ($cambio === null) {
                return '';
            }
            $clase = $cambio > 0 ? 'sube' : ($cambio < 0 ? 'baja' : 'igual');
            $icono = $cambio > 0 ? 'bi-arrow-up-right' : ($cambio < 0 ? 'bi-arrow-down-right' : 'bi-dash');
            return '<span class="cambio ' . $clase . '" title="Contra el periodo anterior"><i class="bi ' . $icono . '"></i> '
                . ($cambio > 0 ? '+' : '') . $cambio . '%</span>';
        };
    @endphp

    <div class="container-fluid px-4 panel-inicio">
        {{-- Encabezado y periodo --}}
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mt-4 mb-4">
            <div>
                <span class="etiqueta-resumen">Resumen operativo</span>
                <span class="nota ms-2">Actualizado {{ $actualizado }}</span>
                <h1 class="panel-titulo mt-2">Panel de Control</h1>
                <p class="panel-sub">Alumnos registrados, ritmo de inscripciones y rentas de espacios.</p>
            </div>
            <div class="btn-group periodos" role="group" aria-label="Periodo">
                @foreach (['hoy' => 'Hoy', '7' => '7 días', '30' => '30 días'] as $valor => $texto)
                    <a href="{{ route('home', ['periodo' => $valor]) }}"
                        class="btn {{ $periodo === (string) $valor ? 'btn-primary' : 'btn-outline-primary' }}"
                        @if ($periodo === (string) $valor) aria-current="true" @endif>{{ $texto }}</a>
                @endforeach
            </div>
        </div>

        {{-- Tarjetas --}}
        <div class="row g-4 mb-4">
            {{-- Alumnos --}}
            <div class="col-lg-4">
                <div class="tarjeta">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="tarjeta-icono" style="color: var(--serie-alumnos)"><i class="bi bi-people-fill"></i></span>
                        {!! $insignia($t['alumnos']['cambio']) !!}
                    </div>
                    <p class="tarjeta-titulo">Alumnos registrados</p>
                    <p class="tarjeta-sub">Padrón de alumnos activos</p>
                    <div class="d-flex justify-content-between align-items-end">
                        <div>
                            <div class="numero">{{ number_format($t['alumnos']['activos']) }}</div>
                            <div class="nota">{{ $t['alumnos']['nuevos'] }} nuevo(s) en {{ $nombrePeriodo }} · {{ $t['alumnos']['inactivos'] }} inactivo(s)</div>
                        </div>
                        <div class="mini"><canvas id="miniAlumnos" aria-label="Alumnos nuevos por día, {{ strtolower($ventana) }}" role="img"></canvas></div>
                    </div>
                </div>
            </div>

            {{-- Inscripciones --}}
            <div class="col-lg-4">
                <div class="tarjeta">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="tarjeta-icono" style="color: var(--serie-inscripciones)"><i class="bi bi-person-check-fill"></i></span>
                        {!! $insignia($t['inscripciones']['cambio']) !!}
                    </div>
                    <p class="tarjeta-titulo">Inscripciones</p>
                    <p class="tarjeta-sub">Realizadas en {{ $nombrePeriodo }}</p>
                    <div class="d-flex justify-content-between align-items-end">
                        <div>
                            <div class="numero">{{ number_format($t['inscripciones']['total']) }}</div>
                            <div class="nota">
                                @if ($dias > 1)
                                    Promedio: {{ $t['inscripciones']['promedio'] }} por día
                                @else
                                    Inscripciones de hoy
                                @endif
                            </div>
                        </div>
                        <div class="mini"><canvas id="miniInscripciones" aria-label="Inscripciones por día, {{ strtolower($ventana) }}" role="img"></canvas></div>
                    </div>
                </div>
            </div>

            {{-- Rentas --}}
            <div class="col-lg-4">
                <div class="tarjeta">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="tarjeta-icono" style="color: var(--serie-rentas)"><i class="bi bi-door-open-fill"></i></span>
                        {!! $insignia($t['rentas']['cambio']) !!}
                    </div>
                    <p class="tarjeta-titulo">Rentas por fecha de evento</p>
                    <p class="tarjeta-sub">Eventos de {{ $nombrePeriodo }}</p>
                    <div class="d-flex justify-content-between align-items-end">
                        <div>
                            <div class="numero">{{ number_format($t['rentas']['total']) }}</div>
                            <div class="nota">Próximos 7 días: {{ $t['rentas']['proximas'] }} evento(s)</div>
                        </div>
                        <div class="mini"><canvas id="miniRentas" aria-label="Rentas por fecha de evento, {{ strtolower($ventana) }}" role="img"></canvas></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Inscripciones por día + Alumnos por taller --}}
        <div class="row g-4 mb-4">
            <div class="col-xl-7">
                <div class="tarjeta">
                    <p class="grafica-titulo">Inscripciones por día</p>
                    <p class="grafica-sub mb-3">{{ $ventana }}</p>
                    <div class="lienzo">
                        <canvas id="graficaInscripciones" aria-label="Inscripciones por día" role="img"></canvas>
                        @if (array_sum($graficas['inscripciones']) === 0)
                            <div class="vacio">Sin inscripciones en estos días</div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="tarjeta">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <p class="grafica-titulo">Alumnos por taller</p>
                            <p class="grafica-sub">Inscripciones activas en talleres activos</p>
                        </div>
                        <span class="cambio igual">Total: {{ $graficas['totalInscritos'] }}</span>
                    </div>
                    @if ($graficas['totalInscritos'] === 0)
                        <p class="nota mt-4">No hay alumnos inscritos en talleres activos.</p>
                    @else
                        <div class="d-flex flex-wrap align-items-center gap-4 mt-3">
                            <div class="dona">
                                <canvas id="graficaTalleres" aria-label="Alumnos por taller" role="img"></canvas>
                                <div class="dona-centro"><b>{{ $graficas['totalInscritos'] }}</b><span class="nota">Alumnos</span></div>
                            </div>
                            <ul class="list-unstyled leyenda flex-grow-1 mb-0" id="leyendaTalleres"></ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Rentas por fecha de evento + Espacios más rentados (mb-5: aire al final de la página) --}}
        <div class="row g-4 mb-5 pb-4">
            <div class="col-xl-7">
                <div class="tarjeta">
                    <p class="grafica-titulo">Rentas por fecha de evento</p>
                    <p class="grafica-sub mb-3">{{ $ventana }} · solo rentas activas</p>
                    <div class="lienzo">
                        <canvas id="graficaRentas" aria-label="Rentas por fecha de evento" role="img"></canvas>
                        @if (array_sum($graficas['rentas']) === 0)
                            <div class="vacio">Sin eventos de renta en estos días</div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="tarjeta">
                    <p class="grafica-titulo">Espacios más rentados</p>
                    <p class="grafica-sub mb-3">{{ $ventana }} · {{ $graficas['totalRentasGrafica'] }} renta(s)</p>
                    @forelse ($graficas['espacios'] as $e)
                        @php $porcentaje = round($e->total / max($graficas['totalRentasGrafica'], 1) * 100); @endphp
                        <div class="espacio">
                            <div class="d-flex mb-1">
                                <b>{{ $e->espacio }}</b>
                                <span class="valor">{{ $e->total }} renta(s) · {{ $porcentaje }}%</span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="{{ $e->espacio }}"
                                aria-valuenow="{{ $porcentaje }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ $porcentaje }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="nota">No hubo rentas en estos días.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
    <script>
        (function() {
            const datos = @json($graficas);
            const css = getComputedStyle(document.querySelector('.panel-inicio'));
            const color = (v) => css.getPropertyValue(v).trim();

            Chart.defaults.font.family = 'system-ui, -apple-system, "Segoe UI", sans-serif';
            Chart.defaults.color = color('--text-secondary');

            const tooltip = {
                backgroundColor: '#191919',
                padding: 10,
                cornerRadius: 6,
                displayColors: false,
            };
            const plural = (n, uno, varios) => n + ' ' + (n === 1 ? uno : varios);

            // Ejes discretos: rejilla horizontal tenue, sin rejilla vertical, enteros
            const ejes = {
                x: {
                    grid: { display: false },
                    border: { color: '#c2c2c2' },
                    ticks: { maxRotation: 0, autoSkip: true, autoSkipPadding: 8 }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: color('--grid') },
                    border: { display: false },
                    ticks: { precision: 0 }
                }
            };

            // Mini gráficas de las tarjetas (sin ejes; el detalle va en el tooltip)
            function mini(id, serie, tipo, colorSerie, uno, varios) {
                new Chart(document.getElementById(id), {
                    type: tipo,
                    data: {
                        labels: datos.etiquetas,
                        datasets: [{
                            data: serie,
                            borderColor: colorSerie,
                            backgroundColor: colorSerie,
                            borderWidth: tipo === 'line' ? 2 : 0,
                            borderRadius: 2,
                            pointRadius: 0,
                            pointHoverRadius: 4,
                            tension: 0.3,
                            maxBarThickness: 8,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: { ...tooltip, callbacks: { label: (c) => plural(c.parsed.y, uno, varios) } }
                        },
                        scales: { x: { display: false }, y: { display: false, beginAtZero: true } }
                    }
                });
            }

            mini('miniAlumnos', datos.alumnos, 'line', color('--serie-alumnos'), 'alumno nuevo', 'alumnos nuevos');
            mini('miniInscripciones', datos.inscripciones, 'bar', color('--serie-inscripciones'), 'inscripción', 'inscripciones');
            mini('miniRentas', datos.rentas, 'line', color('--serie-rentas'), 'evento', 'eventos');

            // Inscripciones por día: barras, "Hoy" en tono más oscuro
            new Chart(document.getElementById('graficaInscripciones'), {
                type: 'bar',
                data: {
                    labels: datos.etiquetas,
                    datasets: [{
                        label: 'Inscripciones',
                        data: datos.inscripciones,
                        backgroundColor: datos.etiquetas.map((e) => e === 'Hoy' ? color('--serie-inscripciones-hoy') : color('--serie-inscripciones')),
                        borderRadius: { topLeft: 4, topRight: 4 },
                        borderSkipped: 'bottom',
                        maxBarThickness: 36,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { ...tooltip, callbacks: { label: (c) => plural(c.parsed.y, 'inscripción', 'inscripciones') } }
                    },
                    scales: ejes
                }
            });

            // Rentas por fecha de evento: línea con relleno tenue
            new Chart(document.getElementById('graficaRentas'), {
                type: 'line',
                data: {
                    labels: datos.etiquetas,
                    datasets: [{
                        label: 'Rentas',
                        data: datos.rentas,
                        borderColor: color('--serie-rentas'),
                        backgroundColor: 'rgba(106, 76, 226, 0.08)',
                        fill: true,
                        borderWidth: 2,
                        tension: 0.3,
                        pointRadius: datos.etiquetas.length > 7 ? 0 : 4,
                        pointHoverRadius: 5,
                        pointBackgroundColor: color('--serie-rentas'),
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: { ...tooltip, callbacks: { label: (c) => plural(c.parsed.y, 'evento', 'eventos') } }
                    },
                    scales: ejes
                }
            });

            // Alumnos por taller: dona + leyenda con número y % (el color nunca va solo)
            const lienzoTalleres = document.getElementById('graficaTalleres');
            if (lienzoTalleres) {
                const colores = ['#257de0', '#f47230', '#00b894', '#f2a600', '#a3a3a3']; // 4 talleres + "Otros" en gris
                const nombres = datos.talleres.map((t) => t.taller);
                const totales = datos.talleres.map((t) => t.total);
                const coloresTaller = datos.talleres.map((t, i) => t.taller.startsWith('Otros (') ? colores[4] : colores[i]);

                new Chart(lienzoTalleres, {
                    type: 'doughnut',
                    data: {
                        labels: nombres,
                        datasets: [{
                            data: totales,
                            backgroundColor: coloresTaller,
                            borderColor: '#ffffff',
                            borderWidth: 2,
                            hoverOffset: 4,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '68%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                ...tooltip,
                                callbacks: {
                                    label: (c) => plural(c.parsed, 'alumno', 'alumnos') + ' (' + Math.round(c.parsed / datos.totalInscritos * 100) + '%)'
                                }
                            }
                        }
                    }
                });

                const leyenda = document.getElementById('leyendaTalleres');
                datos.talleres.forEach((t, i) => {
                    const li = document.createElement('li');
                    const punto = document.createElement('span');
                    punto.className = 'punto';
                    punto.style.background = coloresTaller[i];
                    const nombre = document.createElement('span');
                    nombre.textContent = t.taller;
                    const valor = document.createElement('span');
                    valor.className = 'valor';
                    valor.textContent = t.total + ' (' + Math.round(t.total / datos.totalInscritos * 100) + '%)';
                    li.append(punto, nombre, valor);
                    leyenda.append(li);
                });
            }
        })();
    </script>
@endsection
