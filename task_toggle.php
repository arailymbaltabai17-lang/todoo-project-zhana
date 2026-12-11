<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('tasks.php');
}
csrf_check();

$task = find_task((int)($_POST['id'] ?? 0));
if ($task) {
    $new = $task['status'] === 'done' ? 'todo' : 'done';
    $st = db()->prepare('UPDATE tasks SET status = ? WHERE id = ?');
    $st->execute([$new, $task['id']]);
}

// Тек жергілікті URL-ге қайта бағыттау (open redirect-тен қорғау)
$back = $_POST['back'] ?? 'tasks.php';
if (!preg_match('#^/?[A-Za-z0-9_\-./?=&%\[\]]*$#', $back) || str_contains($back, '//')) {
    $back = 'tasks.php';
}
redirect($back);
