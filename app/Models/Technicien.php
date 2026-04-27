<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Intervention;
use App\Models\TechnicienLog;

class Technicien extends Model
{
    use HasFactory;

    /**
     * Champs modifiables en masse
     * (permet les create() et update() sécurisés)
     */
    protected $fillable = [
        'user_id',
        'nom',
        'prenom',
        'telephone',
        'specialite',
        'statut',
        'latitude',
        'longitude',
    ];

    // ============================================================
    // 🔵 RELATION AVEC USER
    // Un technicien appartient à un utilisateur (table users)
    // ============================================================
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ============================================================
    // 🔵 RELATION AVEC LES INTERVENTIONS
    // Un technicien peut avoir plusieurs interventions assignées
    // ============================================================
    public function interventions()
    {
        return $this->hasMany(Intervention::class);
    }

    // ============================================================
    // 🔵 RELATION AVEC L’HISTORIQUE (logs)
    // Permettra de tracer les actions du technicien :
    // - changement de statut
    // - début intervention
    // - fin intervention
    // - mise à jour GPS
    // ============================================================
    public function logs()
    {
        return $this->hasMany(TechnicienLog::class);
    }
}
