<?php
require_once '../config/config.php';
requireLogin();
$db = getDB();

// ── ACTIONS ──────────────────────────────────────────────────
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);

// Ajout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    $stmt = $db->prepare("
        INSERT INTO vente (Idcarburant, Idpompiste, Idclient, Quantitevente, DateHeure)
        VALUES (?,?,?,?,?)
    ");
    $stmt->execute([
        $_POST['Idcarburant'],
        $_POST['Idpompiste'],
        $_POST['Idclient'],
        $_POST['Quantitevente'],
        $_POST['DateHeure']
    ]);
    // Diminuer le stock
    $db->prepare("UPDATE carburant SET Stock = Stock - ? WHERE Idcarburant = ?")
       ->execute([$_POST['Quantitevente'], $_POST['Idcarburant']]);
    flash('success', 'Vente enregistrée avec succès.');
    header('Location: ventes.php'); exit;
}

// Suppression
if ($action === 'delete' && $id) {
    $v = $db->prepare("SELECT * FROM vente WHERE Idvente = ?");
    $v->execute([$id]);
    $vente = $v->fetch();
    if ($vente) {
        $db->prepare("UPDATE carburant SET Stock = Stock + ? WHERE Idcarburant = ?")
           ->execute([$vente['Quantitevente'], $vente['Idcarburant']]);
        $db->prepare("DELETE FROM vente WHERE Idvente = ?")->execute([$id]);
        flash('success', 'Vente supprimée.');
    }
    header('Location: ventes.php'); exit;
}

// Listes pour select
$carburants = $db->query("SELECT Idcarburant, Type, Prixunitaire, Stock FROM carburant ORDER BY Type")->fetchAll();
$pompistes  = $db->query("SELECT Idpompiste, CONCAT(Nom,' ',Prenom) AS fullname FROM pompiste ORDER BY Nom")->fetchAll();
$clients    = $db->query("SELECT Idclient, CONCAT(Nomclient,' ',Prenomclient) AS fullname FROM client ORDER BY Nomclient")->fetchAll();

// Liste ventes + recherche
$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT v.Idvente, v.DateHeure, v.Quantitevente,
           c.Type AS carburant, c.Prixunitaire,
           (v.Quantitevente * c.Prixunitaire) AS montant,
           CONCAT(cl.Nomclient,' ',cl.Prenomclient) AS client,
           CONCAT(p.Nom,' ',p.Prenom) AS pompiste
    FROM vente v
    JOIN carburant c ON v.Idcarburant = c.Idcarburant
    JOIN client cl   ON v.Idclient   = cl.Idclient
    JOIN pompiste p  ON v.Idpompiste = p.Idpompiste
";
if ($search) {
    $sql .= " WHERE c.Type LIKE :s OR cl.Nomclient LIKE :s OR p.Nom LIKE :s";
}
$sql .= " ORDER BY v.DateHeure DESC";
$stmt = $db->prepare($sql);
if ($search) $stmt->bindValue(':s', "%$search%");
$stmt->execute();
$ventes = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>🧾 Gestion des Ventes</h3>
        <button class="btn btn-primary" onclick="openModal('modalAdd')">+ Nouvelle vente</button>
    </div>

    <!-- Recherche -->
    <form method="GET" class="search-form">
        <input type="text" name="search" class="form-input" placeholder="Rechercher (carburant, client, pompiste)…"
               value="<?= sanitize($search) ?>">
        <button class="btn btn-outline">🔍</button>
        <?php if ($search): ?><a href="ventes.php" class="btn btn-sm">✕</a><?php endif; ?>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th><th>Date/Heure</th><th>Carburant</th>
                    <th>Client</th><th>Pompiste</th>
                    <th>Quantité (L)</th><th>Prix/L</th><th>Montant</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ventes as $v): ?>
                <tr>
                    <td><?= $v['Idvente'] ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($v['DateHeure'])) ?></td>
                    <td><span class="badge badge-blue"><?= sanitize($v['carburant']) ?></span></td>
                    <td><?= sanitize($v['client']) ?></td>
                    <td><?= sanitize($v['pompiste']) ?></td>
                    <td><?= number_format($v['Quantitevente'], 1) ?> L</td>
                    <td><?= number_format($v['Prixunitaire'], 0, ',', ' ') ?> Ar</td>
                    <td class="fw-bold"><?= number_format($v['montant'], 0, ',', ' ') ?> Ar</td>
                    <td>
                        <a href="facture.php?id=<?= $v['Idvente'] ?>" class="btn btn-sm btn-outline" title="Facture">🖨</a>
                        <a href="ventes.php?action=delete&id=<?= $v['Idvente'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Supprimer cette vente ?')">🗑</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($ventes)): ?>
                <tr><td colspan="9" class="text-center text-muted">Aucune vente trouvée.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL AJOUT VENTE -->
<div id="modalAdd" class="modal-overlay" style="display:none">
    <div class="modal">
        <div class="modal-header">
            <h3>Nouvelle Vente</h3>
            <button onclick="closeModal('modalAdd')">✕</button>
        </div>
        <form method="POST" action="ventes.php?action=add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Carburant *</label>
                    <select name="Idcarburant" class="form-input" required id="carbSelect" onchange="updatePrix()">
                        <option value="">-- Choisir --</option>
                        <?php foreach ($carburants as $c): ?>
                        <option value="<?= $c['Idcarburant'] ?>"
                                data-prix="<?= $c['Prixunitaire'] ?>"
                                data-stock="<?= $c['Stock'] ?>">
                            <?= sanitize($c['Type']) ?> — <?= number_format($c['Prixunitaire'],0) ?> Ar/L (Stock: <?= $c['Stock'] ?> L)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row-2-form">
                    <div class="form-group">
                        <label class="form-label">Client *</label>
                        <select name="Idclient" class="form-input" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($clients as $c): ?>
                            <option value="<?= $c['Idclient'] ?>"><?= sanitize($c['fullname']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pompiste *</label>
                        <select name="Idpompiste" class="form-input" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($pompistes as $p): ?>
                            <option value="<?= $p['Idpompiste'] ?>"><?= sanitize($p['fullname']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row-2-form">
                    <div class="form-group">
                        <label class="form-label">Quantité (Litres) *</label>
                        <input type="number" name="Quantitevente" class="form-input" id="qteInput"
                               min="0.1" step="0.1" required oninput="calcMontant()">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Montant estimé</label>
                        <input type="text" id="montantEstime" class="form-input" readonly placeholder="0 Ar">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Date / Heure *</label>
                    <input type="datetime-local" name="DateHeure" class="form-input"
                           value="<?= date('Y-m-d\TH:i') ?>" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="closeModal('modalAdd')" class="btn btn-outline">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function updatePrix() {
    calcMontant();
}
function calcMontant() {
    const sel   = document.getElementById('carbSelect');
    const opt   = sel.options[sel.selectedIndex];
    const prix  = parseFloat(opt.dataset.prix || 0);
    const qte   = parseFloat(document.getElementById('qteInput').value || 0);
    document.getElementById('montantEstime').value =
        (prix * qte).toLocaleString('fr') + ' Ar';
}
</script>

<?php include '../includes/footer.php'; ?>
