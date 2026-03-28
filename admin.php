<?php
include("includes/header.php");
include("includes/db.php");

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin'){
    echo "<div class='container'><p>Acces refuse.</p></div>";
    include("includes/footer.php"); exit();
}

if(isset($_GET['delete'])){
    $conn->query("DELETE FROM contenus WHERE id=".intval($_GET['delete']));
    header("Location: admin.php"); exit();
}
if(isset($_GET['delete_cat'])){
    $conn->query("DELETE FROM categories WHERE id=".intval($_GET['delete_cat']));
    header("Location: admin.php"); exit();
}
if(isset($_POST['add_categorie'])){
    $nom   = $conn->real_escape_string(trim($_POST['cat_nom']));
    $icone = $conn->real_escape_string(trim($_POST['cat_icone']));
    if($nom != "") $conn->query("INSERT IGNORE INTO categories (nom,icone) VALUES ('$nom','$icone')");
    header("Location: admin.php"); exit();
}

$edit_mode = false;
$id_edit = 0;
$titre = $description = $categorie_id = $image = $acces = $meilleure_periode = $prix = $latitude = $longitude = "";

if(isset($_GET['edit'])){
    $edit_mode = true;
    $id_edit = intval($_GET['edit']);
    $data = $conn->query("SELECT * FROM contenus WHERE id=$id_edit")->fetch_assoc();
    if($data) extract($data);
}

$image_name = "";
if(isset($_FILES['image']) && $_FILES['image']['name'] != ""){
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    if(in_array($ext, ['jpg','jpeg','png','webp'])){
        $image_name = time()."_".basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], "assets/images/".$image_name);
    }
}

if(isset($_POST['titre'])){
    $t   = $conn->real_escape_string(trim($_POST['titre']));
    $d   = $conn->real_escape_string(trim($_POST['description']));
    $cid = intval($_POST['categorie_id']);
    $ac  = $conn->real_escape_string(trim($_POST['acces'] ?? ''));
    $mp  = $conn->real_escape_string(trim($_POST['meilleure_periode'] ?? ''));
    $px  = $conn->real_escape_string(trim($_POST['prix'] ?? ''));
    $lat = trim($_POST['latitude'] ?? '');
    $lng = trim($_POST['longitude'] ?? '');
    $lat_sql = ($lat !== '') ? floatval($lat) : 'NULL';
    $lng_sql = ($lng !== '') ? floatval($lng) : 'NULL';

    if(!empty($_POST['id'])){
        $id = intval($_POST['id']);
        $img_sql = $image_name ? ", image='$image_name'" : "";
        $conn->query("UPDATE contenus SET titre='$t',description='$d',categorie_id=$cid,acces='$ac',meilleure_periode='$mp',prix='$px',latitude=$lat_sql,longitude=$lng_sql $img_sql WHERE id=$id");
        echo "<p style='color:green;'>Modifie avec succes.</p>";
    } else {
        $img = $image_name ?: '';
        $conn->query("INSERT INTO contenus (titre,description,categorie_id,image,acces,meilleure_periode,prix,latitude,longitude) VALUES ('$t','$d',$cid,'$img','$ac','$mp','$px',$lat_sql,$lng_sql)");
        echo "<p style='color:green;'>Ajoute avec succes.</p>";
    }
}

$nb_contenus = $conn->query("SELECT COUNT(*) as n FROM contenus")->fetch_assoc()['n'];
$nb_users    = $conn->query("SELECT COUNT(*) as n FROM utilisateurs")->fetch_assoc()['n'];
$nb_comments = $conn->query("SELECT COUNT(*) as n FROM commentaires WHERE approuve=0")->fetch_assoc()['n'];
$nb_messages = $conn->query("SELECT COUNT(*) as n FROM messages_contact WHERE lu=0")->fetch_assoc()['n'];

$categories = [];
$cats_res = $conn->query("SELECT * FROM categories ORDER BY ordre ASC");
if($cats_res) while($row = $cats_res->fetch_assoc()) $categories[] = $row;
?>
<div class="container">
<h2>Administration</h2>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
    <a href="galerie_admin.php" class="btn-primary">Gerer les photos</a>
    <a href="moderation.php" class="btn-primary">Moderation</a>
    <a href="messages_admin.php" class="btn-primary">Messages</a>
    <a href="utilisateurs_admin.php" class="btn-primary">Utilisateurs</a>
</div>

<div class="stats-grid">
    <div class="stat-card"><strong><?= $nb_contenus ?></strong>Lieux</div>
    <div class="stat-card"><strong><?= $nb_users ?></strong>Utilisateurs</div>
    <div class="stat-card"><strong><?= $nb_comments ?></strong>Commentaires</div>
    <div class="stat-card"><strong><?= $nb_messages ?></strong>Messages</div>
</div>

