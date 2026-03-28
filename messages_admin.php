<?php
include("includes/header.php");
include("includes/db.php");

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin'){
    echo "<div class='container'><p>Acces refuse.</p></div>";
    include("includes/footer.php"); exit();
}

if(isset($_GET['delete'])){ $conn->query("DELETE FROM messages_contact WHERE id=".intval($_GET['delete'])); header("Location: messages_admin.php"); exit(); }
if(isset($_GET['lu'])){ $conn->query("UPDATE messages_contact SET lu=1 WHERE id=".intval($_GET['lu'])); header("Location: messages_admin.php"); exit(); }

$msgs = $conn->query("SELECT * FROM messages_contact ORDER BY date_envoi DESC");
?>
<div class="container">
    <h2>Messages recus</h2>
    <a href="admin.php">&larr; Retour admin</a>
    <hr>
    <?php if($msgs && $msgs->num_rows > 0): while($m = $msgs->fetch_assoc()): ?>
        <div class="moderation-item" style="<?= !$m['lu'] ? 'border-left:4px solid #27ae60;' : '' ?>">
            <p>
                <strong><?= htmlspecialchars($m['nom']) ?></strong>
                &lt;<?= htmlspecialchars($m['email']) ?>&gt;
                <em style="color:#999;font-size:0.85em;"> — <?= $m['date_envoi'] ?></em>
                <?php if(!$m['lu']): ?><span class="badge" style="background:#27ae60;color:white;">Nouveau</span><?php endif; ?>
            </p>
            <p><strong>Sujet :</strong> <?= htmlspecialchars($m['sujet']) ?></p>
            <p><?= nl2br(htmlspecialchars($m['contenu'])) ?></p>
            <div style="display:flex;gap:10px;margin-top:8px;">
                <?php if(!$m['lu']): ?><a href="?lu=<?= $m['id'] ?>" class="btn-approve">Marquer lu</a><?php endif; ?>
                <a href="?delete=<?= $m['id'] ?>" onclick="return confirm('Supprimer ?')" class="btn-reject">Supprimer</a>
            </div>
        </div>
    <?php endwhile; else: ?><p style="color:#999;">Aucun message recu.</p><?php endif; ?>
</div>
<?php include("includes/footer.php"); ?>
