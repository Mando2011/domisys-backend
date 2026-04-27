<template>
  <div class="side-panel">

    <!-- ========================================================= -->
    <!-- 🟦 FILTRES -->
    <!-- ========================================================= -->
    <h2>Filtres</h2>

    <!-- Filtre statut -->
    <label>Statut</label>
    <select v-model="localFilters.statut" @change="emitFilters">
      <option value="all">Tous</option>
      <option value="disponible">Disponible</option>
      <option value="en_intervention">En intervention</option>
      <option value="pause">En pause</option>
      <option value="hors_ligne">Hors ligne</option>
    </select>

    <!-- Filtre technicien -->
    <label>Technicien</label>
    <select v-model="localFilters.technicienId" @change="emitFilters">
      <option value="all">Tous</option>
      <option
        v-for="t in allTechniciens"
        :key="t.id"
        :value="t.id"
      >
        {{ t.prenom }} {{ t.nom }}
      </option>
    </select>

    <!-- Filtre distance -->
    <label>Distance (mètres)</label>
    <select v-model="localFilters.distance" @change="emitFilters">
      <option value="0">Aucune</option>
      <option value="500">500 m</option>
      <option value="1000">1 km</option>
      <option value="2000">2 km</option>
      <option value="5000">5 km</option>
    </select>


    <!-- ========================================================= -->
    <!-- 🟦 LISTE DES TECHNICIENS -->
    <!-- ========================================================= -->
    <h2>Techniciens</h2>
    <ul class="list">
      <li
        v-for="t in techniciens"
        :key="t.id"
        class="item"
        @click="$emit('zoomTechnicien', t)"
      >
        <span class="status" :style="{ background: statutColor(t.statut) }"></span>
        <div>
          <strong>{{ t.prenom }} {{ t.nom }}</strong><br>
          <small>{{ t.statut }} — {{ t.interventions_count }} interventions</small>
        </div>
      </li>
    </ul>


    <!-- ========================================================= -->
    <!-- 🟦 LISTE DES INTERVENTIONS -->
    <!-- ========================================================= -->
    <h2>Interventions</h2>
    <ul class="list">
      <li
        v-for="i in interventions"
        :key="i.id"
        class="item"
        @click="$emit('zoomIntervention', i)"
      >
        <strong>#{{ i.id }} — {{ i.statut }}</strong><br>
        <small>
          {{ i.technicien ? i.technicien.prenom + ' ' + i.technicien.nom : 'Non assigné' }}
        </small>
      </li>
    </ul>

  </div>
</template>

<script setup>
/*
|--------------------------------------------------------------------------
| PROPS REÇUES DE App.vue
|--------------------------------------------------------------------------
| techniciens      → liste filtrée des techniciens
| interventions    → liste filtrée des interventions
| allTechniciens   → liste complète (pour le filtre)
*/
const props = defineProps({
  techniciens: Array,
  interventions: Array,
  allTechniciens: Array
});

/*
|--------------------------------------------------------------------------
| ÉMISSIONS VERS App.vue
|--------------------------------------------------------------------------
| updateFilters       → envoie les filtres mis à jour
| zoomTechnicien      → demande un zoom sur la carte
| zoomIntervention    → idem
*/
const emit = defineEmits(['updateFilters', 'zoomTechnicien', 'zoomIntervention']);

/*
|--------------------------------------------------------------------------
| FILTRES LOCAUX (UI)
|--------------------------------------------------------------------------
| Ils sont envoyés à App.vue qui applique les filtres.
*/
const localFilters = reactive({
  statut: 'all',
  technicienId: 'all',
  distance: 0
});

/*
|--------------------------------------------------------------------------
| ENVOI DES FILTRES À App.vue
|--------------------------------------------------------------------------
*/
function emitFilters() {
  emit('updateFilters', { ...localFilters });
}

/*
|--------------------------------------------------------------------------
| COULEUR DES STATUTS
|--------------------------------------------------------------------------
*/
function statutColor(statut) {
  switch (statut) {
    case 'disponible': return 'green';
    case 'en_intervention': return 'red';
    case 'pause': return 'orange';
    case 'hors_ligne': return 'gray';
    default: return 'blue';
  }
}
</script>

<style scoped>
/* ========================================================= */
/* STYLE DU PANNEAU LATÉRAL */
/* ========================================================= */

.side-panel {
  width: 320px;
  background: #f3f4f6;
  padding: 15px;
  overflow-y: auto;
  border-right: 1px solid #ddd;
}

h2 {
  margin-top: 20px;
  margin-bottom: 10px;
  font-size: 18px;
}

label {
  font-size: 14px;
  margin-top: 10px;
  display: block;
}

select {
  width: 100%;
  padding: 6px;
  margin-bottom: 10px;
}

.list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.item {
  padding: 10px;
  background: white;
  margin-bottom: 8px;
  border-radius: 6px;
  cursor: pointer;
  display: flex;
  gap: 10px;
  align-items: center;
  border: 1px solid #ddd;
}

.item:hover {
  background: #e5e7eb;
}

.status {
  width: 12px;
  height: 12px;
  border-radius: 50%;
}
</style>
