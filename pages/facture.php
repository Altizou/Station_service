<?php
require_once '../config/config.php';
requireLogin();
$db = getDB();

$id   = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ventes.php'); exit; }

$stmt = $db->prepare("
    SELECT v.*, c.Type AS carburant, c.Prixunitaire,
           (v.Quantitevente * c.Prixunitaire) AS montant,
           CONCAT(cl.Nomclient,' ',cl.Prenomclient) AS client, cl.Contact AS client_tel,
           CONCAT(p.Nom,' ',p.Prenom) AS pompiste
    FROM vente v
    JOIN carburant c ON v.Idcarburant = c.Idcarburant
    JOIN client cl   ON v.Idclient   = cl.Idclient
    JOIN pompiste p  ON v.Idpompiste = p.Idpompiste
    WHERE v.Idvente = ?
");
$stmt->execute([$id]);
$v = $stmt->fetch();
if (!$v) { flash('error','Vente introuvable'); header('Location: ventes.php'); exit; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture #<?= $id ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background:#fff; font-family:Arial,sans-serif; }
        .facture-wrap { max-width:680px; margin:40px auto; padding:40px; border:2px solid #e5e7eb; border-radius:12px; }
        .fac-header { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:32px; }
        .fac-logo { font-size:2.5rem; }
        .fac-title { font-size:1.8rem; font-weight:700; color:#1d4ed8; }
        .fac-num { color:#6b7280; font-size:.9rem; }
        .fac-section { margin-bottom:24px; }
        .fac-section h4 { font-size:.75rem; text-transform:uppercase; color:#9ca3af; margin-bottom:8px; letter-spacing:.05em; }
        .fac-table { width:100%; border-collapse:collapse; margin:24px 0; }
        .fac-table th { background:#1d4ed8; color:#fff; padding:10px 14px; text-align:left; font-size:.85rem; }
        .fac-table td { padding:10px 14px; border-bottom:1px solid #f3f4f6; font-size:.9rem; }
        .fac-total { text-align:right; margin-top:16px; font-size:1.4rem; font-weight:700; color:#1d4ed8; }
        .fac-footer { margin-top:40px; text-align:center; color:#9ca3af; font-size:.8rem; border-top:1px solid #e5e7eb; padding-top:16px; }
        .btn-print { display:inline-block; margin:20px auto; padding:10px 28px; background:#1d4ed8; color:#fff; border:none; border-radius:8px; cursor:pointer; font-size:1rem; }
        .no-print { text-align:center; }
        @media print { .no-print { display:none; } body { margin:0; } .facture-wrap { border:none; margin:0; } }
    </style>
</head>
<body>

<div class="no-print" style="padding:16px;">
    <a href="ventes.php" style="color:#1d4ed8;">← Retour aux ventes</a>
    <button class="btn-print" onclick="window.print()">🖨 Imprimer</button>
</div>

<div class="facture-wrap">
    <!-- EN-TÊTE -->
    <div class="fac-header">
        <div>
            <div class="fac-logo">⛽</div>
            <div class="fac-title">StationPro</div>
            <div class="fac-num">Station-Service Gestion</div>
        </div>
        <div style="text-align:right;">
            <div class="fac-title" style="font-size:1.2rem;">FACTURE</div>
            <div class="fac-num">N° <?= str_pad($id, 6, '0', STR_PAD_LEFT) ?></div>
            <div class="fac-num">Date : <?= date('d/m/Y H:i', strtotime($v['DateHeure'])) ?></div>
        </div>
    </div>

    <!-- INFOS CLIENT & POMPISTE -->
    <div style="display:flex;gap:40px;margin-bottom:24px;">
        <div class="fac-section" style="flex:1">
            <h4>Client</h4>
            <strong><?= sanitize($v['client']) ?></strong><br>
            📞 <?= sanitize($v['client_tel'] ?: 'N/A') ?>
        </div>
        <div class="fac-section" style="flex:1">
            <h4>Pompiste</h4>
            <strong><?= sanitize($v['pompiste']) ?></strong>
        </div>
    </div>

    <!-- TABLEAU VENTE -->
    <table class="fac-table">
        <thead>
            <tr>
                <th>Désignation</th>
                <th>Quantité</th>
                <th>Prix unitaire</th>
                <th>Montant</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?= sanitize($v['carburant']) ?></td>
                <td><?= number_format($v['Quantitevente'], 2, ',', ' ') ?> L</td>
                <td><?= number_format($v['Prixunitaire'], 0, ',', ' ') ?> Ar/L</td>
                <td><?= number_format($v['montant'], 0, ',', ' ') ?> Ar</td>
            </tr>
        </tbody>
    </table>

    <!-- TOTAL -->
    <div class="fac-total">
        Total : <?= number_format($v['montant'], 0, ',', ' ') ?> Ar
    </div>

    <!-- PIED DE PAGE -->
    <div class="fac-footer">
        Merci pour votre confiance — StationPro © <?= date('Y') ?>
    </div>
</div>

</body>
</html>
