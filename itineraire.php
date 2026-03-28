<?php
include("includes/header.php");
include("includes/db.php");

if (!isset($_SESSION['user_id'])) {
    echo "<div class='container'><p>Vous devez être <a href='connexion.php'>connecté</a> pour gérer votre itinéraire.</p></div>";
    include("includes/footer.php");
    exit();
}

$user_id = $_SESSION['user_id'];

function safe_back(): string {
    $allowed = [
        'itineraire.php', 'details.php', 'index.php', 'favoris.php', 'carte.php',
    ];
    if (!isset($_GET['back'])) return 'itineraire.php';
    $base = basename(parse_url($_GET['back'], PHP_URL_PATH));
    return in_array($base, $allowed) ? $_GET['back'] : 'itineraire.php';
}

if (isset($_GET['add'])) {
    $cid = intval($_GET['add']);

    $check = $conn->prepare("SELECT id FROM itineraires WHERE utilisateur_id=? AND contenu_id=?");
    $check->bind_param("ii", $user_id, $cid);
    $check->execute();
    $check->store_result();

    if ($check->num_rows === 0) {
        $check->close();
        $max_r = $conn->prepare("SELECT MAX(ordre) as m FROM itineraires WHERE utilisateur_id=?");
        $max_r->bind_param("i", $user_id);
        $max_r->execute();
        $max = $max_r->get_result()->fetch_assoc()['m'] ?? 0;
        $max_r->close();

        $ins = $conn->prepare("INSERT INTO itineraires (utilisateur_id, contenu_id, ordre) VALUES (?,?,?)");
        $next = intval($max) + 1;
        $ins->bind_param("iii", $user_id, $cid, $next);
        $ins->execute();
        $ins->close();
    } else {
        $check->close();
    }
    header("Location: " . safe_back());
    exit();
}

if (isset($_GET['remove'])) {
    $cid = intval($_GET['remove']);
    $del = $conn->prepare("DELETE FROM itineraires WHERE utilisateur_id=? AND contenu_id=?");
    $del->bind_param("ii", $user_id, $cid);
    $del->execute();
    $del->close();
    header("Location: " . safe_back());
    exit();
}

if (isset($_GET['clear'])) {
    $del = $conn->prepare("DELETE FROM itineraires WHERE utilisateur_id=?");
    $del->bind_param("i", $user_id);
    $del->execute();
    $del->close();
    header("Location: itineraire.php");
    exit();
}

$stmt = $conn->prepare(
    "SELECT co.*, ca.nom as cat_nom, ca.icone, it.ordre
     FROM contenus co
     JOIN categories ca ON co.categorie_id = ca.id
     JOIN itineraires it ON co.id = it.contenu_id
     WHERE it.utilisateur_id = ?
     ORDER BY it.ordre ASC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$items = $stmt->get_result();
$lieux = [];
while ($r = $items->fetch_assoc()) $lieux[] = $r;
$stmt->close();
?>

<div class="container">
    <h2>🗓️ Mon Itinéraire de voyage</h2>

    <?php if (count($lieux) > 0): ?>
        <p style="color:#666;"><?= count($lieux) ?> lieu(x) dans votre itinéraire</p>

        <div class="itineraire-list">
        <?php foreach ($lieux as $i => $lieu): ?>
            <div class="itineraire-item">
                <div class="itineraire-num"><?= $i + 1 ?></div>
                <div class="itineraire-info">
                    <?php if (!empty($lieu['image'])): ?>
                        <img src="assets/images/<?= htmlspecialchars($lieu['image']) ?>"
                             alt="<?= htmlspecialchars($lieu['titre']) ?>">
                    <?php endif; ?>
                    <div>
                        <h4 style="margin:0 0 4px;"><?= htmlspecialchars($lieu['titre']) ?></h4>
                        <span class="badge">
                            <?= htmlspecialchars($lieu['icone']) ?>
                            <?= htmlspecialchars($lieu['cat_nom']) ?>
                        </span>
                        <?php if (!empty($lieu['acces'])): ?>
                            <p style="font-size:0.85em;color:#666;margin:4px 0 0;">
                                Accès : <?= htmlspecialchars($lieu['acces']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="itineraire-actions">
                    <a href="details.php?id=<?= $lieu['id'] ?>">Voir</a>
                    <a href="itineraire.php?remove=<?= $lieu['id'] ?>" class="btn-remove">Retirer</a>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
            <a href="itineraire.php?clear=1"
               onclick="return confirm('Vider l\'itinéraire ?')"
               class="btn-danger">Vider l'itinéraire</a>
            <a href="carte.php" class="btn-primary">Voir sur la carte</a>
        </div>

    <?php else: ?>
        <div class="empty-state">
            <p>Votre itinéraire est vide.</p>
            <p><a href="index.php">Explorer les lieux touristiques</a> et ajoutez-les à votre itinéraire.</p>
        </div>
    <?php endif; ?>
</div>

<?php include("includes/footer.php"); ?>
