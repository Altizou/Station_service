<?php
require_once '../config/config.php';
requireLogin();
$db = getDB();

// Ventes par carburant (quantité + montant)
$parCarburant = $db->query("
    SELECT c.Type,
           COUNT(v.Idvente)        AS nb_ventes,
           SUM(v.Quantitevente)    AS total_litres,
           SUM(v.Quantitevente * c.Prixunitaire) AS total_montant
    FROM vente v
    JOIN carburant c ON v.Idcarburant = c.Idcarburant
    GROUP BY c.Idcarburant, c.Type
    ORDER BY total_montant DESC
")->fetchAll();

// Ventes par mois et par carburant
$parMoisCarb = $db->query("
    SELECT DATE_FORMAT(v.DateHeure,'%b %Y') AS mois,
           DATE_FORMAT(v.DateHeure,'%Y-%m') AS mois_sort,
           c.Type,
           SUM(v.Quantitevente) AS litres
    FROM vente v
    JOIN carburant c ON v.Idcarburant = c.Idcarburant
    WHERE v.DateHeure >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
    GROUP BY mois_sort, c.Type
    ORDER BY mois_sort
")->fetchAll();

// Ventes par pompiste
$parPompiste = $db->query("
    SELECT CONCAT(p.Nom,' ',p.Prenom) AS pompiste,
           COUNT(v.Idvente) AS nb_ventes,
           SUM(v.Quantitevente * c.Prixunitaire) AS ca
    FROM vente v
    JOIN pompiste p ON v.Idpompiste = p.Idpompiste
    JOIN carburant c ON v.Idcarburant = c.Idcarburant
    GROUP BY p.Idpompiste
    ORDER BY ca DESC
")->fetchAll();

// Ventes par client (top 5)
$topClients = $db->query("
    SELECT CONCAT(cl.Nomclient,' ',cl.Prenomclient) AS client,
           COUNT(v.Idvente) AS nb_achats,
           SUM(v.Quantitevente * c.Prixunitaire) AS total_depense
    FROM vente v
    JOIN client cl ON v.Idclient = cl.Idclient
    JOIN carburant c ON v.Idcarburant = c.Idcarburant
    GROUP BY cl.Idclient
    ORDER BY total_depense DESC
    LIMIT 5
")->fetchAll();

// Préparer données JS pour graphiques
$types = array_column($parCarburant, 'Type');
$litres = array_map('floatval', array_column($parCarburant, 'total_litres'));
$montants = array_map('floatval', array_column($parCarburant, 'total_montant'));

// Couleurs pour les carburants
$couleurs = ['#3b82f6','#10b981','#f59e0b','#ef4444','#8b5cf6'];

// Données évolution par mois
$moisUniques = [];
$typesUniques = [];
$dataEvol = [];
foreach ($parMoisCarb as $row) {
    $moisUniques[$row['mois_sort']] = $row['mois'];
    $typesUniques[] = $row['Type'];
}
$typesUniques = array_unique($typesUniques);
foreach ($typesUniques as $t) {
    $dataEvol[$t] = [];
    foreach ($moisUniques as $ms => $ml) {
        $found = array_filter($parMoisCarb, fn($r) => $r['mois_sort']===$ms && $r['Type']===$t);
        $dataEvol[$t][] = $found ? floatval(reset($found)['litres']) : 0;
    }
}

include '../includes/header.php';
?>

<!-- FILTRES -->
<div class="card">
    <div class="card-header">
        <h3>📈 Statistiques de vente par produit</h3>
        <form method="GET" class="filter-form">
            <select name="periode" class="form-input form-input-sm" onchange="this.form.submit()">
                <option value="all" <?= ($_GET['periode']??'all')==='all'?'selected':'' ?>>Toute période</option>
                <option value="month" <?= ($_GET['periode']??'')==='month'?'selected':'' ?>>Ce mois</option>
                <option value="3month" <?= ($_GET['periode']??'')==='3month'?'selected':'' ?>>3 derniers mois</option>
            </select>
        </form>
    </div>
</div>

<!-- GRAPHIQUES PRINCIPAUX -->
<div class="row-2">
    <div class="card">
        <div class="card-header"><h3>🛢️ Répartition des ventes (Litres)</h3></div>
        <canvas id="chartDoughnut" height="280"></canvas>
    </div>
    <div class="card">
        <div class="card-header"><h3>💰 Chiffre d'affaires par carburant</h3></div>
        <canvas id="chartBar" height="280"></canvas>
    </div>
</div>

<!-- TABLEAU DÉTAILLÉ PAR CARBURANT -->
<div class="card">
    <div class="card-header"><h3>📋 Détail par carburant</h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Carburant</th>
                    <th>Nb ventes</th>
                    <th>Total litres</th>
                    <th>Chiffre d'affaires</th>
                    <th>% CA</th>
                    <th>Performance</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $totalCA = array_sum($montants);
                $i = 0;
                foreach ($parCarburant as $row):
                    $pct = $totalCA > 0 ? round($row['total_montant'] / $totalCA * 100, 1) : 0;
                ?>
                <tr>
                    <td>
                        <span class="dot" style="background:<?= $couleurs[$i % count($couleurs)] ?>"></span>
                        <?= sanitize($row['Type']) ?>
                    </td>
                    <td><?= $row['nb_ventes'] ?></td>
                    <td><?= number_format($row['total_litres'], 1, ',', ' ') ?> L</td>
                    <td class="fw-bold"><?= number_format($row['total_montant'], 0, ',', ' ') ?> Ar</td>
                    <td><?= $pct ?>%</td>
                    <td>
                        <div class="mini-bar-wrap">
                            <div class="mini-bar" style="width:<?= $pct ?>%;background:<?= $couleurs[$i % count($couleurs)] ?>"></div>
                        </div>
                    </td>
                </tr>
                <?php $i++; endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="fw-bold">
                    <td>TOTAL</td>
                    <td><?= array_sum(array_column($parCarburant,'nb_ventes')) ?></td>
                    <td><?= number_format(array_sum($litres), 1, ',', ' ') ?> L</td>
                    <td><?= number_format($totalCA, 0, ',', ' ') ?> Ar</td>
                    <td>100%</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- ÉVOLUTION PAR MOIS -->
<div class="card">
    <div class="card-header"><h3>📅 Évolution des ventes (3 derniers mois)</h3></div>
    <canvas id="chartLine" height="200"></canvas>
</div>

<!-- POMPISTES & CLIENTS -->
<div class="row-2">
    <div class="card">
        <div class="card-header"><h3>👷 Performance des pompistes</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Pompiste</th><th>Ventes</th><th>CA généré</th></tr></thead>
                <tbody>
                    <?php foreach ($parPompiste as $p): ?>
                    <tr>
                        <td><?= sanitize($p['pompiste']) ?></td>
                        <td><?= $p['nb_ventes'] ?></td>
                        <td class="fw-bold"><?= number_format($p['ca'], 0, ',', ' ') ?> Ar</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>🏆 Top 5 Clients</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Client</th><th>Achats</th><th>Total dépensé</th></tr></thead>
                <tbody>
                    <?php foreach ($topClients as $cl): ?>
                    <tr>
                        <td><?= sanitize($cl['client']) ?></td>
                        <td><?= $cl['nb_achats'] ?></td>
                        <td class="fw-bold"><?= number_format($cl['total_depense'], 0, ',', ' ') ?> Ar</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const types    = <?= json_encode($types) ?>;
const litres   = <?= json_encode($litres) ?>;
const montants = <?= json_encode($montants) ?>;
const couleurs = <?= json_encode($couleurs) ?>;

// Donut
new Chart(document.getElementById('chartDoughnut'), {
    type: 'doughnut',
    data: {
        labels: types,
        datasets: [{ data: litres, backgroundColor: couleurs, borderWidth: 2 }]
    },
    options: {
        plugins: {
            legend: { position: 'bottom' },
            tooltip: { callbacks: { label: ctx => ctx.label + ': ' + ctx.parsed.toFixed(1) + ' L' } }
        }
    }
});

// Bar
new Chart(document.getElementById('chartBar'), {
    type: 'bar',
    data: {
        labels: types,
        datasets: [{
            label: 'CA (Ar)',
            data: montants,
            backgroundColor: couleurs,
            borderRadius: 6
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { ticks: { callback: v => v.toLocaleString('fr') + ' Ar' } } }
    }
});

// Line
const moisLabels = <?= json_encode(array_values($moisUniques)) ?>;
const evolData   = <?= json_encode($dataEvol) ?>;
const datasets   = Object.entries(evolData).map(([t, d], i) => ({
    label: t,
    data: d,
    borderColor: couleurs[i % couleurs.length],
    backgroundColor: couleurs[i % couleurs.length] + '33',
    tension: 0.3,
    fill: true,
    pointRadius: 5
}));

new Chart(document.getElementById('chartLine'), {
    type: 'line',
    data: { labels: moisLabels, datasets },
    options: {
        plugins: { legend: { position: 'bottom' } },
        scales: { y: { ticks: { callback: v => v + ' L' } } }
    }
});
</script>

<?php include '../includes/footer.php'; ?>
