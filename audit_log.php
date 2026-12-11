<?php
/**
 * File: admin/audit_log.php
 * Purpose: Read-only Audit_Log explorer with action filtering and search.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = get_db('admin');
$pageTitle = 'System Audit Log';

$filterAction = trim((string)($_GET['action_type'] ?? ''));
$actions = $pdo->query('SELECT DISTINCT action_type FROM Audit_Log ORDER BY action_type')->fetchAll(PDO::FETCH_COLUMN);

$sql = 'SELECT al.*, u.email FROM Audit_Log al LEFT JOIN Users u ON al.actor_user_id = u.user_id';
$params = [];
if ($filterAction !== '') {
    $sql .= ' WHERE al.action_type = ?';
    $params[] = $filterAction;
}
$sql .= ' ORDER BY al.log_id DESC LIMIT 200';

// SQL: Prepared SELECT with optional action_type filter on indexed Audit_Log
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">Audit Trail (Latest <?= count($logs) ?> records)</span>
        <div class="d-flex gap-2">
            <form method="get" action="" class="d-flex gap-2">
                <select name="action_type" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Action Types</option>
                    <?php foreach ($actions as $act): ?>
                        <option value="<?= e($act) ?>" <?= $filterAction === $act ? 'selected' : '' ?>><?= e($act) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <input type="search" class="form-control form-control-sm w-auto" placeholder="Search log..." data-table-search="auditTable">
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0" id="auditTable">
            <thead class="table-light">
                <tr><th>#</th><th>Timestamp</th><th>Actor</th><th>Role</th><th>Action</th><th>Table (ID)</th><th>Details</th></tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td class="small text-muted"><?= (int)$l['log_id'] ?></td>
                        <td class="small text-nowrap"><?= e($l['created_at']) ?></td>
                        <td class="small"><?= e($l['email'] ?? 'System') ?></td>
                        <td class="small"><?= e($l['actor_role']) ?></td>
                        <td><span class="badge bg-secondary-subtle text-secondary-emphasis"><?= e($l['action_type']) ?></span></td>
                        <td class="small"><code><?= e($l['target_table']) ?></code> #<?= e($l['target_record_id']) ?></td>
                        <td class="small"><?= e($l['details']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
