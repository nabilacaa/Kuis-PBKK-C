<?php

namespace App\Models;

use CodeIgniter\Model;

class EventOfficerModel extends Model
{
    protected $table            = 'event_officers';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'event_id',
        'officer_id',
        'assigned_at',
    ];

    public function isAssigned(int $eventId, int $officerId): bool
    {
        return $this->where('event_id', $eventId)
            ->where('officer_id', $officerId)
            ->countAllResults() > 0;
    }
}
