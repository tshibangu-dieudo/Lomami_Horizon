<?php
include("includes/header.php");
include("includes/db.php");

$lieux = [];
$res = $conn->query("SELECT co.id, co.titre, co.image, co.latitude, co.longitude, ca.nom as cat_nom, ca.icone FROM contenus co LEFT JOIN categories ca ON co.categorie_id=ca.id WHERE co.latitude IS NOT NULL AND co.longitude IS NOT NULL");
if($res) while($r = $res->fetch_assoc()) $lieux[] = $r;

$categories = [];
$cats = $conn->query("SELECT * FROM categories ORDER BY ordre ASC");
if($cats) while($c = $cats->fetch_assoc()) $categories[] = $c;
?>

<div class="container">
    <h2>Carte des lieux touristiques</h2>
    <p style="color:#666;">Cliquez sur un marqueur pour voir les details du lieu.</p>

    <div class="map-filters">
        <button class="filter-btn active" data-cat="all">Tous</button>
        <?php foreach($categories as $cat): ?>
            <button class="filter-btn" data-cat="<?= htmlspecialchars($cat['nom']) ?>">
                <?= $cat['icone'] ?> <?= htmlspecialchars($cat['nom']) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <div id="map"></div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('map').setView([-5.5, 25.0], 7);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const catColors = {};
const lieux = <?= json_encode($lieux) ?>;

lieux.forEach((lieu, i) => {
    const color = '#27ae60';
    const marker = L.circleMarker([lieu.latitude, lieu.longitude], {
        radius: 8, fillColor: color, color: '#fff', weight: 2, fillOpacity: 0.9
    }).addTo(map).bindPopup(`
        <div style="text-align:center;min-width:150px;">
            ${lieu.image ? '<img src="assets/images/'+lieu.image+'" style="width:100%;height:80px;object-fit:cover;border-radius:5px;margin-bottom:8px;">' : ''}
            <strong>${lieu.titre}</strong><br>
            <span style="font-size:0.8em;color:#666;">${lieu.cat_nom}</span><br>
            <a href="details.php?id=${lieu.id}" style="color:#27ae60;">Voir plus</a>
        </div>
    `);
    marker.cat = lieu.cat_nom;
    catColors[lieu.cat_nom] = color;
    map._markers = map._markers || [];
    map._markers.push(marker);
});

document.querySelectorAll('.map-filters .filter-btn').forEach(btn => {
    btn.addEventListener('click', function(){
        document.querySelectorAll('.map-filters .filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const cat = this.dataset.cat;
        (map._markers || []).forEach(m => {
            if(cat === 'all' || m.cat === cat){ m.addTo(map); } else { map.removeLayer(m); }
        });
    });
});
</script>

<?php include("includes/footer.php"); ?>
