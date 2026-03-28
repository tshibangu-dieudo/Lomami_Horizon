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
    $note       = intval($_POST['note'] ?? 0);
    $user_id    = $_SESSION['user_id'];

    if ($contenu_id > 0 && $note >= 1 && $note <= 5) {
        $stmt = $conn->prepare(
            "INSERT INTO notes (utilisateur_id, contenu_id, note)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE note = VALUES(note)"
        );
        $stmt->bind_param("iii", $user_id, $contenu_id, $note);
        $stmt->execute();
        $stmt->close();
    }
}

$back_id = intval($_POST['contenu_id'] ?? 0);
header("Location: details.php?id=$back_id");
exit();
?>
