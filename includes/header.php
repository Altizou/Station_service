<?php
// includes/header.php
if (!isLoggedIn()) { header('Location: ../index.php'); exit; }
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <span class="logo-icon">⛽</span>
            <span class="logo-text">StationPro</span>
        </div>
        <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-label">PRINCIPAL</span>
            <a href="dashboard.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span>
                <span class="nav-text">Tableau de bord</span>
            </a>
            <a href="statistiques.php" class="nav-item <?= $currentPage === 'statistiques' ? 'active' : '' ?>">
                <span class="nav-icon">📈</span>
                <span class="nav-text">Statistiques</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-label">GESTION</span>
            <a href="ventes.php" class="nav-item <?= $currentPage === 'ventes' ? 'active' : '' ?>">
                <span class="nav-icon">🧾</span>
                <span class="nav-text">Ventes</span>
            </a>
            <a href="carburants.php" class="nav-item <?= $currentPage === 'carburants' ? 'active' : '' ?>">
                <span class="nav-icon">🛢️</span>
                <span class="nav-text">Carburants</span>
            </a>
            <a href="clients.php" class="nav-item <?= $currentPage === 'clients' ? 'active' : '' ?>">
                <span class="nav-icon">👤</span>
                <span class="nav-text">Clients</span>
            </a>
            <a href="pompistes.php" class="nav-item <?= $currentPage === 'pompistes' ? 'active' : '' ?>">
                <span class="nav-icon">👷</span>
                <span class="nav-text">Pompistes</span>
            </a>
            <a href="fournisseurs.php" class="nav-item <?= $currentPage === 'fournisseurs' ? 'active' : '' ?>">
                <span class="nav-icon">🚚</span>
                <span class="nav-text">Fournisseurs</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-label">COMPTE</span>
            <a href="logout.php" class="nav-item nav-logout">
                <span class="nav-icon">🚪</span>
                <span class="nav-text">Déconnexion</span>
            </a>
        </div>
    </nav>
</aside>

<!-- MAIN CONTENT -->
<div class="main-wrapper">
    <!-- TOP BAR -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="topbar-toggle" onclick="toggleSidebar()">☰</button>
            <h1 class="topbar-title"><?= ucfirst($currentPage) ?></h1>
        </div>
        <div class="topbar-right">
            <span class="topbar-user">👤 <?= sanitize($_SESSION['username'] ?? 'Admin') ?></span>
            <span class="topbar-date"><?= date('d/m/Y H:i') ?></span>
        </div>
    </header>

    <!-- FLASH MESSAGES -->
    <?php foreach (['success','error','info'] as $type): ?>
        <?php $msg = flash($type); if ($msg): ?>
        <div class="alert alert-<?= $type ?>"><?= sanitize($msg) ?> <button onclick="this.parentElement.remove()">×</button></div>
        <?php endif; ?>
    <?php endforeach; ?>

    <main class="main-content">
