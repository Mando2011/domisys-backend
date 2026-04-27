<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Technicien;
use App\Models\Intervention;
use App\Models\TechnicienLog;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // =========================================================================
    // 📌 DASHBOARD ADMIN — Vue globale + FILTRES + PAGINATION INTELLIGENTE
    // =========================================================================

    public function index(Request $request)
    {
        // ---------------------------------------------------------------------
        // 🧠 1) Récupération des filtres
        // ---------------------------------------------------------------------
        $statutTechnicien     = $request->get('statut_technicien');
        $technicienId         = $request->get('technicien_id');
        $statutIntervention   = $request->get('statut_intervention');
        $typeIntervention     = $request->get('type_intervention');
        $dateFilter           = $request->get('date'); // today | week | month

        // Pagination
        $perPageInterventions = (int) $request->get('per_page_interventions', 20);
        $perPageLogs          = (int) $request->get('per_page_logs', 50);


        // ---------------------------------------------------------------------
        // 2️⃣ TECHNICIENS — filtrage dynamique (pas paginé)
        // ---------------------------------------------------------------------
        $techniciensQuery = Technicien::select(
                'id',
                'nom',
                'prenom',
                'statut',
                'latitude',
                'longitude',
                'updated_at'
            )
            ->withCount('interventions');

        if ($statutTechnicien) {
            $techniciensQuery->where('statut', $statutTechnicien);
        }

        if ($technicienId) {
            $techniciensQuery->where('id', $technicienId);
        }

        $techniciens = $techniciensQuery->get();


        // ---------------------------------------------------------------------
        // 3️⃣ INTERVENTIONS — filtrage + PAGINATION
        // ---------------------------------------------------------------------
        $interventionsQuery = Intervention::with([
                'client:id,nom,prenom',
                'technicien:id,nom,prenom'
            ])
            ->orderBy('created_at', 'desc');

        if ($statutIntervention) {
            $interventionsQuery->where('statut', $statutIntervention);
        }

        if ($typeIntervention) {
            $interventionsQuery->where('type', $typeIntervention);
        }

        if ($technicienId) {
            $interventionsQuery->where('technicien_id', $technicienId);
        }

        if ($dateFilter === 'today') {
            $interventionsQuery->whereDate('date', today());
        }

        if ($dateFilter === 'week') {
            $interventionsQuery->whereBetween('date', [now()->startOfWeek(), now()->endOfWeek()]);
        }

        if ($dateFilter === 'month') {
            $interventionsQuery->whereMonth('date', now()->month);
        }

        // PAGINATION
        $interventions = $interventionsQuery->paginate($perPageInterventions);


        // ---------------------------------------------------------------------
        // 4️⃣ LOGS TECHNICIENS — filtrage + PAGINATION
        // ---------------------------------------------------------------------
        $logsQuery = TechnicienLog::with('technicien:id,nom,prenom')
            ->orderBy('created_at', 'desc');

        if ($technicienId) {
            $logsQuery->where('technicien_id', $technicienId);
        }

        $logs = $logsQuery->paginate($perPageLogs);


        // ---------------------------------------------------------------------
        // 5️⃣ STATISTIQUES GLOBALES
        // ---------------------------------------------------------------------
        $stats = [
            'techniciens_actifs'      => Technicien::where('statut', 'actif')->count(),
            'interventions_en_cours'  => Intervention::where('statut', 'en cours')->count(),
            'interventions_du_jour'   => Intervention::whereDate('date', today())->count(),
            'logs_24h'                => TechnicienLog::where('created_at', '>=', now()->subDay())->count(),
        ];


        // ---------------------------------------------------------------------
        // 6️⃣ RÉPONSE JSON — standardisée
        // ---------------------------------------------------------------------
        return response()->json([
            'success' => true,
            'filters' => [
                'statut_technicien'   => $statutTechnicien,
                'technicien_id'       => $technicienId,
                'statut_intervention' => $statutIntervention,
                'type_intervention'   => $typeIntervention,
                'date'                => $dateFilter,
            ],
            'timestamp' => now()->toISOString(),
            'data' => [
                'techniciens'   => $techniciens,
                'interventions' => $interventions, // paginé
                'logs'          => $logs,          // paginé
                'stats'         => $stats,
            ]
        ]);
    }
}
