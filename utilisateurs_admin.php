<?php
include("includes/header.php");
include("includes/db.php");

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin'){
    echo "<div class='container'><p>Acces refuse.</p></div>";
    include("includes/footer.php"); exit();
}

if(isset($_GET['toggle_role'])){
    $uid = intval($_GET['toggle_role']);
    if($uid != $_SESSION['user_id']){
        $u = $conn->query("SELECT role FROM utilisateurs WHERE id=$uid")->fetch_assoc();
        $new_role = $u['role'] == 'admin' ? 'user' : 'admin';
        $conn->query("UPDATE utilisateurs SET role='$new_role' WHERE id=$uid");
    }
    header("Location: utilisateurs_admin.php"); exit();
}

if(isset($_GET['delete'])){
    $uid = intval($_GET['delete']);
    if($uid != $_SESSION['user_id']){
        $conn->query("DELETE FROM utilisateurs WHERE id=$uid");
    }
    header("Location: utilisateurs_admin.php"); exit();
}

$users = $conn->query("SELECT * FROM utilisateurs ORDER BY date_inscription DESC");
?>
<div class="container">
    <h2>Gestion des utilisateurs</h2>
    <a href="admin.php">&larr; Retour admin</a>
    <hr>
    <div class="admin-table-wrap">
    <table class="admin-table">
        <thead><tr><th>Nom</th><th>Email</th><th>Role</th><th>Inscription</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while($u = $users->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($u['nom']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="badge" style="<?= $u['role']=='admin'?'background:#27ae60;color:white;':'' ?>"><?= $u['role'] ?></span></td>
                <td style="font-size:0.85em;color:#999;"><?= $u['date_inscription'] ?></td>
                <td>
                    <?php if($u['id'] != $_SESSION['user_id']): ?>
                        <a href="?toggle_role=<?= $u['id'] ?>">
                            <?= $u['role']=='admin' ? 'Retirer admin' : 'Rendre admin' ?>
                        </a> |
                        <a href="?delete=<?= $u['id'] ?>" onclick="return confirm('Supprimer cet utilisateur ?')" style="color:#e74c3c;">Supprimer</a>
                    <?php else: ?>
                        <em style="color:#999;">Vous</em>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include("includes/footer.php"); ?>
