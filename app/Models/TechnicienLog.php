<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TechnicienLog extends Model
{
    protected $fillable = [
        'technicien_id',
        'action',
        'details',
    ];

    protected $casts = [
        'details' => 'array',
    ];

    public function technicien()
    {
        return $this->belongsTo(Technicien::class);
    }
}
