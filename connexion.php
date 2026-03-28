<?php
include("includes/header.php");
include("includes/db.php");

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    if ($email && $mot_de_passe) {
        $stmt = $conn->prepare("SELECT id, nom, mot_de_passe, role FROM utilisateurs WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();
            if (password_verify($mot_de_passe, $user['mot_de_passe'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_nom']  = $user['nom'];
                $_SESSION['user_role'] = $user['role'];

                // Redirection sécurisée
                $redirect = 'index.php';
                if (isset($_GET['redirect'])) {
                    $allowed = ['favoris.php', 'itineraire.php', 'details.php'];
                    $req = basename(parse_url($_GET['redirect'], PHP_URL_PATH));
                    if (in_array($req, $allowed)) {
                        $redirect = $_GET['redirect'];
                    }
                }
                header("Location: $redirect");
                exit();
            } else {
                $message = "Email ou mot de passe incorrect.";
            }
        } else {
            $message = "Email ou mot de passe incorrect.";
        }
        $stmt->close();
    } else {
        $message = "Veuillez remplir tous les champs.";
    }
}
?>

<div class="container">
    <form method="POST" class="form-center">
        <h2>Connexion</h2>

        <?php if ($message): ?>
            <p class="msg-error"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <input type="email" name="email" required placeholder="Votre email"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <input type="password" name="mot_de_passe" required placeholder="Mot de passe">

        <button type="submit">Se connecter</button>

        <p style="margin-top:15px;">Pas encore de compte ?
            <a href="inscription.php">Inscrivez-vous</a>
        </p>
        <p>
            <a href="mot_de_passe_oublie.php">Mot de passe oublié ?</a>
        </p>
    </form>
</div>

<?php include("includes/footer.php"); ?>
