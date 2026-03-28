<?php
session_start();
include("includes/db.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: connexion.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contenu_id = intval($_POST['contenu_id'] ?? 0);
    $question   = trim($_POST['question'] ?? '');

    if ($contenu_id > 0 && $question !== '') {
        $user_id = $_SESSION['user_id'];

        $stmt = $conn->prepare(
            "INSERT INTO questions (utilisateur_id, contenu_id, question) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("iis", $user_id, $contenu_id, $question);
        $stmt->execute();
        $stmt->close();
    }
}

$back_id = intval($_POST['contenu_id'] ?? 0);
header("Location: details.php?id=$back_id");
exit();
?>
