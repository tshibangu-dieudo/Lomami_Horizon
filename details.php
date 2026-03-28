<?php
include("includes/header.php");
include("includes/db.php");

// Token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

if (!isset($_GET['id'])) {
    echo "<div class='container'><p>Contenu introuvable.</p></div>";
    include("includes/footer.php");
    exit();
}

$id = intval($_GET['id']);

// Incrémenter les vues
$upd = $conn->prepare("UPDATE contenus SET vues = vues + 1 WHERE id = ?");
$upd->bind_param("i", $id);
$upd->execute();
$upd->close();

// Récupérer le contenu
$stmt = $conn->prepare(
    "SELECT co.*, ca.nom as cat_nom, ca.icone as cat_icone
     FROM contenus co
     LEFT JOIN categories ca ON co.categorie_id = ca.id
     WHERE co.id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo "<div class='container'><p>Contenu introuvable.</p></div>";
    include("includes/footer.php");
    exit();
}
$row = $result->fetch_assoc();
$stmt->close();

// Galerie
$gal_stmt = $conn->prepare("SELECT image FROM galerie WHERE contenu_id = ?");
$gal_stmt->bind_param("i", $id);
$gal_stmt->execute();
$galerie = $gal_stmt->get_result();
$gal_stmt->close();

// Notes
$note_stmt = $conn->prepare("SELECT AVG(note) as moyenne, COUNT(*) as total FROM notes WHERE contenu_id = ?");
$note_stmt->bind_param("i", $id);
$note_stmt->execute();
$note_data   = $note_stmt->get_result()->fetch_assoc();
$note_stmt->close();
$moyenne     = round($note_data['moyenne'] ?? 0, 1);
$total_notes = $note_data['total'];

$ma_note     = 0;
$est_favori  = false;
$en_itineraire = false;

if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];

    $mn = $conn->prepare("SELECT note FROM notes WHERE utilisateur_id=? AND contenu_id=?");
    $mn->bind_param("ii", $uid, $id);
    $mn->execute();
    $mn_res = $mn->get_result();
    if ($mn_res->num_rows > 0) $ma_note = $mn_res->fetch_assoc()['note'];
    $mn->close();

    $fv = $conn->prepare("SELECT id FROM favoris WHERE utilisateur_id=? AND contenu_id=?");
    $fv->bind_param("ii", $uid, $id);
    $fv->execute();
    $fv->store_result();
    $est_favori = $fv->num_rows > 0;
    $fv->close();

    $it = $conn->prepare("SELECT id FROM itineraires WHERE utilisateur_id=? AND contenu_id=?");
    $it->bind_param("ii", $uid, $id);
    $it->execute();
    $it->store_result();
    $en_itineraire = $it->num_rows > 0;
    $it->close();
}

$img_src    = !empty($row['image']) ? 'assets/images/' . $row['image'] : '';
$page_url   = urlencode('http://' . ($_SERVER['HTTP_HOST'] ?? '') . $_SERVER['REQUEST_URI']);
$page_title = urlencode($row['titre'] . ' - Lomami Tourisme');
?>

