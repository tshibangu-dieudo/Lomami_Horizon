<?php
include("includes/header.php");
include("includes/db.php");

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin'){
    echo "<div class='container'><p>Acces refuse.</p></div>";
    include("includes/footer.php"); exit();
}

if(isset($_GET['approuver'])){ $conn->query("UPDATE commentaires SET approuve=1 WHERE id=".intval($_GET['approuver'])); header("Location: moderation.php"); exit(); }
if(isset($_GET['rejeter'])){ $conn->query("DELETE FROM commentaires WHERE id=".intval($_GET['rejeter'])); header("Location: moderation.php"); exit(); }

if(isset($_POST['reponse_question'])){
    $qid = intval($_POST['question_id']);
    $rep = $conn->real_escape_string(trim($_POST['reponse']));
    $conn->query("UPDATE questions SET reponse='$rep' WHERE id=$qid");
    header("Location: moderation.php#questions"); exit();
}
?>
<div class="container">
    <h2>Moderation</h2>
    <a href="admin.php">&larr; Retour admin</a>

    <hr>
    <h3>Commentaires en attente</h3>
    <?php
    $coms = $conn->query("SELECT c.*,u.nom,co.titre as lieu FROM commentaires c JOIN utilisateurs u ON c.utilisateur_id=u.id JOIN contenus co ON c.contenu_id=co.id WHERE c.approuve=0 ORDER BY c.date_commentaire DESC");
    if($coms && $coms->num_rows > 0): while($c = $coms->fetch_assoc()): ?>
        <div class="moderation-item">
            <p><strong><?= htmlspecialchars($c['nom']) ?></strong> sur <em><?= htmlspecialchars($c['lieu']) ?></em></p>
            <p><?= htmlspecialchars($c['message']) ?></p>
            <a href="?approuver=<?= $c['id'] ?>" class="btn-approve">Approuver</a>
            <a href="?rejeter=<?= $c['id'] ?>" class="btn-reject">Rejeter</a>
        </div>
    <?php endwhile; else: ?><p style="color:#999;">Aucun commentaire en attente.</p><?php endif; ?>

    <hr id="questions">
    <h3>Questions sans reponse</h3>
    <?php
    $qs = $conn->query("SELECT q.*,u.nom,c.titre as lieu FROM questions q JOIN utilisateurs u ON q.utilisateur_id=u.id JOIN contenus c ON q.contenu_id=c.id WHERE q.reponse IS NULL OR q.reponse='' ORDER BY q.date_question DESC");
    if($qs && $qs->num_rows > 0): while($q = $qs->fetch_assoc()): ?>
        <div class="moderation-item">
            <p><strong><?= htmlspecialchars($q['nom']) ?></strong> sur <em><?= htmlspecialchars($q['lieu']) ?></em></p>
            <p><?= htmlspecialchars($q['question']) ?></p>
            <form method="POST" class="inline-form">
                <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                <textarea name="reponse" placeholder="Votre reponse..." required></textarea>
                <button type="submit" name="reponse_question">Repondre</button>
            </form>
        </div>
    <?php endwhile; else: ?><p style="color:#999;">Aucune question sans reponse.</p><?php endif; ?>
</div>
<?php include("includes/footer.php"); ?>
