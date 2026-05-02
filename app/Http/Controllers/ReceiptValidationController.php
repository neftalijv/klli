<?php

namespace App\Http\Controllers;

use App\Models\PaymentReceipt;

class ReceiptValidationController extends Controller
{
    public function show(string $uuid)
    {
        $receipt = PaymentReceipt::query()
            ->where('verification_uuid', $uuid)
            ->with([
                'payment.unit',
                'payment.community',
                'community',
            ])
            ->first();

        if (! $receipt) {
            return response()
                ->view('receipts.validation-invalid', [
                    'uuid' => $uuid,
                ], 404);
        }

        return view('receipts.validation', [
            'receipt' => $receipt,
            'snapshot' => $receipt->snapshot ?? [],
            'payment' => $receipt->payment,
            'community' => $receipt->community,
        ]);
    }
}
