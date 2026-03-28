<?php
include("includes/header.php");
include("includes/db.php");

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom            = trim($_POST['nom'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $mot_de_passe   = $_POST['mot_de_passe'] ?? '';
    $confirmation   = $_POST['confirmation'] ?? '';

    // Validations
    if (!$nom || !$email || !$mot_de_passe) {
        $message = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Adresse email invalide.";
    } elseif (strlen($mot_de_passe) < 6) {
        $message = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif ($mot_de_passe !== $confirmation) {
        $message = "Les mots de passe ne correspondent pas.";
    } else {
        // Vérifier si l'email existe déjà
        $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "Cet email est déjà utilisé.";
        } else {
            $stmt->close();
            $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);

            $stmt2 = $conn->prepare(
                "INSERT INTO utilisateurs (nom, email, mot_de_passe) VALUES (?, ?, ?)"
            );
            $stmt2->bind_param("sss", $nom, $email, $hash);

            if ($stmt2->execute()) {
                $_SESSION['user_id']   = $conn->insert_id;
                $_SESSION['user_nom']  = $nom;
                $_SESSION['user_role'] = 'user'; // Rôle par défaut
                $stmt2->close();
                header("Location: index.php");
                exit();
            } else {
                $message = "Une erreur est survenue. Veuillez réessayer.";
            }
            $stmt2->close();
        }
        if (isset($stmt) && $stmt instanceof mysqli_stmt) $stmt->close();
    }
}
?>

<div class="container">
    <form method="POST" class="form-center">
        <h2>Inscription</h2>

        <?php if ($message): ?>
            <p class="msg-error"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <input type="text" name="nom" required placeholder="Nom complet"
               value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">

        <input type="email" name="email" required placeholder="Adresse email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <input type="password" name="mot_de_passe" required placeholder="Mot de passe (min. 6 caractères)">

        <input type="password" name="confirmation" required placeholder="Confirmer le mot de passe">

        <button type="submit">S'inscrire</button>

        <p style="margin-top:15px;">Vous avez déjà un compte ?
            <a href="connexion.php">Connectez-vous</a>
        </p>
    </form>
</div>

<?php include("includes/footer.php"); ?>
