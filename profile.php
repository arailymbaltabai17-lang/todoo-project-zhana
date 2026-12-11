<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$uid = (int)$_SESSION['user_id'];
$errors = [];

$st = db()->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$uid]);
$user = $st->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'avatar') {
        $f = $_FILES['avatar'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Файл жүктелмеді.';
        } elseif ($f['size'] > MAX_UPLOAD) {
            $errors[] = 'Файл 2 МБ-тан аспауы тиіс.';
        } else {
            // Файлды MIME түрі бойынша тексеру (кеңейтімге сенбейміз)
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($f['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($allowed[$mime]) || @getimagesize($f['tmp_name']) === false) {
                $errors[] = 'Тек JPG, PNG немесе WEBP суреттері рұқсат етіледі.';
            } else {
                $name = 'u' . $uid . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                if (move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) {
                    if ($user['avatar'] && is_file(UPLOAD_DIR . $user['avatar'])) {
                        @unlink(UPLOAD_DIR . $user['avatar']);
                    }
                    db()->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute([$name, $uid]);
                    flash('success', 'Аватар жаңартылды.');
                    redirect('profile.php');
                }
                $errors[] = 'Файлды сақтау мүмкін болмады.';
            }
        }
    } elseif ($action === 'password') {
        $old = $_POST['old'] ?? '';
        $new = $_POST['new'] ?? '';
        if (!password_verify($old, $user['password_hash'])) {
            $errors[] = 'Ескі құпиясөз қате.';
        } elseif (strlen($new) < 6) {
            $errors[] = 'Жаңа құпиясөз кемінде 6 таңба болуы тиіс.';
        } else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Құпиясөз өзгертілді.');
            redirect('profile.php');
        }
    }
}

$pageTitle = 'Профиль';
require __DIR__ . '/includes/header.php';
?>
<h1>Профиль</h1>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
<div class="card row">
    <?php if ($user['avatar']): ?>
        <img class="avatar" src="uploads/<?= e($user['avatar']) ?>" alt="Аватар">
    <?php else: ?>
        <div class="avatar"></div>
    <?php endif; ?>
    <div>
        <h2><?= e($user['username']) ?></h2>
        <p><?= e($user['email']) ?><br>Рөлі: <b><?= e($user['role']) ?></b><br>Тіркелген: <?= e($user['created_at']) ?></p>
    </div>
</div>

<div class="card">
    <h2>Аватар жүктеу</h2>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="avatar">
        <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" required>
        <button class="btn" type="submit">Жүктеу</button>
    </form>
</div>

<div class="card">
    <h2>Құпиясөзді өзгерту</h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <label for="old">Ескі құпиясөз</label>
        <input type="password" id="old" name="old" required>
        <label for="new">Жаңа құпиясөз</label>
        <input type="password" id="new" name="new" required>
        <button class="btn" type="submit">Өзгерту</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
