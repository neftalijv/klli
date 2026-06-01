<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de morosos – {{ $periodLabel }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #0f172a;
            font-size: 11px;
            margin: 0;
            padding: 24px;
        }

        .page {
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 24px;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 16px;
        }

        .community {
            font-size: 15px;
            font-weight: 700;
        }

        .title {
            margin-top: 6px;
            font-size: 17px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .subtitle {
            margin-top: 4px;
            font-size: 12px;
            color: #475569;
        }

        .summary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .summary td {
            padding: 6px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            text-align: center;
        }

        .summary-label {
            font-size: 10px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .summary-value {
            font-size: 16px;
            font-weight: 700;
            margin-top: 2px;
        }

        .summary-value.paid   { color: #059669; }
        .summary-value.unpaid { color: #dc2626; }
        .summary-value.total  { color: #1e293b; }

        .building-block {
            margin-bottom: 18px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 14px;
            page-break-inside: avoid;
        }

        .building-title {
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .building-meta {
            font-size: 10px;
            color: #64748b;
            margin-bottom: 12px;
        }

        .floor-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
            margin-top: 8px;
            margin-bottom: 6px;
        }

        .units-grid {
            width: 100%;
            border-collapse: collapse;
        }

        .unit-cell {
            width: 12%;
            padding: 5px 4px;
            text-align: center;
            font-weight: 700;
            font-size: 10px;
            border-radius: 6px;
            border: 1px solid transparent;
        }

        .unit-paid {
            background: #d1fae5;
            color: #065f46;
            border-color: #6ee7b7;
        }

        .unit-unpaid {
            background: #fee2e2;
            color: #991b1b;
            border-color: #fca5a5;
        }

        .legend {
            margin-bottom: 16px;
            font-size: 10px;
            color: #475569;
        }

        .legend-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            margin-right: 4px;
        }

        .footer {
            margin-top: 24px;
            text-align: center;
            font-size: 9px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 12px;
        }

        .defaulters-block {
            margin-bottom: 20px;
            border: 1px solid #fca5a5;
            border-radius: 10px;
            padding: 14px;
            background: #fff5f5;
            page-break-inside: avoid;
        }

        .defaulters-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #dc2626;
            margin-bottom: 10px;
        }

        .defaulter-badge {
            display: inline-block;
            border: 1px solid #fca5a5;
            border-radius: 6px;
            padding: 3px 8px;
            font-size: 10px;
            font-weight: 700;
            color: #991b1b;
            background: #ffffff;
            margin: 2px 3px 2px 0;
        }
    </style>
</head>
<body>
    <div class="page">

        {{-- Header --}}
        <div class="header">
            @if (!empty($logoBase64))
                <img src="{{ $logoBase64 }}" style="height:60px; margin-bottom:6px;">
            @else
                <div class="community">{{ $communityName }}</div>
            @endif
            <div class="title">Reporte de morosos</div>
            <div class="subtitle">Periodo: {{ $periodLabel }}</div>
        </div>

        {{-- Summary --}}
        @php
            $totalUnits  = collect($report)->map(fn ($floors) => collect($floors)->flatten(1))->flatten(1)->count();
            $paidCount   = collect($report)->map(fn ($floors) => collect($floors)->flatten(1)->where('paid', true))->flatten(1)->count();
            $unpaidCount = $totalUnits - $paidCount;
        @endphp

        <table class="summary">
            <tr>
                <td>
                    <div class="summary-label">Total unidades</div>
                    <div class="summary-value total">{{ $totalUnits }}</div>
                </td>
                <td>
                    <div class="summary-label">Pagados</div>
                    <div class="summary-value paid">{{ $paidCount }}</div>
                </td>
                <td>
                    <div class="summary-label">Sin pago</div>
                    <div class="summary-value unpaid">{{ $unpaidCount }}</div>
                </td>
                <td>
                    <div class="summary-label">% Cumplimiento</div>
                    <div class="summary-value total">{{ $totalUnits > 0 ? number_format($paidCount / $totalUnits * 100, 1) : '0.0' }}%</div>
                </td>
            </tr>
        </table>

        {{-- Compact defaulters list --}}
        @if ($unpaidCount > 0)
            <div class="defaulters-block">
                <div class="defaulters-title">Unidades morosas ({{ $unpaidCount }})</div>
                <div>
                    @foreach ($report as $buildingCode => $floors)
                        @foreach ($floors as $floor => $units)
                            @foreach ($units as $unit)
                                @if (!$unit['paid'])
                                    <span class="defaulter-badge">{{ $buildingCode }}-{{ $unit['unit_code'] }}</span>
                                @endif
                            @endforeach
                        @endforeach
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Buildings --}}
        @foreach ($report as $buildingCode => $floors)
            @php
                $bTotal  = collect($floors)->flatten(1)->count();
                $bPaid   = collect($floors)->flatten(1)->where('paid', true)->count();
            @endphp
            <div class="building-block">
                <div class="building-title">Edificio {{ $buildingCode }}</div>
                <div class="building-meta">{{ $bPaid }} de {{ $bTotal }} pagados</div>

                @foreach ($floors as $floor => $units)
                    <div class="floor-label">Piso {{ $floor }}</div>
                    <table class="units-grid">
                        <tr>
                            @foreach ($units as $i => $unit)
                                <td class="unit-cell {{ $unit['paid'] ? 'unit-paid' : 'unit-unpaid' }}">
                                    {{ $unit['unit_code'] }}
                                </td>
                                @if (($i + 1) % 8 === 0 && !$loop->last)
                                    </tr><tr>
                                @endif
                            @endforeach
                            @php $remainder = count($units) % 8; @endphp
                            @if ($remainder > 0)
                                @for ($i = 0; $i < 8 - $remainder; $i++)
                                    <td class="unit-cell"></td>
                                @endfor
                            @endif
                        </tr>
                    </table>
                @endforeach
            </div>
        @endforeach

        <div class="footer">
            Generado el {{ now()->format('d/m/Y H:i') }} · KLLI
        </div>
    </div>
</body>
</html>
