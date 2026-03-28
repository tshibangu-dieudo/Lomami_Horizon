<?php
include("includes/header.php");
include("includes/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo "<div class='container'><p>Accès refusé.</p></div>";
    include("includes/footer.php");
    exit();
}

$message  = '';
$lieu_id  = isset($_GET['lieu']) ? intval($_GET['lieu']) : 0;

// Supprimer une photo
if (isset($_GET['delete_photo'])) {
    $pid  = intval($_GET['delete_photo']);
    $stmt = $conn->prepare("SELECT image FROM galerie WHERE id=?");
    $stmt->bind_param("i", $pid);
    $stmt->execute();
    $photo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($photo) {
        $filepath = "assets/images/" . $photo['image'];
        if (file_exists($filepath)) unlink($filepath);

        $del = $conn->prepare("DELETE FROM galerie WHERE id=?");
        $del->bind_param("i", $pid);
        $del->execute();
        $del->close();
    }
    header("Location: galerie_admin.php?lieu=$lieu_id");
    exit();
}

// Définir comme image principale
if (isset($_GET['set_principale'])) {
    $pid  = intval($_GET['set_principale']);
    $stmt = $conn->prepare("SELECT image FROM galerie WHERE id=? AND contenu_id=?");
    $stmt->bind_param("ii", $pid, $lieu_id);
    $stmt->execute();
    $photo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($photo) {
        $upd = $conn->prepare("UPDATE contenus SET image=? WHERE id=?");
        $upd->bind_param("si", $photo['image'], $lieu_id);
        $upd->execute();
        $upd->close();
        $message = "✅ Image principale mise à jour.";
    }
}

// Upload de nouvelles photos
if (isset($_FILES['photos']) && $lieu_id > 0) {
    $allowed_ext  = ['jpg','jpeg','png','webp'];
    $allowed_mime = ['image/jpeg','image/png','image/webp'];
    $max_size     = 5 * 1024 * 1024; // 5 Mo max par photo
    $uploaded     = 0;
    $errors       = [];

    foreach ($_FILES['photos']['tmp_name'] as $i => $tmp) {
        if ($_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) continue;

        // Vérifier la taille
        if ($_FILES['photos']['size'][$i] > $max_size) {
            $errors[] = $_FILES['photos']['name'][$i] . " : fichier trop volumineux (max 5 Mo).";
            continue;
        }

        $original_name = $_FILES['photos']['name'][$i];
        $ext           = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed_ext)) {
            $errors[] = "$original_name : format non supporté.";
            continue;
        }

        // Vérifier le type MIME réel (pas juste l'extension)
        $img_info = getimagesize($tmp);
        if (!$img_info || !in_array($img_info['mime'], $allowed_mime)) {
            $errors[] = "$original_name : fichier invalide.";
            continue;
        }

        $new_name = time() . "_" . $i . "_" . preg_replace('/[^a-zA-Z0-9._-]/', '_', $original_name);
        if (move_uploaded_file($tmp, "assets/images/" . $new_name)) {
            $ins = $conn->prepare("INSERT INTO galerie (contenu_id, image) VALUES (?, ?)");
            $ins->bind_param("is", $lieu_id, $new_name);
            $ins->execute();
            $ins->close();
            $uploaded++;
        }
    }

    if ($uploaded > 0) $message = "✅ $uploaded photo(s) ajoutée(s).";
    if ($errors)       $message .= " ⚠️ " . implode(" ", $errors);
}

// Récupérer tous les lieux
$lieux_res = $conn->query("SELECT id, titre, categorie_id FROM contenus ORDER BY titre");
$lieux_list = [];
while ($l = $lieux_res->fetch_assoc()) $lieux_list[] = $l;

// Infos du lieu sélectionné
$lieu   = null;
$photos = [];
if ($lieu_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM contenus WHERE id=?");
    $stmt->bind_param("i", $lieu_id);
    $stmt->execute();
    $lieu = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt2 = $conn->prepare("SELECT * FROM galerie WHERE contenu_id=? ORDER BY id ASC");
    $stmt2->bind_param("i", $lieu_id);
    $stmt2->execute();
    $res = $stmt2->get_result();
    while ($r = $res->fetch_assoc()) $photos[] = $r;
    $stmt2->close();
}
?>

