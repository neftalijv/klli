<?php

namespace App\Services\Receipts;

use App\Models\Community;
use App\Models\Unit;
use App\Models\PaymentReceipt;
use DateTimeInterface;

class ReceiptFolioService
{
    public function generate(Community $community, Unit $unit, DateTimeInterface $issuedAt): array
    {
        $communityCode = strtoupper(trim($community->code));
        $buildingCode = strtoupper(trim($unit->building_code));
        $unitCode = strtoupper(trim($unit->unit_code));

        $receiptPeriod = $issuedAt->format('Ym');
        $sequence = $this->getNextSequence($community->id, $unit->id, $receiptPeriod);

        $folio = sprintf(
            '%s-%s-%s_%s_%04d',
            $communityCode,
            $buildingCode,
            $unitCode,
            $receiptPeriod,
            $sequence
        );

        return [
            'folio' => $folio,
            'receipt_period' => $receiptPeriod,
            'sequence' => $sequence,
        ];
    }

    protected function getNextSequence(int $communityId, int $unitId, string $receiptPeriod): int
    {
        return PaymentReceipt::query()
            ->where('community_id', $communityId)
            ->where('receipt_period', $receiptPeriod)
            ->whereHas('payment', function ($query) use ($unitId) {
                $query->where('unit_id', $unitId);
            })
            ->count() + 1;
    }
}
