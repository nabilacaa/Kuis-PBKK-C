<?php

namespace App\Controllers;

use App\Services\QRCodeService;
use App\Services\ReportService;
use CodeIgniter\HTTP\ResponseInterface;

class ReportController extends BaseController
{
    public function index(): string
    {
        $role        = (string) session()->get('role');
        $organizerId = $role === 'organizer' ? (int) session()->get('user_id') : null;
        $startDate   = trim((string) $this->request->getGet('start_date'));
        $endDate     = trim((string) $this->request->getGet('end_date'));

        $report = (new ReportService())->getEventRevenueReport($organizerId, $startDate, $endDate);

        return view('admin/reports/index', [
            'title'     => 'Laporan Penjualan & Kehadiran – TIKETIN',
            'report'    => $report,
            'startDate' => $startDate,
            'endDate'   => $endDate,
        ]);
    }

    public function exportCsv(): ResponseInterface
    {
        $role        = (string) session()->get('role');
        $organizerId = $role === 'organizer' ? (int) session()->get('user_id') : null;
        $startDate   = trim((string) $this->request->getGet('start_date'));
        $endDate     = trim((string) $this->request->getGet('end_date'));

        $service = new ReportService();
        $data    = $service->getEventRevenueReport($organizerId, $startDate, $endDate);
        $rows    = [];

        foreach ($data as $row) {
            $rows[] = [
                $row['event_name'],
                $row['event_date'],
                $row['venue'],
                $row['quota'],
                $row['sold'],
                $row['paid_orders'],
                $row['revenue'],
                $row['checkins'],
            ];
        }

        $csv = $service->buildCsv(
            ['Nama Acara', 'Tanggal', 'Lokasi', 'Total Kuota', 'Tiket Terjual', 'Transaksi Paid', 'Pendapatan (IDR)', 'Total Check-In'],
            $rows
        );

        return $this->response
            ->setContentType('text/csv', 'utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="laporan-tiketin-' . date('Ymd') . '.csv"')
            ->setBody($csv);
    }

    public function exportPdf(): ResponseInterface
    {
        $role        = (string) session()->get('role');
        $organizerId = $role === 'organizer' ? (int) session()->get('user_id') : null;
        $startDate   = trim((string) $this->request->getGet('start_date'));
        $endDate     = trim((string) $this->request->getGet('end_date'));

        $data  = (new ReportService())->getEventRevenueReport($organizerId, $startDate, $endDate);
        $lines = [
            'Periode: ' . ($startDate ?: 'Semua') . ' s/d ' . ($endDate ?: 'Semua'),
            'Dicetak: ' . date('Y-m-d H:i:s'),
            '------------------------------------------------------------------',
        ];

        $grandRevenue = 0.0;
        $grandSold    = 0;
        $grandCheckin = 0;

        foreach ($data as $row) {
            $grandRevenue += (float) $row['revenue'];
            $grandSold    += (int) $row['sold'];
            $grandCheckin += (int) $row['checkins'];

            $lines[] = $row['event_name'] . ' (' . $row['event_date'] . ')';
            $lines[] = '  Terjual: ' . $row['sold'] . '/' . $row['quota']
                . ' | Check-in: ' . $row['checkins']
                . ' | Pendapatan: Rp ' . number_format((float) $row['revenue'], 0, ',', '.');
        }

        $lines[] = '------------------------------------------------------------------';
        $lines[] = 'TOTAL TIKET TERJUAL : ' . $grandSold;
        $lines[] = 'TOTAL CHECK-IN      : ' . $grandCheckin;
        $lines[] = 'TOTAL PENDAPATAN    : Rp ' . number_format($grandRevenue, 0, ',', '.');

        $pdf = (new QRCodeService())->buildSimplePdf('LAPORAN PENJUALAN & KEHADIRAN TIKETIN', $lines);

        return $this->response
            ->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="laporan-tiketin-' . date('Ymd') . '.pdf"')
            ->setBody($pdf);
    }
}
