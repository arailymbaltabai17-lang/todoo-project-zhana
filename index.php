<?php
$pageTitle = 'Басты бет';
require __DIR__ . '/includes/header.php';

$stats = null;
if (is_logged_in()) {
    $st = db()->prepare("SELECT COUNT(*) total,
        SUM(status='done') done,
        SUM(status='todo') pending,
        SUM(status='todo' AND due_date IS NOT NULL AND due_date < CURDATE()) overdue
        FROM tasks WHERE user_id = ?");
    $st->execute([$_SESSION['user_id']]);
    $stats = $st->fetch();
}
?>
<?php if ($stats): ?>
    <h1>Сәлем, <?= e($_SESSION['username']) ?>!</h1>
    <div class="stats">
        <div class="stat"><b><?= (int)$stats['total'] ?></b><span>Барлығы</span></div>
        <div class="stat"><b><?= (int)$stats['pending'] ?></b><span>Орындалуда</span></div>
        <div class="stat"><b><?= (int)$stats['done'] ?></b><span>Орындалды</span></div>
        <div class="stat"><b><?= (int)$stats['overdue'] ?></b><span>Мерзімі өткен</span></div>
    </div>
    <a class="btn" href="task_form.php">+ Жаңа тапсырма</a>
    <a class="btn btn-outline" href="tasks.php">Барлық тапсырмалар</a>
<?php else: ?>
    <section class="hero">
        <h1>Тапсырмаларыңызды бір жерде басқарыңыз</h1>
        <p>Күнделікті істерді жоспарлаңыз, санаттарға бөліңіз, мерзім мен басымдық қойып, орындалуын қадағалаңыз.</p>
        <a class="btn" href="register.php">Тегін бастау</a>
        <a class="btn btn-outline" href="login.php">Кіру</a>
    </section>
    <section class="features">
        <div class="card"><div class="icon">📝</div><h2>Тапсырмалар</h2><p>Қосыңыз, өзгертіңіз, жойыңыз.</p></div>
        <div class="card"><div class="icon">🏷️</div><h2>Санаттар</h2><p>Түстермен белгіленген санаттар.</p></div>
        <div class="card"><div class="icon">🔍</div><h2>Іздеу мен сүзгі</h2><p>Қажетті тапсырманы лезде табыңыз.</p></div>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
