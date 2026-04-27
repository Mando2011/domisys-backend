<template>
  <!--
    🗺️ CONTENEUR DE LA CARTE
    Le div #map est utilisé par Leaflet pour afficher la carte.
  -->
  <div class="dashboard-map">
    <div id="map" class="map"></div>
  </div>
</template>

<script setup>
/*
|--------------------------------------------------------------------------
| IMPORTS
|--------------------------------------------------------------------------
*/
import { onMounted, onBeforeUnmount, watch, ref } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

/*
|--------------------------------------------------------------------------
| PROPS REÇUES DE App.vue
|--------------------------------------------------------------------------
| techniciens     → liste filtrée des techniciens
| interventions   → liste filtrée des interventions
| Ces données sont déjà filtrées dans App.vue.
*/
const props = defineProps({
  techniciens: Array,
  interventions: Array
});

/*
|--------------------------------------------------------------------------
| VARIABLES INTERNES
|--------------------------------------------------------------------------
*/
let map = null;
const technicienMarkers = ref([]);
const interventionMarkers = ref([]);

/*
|--------------------------------------------------------------------------
| COULEURS PAR STATUT TECHNICIEN
|--------------------------------------------------------------------------
*/
const statutColor = (statut) => {
  switch (statut) {
    case 'disponible': return 'green';
    case 'en_intervention': return 'red';
    case 'pause': return 'orange';
    case 'hors_ligne': return 'gray';
    default: return 'blue';
  }
};

/*
|--------------------------------------------------------------------------
| ICÔNE POUR LES INTERVENTIONS
|--------------------------------------------------------------------------
*/
const iconIntervention = L.icon({
  iconUrl: 'https://cdn-icons-png.flaticon.com/512/684/684908.png',
  iconSize: [26, 26],
  iconAnchor: [13, 26],
  popupAnchor: [0, -24]
});

/*
|--------------------------------------------------------------------------
| SUPPRESSION DES MARQUEURS AVANT RAFRAÎCHISSEMENT
|--------------------------------------------------------------------------
*/
const clearMarkers = () => {
  technicienMarkers.value.forEach(m => map.removeLayer(m));
  interventionMarkers.value.forEach(m => map.removeLayer(m));

  technicienMarkers.value = [];
  interventionMarkers.value = [];
};

/*
|--------------------------------------------------------------------------
| AFFICHAGE DES TECHNICIENS SUR LA CARTE
|--------------------------------------------------------------------------
*/
const renderTechniciens = (techniciens) => {
  techniciens.forEach(t => {
    if (!t.latitude || !t.longitude) return;

    const marker = L.circleMarker([t.latitude, t.longitude], {
      radius: 10,
      color: statutColor(t.statut),
      fillColor: statutColor(t.statut),
      fillOpacity: 0.8
    }).addTo(map);

    marker.bindPopup(`
      <b>Technicien :</b> ${t.prenom} ${t.nom}<br>
      <b>Statut :</b> ${t.statut}<br>
      <b>Interventions :</b> ${t.interventions_count ?? 0}
    `);

    technicienMarkers.value.push(marker);
  });
};

/*
|--------------------------------------------------------------------------
| AFFICHAGE DES INTERVENTIONS SUR LA CARTE
|--------------------------------------------------------------------------
*/
const renderInterventions = (interventions) => {
  interventions.forEach(i => {
    if (!i.latitude || !i.longitude) return;

    const marker = L.marker([i.latitude, i.longitude], {
      icon: iconIntervention
    }).addTo(map);

    const techName = i.technicien
      ? `${i.technicien.prenom} ${i.technicien.nom}`
      : 'Non assigné';

    marker.bindPopup(`
      <b>Intervention #${i.id}</b><br>
      <b>Statut :</b> ${i.statut}<br>
      <b>Technicien :</b> ${techName}<br>
      <b>Adresse :</b> ${i.adresse ?? '-'}
    `);

    interventionMarkers.value.push(marker);
  });
};

/*
|--------------------------------------------------------------------------
| RAFRAÎCHISSEMENT AUTOMATIQUE LORSQUE LES PROPS CHANGENT
|--------------------------------------------------------------------------
| Dès que App.vue met à jour les données filtrées,
| la carte se met à jour automatiquement.
*/
watch(
  () => [props.techniciens, props.interventions],
  () => {
    if (!map) return;
    clearMarkers();
    renderTechniciens(props.techniciens || []);
    renderInterventions(props.interventions || []);
  },
  { deep: true }
);

/*
|--------------------------------------------------------------------------
| FONCTION PUBLIQUE : zoomOn()
|--------------------------------------------------------------------------
| Permet à App.vue de zoomer sur un technicien ou une intervention.
*/
function zoomOn(lat, lng) {
  if (map) {
    map.setView([lat, lng], 15, { animate: true });
  }
}

/*
|--------------------------------------------------------------------------
| FONCTIONS PUBLIQUES POUR LES FILTRES DISTANCE
|--------------------------------------------------------------------------
| App.vue peut demander :
|   - le centre de la carte
|   - la distance entre deux points
*/
function getCenter() {
  return map.getCenter();
}

function distanceTo(center, point) {
  return map.distance(center, point);
}

/*
|--------------------------------------------------------------------------
| EXPOSITION DES MÉTHODES À App.vue
|--------------------------------------------------------------------------
*/
defineExpose({ zoomOn, getCenter, distanceTo });

/*
|--------------------------------------------------------------------------
| INITIALISATION DE LA CARTE
|--------------------------------------------------------------------------
*/
onMounted(() => {
  // Centrage par défaut sur Paris
  map = L.map('map').setView([48.8566, 2.3522], 11);

  // Fond de carte OpenStreetMap
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);

  // Premier affichage
  renderTechniciens(props.techniciens || []);
  renderInterventions(props.interventions || []);
});

/*
|--------------------------------------------------------------------------
| NETTOYAGE LORSQUE LE COMPOSANT EST DÉMONTÉ
|--------------------------------------------------------------------------
*/
onBeforeUnmount(() => {
  if (map) {
    map.remove();
    map = null;
  }
});
</script>

<style scoped>
/*
|--------------------------------------------------------------------------
| STYLE DE LA CARTE
|--------------------------------------------------------------------------
*/
.map {
  width: 100%;
  height: 100vh;
}
</style>
