<?php
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    // Валидация
    if (!preg_match('/^[\p{L}0-9_]{3,30}$/u', $username)) {
        $errors[] = 'Логин 3–30 таңба: әріп, сан немесе _ болуы тиіс.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
        $errors[] = 'Email дұрыс емес.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Құпиясөз кемінде 6 таңба болуы тиіс.';
    }
    if ($password !== $password2) {
        $errors[] = 'Құпиясөздер сәйкес келмейді.';
    }

    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $st->execute([$username, $email]);
        if ($st->fetch()) {
            $errors[] = 'Мұндай логин немесе email бұрыннан тіркелген.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // Бірінші тіркелген пайдаланушы — admin
        $count = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $role = $count === 0 ? 'admin' : 'user';
        $st = db()->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $st->execute([$username, $email, $hash, $role]);
        $uid = (int)db()->lastInsertId();

        // Әдепкі санаттар
        $ins = db()->prepare('INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)');
        foreach ([['Жұмыс', '#4f46e5'], ['Оқу', '#16a34a'], ['Жеке', '#d97706']] as $c) {
            $ins->execute([$uid, $c[0], $c[1]]);
        }

        flash('success', 'Тіркелу сәтті өтті! Енді кіре аласыз.');
        redirect('login.php');
    }
}

$pageTitle = 'Тіркелу';
require __DIR__ . '/includes/header.php';
?>
<div class="card card-narrow">
    <h1>Тіркелу</h1>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" id="register-form" novalidate>
        <?= csrf_field() ?>
        <label for="username">Логин</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" required>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
        <label for="password">Құпиясөз</label>
        <input type="password" id="password" name="password" required>
        <label for="password2">Құпиясөзді қайталаңыз</label>
        <input type="password" id="password2" name="password2" required>
        <button class="btn" type="submit">Тіркелу</button>
    </form>
    <p>Аккаунт бар ма? <a href="login.php">Кіру</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
