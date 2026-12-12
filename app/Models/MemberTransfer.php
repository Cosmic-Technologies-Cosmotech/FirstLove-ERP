<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberTransfer extends Model
{
    protected $table = 'member_transfer_history';

    protected $fillable = [
        'member_id', 'transfer_type', 'from_bacenta_id', 'to_bacenta_id',
        'from_ministry_id', 'to_ministry_id', 'actor_guard', 'actor_id', 'note', 'transferred_at',
    ];

    protected $casts = ['transferred_at' => 'datetime'];

    public function member(): BelongsTo { return $this->belongsTo(Member::class); }
    public function fromBacenta(): BelongsTo { return $this->belongsTo(Bacenta::class, 'from_bacenta_id'); }
    public function toBacenta(): BelongsTo { return $this->belongsTo(Bacenta::class, 'to_bacenta_id'); }
    public function fromMinistry(): BelongsTo { return $this->belongsTo(Ministry::class, 'from_ministry_id'); }
    public function toMinistry(): BelongsTo { return $this->belongsTo(Ministry::class, 'to_ministry_id'); }
    public function bacentaActor(): BelongsTo { return $this->belongsTo(Bacenta::class, 'actor_id'); }
    public function adminActor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
}
