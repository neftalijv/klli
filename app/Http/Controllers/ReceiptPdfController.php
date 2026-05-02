<?php

namespace App\Http\Controllers;

use App\Models\PaymentReceipt;
use App\Services\Receipts\ReceiptPdfService;

class ReceiptPdfController extends Controller
{
    public function show(PaymentReceipt $receipt, ReceiptPdfService $pdfService)
    {
        return $pdfService->build($receipt)->stream("recibo-{$receipt->folio}.pdf");
    }

    public function download(PaymentReceipt $receipt, ReceiptPdfService $pdfService)
    {
        return $pdfService->build($receipt)->download("recibo-{$receipt->folio}.pdf");
    }
}
