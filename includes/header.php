<?php
if(session_status() === PHP_SESSION_NONE) session_start();

$lang_code = $_SESSION['lang'] ?? 'fr';
$langs = [
    'fr' => ['accueil'=>'Accueil','favoris'=>'Favoris','itineraire'=>'Itineraire','connexion'=>'Connexion','inscription'=>'Inscription','deconnexion'=>'Deconnexion','admin'=>'Admin','recherche'=>'Rechercher un lieu...','bonjour'=>'Bonjour'],
    'sw' => ['accueil'=>'Nyumbani','favoris'=>'Vipendwa','itineraire'=>'Safari','connexion'=>'Ingia','inscription'=>'Jisajili','deconnexion'=>'Toka','admin'=>'Admin','recherche'=>'Tafuta...','bonjour'=>'Habari'],
    'ln' => ['accueil'=>'Ndako','favoris'=>'Bolingo','itineraire'=>'Nzela','connexion'=>'Kokota','inscription'=>'Kotia','deconnexion'=>'Kobima','admin'=>'Admin','recherche'=>'Koluka...','bonjour'=>'Mbote'],
];
$t = $langs[$lang_code] ?? $langs['fr'];
$dark = (!empty($_SESSION['dark_mode'])) ? 'dark' : '';
?>
<!DOCTYPE html>
<html lang="<?= $lang_code ?>" class="<?= $dark ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lomami Tourisme</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
</head>
<body class="<?= $dark ?>">

<header>
    <div class="header-top">
        <a href="index.php" class="logo">🌍 Lomami Tourisme</a>
        <div class="header-actions">
            <form method="POST" action="lang.php" style="display:inline;">
                <select name="lang" onchange="this.form.submit()" class="lang-select">
                    <option value="fr" <?= $lang_code=='fr'?'selected':'' ?>>FR</option>
                    <option value="sw" <?= $lang_code=='sw'?'selected':'' ?>>SW</option>
                    <option value="ln" <?= $lang_code=='ln'?'selected':'' ?>>LN</option>
                </select>
            </form>
            <a href="toggle_dark.php" class="btn-dark" title="Mode sombre"><?= $dark ? '☀️' : '🌙' ?></a>
        </div>
    </div>

    <nav>
        <a href="index.php"><?= $t['accueil'] ?></a>
        <a href="carte.php">Carte</a>
        <?php if(isset($_SESSION['user_id'])): ?>
            <a href="favoris.php"><?= $t['favoris'] ?></a>
            <a href="itineraire.php"><?= $t['itineraire'] ?></a>
            <span class="nav-user"><?= $t['bonjour'] ?>, <?= htmlspecialchars($_SESSION['user_nom'] ?? '') ?> | <a href="deconnexion.php"><?= $t['deconnexion'] ?></a></span>
        <?php else: ?>
            <span class="nav-user"><a href="connexion.php"><?= $t['connexion'] ?></a> / <a href="inscription.php"><?= $t['inscription'] ?></a></span>
        <?php endif; ?>
        <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role']==='admin'): ?>
            <a href="admin.php"><?= $t['admin'] ?></a>
        <?php endif; ?>
    </nav>

    <form method="GET" action="recherche.php" class="search-bar">
        <input type="text" name="q" placeholder="<?= htmlspecialchars($t['recherche']) ?>">
        <button type="submit">Go</button>
    </form>
</header>
