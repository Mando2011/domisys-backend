<template>
  <!--
    🟦 LAYOUT GLOBAL DU DASHBOARD
    Deux colonnes :
      - Colonne gauche : panneau latéral (techniciens + interventions)
      - Colonne droite : carte Leaflet
  -->
  <div class="dashboard">

    <!-- 🟩 PANNEAU LATÉRAL -->
    <SidePanel
      :techniciens="techniciens"
      :interventions="interventions"
      @zoomTechnicien="zoomTechnicien"
      @zoomIntervention="zoomIntervention"
    />

    <!-- 🗺️ CARTE LEAFLET -->
    <DashboardMap
      ref="mapRef"
      :techniciens="techniciens"
      :interventions="interventions"
    />
  </div>
</template>

<script setup>
/*
|--------------------------------------------------------------------------
| IMPORTS DES COMPOSANTS
|--------------------------------------------------------------------------
| DashboardMap.vue  → gère l'affichage de la carte Leaflet
| SidePanel.vue     → liste techniciens + interventions + actions
*/
import { ref, onMounted } from 'vue';
import DashboardMap from './components/DashboardMap.vue';
import SidePanel from './components/SidePanel.vue';

/*
|--------------------------------------------------------------------------
| VARIABLES RÉACTIVES
|--------------------------------------------------------------------------
| techniciens     → liste des techniciens reçue depuis l’API
| interventions   → liste des interventions reçue depuis l’API
| mapRef          → référence vers le composant DashboardMap (pour zoom)
*/
const techniciens = ref([]);
const interventions = ref([]);
const mapRef = ref(null);

/*
|--------------------------------------------------------------------------
| CHARGEMENT DES DONNÉES API
|--------------------------------------------------------------------------
| Appelle l’endpoint Laravel :
|   GET /api/admin/dashboard
| et met à jour les listes affichées dans le panneau + carte.
*/
async function loadDashboard() {
  try {
    const res = await fetch('/api/admin/dashboard');
    const data = await res.json();

    techniciens.value = data.techniciens || [];
    interventions.value = data.interventions || [];

  } catch (e) {
    console.error('Erreur API dashboard', e);
  }
}

/*
|--------------------------------------------------------------------------
| ACTIONS : ZOOM SUR LA CARTE
|--------------------------------------------------------------------------
| Ces fonctions sont appelées depuis SidePanel.vue
| Elles appellent la méthode zoomOn() exposée par DashboardMap.vue
*/
function zoomTechnicien(tech) {
  if (mapRef.value) {
    mapRef.value.zoomOn(tech.latitude, tech.longitude);
  }
}

function zoomIntervention(inter) {
  if (mapRef.value) {
    mapRef.value.zoomOn(inter.latitude, inter.longitude);
  }
}

/*
|--------------------------------------------------------------------------
| INITIALISATION DU DASHBOARD
|--------------------------------------------------------------------------
| - Charge les données au montage
| - Rafraîchit toutes les 30 secondes (quasi temps réel)
*/
onMounted(() => {
  loadDashboard();
  setInterval(loadDashboard, 30000);
});
</script>

<style scoped>
/*
|--------------------------------------------------------------------------
| STYLE GLOBAL DU DASHBOARD
|--------------------------------------------------------------------------
| Layout en deux colonnes :
|   - 320px pour le panneau latéral
|   - le reste pour la carte
*/
.dashboard {
  display: flex;
  height: 100vh;
}
</style>
