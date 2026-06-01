<?php

namespace App\Services\Receipts;

use App\Models\PaymentReceipt;
use Barryvdh\DomPDF\Facade\Pdf;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;

class ReceiptPdfService
{
    public function build(PaymentReceipt $receipt)
    {
        $receipt->load([
            'payment.unit',
            'payment.community',
            'community',
        ]);

        $validationPath = route('receipts.validation.show', [
            'uuid' => $receipt->verification_uuid,
        ], false);
        $validationUrl = 'https://klli.app' . $validationPath;

        $renderer = new GDLibRenderer(220);
        $writer = new Writer($renderer);

        $qrBinary = $writer->writeString($validationUrl);
        $qrBase64 = 'data:image/png;base64,' . base64_encode($qrBinary);

        $logoBase64 = null;
        $logoFullPath = public_path('images/etna20-logo.png');

        if (file_exists($logoFullPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoFullPath));
        }

        return Pdf::loadView('receipts.pdf', [
            'receipt' => $receipt,
            'payment' => $receipt->payment,
            'community' => $receipt->community,
            'snapshot' => $receipt->snapshot ?? [],
            'validationUrl' => $validationUrl,
            'qrBase64' => $qrBase64,
            'logoBase64' => $logoBase64,
            'verificationUuid' => $receipt->verification_uuid,
        ])->setPaper('a4', 'portrait');
    }
}
