<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Models\PaymentReceipt;
use App\Services\Receipts\ReceiptFolioService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function createWithReceipt(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $payment = Payment::create($data);

            $payment->load(['community', 'unit']);

            $folioService = app(ReceiptFolioService::class);

            $folioData = $folioService->generate(
                $payment->community,
                $payment->unit,
                now()
            );

            $receipt = PaymentReceipt::create([
                'community_id' => $payment->community_id,
                'payment_id' => $payment->id,
                'folio' => $folioData['folio'],
                'receipt_period' => $folioData['receipt_period'],
                'sequence' => $folioData['sequence'],
                'issued_at' => now(),
                'verification_uuid' => (string) Str::uuid(),
                'total' => $payment->amount,
                'snapshot' => [
                    'community_code' => $payment->community->code,
                    'community_name' => $payment->community->name,
                    'building_code' => $payment->unit->building_code,
                    'unit_code' => $payment->unit->unit_code,
                    'payer_name' => $payment->payer_name,
                    'concept_type' => $payment->concept_type,
                    'concept_label' => $payment->concept_label,
                    'period' => $payment->period,
                    'amount' => $payment->amount,
                    'payment_method' => $payment->payment_method,
                    'reference' => $payment->reference,
                    'notes' => $payment->notes,
                ],
            ]);

            return [
                'payment' => $payment,
                'receipt' => $receipt,
            ];
        });
    }
}
