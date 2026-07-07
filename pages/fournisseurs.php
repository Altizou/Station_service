<?php
require_once '../config/config.php';
requireLogin();
$db = getDB();

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        $_POST['Nomfournisseur'], $_POST['Ville'], $_POST['Pays'],
        $_POST['NumPhone'], $_POST['Email'], $_POST['Capacitelivraison']
    ];
    if ($action === 'add') {
        $db->prepare("INSERT INTO fournisseur (Nomfournisseur,Ville,Pays,NumPhone,Email,Capacitelivraison) VALUES(?,?,?,?,?,?)")
           ->execute($data);
        flash('success', 'Fournisseur ajouté.');
    } elseif ($action === 'edit' && $id) {
        $db->prepare("UPDATE fournisseur SET Nomfournisseur=?,Ville=?,Pays=?,NumPhone=?,Email=?,Capacitelivraison=? WHERE Idfournisseur=?")
           ->execute([...$data, $id]);
        flash('success', 'Fournisseur modifié.');
    }
    header('Location: fournisseurs.php'); exit;
}

if ($action === 'delete' && $id) {
    try {
        $db->prepare("DELETE FROM fournisseur WHERE Idfournisseur=?")->execute([$id]);
        flash('success', 'Fournisseur supprimé.');
    } catch (PDOException $e) {
        flash('error', 'Impossible de supprimer : des carburants sont liés à ce fournisseur.');
    }
    header('Location: fournisseurs.php'); exit;
}

$editRow = null;
if ($action === 'edit' && $id) {
    $s = $db->prepare("SELECT * FROM fournisseur WHERE Idfournisseur=?");
    $s->execute([$id]);
    $editRow = $s->fetch();
}

$fournisseurs = $db->query("
    SELECT f.*, COUNT(c.Idcarburant) AS nb_carburants
    FROM fournisseur f LEFT JOIN carburant c ON f.Idfournisseur=c.Idfournisseur
    GROUP BY f.Idfournisseur ORDER BY f.Nomfournisseur
")->fetchAll();

include '../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>🚚 Gestion des Fournisseurs</h3>
        <button class="btn btn-primary" onclick="openModal('modalFourn')">+ Ajouter</button>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>#</th><th>Nom</th><th>Ville</th><th>Pays</th><th>Téléphone</th><th>Email</th><th>Capacité (L)</th><th>Carburants</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($fournisseurs as $f): ?>
                <tr>
                    <td><?= $f['Idfournisseur'] ?></td>
                    <td class="fw-bold"><?= sanitize($f['Nomfournisseur']) ?></td>
                    <td><?= sanitize($f['Ville']) ?></td>
                    <td><?= sanitize($f['Pays']) ?></td>
                    <td><?= sanitize($f['NumPhone']) ?></td>
                    <td><?= sanitize($f['Email']) ?></td>
                    <td><?= number_format($f['Capacitelivraison'], 0, ',', ' ') ?></td>
                    <td><span class="badge badge-green"><?= $f['nb_carburants'] ?></span></td>
                    <td>
                        <a href="fournisseurs.php?action=edit&id=<?= $f['Idfournisseur'] ?>"
                           class="btn btn-sm btn-outline">✏️</a>
                        <a href="fournisseurs.php?action=delete&id=<?= $f['Idfournisseur'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Supprimer ce fournisseur ?')">🗑</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="modalFourn" class="modal-overlay" style="<?= $editRow ? 'display:flex' : 'display:none' ?>">
    <div class="modal">
        <div class="modal-header">
            <h3><?= $editRow ? 'Modifier' : 'Ajouter' ?> un Fournisseur</h3>
            <button onclick="closeModal('modalFourn')">✕</button>
        </div>
        <form method="POST" action="fournisseurs.php?action=<?= $editRow ? 'edit&id='.$id : 'add' ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nom du fournisseur *</label>
                    <input type="text" name="Nomfournisseur" class="form-input" required
                           value="<?= sanitize($editRow['Nomfournisseur'] ?? '') ?>">
                </div>
                <div class="row-2-form">
                    <div class="form-group">
                        <label class="form-label">Ville</label>
                        <input type="text" name="Ville" class="form-input"
                               value="<?= sanitize($editRow['Ville'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pays</label>
                        <input type="text" name="Pays" class="form-input"
                               value="<?= sanitize($editRow['Pays'] ?? 'Madagascar') ?>">
                    </div>
                </div>
                <div class="row-2-form">
                    <div class="form-group">
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="NumPhone" class="form-input"
                               value="<?= sanitize($editRow['NumPhone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="Email" class="form-input"
                               value="<?= sanitize($editRow['Email'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Capacité de livraison (L)</label>
                    <input type="number" name="Capacitelivraison" class="form-input" min="0"
                           value="<?= $editRow['Capacitelivraison'] ?? 0 ?>">
                </div>
            </div>
            <div class="modal-footer">
                <a href="fournisseurs.php" class="btn btn-outline">Annuler</a>
                <button type="submit" class="btn btn-primary"><?= $editRow ? 'Modifier' : 'Ajouter' ?></button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
