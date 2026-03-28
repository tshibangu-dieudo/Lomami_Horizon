<?php
include("includes/header.php");
include("includes/db.php");

if (!isset($_SESSION['user_id'])) {
    echo "<div class='container'><p>Vous devez être <a href='connexion.php'>connecté</a> pour voir vos favoris.</p></div>";
    include("includes/footer.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fonction de redirection sécurisée — uniquement vers des pages internes
function safe_redirect(string $param): string {
    $allowed = [
        'favoris.php', 'index.php', 'details.php', 'itineraire.php',
        'carte.php', 'recherche.php',
    ];
    if (!isset($_GET[$param])) return 'favoris.php';

    $raw  = $_GET[$param];
    $base = basename(parse_url($raw, PHP_URL_PATH));
    return in_array($base, $allowed) ? $raw : 'favoris.php';
}

if (isset($_GET['toggle'])) {
    $contenu_id = intval($_GET['toggle']);

    $stmt = $conn->prepare(
        "SELECT id FROM favoris WHERE utilisateur_id = ? AND contenu_id = ?"
    );
    $stmt->bind_param("ii", $user_id, $contenu_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->close();
        $del = $conn->prepare("DELETE FROM favoris WHERE utilisateur_id = ? AND contenu_id = ?");
        $del->bind_param("ii", $user_id, $contenu_id);
        $del->execute();
        $del->close();
    } else {
        $stmt->close();
        $ins = $conn->prepare("INSERT INTO favoris (utilisateur_id, contenu_id) VALUES (?, ?)");
        $ins->bind_param("ii", $user_id, $contenu_id);
        $ins->execute();
        $ins->close();
    }

    header("Location: " . safe_redirect('back'));
    exit();
}

$stmt = $conn->prepare(
    "SELECT co.*, ca.nom as cat_nom, ca.icone
     FROM contenus co
     JOIN categories ca ON co.categorie_id = ca.id
     JOIN favoris f ON co.id = f.contenu_id
     WHERE f.utilisateur_id = ?
     ORDER BY f.id DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$favs = $stmt->get_result();
$stmt->close();
?>

<div class="container">
    <h2>❤️ Mes Favoris</h2>

    <?php if ($favs->num_rows > 0): ?>
        <div class="cards-grid">
        <?php while ($row = $favs->fetch_assoc()): ?>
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
                <p><?= htmlspecialchars(mb_substr($row['description'], 0, 100)) ?>...</p>
                <a href="details.php?id=<?= $row['id'] ?>">Voir plus</a>
                <a href="favoris.php?toggle=<?= $row['id'] ?>&back=favoris.php"
                   style="color:#e74c3c;margin-left:10px;">Retirer</a>
            </div>
        <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>Vous n'avez pas encore de favoris.</p>
            <p><a href="index.php">Explorer les lieux touristiques</a></p>
        </div>
    <?php endif; ?>
</div>

<?php include("includes/footer.php"); ?>
