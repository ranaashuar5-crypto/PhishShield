<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = (int) current_user()['id'];
$type = (string) ($_GET['type'] ?? '');
$risk = (string) ($_GET['risk'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = ['user_id = ?'];
$params = [$userId];
if (in_array($type, ['email', 'url'], true)) {
    $where[] = 'analysis_type = ?';
    $params[] = $type;
}
if ($risk === 'high') {
    $where[] = 'risk_score >= 70';
} elseif ($risk === 'medium') {
    $where[] = 'risk_score >= 35 AND risk_score < 70';
} elseif ($risk === 'low') {
    $where[] = 'risk_score < 35';
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM analyses WHERE {$whereSql}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));

$sql = "SELECT * FROM analyses WHERE {$whereSql} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

function history_url(int $page, string $type, string $risk): string
{
    return 'history.php?' . http_build_query(array_filter(['page' => $page, 'type' => $type, 'risk' => $risk]));
}

$pageTitle = 'Analysis History';
require __DIR__ . '/includes/header.php';
?>
<section class="card">
    <div class="card-header"><h2>Saved Analysis Results</h2><div class="actions"><a class="btn btn-primary btn-sm" href="analyze_email.php">Check Email</a><a class="btn btn-success btn-sm" href="analyze_url.php">Check URL</a></div></div>
    <form method="get" class="form-row" style="margin-bottom:18px">
        <div class="form-group"><label for="type">Content type</label><select id="type" name="type"><option value="">All types</option><option value="email" <?= $type === 'email' ? 'selected' : '' ?>>Email</option><option value="url" <?= $type === 'url' ? 'selected' : '' ?>>URL</option></select></div>
        <div class="form-group"><label for="risk">Risk level</label><select id="risk" name="risk"><option value="">All risk levels</option><option value="high" <?= $risk === 'high' ? 'selected' : '' ?>>High</option><option value="medium" <?= $risk === 'medium' ? 'selected' : '' ?>>Suspicious</option><option value="low" <?= $risk === 'low' ? 'selected' : '' ?>>Low</option></select></div>
        <div class="actions"><button class="btn btn-primary" type="submit">Apply Filters</button><a class="btn btn-outline" href="history.php">Reset</a></div>
    </form>

    <?php if ($items): ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>ID</th><th>Type</th><th>Preview</th><th>Risk</th><th>Classification</th><th>Engine</th><th>Date</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>#<?= (int) $item['id'] ?></td>
                        <td><?= e(ucfirst($item['analysis_type'])) ?></td>
                        <td><?= e($item['input_preview']) ?></td>
                        <td><span class="badge badge-<?= e(risk_level((float) $item['risk_score'])) ?>"><?= e((string) $item['risk_score']) ?>%</span></td>
                        <td><?= e($item['classification']) ?></td>
                        <td><?= e($item['engine']) ?></td>
                        <td><?= e(format_date($item['created_at'])) ?></td>
                        <td><a class="btn btn-outline btn-sm" href="result.php?id=<?= (int) $item['id'] ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="History pages">
                <?php if ($page > 1): ?><a href="<?= e(history_url($page - 1, $type, $risk)) ?>">Previous</a><?php endif; ?>
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <?= $i === $page ? '<span class="current">' . $i . '</span>' : '<a href="' . e(history_url($i, $type, $risk)) . '">' . $i . '</a>' ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?><a href="<?= e(history_url($page + 1, $type, $risk)) ?>">Next</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">No results match the selected filters.</div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
