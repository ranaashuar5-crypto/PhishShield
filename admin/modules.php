<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT); $action=(string)($_POST['action']??'');
    if ($id && $action==='toggle') { db()->prepare('UPDATE training_modules SET is_active=1-is_active WHERE id=?')->execute([$id]); set_flash('success','Module status updated.'); }
    if ($id && $action==='delete') { db()->prepare('DELETE FROM training_modules WHERE id=?')->execute([$id]); set_flash('success','Module and its questions were deleted.'); }
    redirect('modules.php');
}
$modules=db()->query('SELECT m.*, (SELECT COUNT(*) FROM quiz_questions q WHERE q.module_id=m.id) AS question_count, (SELECT COUNT(*) FROM training_attempts a WHERE a.module_id=m.id) AS attempt_count FROM training_modules m ORDER BY m.id')->fetchAll();
$pageTitle='Training Content'; $basePrefix='../'; require __DIR__.'/../includes/header.php';
?>
<section class="card"><div class="card-header"><h2>Training Modules</h2><a class="btn btn-primary" href="module_form.php">Add Module</a></div><div class="table-wrap"><table><thead><tr><th>Module</th><th>Difficulty</th><th>Time</th><th>Questions</th><th>Attempts</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($modules as $row): ?><tr><td><strong><?= e($row['title']) ?></strong><br><span class="help-text"><?= e($row['description']) ?></span></td><td><?= e($row['difficulty']) ?></td><td><?= (int)$row['estimated_minutes'] ?> min</td><td><?= (int)$row['question_count'] ?></td><td><?= (int)$row['attempt_count'] ?></td><td><span class="badge <?= $row['is_active']?'badge-low':'badge-high' ?>"><?= $row['is_active']?'Active':'Inactive' ?></span></td><td><div class="actions"><a class="btn btn-outline btn-sm" href="module_form.php?id=<?= (int)$row['id'] ?>">Edit</a><a class="btn btn-outline btn-sm" href="questions.php?module_id=<?= (int)$row['id'] ?>">Questions</a><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-secondary btn-sm"><?= $row['is_active']?'Disable':'Enable' ?></button></form><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-danger btn-sm" data-confirm="Delete this module, its questions and attempt history?">Delete</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php require __DIR__.'/../includes/footer.php'; ?>
