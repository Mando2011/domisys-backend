<?php

namespace App\Http\Controllers\Api\Intervention;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Intervention;
use App\Models\Technicien;
use App\Models\TechnicienLog;

class InterventionController extends Controller
{
    // ============================================================
    // 🔧 MÉTHODE PRIVÉE — CALCUL DE DISTANCE (Haversine)
    // ============================================================
    // Permet de calculer la distance en km entre deux points GPS
    private function distanceKm($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // Rayon de la Terre en km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);

        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    // ============================================================
    // 🔧 MÉTHODE PRIVÉE — AUTO-ASSIGNATION D’UN TECHNICIEN
    // ============================================================
    private function autoAssign(Intervention $intervention)
    {
        // 1) Récupérer les techniciens disponibles avec position GPS
        $techniciens = Technicien::where('statut', 'disponible')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get();

        if ($techniciens->count() === 0) {
            return; // Aucun technicien disponible
        }

        $bestTech = null;
        $bestDistance = null;

        foreach ($techniciens as $tech) {

            // Calcul distance technicien -> intervention
            $distance = $this->distanceKm(
                $tech->latitude,
                $tech->longitude,
                $intervention->latitude,
                $intervention->longitude
            );

            if ($bestDistance === null || $distance < $bestDistance) {
                $bestDistance = $distance;
                $bestTech = $tech;
            }
        }

        // 2) Assigner le meilleur technicien
        if ($bestTech) {
            $intervention->technicien_id = $bestTech->id;
            $intervention->save();

            // 3) Log automatique
            TechnicienLog::create([
                'technicien_id' => $bestTech->id,
                'action' => 'assignation_auto',
                'details' => [
                    'intervention_id' => $intervention->id,
                    'distance_km' => round($bestDistance, 2)
                ]
            ]);
        }
    }

    // ============================================================
    // 1) ADMIN — CRÉER UNE INTERVENTION
    // ============================================================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'technicien_id' => 'nullable|exists:techniciens,id',
            'date_intervention' => 'nullable|date',
            'adresse' => 'required|string',
            'description' => 'nullable|string',

            // GPS obligatoire pour auto-assignation
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        // Création intervention
        $intervention = Intervention::create($validated);

        // Auto-assignation si aucun technicien n’est fourni
        if (!$request->filled('technicien_id')) {
            $this->autoAssign($intervention);
        }

        return response()->json([
            'message' => 'Intervention créée avec succès',
            'intervention' => $intervention
        ], 201);
    }

    // ============================================================
    // 2) ADMIN — LISTE DES INTERVENTIONS
    // ============================================================
    public function index()
    {
        return Intervention::with(['client', 'technicien'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    // ============================================================
    // 3) ADMIN — DÉTAIL D’UNE INTERVENTION
    // ============================================================
    public function show($id)
    {
        $intervention = Intervention::with(['client', 'technicien'])->find($id);

        if (!$intervention) {
            return response()->json(['message' => 'Intervention introuvable'], 404);
        }

        return $intervention;
    }

    // ============================================================
    // 4) ADMIN — MISE À JOUR
    // ============================================================
    public function update(Request $request, $id)
    {
        $intervention = Intervention::find($id);

        if (!$intervention) {
            return response()->json(['message' => 'Intervention introuvable'], 404);
        }

        $validated = $request->validate([
            'technicien_id' => 'nullable|exists:techniciens,id',
            'statut' => 'nullable|in:planifiee,en_cours,terminee,annulee',
            'date_intervention' => 'nullable|date',
            'adresse' => 'nullable|string',
            'description' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $intervention->update($validated);

        return response()->json([
            'message' => 'Intervention mise à jour',
            'intervention' => $intervention
        ]);
    }

    // ============================================================
    // 5) ADMIN — SUPPRESSION
    // ============================================================
    public function destroy($id)
    {
        $intervention = Intervention::find($id);

        if (!$intervention) {
            return response()->json(['message' => 'Intervention introuvable'], 404);
        }

        $intervention->delete();

        return response()->json(['message' => 'Intervention supprimée']);
    }

    // ============================================================
    // 6) TECHNICIEN — MARQUER COMME EN COURS
    // ============================================================
    public function start($id)
    {
        $intervention = Intervention::find($id);

        // Vérification de propriété
        if (!$intervention || $intervention->technicien_id !== auth()->user()->technicien->id) {
            return response()->json(['message' => 'Intervention non autorisée'], 403);
        }

        $intervention->statut = 'en_cours';
        $intervention->save();

        // Log
        TechnicienLog::create([
            'technicien_id' => $intervention->technicien_id,
            'action' => 'intervention_start',
            'details' => ['intervention_id' => $intervention->id]
        ]);

        return response()->json(['message' => 'Intervention démarrée']);
    }

    // ============================================================
    // 7) TECHNICIEN — MARQUER COMME TERMINÉE
    // ============================================================
    public function finish($id)
    {
        $intervention = Intervention::find($id);

        if (!$intervention || $intervention->technicien_id !== auth()->user()->technicien->id) {
            return response()->json(['message' => 'Intervention non autorisée'], 403);
        }

        $intervention->statut = 'terminee';
        $intervention->save();

        // Log
        TechnicienLog::create([
            'technicien_id' => $intervention->technicien_id,
            'action' => 'intervention_finish',
            'details' => ['intervention_id' => $intervention->id]
        ]);

        return response()->json(['message' => 'Intervention terminée']);
    }
}
