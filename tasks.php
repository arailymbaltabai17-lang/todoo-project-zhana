<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$uid = (int)$_SESSION['user_id'];

// Іздеу, сүзу, сұрыптау параметрлері
$q = trim($_GET['q'] ?? '');
$cat = $_GET['cat'] ?? '';
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';
$sort = $_GET['sort'] ?? 'new';
$page = max(1, (int)($_GET['page'] ?? 1));

$where = ['t.user_id = ?'];
$params = [$uid];

if ($q !== '') {
    $where[] = '(t.title LIKE ? OR t.description LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($cat !== '' && ctype_digit((string)$cat)) {
    $where[] = 't.category_id = ?';
    $params[] = (int)$cat;
}
if (in_array($status, ['todo', 'done'], true)) {
    $where[] = 't.status = ?';
    $params[] = $status;
}
if (in_array($priority, ['low', 'medium', 'high'], true)) {
    $where[] = 't.priority = ?';
    $params[] = $priority;
}
// Күн бойынша сүзу
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $where[] = 't.due_date >= ?';
    $params[] = $from;
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $where[] = 't.due_date <= ?';
    $params[] = $to;
}

$orders = [
    'new' => 't.created_at DESC',
    'old' => 't.created_at ASC',
    'due' => 't.due_date IS NULL, t.due_date ASC',
    'priority' => "FIELD(t.priority,'high','medium','low')",
    'title' => 't.title ASC',
];
$orderBy = $orders[$sort] ?? $orders['new'];
$whereSql = implode(' AND ', $where);

// Пагинация
$st = db()->prepare("SELECT COUNT(*) FROM tasks t WHERE $whereSql");
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / PER_PAGE));
$page = min($page, $pages);
$offset = ($page - 1) * PER_PAGE;

$sql = "SELECT t.*, c.name AS cat_name, c.color AS cat_color
        FROM tasks t LEFT JOIN categories c ON c.id = t.category_id
        WHERE $whereSql ORDER BY $orderBy LIMIT " . PER_PAGE . " OFFSET $offset";
$st = db()->prepare($sql);
$st->execute($params);
$tasks = $st->fetchAll();

$cats = user_categories($uid);

function page_url(int $p): string
{
    $qs = $_GET;
    $qs['page'] = $p;
    return 'tasks.php?' . http_build_query($qs);
}

$pageTitle = 'Тапсырмалар';
require __DIR__ . '/includes/header.php';
?>
<div class="top-bar">
    <h1>Тапсырмалар (<?= $total ?>)</h1>
    <a class="btn" href="task_form.php">+ Жаңа тапсырма</a>
</div>

<form class="card filters" method="get">
    <div><label>Іздеу</label><input type="search" name="q" value="<?= e($q) ?>" placeholder="Атауы немесе сипаттама"></div>
    <div><label>Санат</label>
        <select name="cat"><option value="">Барлығы</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (string)$cat === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div><label>Күйі</label>
        <select name="status">
            <option value="">Барлығы</option>
            <option value="todo" <?= $status === 'todo' ? 'selected' : '' ?>>Орындалуда</option>
            <option value="done" <?= $status === 'done' ? 'selected' : '' ?>>Орындалды</option>
        </select></div>
    <div><label>Басымдық</label>
        <select name="priority">
            <option value="">Барлығы</option>
            <?php foreach (['high', 'medium', 'low'] as $p): ?>
                <option value="<?= $p ?>" <?= $priority === $p ? 'selected' : '' ?>><?= e(priority_label($p)) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div><label>Сұрыптау</label>
        <select name="sort">
            <?php foreach (['new' => 'Жаңалары', 'old' => 'Ескілері', 'due' => 'Мерзім бойынша', 'priority' => 'Басымдық', 'title' => 'Атауы (А-Я)'] as $k => $v): ?>
                <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div><button class="btn" type="submit">Іздеу</button></div>
    <div><label>Мерзім: бастап</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div><label>Мерзім: дейін</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <div><a class="btn btn-outline" href="tasks.php" style="margin:0">Тазалау</a></div>
</form>

<?php if (!$tasks): ?>
    <div class="card empty">Тапсырма табылмады.</div>
<?php endif; ?>

<?php foreach ($tasks as $t):
    $overdue = $t['status'] === 'todo' && $t['due_date'] && $t['due_date'] < date('Y-m-d');
    ?>
    <div class="task p-<?= e($t['priority']) ?> <?= $t['status'] === 'done' ? 'done' : '' ?>">
        <div class="task-body">
            <a class="task-title" href="task_view.php?id=<?= (int)$t['id'] ?>"><?= e($t['title']) ?></a>
            <div class="task-meta">
                <?php if ($t['cat_name']): ?><span class="badge" style="background:<?= e($t['cat_color']) ?>"><?= e($t['cat_name']) ?></span><?php endif; ?>
                <span>⚑ <?= e(priority_label($t['priority'])) ?></span>
                <?php if ($t['due_date']): ?>
                    <span class="<?= $overdue ? 'overdue' : '' ?>">📅 <?= e($t['due_date']) ?><?= $overdue ? ' (мерзімі өткен)' : '' ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="task-actions">
            <form method="post" action="task_toggle.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                <button class="btn btn-small <?= $t['status'] === 'done' ? 'btn-outline' : 'btn-success' ?>" type="submit">
                    <?= $t['status'] === 'done' ? 'Қайта ашу' : '✔ Орындалды' ?>
                </button>
            </form>
            <a class="btn btn-small btn-outline" href="task_form.php?id=<?= (int)$t['id'] ?>">Өзгерту</a>
            <form method="post" action="task_delete.php" data-confirm="Тапсырманы жою керек пе?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                <button class="btn btn-small btn-danger" type="submit">Жою</button>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?><a href="<?= e(page_url($page - 1)) ?>">« Алдыңғы</a><?php endif; ?>
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <?php if ($i === $page): ?><span class="current"><?= $i ?></span>
            <?php else: ?><a href="<?= e(page_url($i)) ?>"><?= $i ?></a><?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $pages): ?><a href="<?= e(page_url($page + 1)) ?>">Келесі »</a><?php endif; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
