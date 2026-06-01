<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\Payment;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function defaultersPdf()
    {
        $period = request('period', now()->format('Y-m'));

        $community = Community::where('code', 'ETNA20')->firstOrFail();

        $units = Unit::query()
            ->where('community_id', $community->id)
            ->orderBy('building_code')
            ->orderBy('sort_order')
            ->get();

        $paidUnitIds = Payment::query()
            ->where('community_id', $community->id)
            ->where('concept_type', 'maintenance')
            ->where('period', $period)
            ->pluck('unit_id')
            ->toArray();

        $report = $units
            ->groupBy('building_code')
            ->map(fn ($buildingUnits) => $buildingUnits
                ->groupBy(fn ($unit) => $unit->floor_label ?: 'Sin piso')
                ->map(fn ($floorUnits) => $floorUnits->map(fn ($unit) => [
                    'id'        => $unit->id,
                    'unit_code' => $unit->unit_code,
                    'paid'      => in_array($unit->id, $paidUnitIds),
                ])->values()->toArray())
                ->toArray()
            )
            ->toArray();

        $logoBase64 = null;
        $logoPath   = public_path('images/etna20-logo.png');
        if (file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }

        $periodLabel = \Carbon\Carbon::createFromFormat('Y-m', $period)->translatedFormat('F Y');

        $pdf = Pdf::loadView('reports.defaulters-pdf', [
            'report'        => $report,
            'period'        => $period,
            'periodLabel'   => $periodLabel,
            'communityName' => $community->name,
            'logoBase64'    => $logoBase64,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("morosos-{$period}.pdf");
    }
}
