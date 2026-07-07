<?php
require_once '../config/config.php';
requireLogin();
$db = getDB();

$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        $_POST['Nomclient'], $_POST['Prenomclient'],
        $_POST['Contact'], $_POST['Sexe']
    ];
    if ($action === 'add') {
        $db->prepare("INSERT INTO client (Nomclient,Prenomclient,Contact,Sexe) VALUES(?,?,?,?)")
           ->execute($data);
        flash('success', 'Client ajouté.');
    } elseif ($action === 'edit' && $id) {
        $db->prepare("UPDATE client SET Nomclient=?,Prenomclient=?,Contact=?,Sexe=? WHERE Idclient=?")
           ->execute([...$data, $id]);
        flash('success', 'Client modifié.');
    }
    header('Location: clients.php'); exit;
}

if ($action === 'delete' && $id) {
    try {
        $db->prepare("DELETE FROM client WHERE Idclient=?")->execute([$id]);
        flash('success', 'Client supprimé.');
    } catch (PDOException $e) {
        flash('error', 'Impossible de supprimer : ce client a des ventes associées.');
    }
    header('Location: clients.php'); exit;
}

$editRow = null;
if ($action === 'edit' && $id) {
    $s = $db->prepare("SELECT * FROM client WHERE Idclient=?");
    $s->execute([$id]);
    $editRow = $s->fetch();
}

$search  = trim($_GET['search'] ?? '');
$sql     = "SELECT c.*, COUNT(v.Idvente) AS nb_achats FROM client c LEFT JOIN vente v ON c.Idclient=v.Idclient";
if ($search) $sql .= " WHERE c.Nomclient LIKE :s OR c.Contact LIKE :s";
$sql .= " GROUP BY c.Idclient ORDER BY c.Nomclient";
$stmt = $db->prepare($sql);
if ($search) $stmt->bindValue(':s', "%$search%");
$stmt->execute();
$clients = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h3>👤 Gestion des Clients</h3>
        <button class="btn btn-primary" onclick="openModal('modalClient')">+ Ajouter</button>
    </div>

    <form method="GET" class="search-form">
        <input type="text" name="search" class="form-input"
               placeholder="Rechercher un client…" value="<?= sanitize($search) ?>">
        <button class="btn btn-outline">🔍</button>
        <?php if ($search): ?><a href="clients.php" class="btn btn-sm">✕</a><?php endif; ?>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>#</th><th>Nom</th><th>Prénom</th><th>Sexe</th><th>Contact</th><th>Nb achats</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $c): ?>
                <tr>
                    <td><?= $c['Idclient'] ?></td>
                    <td class="fw-bold"><?= sanitize($c['Nomclient']) ?></td>
                    <td><?= sanitize($c['Prenomclient']) ?></td>
                    <td><span class="badge <?= $c['Sexe']==='F'?'badge-pink':'badge-blue' ?>"><?= $c['Sexe'] ?></span></td>
                    <td><?= sanitize($c['Contact']) ?></td>
                    <td><?= $c['nb_achats'] ?></td>
                    <td>
                        <a href="clients.php?action=edit&id=<?= $c['Idclient'] ?>"
                           class="btn btn-sm btn-outline" onclick="openModal('modalClient')">✏️</a>
                        <a href="clients.php?action=delete&id=<?= $c['Idclient'] ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Supprimer ce client ?')">🗑</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($clients)): ?>
                <tr><td colspan="7" class="text-center text-muted">Aucun client trouvé.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="modalClient" class="modal-overlay" style="<?= $editRow ? 'display:flex' : 'display:none' ?>">
    <div class="modal">
        <div class="modal-header">
            <h3><?= $editRow ? 'Modifier' : 'Ajouter' ?> un Client</h3>
            <button onclick="closeModal('modalClient')">✕</button>
        </div>
        <form method="POST" action="clients.php?action=<?= $editRow ? 'edit&id='.$id : 'add' ?>">
            <div class="modal-body">
                <div class="row-2-form">
                    <div class="form-group">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="Nomclient" class="form-input"
                               value="<?= sanitize($editRow['Nomclient'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prénom</label>
                        <input type="text" name="Prenomclient" class="form-input"
                               value="<?= sanitize($editRow['Prenomclient'] ?? '') ?>">
                    </div>
                </div>
                <div class="row-2-form">
                    <div class="form-group">
                        <label class="form-label">Contact</label>
                        <input type="text" name="Contact" class="form-input"
                               value="<?= sanitize($editRow['Contact'] ?? '') ?>" placeholder="+261 34 xxx xxx">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sexe</label>
                        <select name="Sexe" class="form-input">
                            <option value="M" <?= ($editRow['Sexe']??'M')==='M'?'selected':'' ?>>Masculin</option>
                            <option value="F" <?= ($editRow['Sexe']??'')==='F'?'selected':'' ?>>Féminin</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="clients.php" class="btn btn-outline">Annuler</a>
                <button type="submit" class="btn btn-primary"><?= $editRow ? 'Modifier' : 'Ajouter' ?></button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
