<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $errors[] = 'Барлық өрісті толтырыңыз.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
        $st->execute([$login, $login]);
        $user = $st->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true); // session fixation-нан қорғау
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            redirect('index.php');
        }
        $errors[] = 'Логин немесе құпиясөз қате.';
    }
}

$pageTitle = 'Кіру';
require __DIR__ . '/includes/header.php';
?>
<div class="card card-narrow">
    <h1>Кіру</h1>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <label for="login">Логин немесе email</label>
        <input type="text" id="login" name="login" value="<?= e($login) ?>" required>
        <label for="password">Құпиясөз</label>
        <input type="password" id="password" name="password" required>
        <button class="btn" type="submit">Кіру</button>
    </form>
    <p>Аккаунт жоқ па? <a href="register.php">Тіркелу</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
