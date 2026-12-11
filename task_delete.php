<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('tasks.php');
}
csrf_check();

// DELETE
$task = find_task((int)($_POST['id'] ?? 0));
if ($task) {
    $st = db()->prepare('DELETE FROM tasks WHERE id = ?');
    $st->execute([$task['id']]);
    flash('success', 'Тапсырма жойылды.');
} else {
    flash('error', 'Тапсырма табылмады.');
}
redirect(is_admin() && isset($_POST['admin']) ? 'admin.php' : 'tasks.php');
