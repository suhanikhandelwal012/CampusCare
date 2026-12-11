<?php
/**
 * File: admin/dashboard.php
 * Purpose: Administrator overview showing platform metrics, user/academic management
 *          shortcuts, anonymous department-level well-being aggregates (group size >= 5),
 *          and recent system audit logs.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = get_db('admin');
$pageTitle = 'Administrator Dashboard';

// Scalar subqueries to fetch system entity counts
$stats = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM Students s INNER JOIN Users u ON s.user_id = u.user_id WHERE u.is_active = 1) AS total_students,
        (SELECT COUNT(*) FROM Academic_Counselors ac INNER JOIN Users u ON ac.user_id = u.user_id WHERE u.is_active = 1) AS total_acad,
        (SELECT COUNT(*) FROM Psychological_Counselors pc INNER JOIN Users u ON pc.user_id = u.user_id WHERE u.is_active = 1) AS total_psych,
        (SELECT COUNT(*) FROM Subjects) AS total_subjects,
        (SELECT COUNT(*) FROM Departments) AS total_depts,
        (SELECT COUNT(*) FROM Announcements WHERE is_active = 1) AS active_announcements'
)->fetch();

// Anonymous aggregate well-being statistics (enforces group size >= 5 via SQL View)
$anonWellbeing = $pdo->query('SELECT * FROM v_admin_anonymous_wellbeing_stats ORDER BY dept_code')->fetchAll();

// Recent Audit_Log entries
$recentLogs = $pdo->query(
    'SELECT al.log_id, al.actor_role, al.action_type, al.target_table, al.details, al.created_at, u.email
     FROM Audit_Log al
     LEFT JOIN Users u ON al.actor_user_id = u.user_id
     ORDER BY al.log_id DESC
     LIMIT 8'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Welcome & Platform Overview Banner -->
<div class="card mb-4 border-0 shadow-sm" style="background: linear-gradient(120deg, #09172c 0%, #0f2544 100%); color: #ffffff;">
    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="small text-info fw-semibold mb-1">CampusCare System Governance</div>
            <h3 class="fw-bold mb-1">Welcome, <?= e($_SESSION['full_name']) ?></h3>
            <div class="small text-white-50">
                Manage users, departments, subjects, counselor assignments, institutional announcements, and system monitoring.
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(base_url('admin/students.php')) ?>" class="btn btn-sm btn-light fw-semibold text-navy">
                <i class="bi bi-person-plus me-1"></i>Manage Users
            </a>
            <a href="<?= e(base_url('admin/announcements.php')) ?>" class="btn btn-sm text-white fw-semibold" style="background-color: var(--cc-teal);">
                <i class="bi bi-megaphone me-1"></i>Post Notice
            </a>
        </div>
    </div>
</div>

<!-- Platform Metrics -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card stat-card p-3">
            <div class="text-muted small">Active Students</div>
            <div class="fs-3 fw-bold text-navy"><?= (int)$stats['total_students'] ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card p-3">
            <div class="text-muted small">Academic Counselors</div>
            <div class="fs-3 fw-bold text-primary"><?= (int)$stats['total_acad'] ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card p-3">
            <div class="text-muted small">Psychological Counselors</div>
            <div class="fs-3 fw-bold text-teal"><?= (int)$stats['total_psych'] ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card p-3">
            <div class="text-muted small">Departments / Subjects</div>
            <div class="fs-3 fw-bold text-dark"><?= (int)$stats['total_depts'] ?> / <?= (int)$stats['total_subjects'] ?></div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Anonymous Aggregate Well-being Stats -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white">
                <span class="fw-semibold text-navy">Summary</span>
            </div>
            <div class="card-body">
                <?php if (empty($anonWellbeing)): ?>
                    <div class="alert alert-info small mb-0">No department currently meets the minimum participation threshold for summary statistics.</div>
                <?php else: ?>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-hover align-middle summary-table mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-start" style="min-width: 210px;">Department</th>
                                    <th class="text-center" style="width: 110px;">Participants</th>
                                    <th class="text-center" style="width: 100px;">Check-ins</th>
                                    <th class="text-center" style="width: 120px;">Average Mood</th>
                                    <th class="text-center" style="width: 125px;">Average Stress</th>
                                    <th class="text-center" style="width: 110px;">High Stress</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($anonWellbeing as $row): ?>
                                    <tr>
                                        <td class="text-start">
                                            <strong><?= e($row['dept_code']) ?></strong> &mdash; <?= e($row['dept_name']) ?>
                                        </td>
                                        <td class="text-center"><?= (int)$row['distinct_students'] ?></td>
                                        <td class="text-center"><?= (int)$row['total_checkins'] ?></td>
                                        <td class="text-center"><?= e($row['avg_mood']) ?> <span class="text-muted small">/ 5</span></td>
                                        <td class="text-center">
                                            <span class="badge bg-warning-subtle text-warning-emphasis px-2 py-1"><?= e($row['avg_stress']) ?> / 10</span>
                                        </td>
                                        <td class="text-center"><?= (int)$row['high_stress_checkins'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <canvas id="deptWellbeingChart" height="140"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Administration Modules -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold text-navy">
                <i class="bi bi-sliders text-teal me-2"></i>Platform Administration
            </div>
            <div class="card-body d-grid gap-2">
                <a href="<?= e(base_url('admin/students.php')) ?>" class="btn btn-outline-primary text-start">
                    <i class="bi bi-mortarboard me-2"></i>Manage Students &amp; Enrollments
                </a>
                <a href="<?= e(base_url('admin/counselors.php')) ?>" class="btn btn-outline-primary text-start">
                    <i class="bi bi-people me-2"></i>Manage Academic &amp; Psychological Counselors
                </a>
                <a href="<?= e(base_url('admin/academics_setup.php')) ?>" class="btn btn-outline-primary text-start">
                    <i class="bi bi-building me-2"></i>Manage Departments, Subjects &amp; Semesters
                </a>
                <a href="<?= e(base_url('admin/assignments.php')) ?>" class="btn btn-outline-primary text-start">
                    <i class="bi bi-diagram-3 me-2"></i>Assign Academic Counselors to Students
                </a>
                <a href="<?= e(base_url('admin/announcements.php')) ?>" class="btn btn-outline-secondary text-start">
                    <i class="bi bi-megaphone me-2"></i>Manage Announcements (<?= (int)$stats['active_announcements'] ?> active)
                </a>
                <a href="<?= e(base_url('admin/audit_log.php')) ?>" class="btn btn-outline-dark text-start">
                    <i class="bi bi-shield-check me-2"></i>System Audit Logs &amp; Monitoring
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Recent Audit Log -->
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold text-navy"><i class="bi bi-clock-history me-2"></i>Recent System Activity</span>
        <a href="<?= e(base_url('admin/audit_log.php')) ?>" class="btn btn-sm btn-outline-secondary">View Full Log</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Time</th>
                    <th>Actor</th>
                    <th>Action</th>
                    <th>Module</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentLogs as $log): ?>
                    <tr>
                        <td class="small text-muted text-nowrap"><?= e($log['created_at']) ?></td>
                        <td class="small"><?= e($log['email'] ?: $log['actor_role']) ?></td>
                        <td><span class="badge bg-secondary-subtle text-secondary-emphasis"><?= e($log['action_type']) ?></span></td>
                        <td class="small"><code><?= e($log['target_table']) ?></code></td>
                        <td class="small"><?= e($log['details']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!empty($anonWellbeing)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('deptWellbeingChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($anonWellbeing, 'dept_code')) ?>,
            datasets: [
                {
                    label: 'Avg Mood (1-5)',
                    data: <?= json_encode(array_map('floatval', array_column($anonWellbeing, 'avg_mood'))) ?>,
                    backgroundColor: 'rgba(13, 148, 136, 0.8)'
                },
                {
                    label: 'Avg Stress (1-10)',
                    data: <?= json_encode(array_map('floatval', array_column($anonWellbeing, 'avg_stress'))) ?>,
                    backgroundColor: 'rgba(245, 158, 11, 0.8)'
                },
                {
                    label: 'Avg Workload (1-10)',
                    data: <?= json_encode(array_map('floatval', array_column($anonWellbeing, 'avg_workload'))) ?>,
                    backgroundColor: 'rgba(15, 37, 68, 0.8)'
                }
            ]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true, max: 10 } }
        }
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