<div class="container">
    <h2>🖼️ Gestion des photos</h2>

    <form method="GET" action="galerie_admin.php" class="select-lieu-form">
        <label><strong>Choisir un lieu :</strong></label>
        <select name="lieu" onchange="this.form.submit()">
            <option value="">-- Sélectionner un lieu --</option>
            <?php foreach ($lieux_list as $l): ?>
                <option value="<?= $l['id'] ?>" <?= ($lieu_id == $l['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($l['titre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if ($message): ?>
        <p class="msg-success"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($lieu): ?>

        <div class="lieu-header">
            <div>
                <h3><?= htmlspecialchars($lieu['titre']) ?></h3>
                <span style="color:#999;font-size:0.85em;"><?= count($photos) ?> photo(s) dans la galerie</span>
            </div>
            <a href="details.php?id=<?= $lieu_id ?>" target="_blank" class="btn-view">👁️ Voir la page</a>
        </div>

        <?php if (!empty($lieu['image'])): ?>
        <div class="principale-section">
            <p><strong>Image principale actuelle :</strong></p>
            <img src="assets/images/<?= htmlspecialchars($lieu['image']) ?>"
                 class="img-principale-preview" alt="Image principale">
        </div>
        <?php endif; ?>

        <!-- Zone d'upload -->
        <div class="upload-zone">
            <form method="POST" enctype="multipart/form-data" action="galerie_admin.php?lieu=<?= $lieu_id ?>">
                <div class="drop-area" id="drop-area">
                    <div class="drop-icon">📁</div>
                    <p>Glissez vos photos ici ou cliquez pour sélectionner</p>
                    <p style="font-size:0.8em;color:#999;">JPG, PNG, WEBP — Max 5 Mo par fichier</p>
                    <input type="file" name="photos[]" id="file-input" multiple accept="image/jpeg,image/png,image/webp" style="display:none;">
                    <button type="button" onclick="document.getElementById('file-input').click()">📂 Choisir des photos</button>
                </div>

                <div id="preview-container" class="preview-container" style="display:none;">
                    <h4>Aperçu avant envoi :</h4>
                    <div id="previews" class="galerie-grid"></div>
                    <button type="submit" class="btn-upload">⬆️ Envoyer les photos</button>
                    <button type="button" onclick="clearPreviews()" class="btn-cancel">✕ Annuler</button>
                </div>
            </form>
        </div>

        <!-- Galerie existante -->
        <?php if (count($photos) > 0): ?>
        <div class="galerie-section">
            <h4>📸 Photos de la galerie (<?= count($photos) ?>)</h4>
            <div class="galerie-grid">
                <?php foreach ($photos as $p): ?>
                <div class="galerie-item">
                    <img src="assets/images/<?= htmlspecialchars($p['image']) ?>"
                         alt="photo"
                         onclick="openLightbox('assets/images/<?= htmlspecialchars($p['image']) ?>')">
                    <div class="galerie-item-actions">
                        <a href="?lieu=<?= $lieu_id ?>&set_principale=<?= $p['id'] ?>"
                           title="Définir comme image principale"
                           class="btn-principale"
                           onclick="return confirm('Définir cette photo comme image principale ?')">⭐</a>
                        <a href="?lieu=<?= $lieu_id ?>&delete_photo=<?= $p['id'] ?>"
                           title="Supprimer"
                           class="btn-delete-photo"
                           onclick="return confirm('Supprimer cette photo ?')">🗑️</a>
                    </div>
                    <?php if ($lieu['image'] === $p['image']): ?>
                        <span class="badge-principale">Principale</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
            <p style="color:#999;text-align:center;padding:20px;">Aucune photo. Ajoutez-en ci-dessus.</p>
        <?php endif; ?>

    <?php else: ?>
        <div class="empty-state">
            <p>📍 Sélectionnez un lieu pour gérer ses photos.</p>
        </div>
    <?php endif; ?>

    <br><a href="admin.php">← Retour à l'administration</a>
</div>

<!-- Lightbox -->
<div id="lightbox" onclick="closeLightbox()"
     style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;
            background:rgba(0,0,0,0.92);z-index:9999;justify-content:center;align-items:center;cursor:zoom-out;">
    <img id="lightbox-img" src="" style="max-width:92%;max-height:92%;border-radius:8px;">
    <span onclick="closeLightbox()"
          style="position:fixed;top:20px;right:30px;color:white;font-size:2em;cursor:pointer;">✕</span>
</div>

<script>
const dropArea  = document.getElementById('drop-area');
const fileInput = document.getElementById('file-input');

['dragenter','dragover'].forEach(e => {
    dropArea.addEventListener(e, ev => { ev.preventDefault(); dropArea.classList.add('drag-over'); });
});
['dragleave','drop'].forEach(e => {
    dropArea.addEventListener(e, ev => { ev.preventDefault(); dropArea.classList.remove('drag-over'); });
});
dropArea.addEventListener('drop', ev => {
    fileInput.files = ev.dataTransfer.files;
    showPreviews(ev.dataTransfer.files);
});
fileInput.addEventListener('change', () => showPreviews(fileInput.files));

function showPreviews(files) {
    if (!files.length) return;
    const container = document.getElementById('preview-container');
    const previews  = document.getElementById('previews');
    previews.innerHTML = '';
    Array.from(files).forEach(file => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = e => {
            const div = document.createElement('div');
            div.className = 'galerie-item';
            div.innerHTML = `<img src="${e.target.result}" alt="${file.name}">
                             <p style="font-size:0.75em;text-align:center;padding:4px;">${file.name}</p>`;
            previews.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
    container.style.display = 'block';
}

function clearPreviews() {
    document.getElementById('preview-container').style.display = 'none';
    document.getElementById('previews').innerHTML = '';
    fileInput.value = '';
}

function openLightbox(src) { document.getElementById('lightbox-img').src = src; document.getElementById('lightbox').style.display = 'flex'; }
function closeLightbox()    { document.getElementById('lightbox').style.display = 'none'; }
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });
</script>

<?php include("includes/footer.php"); ?>
