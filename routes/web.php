<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Ces routes sont destinées aux pages web classiques (HTML, Blade, Vue, etc.)
| Elles utilisent le middleware "web" (sessions, cookies, CSRF).
| Elles ne servent pas pour l'API JSON (qui est dans routes/api.php).
|
*/

/**
 * 🏠 Page d’accueil (optionnelle)
 * Affiche la vue Laravel par défaut.
 */
Route::get('/', function () {
    return view('welcome');
});


/*
|--------------------------------------------------------------------------
| 🗺️ DASHBOARD ADMIN — VERSION SPA (Vue.js)
|--------------------------------------------------------------------------
|
| Cette route charge l'application Vue.js (SPA) qui se trouve dans :
|   resources/views/admin/dashboard-spa.blade.php
|
| Cette SPA consomme l’API :
|   GET /api/admin/dashboard
|
| Elle affiche :
|   - la carte Leaflet
|   - les techniciens
|   - les interventions
|   - les données en quasi temps réel
|
*/
Route::get('/admin/dashboard', function () {
    return view('admin.dashboard-spa');
});


/*
|--------------------------------------------------------------------------
| 🗺️ VERSION HTML SIMPLE — CARTE LEAFLET (OPTIONNEL)
|--------------------------------------------------------------------------
|
| Cette route affiche la version simple (non SPA) de la carte.
| Elle utilise la vue :
|   resources/views/admin/dashboard-map.blade.php
|
| Tu peux la garder pour tester ou la supprimer si tu utilises
| uniquement la version SPA Vue.js.
|
*/
Route::get('/admin/dashboard/map', function () {
    return view('admin.dashboard-map');
});
