<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_admin();

$type = (string)($_GET['type'] ?? '');
$risk = (string)($_GET['risk'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));
$where=[]; $params=[];
if (in_array($type,['email','url'],true)) { $where[]='a.analysis_type=?'; $params[]=$type; }
if ($risk==='high') $where[]='a.risk_score>=70'; elseif ($risk==='medium') $where[]='a.risk_score>=35 AND a.risk_score<70'; elseif ($risk==='low') $where[]='a.risk_score<35';
if ($q!=='') { $where[]='(u.name LIKE ? OR u.email LIKE ? OR a.input_preview LIKE ?)'; $params=array_merge($params,["%{$q}%","%{$q}%","%{$q}%"]); }
$whereSql=$where?'WHERE '.implode(' AND ',$where):'';
$stmt=db()->prepare("SELECT a.*,u.name,u.email FROM analyses a JOIN users u ON u.id=a.user_id {$whereSql} ORDER BY a.created_at DESC LIMIT 200");
$stmt->execute($params); $items=$stmt->fetchAll();

$pageTitle='Analysis Records'; $basePrefix='../'; require __DIR__.'/../includes/header.php';
?>
<section class="card"><div class="card-header"><h2>All Analysis Records</h2></div>
<form method="get" class="form-row" style="margin-bottom:18px"><div class="form-group"><label>Search</label><input name="q" value="<?= e($q) ?>" placeholder="User, email or preview"></div><div class="form-group"><label>Type</label><select name="type"><option value="">All</option><option value="email" <?= $type==='email'?'selected':'' ?>>Email</option><option value="url" <?= $type==='url'?'selected':'' ?>>URL</option></select></div><div class="form-group"><label>Risk</label><select name="risk"><option value="">All</option><option value="high" <?= $risk==='high'?'selected':'' ?>>High</option><option value="medium" <?= $risk==='medium'?'selected':'' ?>>Suspicious</option><option value="low" <?= $risk==='low'?'selected':'' ?>>Low</option></select></div><div class="actions"><button class="btn btn-primary">Filter</button><a class="btn btn-outline" href="analyses.php">Reset</a></div></form>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>User</th><th>Type</th><th>Preview</th><th>Risk</th><th>Engine</th><th>Date</th><th></th></tr></thead><tbody><?php foreach($items as $row): ?><tr><td>#<?= (int)$row['id'] ?></td><td><?= e($row['name']) ?><br><span class="help-text"><?= e($row['email']) ?></span></td><td><?= e(ucfirst($row['analysis_type'])) ?></td><td><?= e($row['input_preview']) ?></td><td><span class="badge badge-<?= e(risk_level((float)$row['risk_score'])) ?>"><?= e((string)$row['risk_score']) ?>%</span></td><td><?= e($row['engine']) ?></td><td><?= e(format_date($row['created_at'])) ?></td><td><a class="btn btn-outline btn-sm" href="../result.php?id=<?= (int)$row['id'] ?>">Details</a></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php require __DIR__.'/../includes/footer.php'; ?>
