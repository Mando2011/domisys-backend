<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Ici tu définis les canaux WebSocket que ton application peut utiliser.
| Ces canaux permettent au front (Vue.js) d'écouter des événements en temps réel.
|
*/

/**
 * Canal public pour le dashboard admin.
 * 
 * Exemple côté Vue :
 * Echo.channel('dashboard.techniciens')
 *     .listen('.technicien.position.updated', (e) => { ... })
 */
Broadcast::channel('dashboard.techniciens', function ($user = null) {
    // Plus tard : return $user && $user->isAdmin();
    return true;
});

Broadcast::channel('dashboard.interventions', function ($user = null) {
    return true;
});
