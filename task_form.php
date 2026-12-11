<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$uid = (int)$_SESSION['user_id'];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$task = null;
$errors = [];

if ($id) {
    $task = find_task($id);
    if (!$task) {
        http_response_code(404);
        exit('Тапсырма табылмады.');
    }
    $uid = (int)$task['user_id']; // admin өзгерткенде иесінің санаттары
}

$data = $task ?: ['title' => '', 'description' => '', 'priority' => 'medium', 'due_date' => '', 'category_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    [$d, $errors] = validate_task($_POST, $uid);
    $data = array_merge($data, $d);
    if (!$errors) {
        if ($id) {
            // UPDATE
            $st = db()->prepare('UPDATE tasks SET title=?, description=?, priority=?, due_date=?, category_id=? WHERE id=?');
            $st->execute([$d['title'], $d['description'], $d['priority'], $d['due_date'], $d['category_id'], $id]);
            flash('success', 'Тапсырма жаңартылды.');
        } else {
            // CREATE
            $st = db()->prepare('INSERT INTO tasks (user_id, title, description, priority, due_date, category_id) VALUES (?,?,?,?,?,?)');
            $st->execute([$uid, $d['title'], $d['description'], $d['priority'], $d['due_date'], $d['category_id']]);
            flash('success', 'Тапсырма қосылды.');
        }
        redirect('tasks.php');
    }
}

$cats = user_categories($uid);
$pageTitle = $id ? 'Тапсырманы өзгерту' : 'Жаңа тапсырма';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:640px;margin:0 auto">
    <h1><?= e($pageTitle) ?></h1>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <label for="title">Атауы *</label>
        <input type="text" id="title" name="title" value="<?= e($data['title']) ?>" maxlength="150" required>
        <label for="description">Сипаттама</label>
        <textarea id="description" name="description"><?= e($data['description']) ?></textarea>
        <label for="category_id">Санат</label>
        <select id="category_id" name="category_id">
            <option value="">— Санатсыз —</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (string)$data['category_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="priority">Басымдық</label>
        <select id="priority" name="priority">
            <?php foreach (['low', 'medium', 'high'] as $p): ?>
                <option value="<?= $p ?>" <?= $data['priority'] === $p ? 'selected' : '' ?>><?= e(priority_label($p)) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="due_date">Мерзімі</label>
        <input type="date" id="due_date" name="due_date" value="<?= e((string)$data['due_date']) ?>">
        <button class="btn" type="submit">Сақтау</button>
        <a class="btn btn-outline" href="tasks.php">Бас тарту</a>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
