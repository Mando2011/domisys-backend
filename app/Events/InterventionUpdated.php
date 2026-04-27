<?php

namespace App\Http\Controllers\Api\Intervention;

use App\Http\Controllers\Controller;
use App\Models\Intervention;
use App\Models\Technicien;
use App\Models\TechnicienLog;
use Illuminate\Http\Request;
use App\Events\InterventionUpdated;

class InterventionController extends Controller
{
    // =========================================================================
    // 📌 LISTE DES INTERVENTIONS
    // =========================================================================
    public function index()
    {
        $interventions = Intervention::with([
            'client:id,nom,prenom',
            'technicien:id,nom,prenom'
        ])
        ->orderBy('created_at', 'desc')
        ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $interventions
        ]);
    }

    // =========================================================================
    // 📌 CRÉATION D’UNE INTERVENTION
    // =========================================================================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id'     => 'required|exists:users,id',
            'type'          => 'required|string',
            'statut'        => 'required|string',
            'date'          => 'required|date',
            'latitude'      => 'nullable|numeric',
            'longitude'     => 'nullable|numeric',
            'technicien_id' => 'nullable|exists:techniciens,id',
        ]);

        $intervention = Intervention::create($validated);

        // 🔥 Diffusion temps réel
        event(new InterventionUpdated($intervention->fresh()));

        return response()->json([
            'success' => true,
            'message' => 'Intervention créée',
            'data'    => $intervention
        ]);
    }

    // =========================================================================
    // 📌 AFFICHER UNE INTERVENTION
    // =========================================================================
    public function show(Intervention $intervention)
    {
        return response()->json([
            'success' => true,
            'data' => $intervention->load(['client', 'technicien'])
        ]);
    }

    // =========================================================================
    // 📌 MISE À JOUR D’UNE INTERVENTION
    // =========================================================================
    public function update(Request $request, Intervention $intervention)
    {
        $intervention->update($request->all());

        // 🔥 Diffusion temps réel
        event(new InterventionUpdated($intervention->fresh()));

        return response()->json([
            'success' => true,
            'message' => 'Intervention mise à jour',
            'data'    => $intervention
        ]);
    }

    // =========================================================================
    // 📌 SUPPRESSION
    // =========================================================================
    public function destroy(Intervention $intervention)
    {
        $intervention->delete();

        // 🔥 Diffusion temps réel (intervention supprimée)
        event(new InterventionUpdated($intervention));

        return response()->json([
            'success' => true,
            'message' => 'Intervention supprimée'
        ]);
    }

    // =========================================================================
    // 📌 ASSIGNATION D’UN TECHNICIEN
    // =========================================================================
    public function assignTechnicien(Request $request, Intervention $intervention)
    {
        $request->validate([
            'technicien_id' => 'required|exists:techniciens,id'
        ]);

        $technicien = Technicien::findOrFail($request->technicien_id);

        $intervention->update([
            'technicien_id' => $technicien->id,
            'statut'        => 'planifiée'
        ]);

        // Log
        TechnicienLog::create([
            'technicien_id' => $technicien->id,
            'action'        => "Assigné à l'intervention #{$intervention->id}"
        ]);

        // 🔥 Diffusion temps réel
        event(new InterventionUpdated($intervention->fresh()));

        return response()->json([
            'success' => true,
            'message' => 'Technicien assigné',
            'data'    => $intervention
        ]);
    }

    // =========================================================================
    // 📌 MISE À JOUR DU STATUT (en cours / terminée / annulée)
    // =========================================================================
    public function updateStatus(Request $request, Intervention $intervention)
    {
        $request->validate([
            'statut' => 'required|string'
        ]);

        $intervention->update([
            'statut' => $request->statut
        ]);

        // Log
        if ($intervention->technicien_id) {
            TechnicienLog::create([
                'technicien_id' => $intervention->technicien_id,
                'action'        => "Statut intervention #{$intervention->id} → {$request->statut}"
            ]);
        }

        // 🔥 Diffusion temps réel
        event(new InterventionUpdated($intervention->fresh()));

        return response()->json([
            'success' => true,
            'message' => 'Statut mis à jour',
            'data'    => $intervention
        ]);
    }

    // =========================================================================
    // 📌 MISE À JOUR DE LA POSITION (si intervention mobile)
    // =========================================================================
    public function updatePosition(Request $request, Intervention $intervention)
    {
        $request->validate([
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric'
        ]);

        $intervention->update([
            'latitude'  => $request->latitude,
            'longitude' => $request->longitude
        ]);

        // 🔥 Diffusion temps réel
        event(new InterventionUpdated($intervention->fresh()));

        return response()->json([
            'success' => true,
            'message' => 'Position mise à jour',
            'data'    => $intervention
        ]);
    }
}
