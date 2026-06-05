<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Dashboard - Simulador de Incidencias</title>
    <style>{!! $pdf_styles !!}</style>
</head>
<body>
    @php
        $imgs = $chart_images ?? [];
        $tieneGraficos = !empty(array_filter($imgs));
        $totalTipo = ($chart_tipo['voz'] ?? 0) + ($chart_tipo['texto'] ?? 0);
        $pctVoz = $totalTipo > 0 ? round((($chart_tipo['voz'] ?? 0) / $totalTipo) * 100, 1) : 0;
        $pctTexto = $totalTipo > 0 ? round((($chart_tipo['texto'] ?? 0) / $totalTipo) * 100, 1) : 0;
        $totalDistribucion = array_sum($distribucion_notas);
        $notaMediaGlobal = count($evolucion_notas) > 0
            ? round(array_sum($evolucion_notas) / count($evolucion_notas), 2)
            : '-';
        $ultimaNota = count($evolucion_notas) > 0 ? end($evolucion_notas) : '-';
    @endphp

    <div class="pdf-header">
        <h1>Dashboard - Simulador de Incidencias</h1>
        <p>Informe generado el {{ $fecha_exportacion }}</p>
    </div>

    <table class="pdf-kpis">
        <tr>
            <td>
                <span class="label">Simulacros este mes</span>
                <span class="value value--blue">{{ $simulacros_este_mes }}</span>
            </td>
            <td>
                <span class="label">Nota media global</span>
                <span class="value value--green">{{ $nota_media_global }}/10</span>
            </td>
            <td>
                <span class="label">Tasa de aprobados</span>
                <span class="value value--purple">{{ $tasa_aprobados }}%</span>
            </td>
            <td>
                <span class="label">Técnicos activos</span>
                <span class="value value--orange">{{ $tecnicos_activos }}</span>
            </td>
            <td>
                <span class="label">Asig. pendientes</span>
                <span class="value value--indigo">{{ $asignaciones_pendientes }}</span>
            </td>
        </tr>
    </table>

    <div class="pdf-summary-box">
        <table>
            <tr>
                <td class="label">Total simulacros (voz + texto)</td>
                <td class="value">{{ $totalTipo }}</td>
                <td class="label">Nota media global (últimos meses)</td>
                <td class="value">{{ $notaMediaGlobal }}</td>
            </tr>
            <tr>
                <td class="label">Voz / Texto</td>
                <td class="value">{{ $chart_tipo['voz'] ?? 0 }} / {{ $chart_tipo['texto'] ?? 0 }}</td>
                <td class="label">Último mes registrado</td>
                <td class="value">{{ $ultimaNota }}</td>
            </tr>
            <tr>
                <td class="label">Simulacros calificados</td>
                <td class="value">{{ $totalDistribucion }}</td>
                <td class="label">Top técnico (nota)</td>
                <td class="value">
                    @if($top_tecnicos->isNotEmpty())
                        {{ $top_tecnicos->first()->name }} ({{ number_format($top_tecnicos->first()->conversaciones_avg_nota, 1) }})
                    @else
                        —
                    @endif
                </td>
            </tr>
        </table>
    </div>

    @if($tieneGraficos)
        <div class="pdf-section">
            <div class="pdf-section-title">Gráficos y datos</div>

            <table class="pdf-charts-row">
                <tr>
                    @if(!empty($imgs['modos']))
                        <td>
                            <div class="pdf-chart-box">
                                <div class="pdf-section-title pdf-section-title--inline">Top 10 modos</div>
                                <img src="{{ $imgs['modos'] }}" alt="Top modos">
                                <div class="pdf-chart-numbers">
                                    <table class="pdf-data pdf-data--compact">
                                        <thead>
                                            <tr><th>Modo</th><th>Nº</th><th>Nota</th></tr>
                                        </thead>
                                        <tbody>
                                            @foreach($chart_labels as $i => $nombre)
                                                <tr>
                                                    <td>{{ Str::limit($nombre, 28) }}</td>
                                                    <td>{{ $chart_totales[$i] ?? 0 }}</td>
                                                    <td>{{ $chart_notas[$i] ?? '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </td>
                    @endif
                    @if(!empty($imgs['tipo']))
                        <td>
                            <div class="pdf-chart-box">
                                <div class="pdf-section-title pdf-section-title--inline">Voz vs texto</div>
                                <img src="{{ $imgs['tipo'] }}" alt="Tipo">
                                <div class="pdf-chart-numbers">
                                    <table class="pdf-stats-inline">
                                        <tr><td>Voz</td><td class="num">{{ $chart_tipo['voz'] ?? 0 }}</td><td class="num">{{ $pctVoz }}%</td></tr>
                                        <tr><td>Texto</td><td class="num">{{ $chart_tipo['texto'] ?? 0 }}</td><td class="num">{{ $pctTexto }}%</td></tr>
                                        <tr><td><strong>Total</strong></td><td class="num"><strong>{{ $totalTipo }}</strong></td><td class="num">100%</td></tr>
                                    </table>
                                </div>
                            </div>
                        </td>
                    @endif
                </tr>
            </table>

            <table class="pdf-charts-row">
                <tr>
                    @if(!empty($imgs['distribucion']))
                        <td>
                            <div class="pdf-chart-box">
                                <div class="pdf-section-title pdf-section-title--inline">Distribución calificaciones</div>
                                <img src="{{ $imgs['distribucion'] }}" alt="Distribución">
                                <div class="pdf-chart-numbers">
                                    <table class="pdf-data pdf-data--compact">
                                        <thead><tr><th>Rango</th><th>Cantidad</th><th>%</th></tr></thead>
                                        <tbody>
                                            @foreach($distribucion_notas as $rango => $cantidad)
                                                <tr>
                                                    <td>{{ $rango }}</td>
                                                    <td>{{ $cantidad }}</td>
                                                    <td>{{ $totalDistribucion > 0 ? round(($cantidad / $totalDistribucion) * 100, 1) : 0 }}%</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </td>
                    @endif
                    @if(!empty($imgs['evolucion']))
                        <td>
                            <div class="pdf-chart-box">
                                <div class="pdf-section-title pdf-section-title--inline">Evolución global</div>
                                <img src="{{ $imgs['evolucion'] }}" alt="Evolución">
                                <div class="pdf-chart-numbers">
                                    <table class="pdf-data pdf-data--compact">
                                        <thead><tr><th>Mes</th><th>Nota media</th></tr></thead>
                                        <tbody>
                                            @foreach($evolucion_labels as $i => $mes)
                                                <tr>
                                                    <td>{{ $mes }}</td>
                                                    <td>{{ $evolucion_notas[$i] ?? '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </td>
                    @endif
                </tr>
            </table>
        </div>
    @endif

    <div class="pdf-section">
        <div class="pdf-section-title">Top 10 modos más realizados</div>
        <table class="pdf-data">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Modo</th>
                    <th>Simulacros</th>
                    <th>Nota media</th>
                </tr>
            </thead>
            <tbody>
                @forelse($chart_labels as $i => $nombre)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $nombre }}</td>
                        <td>{{ $chart_totales[$i] ?? 0 }}</td>
                        <td>{{ $chart_notas[$i] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Sin datos</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pdf-section">
        <div class="pdf-section-title">Ranking top 5 técnicos</div>
        <table class="pdf-data">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Técnico</th>
                    <th>Simulacros</th>
                    <th>Nota media</th>
                </tr>
            </thead>
            <tbody>
                @forelse($top_tecnicos as $index => $tecnico)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $tecnico->name }}</td>
                        <td>{{ $tecnico->conversaciones_count }}</td>
                        <td>{{ number_format($tecnico->conversaciones_avg_nota, 1) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Sin datos</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pdf-section">
        <div class="pdf-section-title">Distribución por tipo y calificaciones</div>
        <table class="pdf-two-cols">
            <tr>
                <td>
                    <table class="pdf-data">
                        <thead><tr><th>Tipo</th><th>Cantidad</th><th>%</th></tr></thead>
                        <tbody>
                            <tr>
                                <td>Voz</td>
                                <td>{{ $chart_tipo['voz'] ?? 0 }}</td>
                                <td>{{ $pctVoz }}%</td>
                            </tr>
                            <tr>
                                <td>Texto</td>
                                <td>{{ $chart_tipo['texto'] ?? 0 }}</td>
                                <td>{{ $pctTexto }}%</td>
                            </tr>
                            <tr>
                                <td><strong>Total</strong></td>
                                <td><strong>{{ $totalTipo }}</strong></td>
                                <td>100%</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td>
                    <table class="pdf-data">
                        <thead><tr><th>Rango</th><th>Cantidad</th><th>%</th></tr></thead>
                        <tbody>
                            @foreach($distribucion_notas as $rango => $cantidad)
                                <tr>
                                    <td>{{ $rango }}</td>
                                    <td>{{ $cantidad }}</td>
                                    <td>{{ $totalDistribucion > 0 ? round(($cantidad / $totalDistribucion) * 100, 1) : 0 }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>
    </div>

    <div class="pdf-section">
        <div class="pdf-section-title">Evolución global (nota media)</div>
        <table class="pdf-data">
            <thead>
                <tr><th>Mes</th><th>Nota media</th></tr>
            </thead>
            <tbody>
                @forelse($evolucion_labels as $i => $mes)
                    <tr>
                        <td>{{ $mes }}</td>
                        <td>{{ $evolucion_notas[$i] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2">Sin datos</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pdf-footer">
        Simulador de Incidencias — Documento generado automáticamente
    </div>
</body>
</html>
