<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Technicien;
use App\Models\Intervention;
use App\Models\TechnicienLog;

class DashboardController extends Controller
{
    // =========================================================================
    // 📌 DASHBOARD ADMIN — Vue globale en temps réel
    // =========================================================================
    //
    // Ce contrôleur renvoie toutes les données nécessaires à l’affichage
    // du Dashboard Vue.js :
    //
    //   ✔ Techniciens (position, statut, activité)
    //   ✔ Interventions (client, technicien, statut)
    //   ✔ Logs récents (dernières actions)
    //   ✔ Statistiques globales (widgets)
    //
    // Le front peut ensuite consommer ce JSON pour :
    //   → afficher la carte
    //   → afficher les panneaux latéraux
    //   → afficher les widgets
    //   → afficher les listes
    //
    // =========================================================================

    public function index()
    {
        // ---------------------------------------------------------------------
        // 1️⃣ TECHNICIENS — position + statut + activité
        // ---------------------------------------------------------------------
        $techniciens = Technicien::select(
                'id',
                'nom',
                'prenom',
                'statut',
                'latitude',
                'longitude',
                'updated_at'
            )
            ->withCount('interventions') // nombre total d’interventions
            ->get();


        // ---------------------------------------------------------------------
        // 2️⃣ INTERVENTIONS — avec client + technicien
        // ---------------------------------------------------------------------
        $interventions = Intervention::with([
                'client:id,nom,prenom',
                'technicien:id,nom,prenom'
            ])
            ->orderBy('created_at', 'desc')
            ->get();


        // ---------------------------------------------------------------------
        // 3️⃣ LOGS TECHNICIENS — dernières 24h
        // ---------------------------------------------------------------------
        $logs = TechnicienLog::with('technicien:id,nom,prenom')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();


        // ---------------------------------------------------------------------
        // 4️⃣ STATISTIQUES GLOBALES — pour les widgets du dashboard
        // ---------------------------------------------------------------------
        $stats = [
            'techniciens_actifs' => Technicien::where('statut', 'actif')->count(),
            'interventions_en_cours' => Intervention::where('statut', 'en cours')->count(),
            'interventions_du_jour' => Intervention::whereDate('date', today())->count(),
            'logs_24h' => TechnicienLog::where('created_at', '>=', now()->subDay())->count(),
        ];


        // ---------------------------------------------------------------------
        // 5️⃣ RÉPONSE JSON — format propre pour le front Vue.js
        // ---------------------------------------------------------------------
        return response()->json([
            'techniciens'   => $techniciens,
            'interventions' => $interventions,
            'logs'          => $logs,
            'stats'         => $stats,
        ]);
    }
}