<div class="container">

    <p class="breadcrumb">
        <a href="index.php">Accueil</a> &rsaquo;
        <a href="index.php?cat=<?= $row['categorie_id'] ?>">
            <?= htmlspecialchars($row['cat_icone'] ?? '') ?>
            <?= htmlspecialchars($row['cat_nom'] ?? '') ?>
        </a> &rsaquo;
        <?= htmlspecialchars($row['titre']) ?>
    </p>

    <h2><?= htmlspecialchars($row['titre']) ?></h2>
    <span class="badge">
        <?= htmlspecialchars($row['cat_icone'] ?? '') ?>
        <?= htmlspecialchars($row['cat_nom'] ?? '') ?>
    </span>
    <span style="font-size:0.85em;color:#999;margin-left:10px;">👁 <?= $row['vues'] ?> vues</span>

    <?php if ($img_src): ?>
        <img src="<?= htmlspecialchars($img_src) ?>" alt="<?= htmlspecialchars($row['titre']) ?>" class="detail-img">
    <?php endif; ?>

    <?php if ($galerie->num_rows > 0): ?>
        <div class="galerie">
        <?php while ($g = $galerie->fetch_assoc()): ?>
            <img src="assets/images/<?= htmlspecialchars($g['image']) ?>"
                 alt="photo"
                 onclick="openLightbox('assets/images/<?= htmlspecialchars($g['image']) ?>')">
        <?php endwhile; ?>
        </div>
    <?php endif; ?>

    <div class="detail-desc">
        <p><?= nl2br(htmlspecialchars($row['description'])) ?></p>
    </div>

    <?php if ($row['acces'] || $row['meilleure_periode'] || $row['prix']): ?>
    <div class="infos-pratiques">
        <h3>Infos pratiques</h3>
        <div class="infos-grid">
            <?php if ($row['acces']): ?>
                <div class="info-item"><strong>Accès :</strong> <?= htmlspecialchars($row['acces']) ?></div>
            <?php endif; ?>
            <?php if ($row['meilleure_periode']): ?>
                <div class="info-item"><strong>Meilleure période :</strong> <?= htmlspecialchars($row['meilleure_periode']) ?></div>
            <?php endif; ?>
            <?php if ($row['prix']): ?>
                <div class="info-item"><strong>Prix :</strong> <?= htmlspecialchars($row['prix']) ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($row['latitude'] && $row['longitude']): ?>
    <div class="mini-map-section">
        <h3>Localisation</h3>
        <div id="mini-map"></div>
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
        const mmap = L.map('mini-map').setView([<?= floatval($row['latitude']) ?>, <?= floatval($row['longitude']) ?>], 10);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(mmap);
        L.marker([<?= floatval($row['latitude']) ?>, <?= floatval($row['longitude']) ?>])
          .addTo(mmap)
          .bindPopup('<?= addslashes(htmlspecialchars($row['titre'])) ?>')
          .openPopup();
        </script>
    </div>
    <?php endif; ?>

    <!-- Actions : favoris, itinéraire, partage -->
    <div class="actions-bar">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="favoris.php?toggle=<?= $id ?>&back=<?= urlencode('details.php?id=' . $id) ?>"
               class="btn-action <?= $est_favori ? 'active' : '' ?>">
                <?= $est_favori ? '❤️ Retirer des favoris' : '🤍 Favoris' ?>
            </a>
            <a href="itineraire.php?<?= $en_itineraire ? 'remove' : 'add' ?>=<?= $id ?>&back=<?= urlencode('details.php?id=' . $id) ?>"
               class="btn-action <?= $en_itineraire ? 'active' : '' ?>">
                <?= $en_itineraire ? '✅ Dans mon itinéraire' : '➕ Ajouter à l\'itinéraire' ?>
            </a>
        <?php endif; ?>

        <a href="https://wa.me/?text=<?= $page_title ?>%20<?= $page_url ?>" target="_blank"
           class="social-btn whatsapp" title="Partager sur WhatsApp" style="width:36px;height:36px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        </a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $page_url ?>" target="_blank"
           class="social-btn facebook" title="Partager sur Facebook" style="width:36px;height:36px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="white"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
        </a>
    </div>

    <!-- Notation -->
    <div class="rating-section">
        <p>Note moyenne :
            <strong><?= $total_notes > 0 ? "$moyenne/5 ($total_notes avis)" : "Pas encore noté" ?></strong>
        </p>
        <?php if (isset($_SESSION['user_id'])): ?>
            <form method="POST" action="noter.php" class="star-form">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="contenu_id" value="<?= $id ?>">
                <div class="stars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" id="star<?= $i ?>" name="note" value="<?= $i ?>"
                               <?= ($ma_note == $i) ? 'checked' : '' ?>>
                        <label for="star<?= $i ?>">&#9733;</label>
                    <?php endfor; ?>
                </div>
                <button type="submit" style="margin-top:8px;">
                    <?= $ma_note > 0 ? 'Modifier ma note' : 'Noter ce lieu' ?>
                </button>
            </form>
        <?php else: ?>
            <p><a href="connexion.php">Connectez-vous</a> pour noter.</p>
        <?php endif; ?>
    </div>

    <hr>

    <!-- Questions & Réponses -->
    <h3>Questions et Réponses</h3>
    <?php
    $q_stmt = $conn->prepare(
        "SELECT q.*, u.nom
         FROM questions q
         JOIN utilisateurs u ON q.utilisateur_id = u.id
         WHERE q.contenu_id = ?
         ORDER BY q.date_question DESC"
    );
    $q_stmt->bind_param("i", $id);
    $q_stmt->execute();
    $questions = $q_stmt->get_result();
    $q_stmt->close();
    ?>

    <?php if ($questions->num_rows > 0): ?>
        <?php while ($q = $questions->fetch_assoc()): ?>
        <div class="qa-item">
            <div class="qa-question">
                <strong><?= htmlspecialchars($q['nom']) ?></strong>
                <em style="font-size:0.8em;color:#999;"> <?= htmlspecialchars($q['date_question']) ?></em>
                <p><?= htmlspecialchars($q['question']) ?></p>
            </div>
            <?php if ($q['reponse']): ?>
                <div class="qa-reponse">
                    <strong>Réponse :</strong>
                    <p><?= htmlspecialchars($q['reponse']) ?></p>
                </div>
            <?php else: ?>
                <p style="color:#999;font-size:0.85em;padding:0 15px 10px;">En attente de réponse...</p>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>Aucune question pour le moment.</p>
    <?php endif; ?>

    <?php if (isset($_SESSION['user_id'])): ?>
        <form method="POST" action="question.php" class="inline-form">
            <input type="hidden" name="contenu_id" value="<?= $id ?>">
            <textarea name="question" placeholder="Posez votre question..." required></textarea>
            <button type="submit">Envoyer la question</button>
        </form>
    <?php else: ?>
        <p><a href="connexion.php">Connectez-vous</a> pour poser une question.</p>
    <?php endif; ?>

    <hr id="commentaires">

    <!-- Commentaires -->
    <h3>Commentaires</h3>
    <?php
    $c_stmt = $conn->prepare(
        "SELECT c.message, u.nom, c.date_commentaire
         FROM commentaires c
         JOIN utilisateurs u ON c.utilisateur_id = u.id
         WHERE c.contenu_id = ? AND c.approuve = 1
         ORDER BY c.date_commentaire DESC"
    );
    $c_stmt->bind_param("i", $id);
    $c_stmt->execute();
    $comments = $c_stmt->get_result();
    $c_stmt->close();
    ?>

    <?php if ($comments->num_rows > 0): ?>
        <?php while ($c = $comments->fetch_assoc()): ?>
        <div class="comment">
            <strong><?= htmlspecialchars($c['nom']) ?></strong>
            <em style="font-size:0.8em;color:#999;"> <?= htmlspecialchars($c['date_commentaire']) ?></em>
            <p><?= htmlspecialchars($c['message']) ?></p>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>Aucun commentaire approuvé pour le moment.</p>
    <?php endif; ?>

    <?php if (isset($_SESSION['user_id'])): ?>
        <form method="POST" action="commentaire.php" class="inline-form">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="contenu_id" value="<?= $id ?>">
            <textarea name="message" placeholder="Votre commentaire..." required></textarea>
            <button type="submit">Envoyer</button>
        </form>
        <p style="font-size:0.85em;color:#999;">Les commentaires sont soumis à modération.</p>
    <?php else: ?>
        <p><a href="connexion.php">Connectez-vous</a> pour commenter.</p>
    <?php endif; ?>

    <br><a href="index.php">&larr; Retour à l'accueil</a>
</div>

<!-- Lightbox -->
<div id="lightbox" onclick="closeLightbox()"
     style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;
            background:rgba(0,0,0,0.92);z-index:9999;justify-content:center;
            align-items:center;cursor:zoom-out;">
    <img id="lightbox-img" src="" style="max-width:92%;max-height:92%;border-radius:8px;">
    <span onclick="closeLightbox()"
          style="position:fixed;top:20px;right:30px;color:white;font-size:2em;cursor:pointer;">&times;</span>
</div>
<script>
function openLightbox(src) {
    document.getElementById('lightbox-img').src = src;
    document.getElementById('lightbox').style.display = 'flex';
}
function closeLightbox() {
    document.getElementById('lightbox').style.display = 'none';
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });
</script>

<?php include("includes/footer.php"); ?>
