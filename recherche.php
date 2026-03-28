<?php
include("includes/header.php");
include("includes/db.php");

$query   = '';
$results = [];

if (isset($_GET['q']) && trim($_GET['q']) !== '') {
    $query = trim($_GET['q']);
    $like  = '%' . $query . '%';

    $stmt = $conn->prepare(
        "SELECT co.*, ca.nom as cat_nom, ca.icone
         FROM contenus co
         LEFT JOIN categories ca ON co.categorie_id = ca.id
         WHERE co.titre LIKE ? OR co.description LIKE ?
         ORDER BY co.titre ASC"
    );
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $results[] = $row;
    $stmt->close();
}
?>

<div class="container">
    <h2>Recherche</h2>

    <form method="GET" action="recherche.php" class="search-form">
        <input type="text" name="q" value="<?= htmlspecialchars($query) ?>"
               placeholder="Rechercher un lieu, une ville..." required>
        <button type="submit">Rechercher</button>
    </form>

    <?php if ($query !== ''): ?>
        <p><?= count($results) ?> résultat(s) pour
            "<strong><?= htmlspecialchars($query) ?></strong>"
        </p>

        <?php if (count($results) > 0): ?>
            <div class="cards-grid">
            <?php foreach ($results as $row): ?>
                <div class="card">
                    <?php if (!empty($row['image'])): ?>
                        <img src="assets/images/<?= htmlspecialchars($row['image']) ?>"
                             alt="<?= htmlspecialchars($row['titre']) ?>">
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($row['titre']) ?></h3>
                    <span class="badge">
                        <?= htmlspecialchars($row['icone'] ?? '') ?>
                        <?= htmlspecialchars($row['cat_nom'] ?? '') ?>
                    </span>
                    <p><?= htmlspecialchars(mb_substr($row['description'], 0, 120)) ?>...</p>
                    <a href="details.php?id=<?= $row['id'] ?>">Voir plus</a>
                </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>Aucun résultat. Essayez un autre mot-clé.</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include("includes/footer.php"); ?>
