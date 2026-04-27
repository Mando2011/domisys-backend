<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Domisys - Carte</title>

    <!-- Leaflet CSS -->
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    />

    <style>
        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
        }
        #map {
            width: 100%;
            height: 100vh;
        }
    </style>
</head>
<body>

<div id="map"></div>

<!-- Leaflet JS -->
<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin="">
</script>

<script>
    // ================================
    // 1) Initialisation de la carte
    // ================================
    const map = L.map('map').setView([48.8566, 2.3522], 11); // Paris par défaut

    // Fond de carte (OpenStreetMap)
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    // ================================
    // 2) Icônes personnalisées
    // ================================
    const iconTechnicien = L.icon({
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/3068/3068619.png',
        iconSize: [30, 30],
        iconAnchor: [15, 30],
        popupAnchor: [0, -28]
    });

    const iconIntervention = L.icon({
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/684/684908.png',
        iconSize: [26, 26],
        iconAnchor: [13, 26],
        popupAnchor: [0, -24]
    });

    // Couleur par statut technicien
    function statutColor(statut) {
        switch (statut) {
            case 'disponible': return 'green';
            case 'en_intervention': return 'red';
            case 'pause': return 'orange';
            case 'hors_ligne': return 'gray';
            default: return 'blue';
        }
    }

    // ================================
    // 3) Récupération des données API
    // ================================
    async function loadDashboard() {
        try {
            const response = await fetch('/api/admin/dashboard', {
                headers: {
                    'Accept': 'application/json'
                    // Si besoin: 'Authorization': 'Bearer XXX'
                }
            });

            if (!response.ok) {
                console.error('Erreur API dashboard', response.status);
                return;
            }

            const data = await response.json();
            renderTechniciens(data.techniciens || []);
            renderInterventions(data.interventions || []);

        } catch (e) {
            console.error('Erreur fetch dashboard', e);
        }
    }

    // ================================
    // 4) Affichage des techniciens
    // ================================
    function renderTechniciens(techniciens) {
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
        });
    }

    // ================================
    // 5) Affichage des interventions
    // ================================
    function renderInterventions(interventions) {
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
        });
    }

    // ================================
    // 6) Chargement initial + refresh
    // ================================
    loadDashboard();

    // Refresh toutes les 30 secondes (pseudo temps réel)
    setInterval(loadDashboard, 30000);
</script>

</body>
</html>
