<?php

namespace App\Http\Controllers\Api\Technicien;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Technicien;
use App\Models\TechnicienLog;

class TechnicienController extends Controller
{
    // ============================================================
    // 🔧 MÉTHODE PRIVÉE — ENREGISTREMENT AUTOMATIQUE DES LOGS
    // ============================================================
    private function logAction($technicien_id, $action, $details = [])
    {
        TechnicienLog::create([
            'technicien_id' => $technicien_id,
            'action' => $action,
            'details' => $details,
        ]);
    }

    // ============================================================
    // 🔵 1) CRÉATION DU PROFIL TECHNICIEN (ADMIN)
    // ============================================================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id|unique:techniciens,user_id',
            'nom' => 'required|string',
            'prenom' => 'required|string',
            'telephone' => 'nullable|string',
            'specialite' => 'nullable|string',
        ]);

        $technicien = Technicien::create([
            'user_id' => $validated['user_id'],
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'telephone' => $validated['telephone'] ?? null,
            'specialite' => $validated['specialite'] ?? null,
            'statut' => 'disponible',
        ]);

        // Log automatique
        $this->logAction($technicien->id, 'creation_profil', $validated);

        return response()->json([
            'message' => 'Profil technicien créé avec succès',
            'technicien' => $technicien
        ], 201);
    }

    // ============================================================
    // 🔵 2) AFFICHER UN PROFIL TECHNICIEN (ADMIN)
    // ============================================================
    public function show($id)
    {
        $technicien = Technicien::with('user')->find($id);

        if (!$technicien) {
            return response()->json(['message' => 'Technicien introuvable'], 404);
        }

        return response()->json([
            'message' => 'Détails du technicien',
            'technicien' => $technicien
        ]);
    }

    // ============================================================
    // 🔵 3) MISE À JOUR DU PROFIL TECHNICIEN (ADMIN)
    // ============================================================
    public function update(Request $request, $id)
    {
        $technicien = Technicien::find($id);

        if (!$technicien) {
            return response()->json(['message' => 'Technicien introuvable'], 404);
        }

        $validated = $request->validate([
            'nom' => 'sometimes|string',
            'prenom' => 'sometimes|string',
            'telephone' => 'sometimes|string',
            'specialite' => 'sometimes|string',
        ]);

        $technicien->update($validated);

        // Log automatique
        $this->logAction($technicien->id, 'update_profil', $validated);

        return response()->json([
            'message' => 'Profil technicien mis à jour',
            'technicien' => $technicien
        ]);
    }

    // ============================================================
    // 🔵 4) MISE À JOUR DU STATUT (ADMIN)
    // ============================================================
    public function updateStatut(Request $request, $id)
    {
        $technicien = Technicien::find($id);

        if (!$technicien) {
            return response()->json(['message' => 'Technicien introuvable'], 404);
        }

        $validated = $request->validate([
            'statut' => 'required|in:disponible,en_intervention,pause,hors_ligne',
        ]);

        // Log avant modification
        $this->logAction($technicien->id, 'statut_change_admin', [
            'ancien_statut' => $technicien->statut,
            'nouveau_statut' => $validated['statut']
        ]);

        $technicien->statut = $validated['statut'];
        $technicien->save();

        return response()->json([
            'message' => 'Statut mis à jour',
            'technicien' => $technicien
        ]);
    }

    // ============================================================
    // 🔵 5) MISE À JOUR DE LA POSITION GPS (ADMIN)
    // ============================================================
    public function updatePosition(Request $request, $id)
    {
        $technicien = Technicien::find($id);

        if (!$technicien) {
            return response()->json(['message' => 'Technicien introuvable'], 404);
        }

        $validated = $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $technicien->update($validated);

        // Log automatique
        $this->logAction($technicien->id, 'position_update_admin', $validated);

        return response()->json([
            'message' => 'Position mise à jour',
            'technicien' => $technicien
        ]);
    }

    // ============================================================
    // 🔵 6) LISTE DES INTERVENTIONS ASSIGNÉES (ADMIN)
    // ============================================================
    public function interventions($id)
    {
        $technicien = Technicien::find($id);

        if (!$technicien) {
            return response()->json(['message' => 'Technicien introuvable'], 404);
        }

        return response()->json([
            'technicien' => $technicien,
            'interventions' => $technicien->interventions()->orderBy('created_at', 'desc')->get()
        ]);
    }

    // ============================================================
    // 🔵 7) HISTORIQUE (ADMIN)
    // ============================================================
    public function historique($id)
    {
        $technicien = Technicien::find($id);

        if (!$technicien) {
            return response()->json(['message' => 'Technicien introuvable'], 404);
        }

        return TechnicienLog::where('technicien_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    // ============================================================
    // 🟢 8) PROFIL DU TECHNICIEN CONNECTÉ
    // ============================================================
    public function me()
    {
        $technicien = Technicien::where('user_id', auth()->id())->first();

        if (!$technicien) {
            return response()->json(['message' => 'Profil technicien introuvable'], 404);
        }

        return response()->json([
            'message' => 'Profil technicien',
            'technicien' => $technicien
        ]);
    }

    // ============================================================
    // 🟢 9) MISE À JOUR DU STATUT (TECHNICIEN CONNECTÉ)
    // ============================================================
    public function meUpdateStatut(Request $request)
    {
        $validated = $request->validate([
            'statut' => 'required|in:disponible,en_intervention,pause,hors_ligne',
        ]);

        $technicien = Technicien::where('user_id', auth()->id())->first();

        if (!$technicien) {
            return response()->json(['message' => 'Profil technicien introuvable'], 404);
        }

        // Log automatique
        $this->logAction($technicien->id, 'statut_change', [
            'ancien_statut' => $technicien->statut,
            'nouveau_statut' => $validated['statut']
        ]);

        $technicien->statut = $validated['statut'];
        $technicien->save();

        return response()->json([
            'message' => 'Statut mis à jour',
            'technicien' => $technicien
        ]);
    }

    // ============================================================
    // 🟢 10) MISE À JOUR DE LA POSITION GPS (TECHNICIEN CONNECTÉ)
    // ============================================================
    public function meUpdatePosition(Request $request)
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $technicien = Technicien::where('user_id', auth()->id())->first();

        if (!$technicien) {
            return response()->json(['message' => 'Profil technicien introuvable'], 404);
        }

        $technicien->update($validated);

        // Log automatique
        $this->logAction($technicien->id, 'position_update', $validated);

        return response()->json([
            'message' => 'Position mise à jour',
            'technicien' => $technicien
        ]);
    }

    // ============================================================
    // 🟢 11) INTERVENTIONS DU TECHNICIEN CONNECTÉ
    // ============================================================
    public function meInterventions()
    {
        $technicien = Technicien::where('user_id', auth()->id())->first();

        if (!$technicien) {
            return response()->json(['message' => 'Profil technicien introuvable'], 404);
        }

        return response()->json([
            'interventions' => $technicien->interventions()->orderBy('created_at', 'desc')->get()
        ]);
    }

    // ============================================================
    // 🟢 12) HISTORIQUE DU TECHNICIEN CONNECTÉ
    // ============================================================
    public function meHistorique()
    {
        $technicien = Technicien::where('user_id', auth()->id())->first();

        if (!$technicien) {
            return response()->json(['message' => 'Profil technicien introuvable'], 404);
        }

        return TechnicienLog::where('technicien_id', $technicien->id)
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
