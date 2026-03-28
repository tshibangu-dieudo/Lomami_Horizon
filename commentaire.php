<?php
session_start();
include("includes/db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: connexion.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        die("Requête invalide.");
    }

    $contenu_id = intval($_POST['contenu_id'] ?? 0);
    $message    = trim($_POST['message'] ?? '');
    $user_id    = $_SESSION['user_id'];

    if ($contenu_id > 0 && $message !== '') {
        $stmt = $conn->prepare(
            "INSERT INTO commentaires (utilisateur_id, contenu_id, message, approuve)
             VALUES (?, ?, ?, 1)"
        );
        $stmt->bind_param("iis", $user_id, $contenu_id, $message);
        $stmt->execute();
        $stmt->close();

        header("Location: details.php?id=" . $contenu_id . "#commentaires");
        exit();
    }
}

header("Location: index.php");
exit();
?>
