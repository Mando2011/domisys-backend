<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Technicien; // 👈 Import du modèle Technicien
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // ============================
    // 1) LISTE DES UTILISATEURS
    // ============================
    public function index(Request $request)
    {
        $query = User::query();

        // Filtre par rôle ?role=admin|technicien|client
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        // Recherche par email ?search=domisys
        if ($request->filled('search')) {
            $query->where('email', 'like', '%' . $request->search . '%');
        }

        // Tri ?sort=email&direction=asc|desc
        $sort = $request->get('sort', 'id');
        $direction = $request->get('direction', 'asc');

        if (!in_array($sort, ['id', 'email', 'role', 'created_at'])) {
            $sort = 'id';
        }
        if (!in_array($direction, ['asc', 'desc'])) {
            $direction = 'asc';
        }

        $query->orderBy($sort, $direction);

        // Pagination ?per_page=10&page=1
        $perPage = (int) $request->get('per_page', 10);

        return $query->paginate($perPage);
    }

    // ============================
    // 2) CRÉER UN UTILISATEUR
    // ============================
    public function store(Request $request)
    {
        // Validation des données
        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,technicien,client',
        ]);

        // Création de l'utilisateur
        $user = User::create([
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'profil_id' => 0,
        ]);

        // ============================================================
        // 🛠 CRÉATION AUTOMATIQUE DU PROFIL TECHNICIEN
        // ============================================================
        // Si le rôle est "technicien", on crée automatiquement
        // un profil dans la table "techniciens"
        if ($validated['role'] === 'technicien') {

            Technicien::create([
                'user_id' => $user->id,
                'nom' => 'Nom',          // Valeurs par défaut (modifiable ensuite)
                'prenom' => 'Prénom',
                'telephone' => null,
                'specialite' => null,
                'statut' => 'disponible', // Statut par défaut
            ]);
        }

        return response()->json([
            'message' => 'Utilisateur créé avec succès',
            'user' => $user
        ], 201);
    }

    // ============================
    // 3) AFFICHER UN UTILISATEUR
    // ============================
    public function show($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'Utilisateur introuvable',
                'id' => $id
            ], 404);
        }

        return response()->json([
            'message' => 'Détails de l’utilisateur',
            'user' => $user
        ]);
    }

    // ============================
    // 4) MODIFIER UN UTILISATEUR
    // ============================
    public function update(Request $request, $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'Utilisateur introuvable',
                'id' => $id
            ], 404);
        }

        $validated = $request->validate([
            'email' => 'sometimes|email|unique:users,email,' . $id,
            'password' => 'sometimes|min:6',
            'role' => 'sometimes|in:admin,technicien,client',
        ]);

        if ($request->filled('email')) {
            $user->email = $validated['email'];
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        if ($request->filled('role')) {
            $user->role = $validated['role'];
        }

        $user->save();

        return response()->json([
            'message' => 'Utilisateur mis à jour avec succès',
            'user' => $user
        ]);
    }

    // ============================
    // 5) SUPPRIMER UN UTILISATEUR (VERSION PRO)
    // ============================
    public function destroy($id)
    {
        $user = User::find($id);

        // Vérifier si l'utilisateur existe
        if (!$user) {
            return response()->json([
                'message' => 'Utilisateur introuvable',
                'id' => $id
            ], 404);
        }

        // Empêcher la suppression de soi-même
        if (auth()->id() === $user->id) {
            return response()->json([
                'message' => 'Vous ne pouvez pas supprimer votre propre compte'
            ], 403);
        }

        $user->delete();

        return response()->json([
            'message' => 'Utilisateur supprimé avec succès',
            'id' => $id
        ]);
    }
}
