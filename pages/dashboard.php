<?php
require_once '../config/config.php';
requireLogin();
$db = getDB();

// KPIs
$totalVentes     = $db->query("SELECT COUNT(*) FROM vente")->fetchColumn();
$totalClients    = $db->query("SELECT COUNT(*) FROM client")->fetchColumn();
$totalPompistes  = $db->query("SELECT COUNT(*) FROM pompiste")->fetchColumn();
$totalFournisseurs = $db->query("SELECT COUNT(*) FROM fournisseur")->fetchColumn();

// Chiffre d'affaires total
$ca = $db->query("
    SELECT COALESCE(SUM(v.Quantitevente * c.Prixunitaire), 0)
    FROM vente v JOIN carburant c ON v.Idcarburant = c.Idcarburant
")->fetchColumn();

// CA ce mois
$caMois = $db->query("
    SELECT COALESCE(SUM(v.Quantitevente * c.Prixunitaire), 0)
    FROM vente v JOIN carburant c ON v.Idcarburant = c.Idcarburant
    WHERE MONTH(v.DateHeure) = MONTH(NOW()) AND YEAR(v.DateHeure) = YEAR(NOW())
")->fetchColumn();

// Dernieres ventes
$dernieresVentes = $db->query("
    SELECT v.Idvente, v.DateHeure, v.Quantitevente,
           c.Type AS carburant, c.Prixunitaire,
           CONCAT(cl.Nomclient,' ',cl.Prenomclient) AS client,
           CONCAT(p.Nom,' ',p.Prenom) AS pompiste,
           (v.Quantitevente * c.Prixunitaire) AS montant
    FROM vente v
    JOIN carburant c ON v.Idcarburant = c.Idcarburant
    JOIN client cl ON v.Idclient = cl.Idclient
    JOIN pompiste p ON v.Idpompiste = p.Idpompiste
    ORDER BY v.DateHeure DESC LIMIT 5
")->fetchAll();

// Stocks faibles (< 20% du stock initial)
$stocksFaibles = $db->query("
    SELECT Type, Stock, Quantite FROM carburant WHERE Stock < Quantite * 0.2
")->fetchAll();

// Ventes par mois (6 derniers mois) pour graphique
$ventesParMois = $db->query("
    SELECT DATE_FORMAT(v.DateHeure,'%b %Y') AS mois,
           SUM(v.Quantitevente * c.Prixunitaire) AS total
    FROM vente v JOIN carburant c ON v.Idcarburant = c.Idcarburant
    WHERE v.DateHeure >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(v.DateHeure,'%Y-%m')
    ORDER BY DATE_FORMAT(v.DateHeure,'%Y-%m')
")->fetchAll();

include '../includes/header.php';
?>

<!-- KPI CARDS -->
<div class="kpi-grid">
    <div class="kpi-card kpi-blue">
        <div class="kpi-icon">🧾</div>
        <div class="kpi-info">
            <span class="kpi-label">Total Ventes</span>
            <span class="kpi-value"><?= number_format($totalVentes) ?></span>
        </div>
    </div>
    <div class="kpi-card kpi-green">
        <div class="kpi-icon">💰</div>
        <div class="kpi-info">
            <span class="kpi-label">Chiffre d'affaires</span>
            <span class="kpi-value"><?= number_format($ca, 0, ',', ' ') ?> Ar</span>
        </div>
    </div>
    <div class="kpi-card kpi-orange">
        <div class="kpi-icon">📅</div>
        <div class="kpi-info">
            <span class="kpi-label">CA ce mois</span>
            <span class="kpi-value"><?= number_format($caMois, 0, ',', ' ') ?> Ar</span>
        </div>
    </div>
    <div class="kpi-card kpi-purple">
        <div class="kpi-icon">👤</div>
        <div class="kpi-info">
            <span class="kpi-label">Clients</span>
            <span class="kpi-value"><?= $totalClients ?></span>
        </div>
    </div>
    <div class="kpi-card kpi-teal">
        <div class="kpi-icon">👷</div>
        <div class="kpi-info">
            <span class="kpi-label">Pompistes</span>
            <span class="kpi-value"><?= $totalPompistes ?></span>
        </div>
    </div>
    <div class="kpi-card kpi-red">
        <div class="kpi-icon">🚚</div>
        <div class="kpi-info">
            <span class="kpi-label">Fournisseurs</span>
            <span class="kpi-value"><?= $totalFournisseurs ?></span>
        </div>
    </div>
</div>

<!-- GRAPHIQUE CA PAR MOIS -->
<div class="row-2">
    <div class="card">
        <div class="card-header">
            <h3>📈 Chiffre d'affaires (6 derniers mois)</h3>
        </div>
        <canvas id="chartCA" height="250"></canvas>
    </div>

    <!-- STOCKS FAIBLES -->
    <div class="card">
        <div class="card-header">
            <h3>⚠️ Stocks faibles</h3>
        </div>
        <?php if (empty($stocksFaibles)): ?>
            <p class="text-muted">Tous les stocks sont satisfaisants ✅</p>
        <?php else: ?>
            <?php foreach ($stocksFaibles as $s): ?>
            <div class="stock-alert">
                <span class="stock-name">🛢️ <?= sanitize($s['Type']) ?></span>
                <div class="stock-bar-wrap">
                    <?php $pct = $s['Quantite'] > 0 ? round($s['Stock']/$s['Quantite']*100) : 0; ?>
                    <div class="stock-bar" style="width:<?= $pct ?>%"></div>
                </div>
                <span class="stock-pct"><?= $pct ?>%</span>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- DERNIÈRES VENTES -->
<div class="card">
    <div class="card-header">
        <h3>🕐 Dernières ventes</h3>
        <a href="ventes.php" class="btn btn-sm btn-outline">Voir tout</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th><th>Date/Heure</th><th>Carburant</th>
                    <th>Client</th><th>Pompiste</th><th>Qté (L)</th><th>Montant</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dernieresVentes as $v): ?>
                <tr>
                    <td><?= $v['Idvente'] ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($v['DateHeure'])) ?></td>
                    <td><span class="badge badge-blue"><?= sanitize($v['carburant']) ?></span></td>
                    <td><?= sanitize($v['client']) ?></td>
                    <td><?= sanitize($v['pompiste']) ?></td>
                    <td><?= number_format($v['Quantitevente'], 1) ?> L</td>
                    <td class="fw-bold"><?= number_format($v['montant'], 0, ',', ' ') ?> Ar</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const mois  = <?= json_encode(array_column($ventesParMois, 'mois')) ?>;
const total = <?= json_encode(array_map('floatval', array_column($ventesParMois, 'total'))) ?>;

new Chart(document.getElementById('chartCA'), {
    type: 'bar',
    data: {
        labels: mois,
        datasets: [{
            label: 'CA (Ar)',
            data: total,
            backgroundColor: 'rgba(59, 130, 246, 0.7)',
            borderColor: 'rgba(59, 130, 246, 1)',
            borderWidth: 2,
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString('fr') + ' Ar' } }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>
