<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$uid = (int)$_SESSION['user_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $color = $_POST['color'] ?? '#6366f1';
        if (mb_strlen($name) < 2 || mb_strlen($name) > 50) {
            $errors[] = 'Санат атауы 2–50 таңба болуы тиіс.';
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $errors[] = 'Түс форматы дұрыс емес.';
        }
        if (!$errors) {
            try {
                $st = db()->prepare('INSERT INTO categories (user_id, name, color) VALUES (?,?,?)');
                $st->execute([$uid, $name, $color]);
                flash('success', 'Санат қосылды.');
                redirect('categories.php');
            } catch (PDOException $ex) {
                $errors[] = 'Мұндай санат бұрыннан бар.';
            }
        }
    } elseif ($action === 'delete') {
        $st = db()->prepare('DELETE FROM categories WHERE id = ? AND user_id = ?');
        $st->execute([(int)($_POST['id'] ?? 0), $uid]);
        flash('success', 'Санат жойылды.');
        redirect('categories.php');
    }
}

$st = db()->prepare('SELECT c.*, (SELECT COUNT(*) FROM tasks t WHERE t.category_id = c.id) AS cnt
                     FROM categories c WHERE c.user_id = ? ORDER BY c.name');
$st->execute([$uid]);
$cats = $st->fetchAll();

$pageTitle = 'Санаттар';
require __DIR__ . '/includes/header.php';
?>
<h1>Санаттар</h1>
<div class="card">
    <h2>Жаңа санат</h2>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <label for="name">Атауы</label>
        <input type="text" id="name" name="name" maxlength="50" required>
        <label for="color">Түсі</label>
        <input type="color" id="color" name="color" value="#6366f1">
        <button class="btn" type="submit">Қосу</button>
    </form>
</div>
<div class="table-wrap">
    <table>
        <tr><th>Түс</th><th>Атауы</th><th>Тапсырма саны</th><th></th></tr>
        <?php foreach ($cats as $c): ?>
            <tr>
                <td><span class="badge" style="background:<?= e($c['color']) ?>">&nbsp;&nbsp;&nbsp;</span></td>
                <td><?= e($c['name']) ?></td>
                <td><?= (int)$c['cnt'] ?></td>
                <td>
                    <form method="post" data-confirm="Санатты жою керек пе? Тапсырмалар жойылмайды.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button class="btn btn-small btn-danger" type="submit">Жою</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
