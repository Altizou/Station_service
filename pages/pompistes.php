<?php
require_once '../config/config.php';
requireLogin();
$db = getDB();

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        $_POST['Nom'], $_POST['Prenom'], $_POST['CIN'],
        $_POST['Contact'], $_POST['Dateembauche']
    ];
    try {
        if ($action === 'add') {
            $db->prepare("INSERT INTO pompiste (Nom,Prenom,CIN,Contact,Dateembauche) VALUES(?,?,?,?,?)")
               ->execute($data);
            flash('success', 'Pompiste ajouté.');
        } elseif ($action === 'edit' && $id) {
            $db->prepare("UPDATE pompiste SET Nom=?,Prenom=?,CIN=?,Contact=?,Dateembauche=? WHERE Idpompiste=?")
               ->execute([...$data, $id]);
            flash('success', 'Pompiste modifié.');
        }
    } catch (PDOException $e) {
        flash('error', 'Erreur: CIN déjà existant.');
    }
    header('Location: pompistes.php'); exit;
}

if ($action === 'delete' && $id) {
    try {
        $db->prepare("DELETE FROM pompiste WHERE Idpompiste=?")->execute([$id]);
        flash('success', 'Pompiste supprimé.');
    } catch (PDOException $e) {
        flash('error', 'Impossible de supprimer : ce pompiste a des ventes associées.');
    }
    header('Location: pompistes.php'); exit;
}

$editRow = null;
if ($action === 'edit' && $id) {
    $s = $db->prepare("SELECT * FROM pompiste WHERE Idpompiste=?");
    $s->execute([$id]);
    $editRow = $s->fetch();
}

$pompistes = $db->query("
    SELECT p.*, COUNT(v.Idvente) AS nb_ventes
    FROM pompiste p LEFT JOIN vente v ON p.Idpompiste=v.Idpompiste
    GROUP BY p.Idpompiste ORDER BY p.Nom
")->fetchAll();

include '../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>👷 Gestion des Pompistes</h3>
        <button class="btn btn-primary" onclick="openModal('modalPomp')">+ Ajouter</button>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>#</th><th>Nom</th><th>Prénom</th><th>CIN</th><th>Contact</th><th>Date embauche</th><th>Nb ventes</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($pompistes as $p): ?>
                <tr>
                    <td><?= $p['Idpompiste'] ?></td>
                    <td class="fw-bold"><?= sanitize($p['Nom']) ?></td>
                    <td><?= sanitize($p['Prenom']) ?></td>
                    <td><?= sanitize($p['CIN']) ?></td>
                    <td><?= sanitize($p['Contact']) ?></td>
                    <td><?= $p['Dateembauche'] ? date('d/m/Y', strtotime($p['Dateembauche'])) : '—' ?></td>
                    <td><span class="badge badge-blue"><?= $p['nb_ventes'] ?></span></td>
                    <td>
                        <a href="pompistes.php?action=edit&id=<?= $p['Idpompiste'] ?>"
                           class="btn btn-sm btn-outline">✏️</a>
                        <a href="pompistes.php?action=delete&id=<?= $p['Idpompiste'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Supprimer ce pompiste ?')">🗑</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="modalPomp" class="modal-overlay" style="<?= $editRow ? 'display:flex' : 'display:none' ?>">
    <div class="modal">
        <div class="modal-header">
            <h3><?= $editRow ? 'Modifier' : 'Ajouter' ?> un Pompiste</h3>
            <button onclick="closeModal('modalPomp')">✕</button>
        </div>
        <form method="POST" action="pompistes.php?action=<?= $editRow ? 'edit&id='.$id : 'add' ?>">
            <div class="modal-body">
                <div class="row-2-form">
                    <div class="form-group">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="Nom" class="form-input" required
                               value="<?= sanitize($editRow['Nom'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prénom *</label>
                        <input type="text" name="Prenom" class="form-input" required
                               value="<?= sanitize($editRow['Prenom'] ?? '') ?>">
                    </div>
                </div>
                <div class="row-2-form">
                    <div class="form-group">
                        <label class="form-label">CIN</label>
                        <input type="text" name="CIN" class="form-input"
                               value="<?= sanitize($editRow['CIN'] ?? '') ?>" placeholder="101 234 567 890">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contact</label>
                        <input type="text" name="Contact" class="form-input"
                               value="<?= sanitize($editRow['Contact'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Date d'embauche</label>
                    <input type="date" name="Dateembauche" class="form-input"
                           value="<?= $editRow['Dateembauche'] ?? '' ?>">
                </div>
            </div>
            <div class="modal-footer">
                <a href="pompistes.php" class="btn btn-outline">Annuler</a>
                <button type="submit" class="btn btn-primary"><?= $editRow ? 'Modifier' : 'Ajouter' ?></button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
