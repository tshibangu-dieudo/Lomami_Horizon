<?php
include("includes/header.php");
include("includes/db.php");

$cat_active = isset($_GET['cat']) ? intval($_GET['cat']) : 0;

$categories = [];
$cats_res = $conn->query("SELECT * FROM categories ORDER BY ordre ASC");
if ($cats_res) while ($c = $cats_res->fetch_assoc()) $categories[] = $c;
?>

<div class="container">
    <div class="hero">
        <h2>Bienvenue sur Lomami Tourisme</h2>
        <p>Découvrez les villes, la culture et la vie quotidienne de la province du Lomami.</p>
    </div>

    <div class="category-filters">
        <a href="index.php" class="filter-btn <?= $cat_active == 0 ? 'active' : '' ?>">Tous</a>
        <?php foreach ($categories as $cat): ?>
            <a href="index.php?cat=<?= $cat['id'] ?>"
               class="filter-btn <?= $cat_active == $cat['id'] ? 'active' : '' ?>">
                <?= htmlspecialchars($cat['icone']) ?>
                <?= htmlspecialchars($cat['nom']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php
    $cats_a_afficher = $cat_active > 0
        ? array_filter($categories, fn($c) => $c['id'] == $cat_active)
        : $categories;

    foreach ($cats_a_afficher as $cat):
        $cid    = intval($cat['id']);
        $stmt   = $conn->prepare(
            "SELECT co.*, ca.nom as cat_nom, ca.icone
             FROM contenus co
             JOIN categories ca ON co.categorie_id = ca.id
             WHERE co.categorie_id = ?
             ORDER BY co.date_ajout DESC"
        );
        $stmt->bind_param("i", $cid);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
    ?>
    <section>
        <h2><?= htmlspecialchars($cat['icone']) ?> <?= htmlspecialchars($cat['nom']) ?></h2>

        <?php if ($result->num_rows > 0): ?>
            <div class="cards-grid">
            <?php while ($row = $result->fetch_assoc()):
                $note_stmt = $conn->prepare("SELECT AVG(note) as moy FROM notes WHERE contenu_id=?");
                $note_stmt->bind_param("i", $row['id']);
                $note_stmt->execute();
                $moy = $note_stmt->get_result()->fetch_assoc()['moy'];
                $note_stmt->close();
                $stars = $moy
                    ? str_repeat("★", round($moy)) . str_repeat("☆", 5 - round($moy))
                    : "☆☆☆☆☆";
            ?>
                <div class="card">
                    <?php if (!empty($row['image'])): ?>
                        <img src="assets/images/<?= htmlspecialchars($row['image']) ?>"
                             alt="<?= htmlspecialchars($row['titre']) ?>">
                    <?php endif; ?>
                    <h3><?= htmlspecialchars($row['titre']) ?></h3>
                    <span class="badge">
                        <?= htmlspecialchars($row['icone']) ?>
                        <?= htmlspecialchars($row['cat_nom']) ?>
                    </span>
                    <p style="margin:5px 15px;color:#f39c12;"><?= $stars ?></p>
                    <p><?= htmlspecialchars(mb_substr($row['description'], 0, 110)) ?>...</p>
                    <a href="details.php?id=<?= $row['id'] ?>">Voir plus</a>
                </div>
            <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p style="color:#999;">Aucun contenu pour cette catégorie.</p>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>
</div>

<?php include("includes/footer.php"); ?>
