<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SontaMinistration extends Model
{
    protected $fillable = ['ministry_id', 'service_id', 'service_date', 'member_ids', 'revision'];
    protected $casts = ['member_ids' => 'array', 'service_date' => 'date'];
    public function service() { return $this->belongsTo(Service::class); }
}
