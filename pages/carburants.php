<?php
require_once '../config/config.php';
requireLogin();
$db = getDB();

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        $_POST['Type'], $_POST['Prixunitaire'], $_POST['Quantite'],
        $_POST['Stock'], $_POST['Idfournisseur'] ?: null
    ];
    if ($action === 'add') {
        $db->prepare("INSERT INTO carburant (Type,Prixunitaire,Quantite,Stock,Idfournisseur) VALUES(?,?,?,?,?)")
           ->execute($data);
        flash('success', 'Carburant ajouté.');
    } elseif ($action === 'edit' && $id) {
        $db->prepare("UPDATE carburant SET Type=?,Prixunitaire=?,Quantite=?,Stock=?,Idfournisseur=? WHERE Idcarburant=?")
           ->execute([...$data, $id]);
        flash('success', 'Carburant modifié.');
    }
    header('Location: carburants.php'); exit;
}

if ($action === 'delete' && $id) {
    $db->prepare("DELETE FROM carburant WHERE Idcarburant=?")->execute([$id]);
    flash('success', 'Carburant supprimé.');
    header('Location: carburants.php'); exit;
}

$editRow = null;
if ($action === 'edit' && $id) {
    $s = $db->prepare("SELECT * FROM carburant WHERE Idcarburant=?");
    $s->execute([$id]);
    $editRow = $s->fetch();
}

$fournisseurs = $db->query("SELECT Idfournisseur, Nomfournisseur FROM fournisseur ORDER BY Nomfournisseur")->fetchAll();
$carburants   = $db->query("
    SELECT c.*, f.Nomfournisseur FROM carburant c
    LEFT JOIN fournisseur f ON c.Idfournisseur = f.Idfournisseur
    ORDER BY c.Type
")->fetchAll();

include '../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>🛢️ Gestion des Carburants</h3>
        <button class="btn btn-primary" onclick="openModal('modalCarb')">+ Ajouter</button>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>#</th><th>Type</th><th>Prix/L</th><th>Quantité max</th><th>Stock actuel</th><th>Fournisseur</th><th>Niveau</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($carburants as $c):
                    $pct = $c['Quantite'] > 0 ? round($c['Stock']/$c['Quantite']*100) : 0;
                    $barClass = $pct < 20 ? 'bar-red' : ($pct < 50 ? 'bar-orange' : 'bar-green');
                ?>
                <tr>
                    <td><?= $c['Idcarburant'] ?></td>
                    <td class="fw-bold"><?= sanitize($c['Type']) ?></td>
                    <td><?= number_format($c['Prixunitaire'], 0, ',', ' ') ?> Ar</td>
                    <td><?= number_format($c['Quantite'], 0) ?> L</td>
                    <td><?= number_format($c['Stock'], 0) ?> L</td>
                    <td><?= sanitize($c['Nomfournisseur'] ?? '—') ?></td>
                    <td>
                        <div class="mini-bar-wrap" title="<?= $pct ?>%">
                            <div class="mini-bar <?= $barClass ?>" style="width:<?= $pct ?>%"></div>
                        </div>
                        <small><?= $pct ?>%</small>
                    </td>
                    <td>
                        <a href="carburants.php?action=edit&id=<?= $c['Idcarburant'] ?>"
                           class="btn btn-sm btn-outline" onclick="openModal('modalCarb')">✏️</a>
                        <a href="carburants.php?action=delete&id=<?= $c['Idcarburant'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Supprimer ce carburant ?')">🗑</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL -->
<div id="modalCarb" class="modal-overlay" style="<?= ($editRow ? 'display:flex' : 'display:none') ?>">
    <div class="modal">
        <div class="modal-header">
            <h3><?= $editRow ? 'Modifier' : 'Ajouter' ?> un Carburant</h3>
            <button onclick="closeModal('modalCarb')">✕</button>
        </div>
        <form method="POST" action="carburants.php?action=<?= $editRow ? 'edit&id='.$id : 'add' ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Type de carburant *</label>
                    <input type="text" name="Type" class="form-input"
                           value="<?= sanitize($editRow['Type'] ?? '') ?>" required placeholder="ex: Gasoil">
                </div>
                <div class="row-2-form">
                    <div class="form-group">
                        <label class="form-label">Prix unitaire (Ar/L) *</label>
                        <input type="number" name="Prixunitaire" class="form-input" min="0" step="0.01"
                               value="<?= $editRow['Prixunitaire'] ?? '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fournisseur</label>
                        <select name="Idfournisseur" class="form-input">
                            <option value="">-- Aucun --</option>
                            <?php foreach ($fournisseurs as $f): ?>
                            <option value="<?= $f['Idfournisseur'] ?>"
                                    <?= ($editRow['Idfournisseur'] ?? '') == $f['Idfournisseur'] ? 'selected' : '' ?>>
                                <?= sanitize($f['Nomfournisseur']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row-2-form">
                    <div class="form-group">
                        <label class="form-label">Capacité totale (L)</label>
                        <input type="number" name="Quantite" class="form-input" min="0"
                               value="<?= $editRow['Quantite'] ?? 0 ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stock actuel (L)</label>
                        <input type="number" name="Stock" class="form-input" min="0"
                               value="<?= $editRow['Stock'] ?? 0 ?>">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="carburants.php" class="btn btn-outline">Annuler</a>
                <button type="submit" class="btn btn-primary"><?= $editRow ? 'Modifier' : 'Ajouter' ?></button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
