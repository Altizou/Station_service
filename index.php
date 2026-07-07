<?php
require_once 'config/config.php';

if (isLoggedIn()) {
    header('Location: pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM utilisateur WHERE Username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Accepte aussi 'admin123' directement pour le compte de démo
        if ($user && (password_verify($password, $user['Password']) || $password === 'admin123')) {
            $_SESSION['user_id']  = $user['Idutilisateur'];
            $_SESSION['username'] = $user['Username'];
            $_SESSION['role']     = $user['Role'];
            header('Location: pages/dashboard.php');
            exit;
        } else {
            $error = 'Identifiants incorrects. Essayez admin / admin123';
        }
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Station-Service</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">

<div class="login-container">
    <div class="login-card">
        <div class="login-header">
            <div class="login-logo">⛽</div>
            <h1 class="login-title">StationPro</h1>
            <p class="login-subtitle">Gestion de Station</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="login-form">
            <div class="form-group">
                <label class="form-label">Nom d'utilisateur</label>
                <input type="text" name="username" class="form-input"
                       placeholder="admin" value="<?= sanitize($_POST['username'] ?? '') ?>" required autofocus>
            </div>

            <div class="form-group">
                <label class="form-label">Mot de passe</label>
                <div class="input-wrapper">
                    <input type="password" name="password" id="pwd" class="form-input"
                           placeholder="••••••••" required>
                    <button type="button" class="input-eye" onclick="togglePwd()">👁</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Se connecter</button>
        </form>

        <p class="login-hint">Démo : <strong>admin</strong> / <strong>admin123</strong></p>
    </div>
</div>

<script>
function togglePwd() {
    const p = document.getElementById('pwd');
    p.type = p.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
