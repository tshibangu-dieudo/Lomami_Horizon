<?php
session_start();

$allowed_langs = ['fr', 'sw', 'ln'];
if (isset($_POST['lang']) && in_array($_POST['lang'], $allowed_langs)) {
    $_SESSION['lang'] = $_POST['lang'];
}

// Redirection sécurisée vers la page précédente
$back = $_SERVER['HTTP_REFERER'] ?? 'index.php';
$back_host = parse_url($back, PHP_URL_HOST);
$current_host = $_SERVER['HTTP_HOST'] ?? '';

// Vérifier que le referer appartient au même site
if ($back_host && $back_host !== $current_host) {
    $back = 'index.php';
}

header("Location: $back");
exit();
?>
