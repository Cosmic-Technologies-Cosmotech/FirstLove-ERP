<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Ministry extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['status' => 'boolean'];
    public function leader() { return $this->belongsTo(Member::class, 'leader_id'); }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'ministry');
    }
}
