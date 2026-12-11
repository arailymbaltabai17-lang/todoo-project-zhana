<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$task = find_task($id);
if (!$task) {
    http_response_code(404);
    exit('Тапсырма табылмады.');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_comment') {
        $body = trim($_POST['body'] ?? '');
        if ($body === '' || mb_strlen($body) > 500) {
            $errors[] = 'Пікір 1–500 таңба болуы тиіс.';
        } else {
            $st = db()->prepare('INSERT INTO comments (task_id, user_id, body) VALUES (?,?,?)');
            $st->execute([$id, $_SESSION['user_id'], $body]);
            flash('success', 'Пікір қосылды.');
            redirect('task_view.php?id=' . $id);
        }
    } elseif ($action === 'delete_comment') {
        $cid = (int)($_POST['comment_id'] ?? 0);
        // Өз пікірін немесе admin жоя алады
        if (is_admin()) {
            $st = db()->prepare('DELETE FROM comments WHERE id = ? AND task_id = ?');
            $st->execute([$cid, $id]);
        } else {
            $st = db()->prepare('DELETE FROM comments WHERE id = ? AND task_id = ? AND user_id = ?');
            $st->execute([$cid, $id, $_SESSION['user_id']]);
        }
        flash('success', 'Пікір жойылды.');
        redirect('task_view.php?id=' . $id);
    }
}

$st = db()->prepare('SELECT cm.*, u.username FROM comments cm JOIN users u ON u.id = cm.user_id WHERE cm.task_id = ? ORDER BY cm.created_at DESC');
$st->execute([$id]);
$comments = $st->fetchAll();

$pageTitle = $task['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="card">
    <h1><?= e($task['title']) ?></h1>
    <div class="task-meta">
        <?php if ($task['cat_name']): ?><span class="badge" style="background:<?= e($task['cat_color']) ?>"><?= e($task['cat_name']) ?></span><?php endif; ?>
        <span>⚑ <?= e(priority_label($task['priority'])) ?></span>
        <span>Күйі: <?= $task['status'] === 'done' ? 'Орындалды' : 'Орындалуда' ?></span>
        <?php if ($task['due_date']): ?><span>📅 <?= e($task['due_date']) ?></span><?php endif; ?>
        <span>Иесі: <?= e($task['username']) ?></span>
    </div>
    <p><?= nl2br(e($task['description'])) ?: '<em>Сипаттама жоқ</em>' ?></p>
    <a class="btn btn-outline" href="task_form.php?id=<?= (int)$task['id'] ?>">Өзгерту</a>
    <a class="btn btn-outline" href="tasks.php">← Тізімге</a>
</div>

<div class="card">
    <h2>Пікірлер (<?= count($comments) ?>)</h2>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_comment">
        <textarea name="body" placeholder="Пікір жазыңыз..." maxlength="500" required></textarea>
        <button class="btn" type="submit">Жіберу</button>
    </form>
    <?php foreach ($comments as $c): ?>
        <div class="comment">
            <b><?= e($c['username']) ?></b> <small><?= e($c['created_at']) ?></small>
            <p><?= nl2br(e($c['body'])) ?></p>
            <?php if (is_admin() || (int)$c['user_id'] === (int)$_SESSION['user_id']): ?>
                <form method="post" data-confirm="Пікірді жою керек пе?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_comment">
                    <input type="hidden" name="comment_id" value="<?= (int)$c['id'] ?>">
                    <button class="btn btn-small btn-danger" type="submit">Жою</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
