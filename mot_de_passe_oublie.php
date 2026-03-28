<?php
include("includes/header.php");
include("includes/db.php");

$message = "";
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email) {
        $stmt = $conn->prepare("SELECT id, nom FROM utilisateurs WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user  = $res->fetch_assoc();
            $token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Stocker le token en base
            $stmt2 = $conn->prepare(
                "INSERT INTO reset_tokens (utilisateur_id, token, expiry)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE token=VALUES(token), expiry=VALUES(expiry)"
            );
            $stmt2->bind_param("iss", $user['id'], $token, $expiry);
            $stmt2->execute();
            $stmt2->close();

            // En production : envoyer un email avec le lien de réinitialisation
            // mail($email, "Réinitialisation de mot de passe - Lomami Tourisme",
            //      "Cliquez ici : https://votresite.com/reset_password.php?token=$token");

            $success = true;
            $message = "Si cet email existe dans notre système, vous recevrez un lien de réinitialisation.";
        } else {
            // Message volontairement vague pour ne pas révéler si l'email existe
            $success = true;
            $message = "Si cet email existe dans notre système, vous recevrez un lien de réinitialisation.";
        }
        $stmt->close();
    } else {
        $message = "Veuillez entrer votre adresse email.";
    }
}
?>

<div class="container">
    <form method="POST" class="form-center">
        <h2>Mot de passe oublié</h2>
        <p style="color:#666;text-align:center;margin-bottom:15px;">
            Entrez votre email pour recevoir un lien de réinitialisation.
        </p>

        <?php if ($message): ?>
            <p class="<?= $success ? 'msg-success' : 'msg-error' ?>"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if (!$success): ?>
            <input type="email" name="email" required placeholder="Votre adresse email">
            <button type="submit">Envoyer le lien</button>
        <?php endif; ?>

        <p style="margin-top:15px;text-align:center;">
            <a href="connexion.php">← Retour à la connexion</a>
        </p>
    </form>
</div>

<?php include("includes/footer.php"); ?>
