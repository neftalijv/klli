<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Validación de recibo</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    @php
        $communityName = data_get($snapshot, 'community_name', $community?->name);
        $communityCode = data_get($snapshot, 'community_code', $community?->code);
        $buildingCode = data_get($snapshot, 'building_code', $payment?->unit?->building_code);
        $unitCode = data_get($snapshot, 'unit_code', $payment?->unit?->unit_code);
        $payerName = data_get($snapshot, 'payer_name', $payment?->payer_name);
        $conceptLabel = data_get($snapshot, 'concept_label', $payment?->concept_label);
        $period = data_get($snapshot, 'period', $payment?->period);
        $paymentMethod = data_get($snapshot, 'payment_method', $payment?->payment_method);
        $reference = data_get($snapshot, 'reference', $payment?->reference);
        $notes = data_get($snapshot, 'notes', $payment?->notes);
    @endphp

    <div class="mx-auto max-w-5xl p-6 md:p-10">
        <div class="mb-8">
            <div class="mb-3 inline-flex items-center rounded-full bg-emerald-100 px-4 py-2 text-sm font-semibold text-emerald-700">
                Recibo válido
            </div>

            <h1 class="text-3xl font-bold tracking-tight md:text-4xl">
                Validación de recibo
            </h1>

            <p class="mt-3 max-w-2xl text-slate-600">
                Este comprobante fue localizado en el sistema y su información coincide con un recibo emitido por el coto.
            </p>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1.5fr_0.9fr]">
            <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="mb-6 flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-semibold text-slate-900">Datos del recibo</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Información verificada desde KLLI
                        </p>
                    </div>

                    <div class="rounded-2xl bg-slate-900 px-4 py-3 text-white shadow-sm">
                        <div class="text-xs uppercase tracking-wider text-slate-300">Folio</div>
                        <div class="mt-1 text-sm font-semibold">{{ $receipt->folio }}</div>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm text-slate-500">Coto</div>
                        <div class="mt-1 font-semibold">{{ $communityName }}</div>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm text-slate-500">Código</div>
                        <div class="mt-1 font-semibold">{{ $communityCode }}</div>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm text-slate-500">Fecha de emisión</div>
                        <div class="mt-1 font-semibold">{{ $receipt->issued_at?->format('d/m/Y H:i') }}</div>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm text-slate-500">Monto</div>
                        <div class="mt-1 text-lg font-bold">${{ number_format((float) $receipt->total, 2) }}</div>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm text-slate-500">Edificio</div>
                        <div class="mt-1 font-semibold">{{ $buildingCode }}</div>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm text-slate-500">Departamento</div>
                        <div class="mt-1 font-semibold">{{ $unitCode }}</div>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-4 md:col-span-2">
                        <div class="text-sm text-slate-500">Pagador</div>
                        <div class="mt-1 font-semibold">{{ $payerName }}</div>
                    </div>

                    <div class="rounded-2xl bg-slate-50 p-4 md:col-span-2">
                        <div class="text-sm text-slate-500">Concepto</div>
                        <div class="mt-1 font-semibold">{{ $conceptLabel }}</div>
                    </div>

                    @if(!empty($period))
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <div class="text-sm text-slate-500">Periodo</div>
                            <div class="mt-1 font-semibold">{{ $period }}</div>
                        </div>
                    @endif

                    <div class="rounded-2xl bg-slate-50 p-4">
                        <div class="text-sm text-slate-500">Método de pago</div>
                        <div class="mt-1 font-semibold">{{ $paymentMethod }}</div>
                    </div>

                    @if(!empty($reference))
                        <div class="rounded-2xl bg-slate-50 p-4 md:col-span-2">
                            <div class="text-sm text-slate-500">Referencia</div>
                            <div class="mt-1 font-semibold">{{ $reference }}</div>
                        </div>
                    @endif

                    <div class="rounded-2xl bg-slate-50 p-4 md:col-span-2">
                        <div class="text-sm text-slate-500">Observaciones</div>
                        <div class="mt-1 font-semibold">
                            {{ filled($notes) ? $notes : 'Sin observaciones.' }}
                        </div>
                    </div>
                </div>
            </section>

            <aside class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-slate-900">Autenticidad</h2>

                <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">
                    <div class="text-sm font-medium">Estado</div>
                    <div class="mt-1 text-lg font-bold">Válido</div>
                </div>

                <div class="mt-4 rounded-2xl bg-slate-50 p-4">
                    <div class="text-sm text-slate-500">Código de validación</div>
                    <div class="mt-2 break-all text-sm font-semibold text-slate-900">
                        {{ $receipt->verification_uuid }}
                    </div>
                </div>

                <div class="mt-4 rounded-2xl bg-slate-50 p-4">
                    <div class="text-sm text-slate-500">Emitido desde</div>
                    <div class="mt-2 font-semibold text-slate-900">
                        KLLI
                    </div>
                </div>

                <div class="mt-6 border-t border-slate-200 pt-4 text-sm leading-6 text-slate-500">
                    Si este recibo fue compartido contigo, puedes verificar su autenticidad escaneando el QR del documento o revisando este folio dentro del sistema.
                </div>
            </aside>
        </div>
    </div>
</body>
</html>
