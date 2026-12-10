<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MembershipAttendance extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'service_id',
        'service_date',
        'bacenta_id',
        'user_ids',
        'member_count',
    ];

    protected $casts = [
        'user_ids' => 'array',
    ];


    public function bacenta()
    {
        return $this->belongsTo(Bacenta::class, 'bacenta_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function presentMembers()
    {
        return Member::whereIn('id', $this->presentMemberIds())->get();
    }

    public function presentMemberIds()
    {
        $userIds = $this->user_ids ?? [];

        if (is_string($userIds)) {
            $decoded = json_decode($userIds, true);
            $userIds = is_array($decoded) ? $decoded : [];
        }

        return collect($userIds)->map(fn ($id) => (int) $id)->filter()->values()->all();
    }
}
