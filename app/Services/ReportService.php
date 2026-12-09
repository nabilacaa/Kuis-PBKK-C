<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class ReportService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Statistik dashboard untuk Admin (global) atau Organizer (event miliknya).
     *
     * @return array<string, mixed>
     */
    public function getDashboardStats(?int $organizerId = null): array
    {
        $evBuilder = $this->db->table('events')->where('deleted_at IS NULL', null, false);
        if ($organizerId !== null) {
            $evBuilder->where('organizer_id', $organizerId);
        }
        $totalEvents = $evBuilder->countAllResults();

        $tcBuilder = $this->db->table('ticket_categories tc')
            ->select('COALESCE(SUM(tc.sold_qty), 0) AS sold, COALESCE(SUM(tc.quota), 0) AS quota')
            ->join('events e', 'e.id = tc.event_id', 'inner')
            ->where('e.deleted_at IS NULL', null, false);
        if ($organizerId !== null) {
            $tcBuilder->where('e.organizer_id', $organizerId);
        }
        $tcAgg = $tcBuilder->get()->getRowArray();

        $bkBuilder = $this->db->table('bookings b')
            ->select('COUNT(b.id) AS total_tx, COALESCE(SUM(CASE WHEN b.status = "Paid" THEN b.total_amount ELSE 0 END), 0) AS revenue')
            ->join('events e', 'e.id = b.event_id', 'inner');
        if ($organizerId !== null) {
            $bkBuilder->where('e.organizer_id', $organizerId);
        }
        $bkAgg = $bkBuilder->get()->getRowArray();

        $ciBuilder = $this->db->table('check_ins ci')
            ->join('e_tickets et', 'et.id = ci.e_ticket_id', 'inner')
            ->join('booking_items bi', 'bi.id = et.booking_item_id', 'inner')
            ->join('bookings b', 'b.id = bi.booking_id', 'inner')
            ->join('events e', 'e.id = b.event_id', 'inner');
        if ($organizerId !== null) {
            $ciBuilder->where('e.organizer_id', $organizerId);
        }
        $totalCheckins = $ciBuilder->countAllResults();

        $recentBuilder = $this->db->table('bookings b')
            ->select('b.*, e.event_name, u.name AS customer_name')
            ->join('events e', 'e.id = b.event_id', 'inner')
            ->join('users u', 'u.id = b.user_id', 'inner');
        if ($organizerId !== null) {
            $recentBuilder->where('e.organizer_id', $organizerId);
        }
        $recentBookings = $recentBuilder->orderBy('b.id', 'DESC')->limit(8)->get()->getResultArray();

        $eventSalesBuilder = $this->db->table('events e')
            ->select('e.id, e.event_name, COALESCE(SUM(tc.sold_qty), 0) AS sold_tickets, COALESCE(SUM(tc.quota), 0) AS total_quota')
            ->join('ticket_categories tc', 'tc.event_id = e.id', 'left')
            ->where('e.deleted_at IS NULL', null, false);
        if ($organizerId !== null) {
            $eventSalesBuilder->where('e.organizer_id', $organizerId);
        }
        $eventSales = $eventSalesBuilder->groupBy('e.id, e.event_name')->orderBy('sold_tickets', 'DESC')->limit(6)->get()->getResultArray();

        return [
            'total_events'    => $totalEvents,
            'tickets_sold'    => (int) ($tcAgg['sold'] ?? 0),
            'total_quota'     => (int) ($tcAgg['quota'] ?? 0),
            'total_bookings'  => (int) ($bkAgg['total_tx'] ?? 0),
            'total_revenue'   => (float) ($bkAgg['revenue'] ?? 0),
            'total_checkins'  => $totalCheckins,
            'recent_bookings' => $recentBookings,
            'event_sales'     => $eventSales,
        ];
    }

    /**
     * Laporan pendapatan & kehadiran per acara.
     *
     * @return list<array<string, mixed>>
     */
    public function getEventRevenueReport(?int $organizerId = null, string $startDate = '', string $endDate = ''): array
    {
        $builder = $this->db->table('events e')
            ->select('e.id, e.event_name, e.event_date, e.venue, e.status')
            ->where('e.deleted_at IS NULL', null, false);

        if ($organizerId !== null) {
            $builder->where('e.organizer_id', $organizerId);
        }
        if ($startDate !== '') {
            $builder->where('e.event_date >=', $startDate);
        }
        if ($endDate !== '') {
            $builder->where('e.event_date <=', $endDate);
        }

        $events = $builder->orderBy('e.event_date', 'DESC')->get()->getResultArray();

        foreach ($events as &$ev) {
            $tc = $this->db->table('ticket_categories')
                ->select('COALESCE(SUM(quota), 0) AS quota, COALESCE(SUM(sold_qty), 0) AS sold')
                ->where('event_id', $ev['id'])
                ->get()
                ->getRowArray();

            $rev = $this->db->table('bookings')
                ->select('COUNT(id) AS paid_orders, COALESCE(SUM(total_amount), 0) AS revenue')
                ->where('event_id', $ev['id'])
                ->where('status', 'Paid')
                ->get()
                ->getRowArray();

            $ci = $this->db->table('check_ins ci')
                ->join('e_tickets et', 'et.id = ci.e_ticket_id', 'inner')
                ->join('booking_items bi', 'bi.id = et.booking_item_id', 'inner')
                ->join('bookings b', 'b.id = bi.booking_id', 'inner')
                ->where('b.event_id', $ev['id'])
                ->countAllResults();

            $ev['quota']       = (int) ($tc['quota'] ?? 0);
            $ev['sold']        = (int) ($tc['sold'] ?? 0);
            $ev['paid_orders'] = (int) ($rev['paid_orders'] ?? 0);
            $ev['revenue']     = (float) ($rev['revenue'] ?? 0);
            $ev['checkins']    = $ci;
        }

        return $events;
    }

    /**
     * Menghasilkan string CSV (Excel-friendly dengan UTF-8 BOM).
     *
     * @param list<string>              $headers
     * @param list<list<scalar|null>>   $rows
     */
    public function buildCsv(array $headers, array $rows): string
    {
        $fp = fopen('php://temp', 'r+');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, $headers);
        foreach ($rows as $row) {
            fputcsv($fp, $row);
        }
        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);

        return $csv;
    }
}