<hr>
<h3>Categories</h3>
<div style="display:flex;gap:20px;flex-wrap:wrap;">
    <div style="flex:2;min-width:250px;">
        <table class="admin-table">
            <thead><tr><th>Icone</th><th>Nom</th><th></th></tr></thead>
            <tbody>
            <?php foreach($categories as $cat): ?>
                <tr>
                    <td><?= $cat['icone'] ?></td>
                    <td><?= htmlspecialchars($cat['nom']) ?></td>
                    <td><a href="?delete_cat=<?= $cat['id'] ?>" onclick="return confirm('Supprimer ?')" class="btn-reject">Supprimer</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div style="flex:1;min-width:200px;">
        <form method="POST" style="background:white;padding:15px;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,0.08);margin:0;max-width:100%;">
            <p style="margin:0 0 8px;font-weight:bold;">Ajouter une categorie</p>
            <input type="text" name="cat_icone" placeholder="Icone" style="width:95%;padding:8px;margin-bottom:8px;border:1px solid #ccc;border-radius:5px;">
            <input type="text" name="cat_nom" placeholder="Nom" required style="width:95%;padding:8px;margin-bottom:8px;border:1px solid #ccc;border-radius:5px;">
            <button type="submit" name="add_categorie" style="background:#27ae60;color:white;border:none;padding:8px 16px;border-radius:5px;cursor:pointer;">Ajouter</button>
        </form>
    </div>
</div>

<hr>
<h3><?= $edit_mode ? 'Modifier le lieu' : 'Ajouter un lieu' ?></h3>
<form method="POST" enctype="multipart/form-data" class="admin-form">
    <input type="hidden" name="id" value="<?= $edit_mode ? $id_edit : '' ?>">
    <div class="form-row">
        <input type="text" name="titre" value="<?= htmlspecialchars($titre) ?>" placeholder="Titre du lieu" required>
        <select name="categorie_id" required>
            <option value="">-- Choisir une categorie --</option>
            <?php foreach($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= ($categorie_id == $cat['id']) ? 'selected' : '' ?>>
                    <?= $cat['icone'] ?> <?= htmlspecialchars($cat['nom']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <textarea name="description" placeholder="Description..." required><?= htmlspecialchars($description) ?></textarea>
    <div class="form-row">
        <input type="text" name="acces" value="<?= htmlspecialchars($acces ?? '') ?>" placeholder="Comment y acceder">
        <input type="text" name="meilleure_periode" value="<?= htmlspecialchars($meilleure_periode ?? '') ?>" placeholder="Meilleure periode">
        <input type="text" name="prix" value="<?= htmlspecialchars($prix ?? '') ?>" placeholder="Prix d'entree">
    </div>
    <div class="form-row">
        <input type="number" step="any" name="latitude" value="<?= $latitude ?? '' ?>" placeholder="Latitude (ex: -5.5)">
        <input type="number" step="any" name="longitude" value="<?= $longitude ?? '' ?>" placeholder="Longitude (ex: 25.0)">
    </div>
    <label>Image : <input type="file" name="image" accept="image/*"></label>
    <?php if($image): ?>
        <p><img src="assets/images/<?= htmlspecialchars($image) ?>" style="height:50px;border-radius:4px;vertical-align:middle;margin-top:6px;"></p>
    <?php endif; ?>
    <br><button type="submit" style="margin-top:10px;"><?= $edit_mode ? 'Modifier' : 'Ajouter' ?></button>
    <?php if($edit_mode): ?><a href="admin.php" style="margin-left:10px;">Annuler</a><?php endif; ?>
</form>

<hr>
<h3>Lieux touristiques</h3>
<div class="admin-table-wrap">
<table class="admin-table">
    <thead><tr><th>Image</th><th>Titre</th><th>Categorie</th><th>Vues</th><th>Actions</th></tr></thead>
    <tbody>
    <?php
    $res = $conn->query("SELECT co.id,co.titre,co.image,co.vues,ca.nom as cat_nom,ca.icone FROM contenus co LEFT JOIN categories ca ON co.categorie_id=ca.id ORDER BY co.id DESC");
    while($row = $res->fetch_assoc()): ?>
        <tr>
            <td><?php if($row['image']): ?><img src="assets/images/<?= htmlspecialchars($row['image']) ?>" style="height:45px;border-radius:4px;"><?php endif; ?></td>
            <td><?= htmlspecialchars($row['titre']) ?></td>
            <td><span class="badge"><?= $row['icone'] ?> <?= htmlspecialchars($row['cat_nom'] ?? '') ?></span></td>
            <td><?= $row['vues'] ?? 0 ?></td>
            <td>
                <a href="?edit=<?= $row['id'] ?>">Modifier</a> |
                <a href="galerie_admin.php?lieu=<?= $row['id'] ?>">Photos</a> |
                <a href="details.php?id=<?= $row['id'] ?>" target="_blank">Voir</a> |
                <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Supprimer ?')" style="color:#e74c3c;">Supprimer</a>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>
</div>

</div>
<?php include("includes/footer.php"); ?>
