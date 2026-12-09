<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table            = 'events';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'organizer_id',
        'category_id',
        'event_name',
        'slug',
        'description',
        'poster',
        'event_date',
        'start_time',
        'end_time',
        'venue',
        'address',
        'status',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getPublishedCatalog(string $keyword = '', int $categoryId = 0): array
    {
        $builder = $this->db->table('events e')
            ->select('e.*, ec.category_name, u.name AS organizer_name')
            ->join('event_categories ec', 'ec.id = e.category_id', 'inner')
            ->join('users u', 'u.id = e.organizer_id', 'inner')
            ->where('e.status', 'published')
            ->where('e.deleted_at IS NULL', null, false);

        if ($categoryId > 0) {
            $builder->where('e.category_id', $categoryId);
        }

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('e.event_name', $keyword)
                ->orLike('e.venue', $keyword)
                ->orLike('e.description', $keyword)
                ->orLike('ec.category_name', $keyword)
                ->groupEnd();
        }

        $events = $builder->orderBy('e.event_date', 'ASC')->get()->getResultArray();

        foreach ($events as &$ev) {
            $tc = $this->db->table('ticket_categories')
                ->select('MIN(price) AS min_price, SUM(quota - reserved_qty - sold_qty) AS available_tickets')
                ->where('event_id', $ev['id'])
                ->where('status', 'active')
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getRowArray();

            $ev['min_price']         = $tc['min_price'] ?? 0;
            $ev['available_tickets'] = max(0, (int) ($tc['available_tickets'] ?? 0));
        }

        return $events;
    }

    public function findBySlugWithDetails(string $slug): ?array
    {
        $row = $this->db->table('events e')
            ->select('e.*, ec.category_name, u.name AS organizer_name')
            ->join('event_categories ec', 'ec.id = e.category_id', 'inner')
            ->join('users u', 'u.id = e.organizer_id', 'inner')
            ->where('e.slug', $slug)
            ->where('e.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }
}
