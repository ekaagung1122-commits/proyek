<?php

namespace App\Http\Controllers\AdminGunung;

use App\Models\Gunung;
use App\Models\AdminRequest;
use App\Models\Booking;
use App\Models\Basecamp;
use Barryvdh\DomPDF\Facade\Pdf;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $report = $this->buildReport($request);

        return response()->json([
            'message' => 'Laporan Admin Gunung',
            'data' => [
                'summary' => $report['summary'],
                'bookings_by_status' => $report['bookings_by_status'],
                'gunung_data' => $report['gunung_data'],
            ]
        ]);
    }

    public function downloadPdf(Request $request)
    {
        $report = $this->buildReport($request);

        $pdf = Pdf::loadView('pdf.admin-gunung-report', [
            'summary' => $report['summary'],
            'bookings_by_status' => $report['bookings_by_status'],
            'gunungData' => $report['gunung_data'],
            'bookings' => $report['bookings'],
            'user' => auth()->user(),
            'from' => $request->from,
            'to' => $request->to
        ]);

        return $pdf->download('laporan-admin-gunung.pdf');
    }

    private function buildReport(Request $request): array
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $userId = auth()->id();

        $gunungs = Gunung::where('created_by', $userId)
            ->with('basecamps')
            ->withCount('galeris')
            ->latest()
            ->get();

        $gunungIds = $gunungs->pluck('id');
        $basecampIds = Basecamp::whereIn('gunung_id', $gunungIds)->pluck('id');

        $bookingQuery = Booking::with(['basecamp.gunung', 'user'])
            ->whereIn('basecamp_id', $basecampIds);

        if ($request->filled('from')) {
            $bookingQuery->whereDate('tanggal_naik', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $bookingQuery->whereDate('tanggal_naik', '<=', $request->to);
        }

        $bookings = $bookingQuery->latest()->get();

        $summary = [
            'total_gunung' => $gunungs->count(),
            'gunung_aktif' => $gunungs->filter(fn ($gunung) => (bool) $gunung->status)->count(),
            'gunung_tidak_aktif' => $gunungs->filter(fn ($gunung) => ! $gunung->status)->count(),
            'total_basecamp' => $basecampIds->count(),
            'total_galeri' => $gunungs->sum('galeris_count'),
            'total_bookings' => $bookings->count(),
            'total_income' => $bookings
                ->whereIn('status', ['confirmed', 'completed'])
                ->sum('total_price'),
            'total_request' => AdminRequest::where('request_by', $userId)
                ->where('request_type', 'admin_basecamp')
                ->count(),
        ];

        $bookingsByStatus = [
            'pending' => $bookings->where('status', 'pending')->count(),
            'confirmed' => $bookings->where('status', 'confirmed')->count(),
            'completed' => $bookings->where('status', 'completed')->count(),
            'cancelled' => $bookings->where('status', 'cancelled')->count(),
        ];

        $gunungData = $gunungs->map(function ($gunung) use ($bookings) {
            $basecampIdsForGunung = $gunung->basecamps->pluck('id');
            $relatedBookings = $bookings->whereIn('basecamp_id', $basecampIdsForGunung);

            return [
                'id' => $gunung->id,
                'nama' => $gunung->nama,
                'lokasi' => $gunung->lokasi,
                'status' => (bool) $gunung->status,
                'status_label' => $gunung->status ? 'Aktif' : 'Nonaktif',
                'ketinggian' => $gunung->ketinggian,
                'tingkat_kesulitan' => $gunung->tingkat_kesulitan,
                'basecamp_count' => $gunung->basecamps->count(),
                'galeri_count' => $gunung->galeris_count ?? 0,
                'booking_count' => $relatedBookings->count(),
                'income' => $relatedBookings
                    ->whereIn('status', ['confirmed', 'completed'])
                    ->sum('total_price'),
            ];
        })->values();

        return [
            'summary' => $summary,
            'bookings_by_status' => $bookingsByStatus,
            'gunung_data' => $gunungData,
            'bookings' => $bookings,
        ];
    }
}
