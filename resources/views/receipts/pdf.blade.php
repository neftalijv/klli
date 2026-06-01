<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recibo {{ $receipt->folio }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #0f172a;
            font-size: 12px;
            margin: 0;
            padding: 28px;
        }

        .page {
            border: 1px solid #cbd5e1;
            border-radius: 16px;
            padding: 26px;
        }

        .header {
            text-align: center;
            margin-bottom: 10px;
        }

        .logo {
            margin-top: -20px;
            height: 300px;
            margin-bottom: 10px;
        }

        .community {
            font-size: 16px;
            font-weight: 700;
        }

        .title {
            margin-top: 8px;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .top-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
            table-layout: fixed;
        }

        .left-col {
            width: 70%;
            vertical-align: top;
        }

        .right-col {
            width: 25%;
            vertical-align: top;
        }

        .left-box,
        .right-box {
            border: 1px solid #cbd5e1;
            border-radius: 19px;
            padding: 16px;
            vertical-align: top;
            display: block;
        }


        .right-box {
            text-align: center;
            padding-left: 10%;
            min-height: 240px;
        }


        .spacer {
            width: 5%;
        }

        .section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 10px;
        }

        .row {
            margin-bottom: 8px;
        }

        .label {
            font-weight: 700;
            color: #334155;
        }

        .amount-box {
            margin-top: 20px;
            border: 1px solid #0f172a;
            border-radius: 14px;
            padding: 16px;
            background: #f8fafc;
            text-align: right;
        }

        .amount-label {
            color: #475569;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .amount-value {
            margin-top: 6px;
            font-size: 24px;
            font-weight: 700;
        }

        .notes-box {
            margin-top: 20px;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            padding: 16px;
            min-height: 80px;
        }

        .qr-wrapper {
            margin-top: 8px;
            margin-bottom: 8px;
        }

        .validation-text {
            font-size: 10px;
            color: #64748b;
            word-break: break-word;
            position: ;
            bottom: 10px;
        }


        .footer {
            margin-top: 24px;
            text-align: center;
            font-size: 10px;
            color: #64748b;
        }
    </style>
</head>
<body>
    @php
        $buildingCode = data_get($snapshot, 'building_code', $payment?->unit?->building_code);
        $unitCode = data_get($snapshot, 'unit_code', $payment?->unit?->unit_code);
        $payerName = data_get($snapshot, 'payer_name', $payment?->payer_name);
        $conceptLabel = data_get($snapshot, 'concept_label', $payment?->concept_label);
        $period = data_get($snapshot, 'period', $payment?->period);
        $paymentMethod = data_get($snapshot, 'payment_method', $payment?->payment_method);
        $reference = data_get($snapshot, 'reference', $payment?->reference);
        $notes = data_get($snapshot, 'notes', $payment?->notes);
        $communityName = data_get($snapshot, 'community_name', $community?->name);
    @endphp

    <div class="page">
        <div class="header">
           @if(!empty($logoBase64))
    <img src="{{ $logoBase64 }}" alt="Logo del coto" class="logo">
    @else
<div class="community">{{ $communityName }}</div>
@endif
            <div class="title">RECIBO DE PAGO</div>
        </div>

        <table class="top-table">
            <tr>
                <td class="left-col">
                <div class="left-box">
                    <div class="section-title">Datos del recibo</div>

                    <div class="row">
                        <span class="label">Folio:</span>
                        {{ $receipt->folio }}
                    </div>

                    <div class="row">
                        <span class="label">Fecha de emisión:</span>
                        {{ $receipt->issued_at?->format('d/m/Y H:i') }}
                    </div>

                    <div class="row">
                        <span class="label">Edificio:</span>
                        {{ $buildingCode }}
                    </div>

                    <div class="row">
                        <span class="label">Departamento:</span>
                        {{ $unitCode }}
                    </div>

                    <div class="row">
                        <span class="label">Pagador:</span>
                        {{ $payerName }}
                    </div>

                    <div class="row">
                        <span class="label">Concepto:</span>
                        {{ $conceptLabel }}
                    </div>

                    @if(!empty($period))
                        <div class="row">
                            <span class="label">Periodo:</span>
                            {{ $period }}
                        </div>
                    @endif

                    <div class="row">
                        <span class="label">Método de pago:</span>
                        {{ match($paymentMethod) {
                            'transfer' => 'Transferencia',
                            'deposit'  => 'Depósito',
                            'cash'     => 'Efectivo',
                            'card'     => 'Tarjeta',
                            default    => $paymentMethod,
                        } }}
                    </div>

                    @if(!empty($reference))
                        <div class="row">
                            <span class="label">Referencia:</span>
                            {{ $reference }}
                        </div>
                    @endif
                    </div>
                </td>

                <td class="spacer"></td>

                <td class="right-col">
                <div class="right-box">
                    <div class="section-title">Validación</div>

                    <div class="qr-wrapper">
                       @if(!empty($qrBase64))
    <img src="{{ $qrBase64 }}" style="width: 120px; height: 120px;">
@endif                    </div>

                    <div class="validation-text">
                        Escanea para validar este recibo
                    </div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="amount-box">
            <div class="amount-label">Total pagado</div>
            <div class="amount-value">${{ number_format((float) $receipt->total, 2) }}</div>
        </div>

        <div class="notes-box">
            <div class="section-title">Observaciones</div>
            <div>{{ filled($notes) ? $notes : 'Sin observaciones.' }}</div>
        </div>

        <div class="footer">
            Documento generado por KLLI.
        </div>
    </div>
</body>
</html>
