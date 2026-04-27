<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Intervention extends Model
{
    protected $fillable = [
        'client_id',
        'technicien_id',
        'statut',
        'date_intervention',
        'adresse',
        'description',
    ];

    // Relation client
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    // Relation technicien
    public function technicien()
    {
        return $this->belongsTo(Technicien::class);
    }
}
