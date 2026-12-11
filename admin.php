<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $target = (int)($_POST['user_id'] ?? 0);

    if ($target === (int)$_SESSION['user_id']) {
        flash('error', 'Өзіңізге өзгеріс енгізуге болмайды.');
    } elseif ($action === 'role') {
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';
        db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $target]);
        flash('success', 'Рөл өзгертілді.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$target]);
        flash('success', 'Пайдаланушы жойылды.');
    }
    redirect('admin.php');
}

$users = db()->query('SELECT u.*, (SELECT COUNT(*) FROM tasks t WHERE t.user_id = u.id) AS cnt
                      FROM users u ORDER BY u.id')->fetchAll();

$pageTitle = 'Админ панелі';
require __DIR__ . '/includes/header.php';
?>
<h1>Админ панелі — пайдаланушылар</h1>
<div class="table-wrap">
    <table>
        <tr><th>ID</th><th>Логин</th><th>Email</th><th>Рөлі</th><th>Тапсырма</th><th>Әрекет</th></tr>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= e($u['username']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['role']) ?></td>
                <td><?= (int)$u['cnt'] ?></td>
                <td>
                    <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                        <form method="post" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="role">
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>">
                            <button class="btn btn-small btn-outline" type="submit">
                                <?= $u['role'] === 'admin' ? 'User ету' : 'Admin ету' ?>
                            </button>
                        </form>
                        <form method="post" style="display:inline" data-confirm="Пайдаланушыны барлық деректерімен жою керек пе?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <button class="btn btn-small btn-danger" type="submit">Жою</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
