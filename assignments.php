<?php
/**
 * File: admin/assignments.php
 * Purpose: Assign students to Academic Counselors with start/end dates.
 *          Triggers trg_audit_assignment_insert automatically on INSERT.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = get_db('admin');
$pageTitle = 'Counselor Assignments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'assign') {
            $studentId = (int)($_POST['student_id'] ?? 0);
            $counselorId = (int)($_POST['counselor_id'] ?? 0);
            $startDate = (string)($_POST['start_date'] ?? date('Y-m-d'));
            $endDate = trim((string)($_POST['end_date'] ?? ''));
            $notes = trim((string)($_POST['notes'] ?? ''));

            if ($studentId <= 0 || $counselorId <= 0 || $startDate === '') {
                throw new RuntimeException('Student, counselor, and start date are required.');
            }
            if ($endDate !== '' && $endDate < $startDate) {
                throw new RuntimeException('End date cannot be earlier than start date.');
            }

            $pdo->beginTransaction();

            // SQL: Deactivate any existing active assignment for this student before assigning new counselor
            $closeStmt = $pdo->prepare(
                'UPDATE Academic_Assignments SET is_active = 0, end_date = COALESCE(end_date, ?) WHERE student_id = ? AND is_active = 1'
            );
            $closeStmt->execute([$startDate, $studentId]);

            // SQL: Insert new assignment (fires trg_audit_assignment_insert automatically)
            $insStmt = $pdo->prepare(
                'INSERT INTO Academic_Assignments (student_id, counselor_id, start_date, end_date, is_active, notes)
                 VALUES (?, ?, ?, ?, 1, ?)'
            );
            $insStmt->execute([$studentId, $counselorId, $startDate, $endDate !== '' ? $endDate : null, $notes ?: null]);

            $pdo->commit();
            set_flash('success', 'Student assigned to Academic Counselor.');
        } elseif ($action === 'end_assignment') {
            $assignmentId = (int)($_POST['assignment_id'] ?? 0);
            // SQL: End an active assignment
            $pdo->prepare('UPDATE Academic_Assignments SET is_active = 0, end_date = CURDATE() WHERE assignment_id = ?')->execute([$assignmentId]);
            log_audit($pdo, (int)$_SESSION['user_id'], 'admin', 'END_ASSIGNMENT', 'Academic_Assignments', $assignmentId, "Ended assignment #$assignmentId");
            set_flash('info', 'Assignment marked ended.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', 'Error: ' . $ex->getMessage());
    }
    redirect('admin/assignments.php');
}

$students = $pdo->query(
    'SELECT st.student_id, st.roll_number, u.full_name, d.dept_code
     FROM Students st
     INNER JOIN Users u ON st.user_id = u.user_id
     INNER JOIN Departments d ON st.department_id = d.department_id
     WHERE u.is_active = 1
     ORDER BY st.roll_number'
)->fetchAll();

$counselors = $pdo->query(
    'SELECT ac.counselor_id, ac.employee_code, u.full_name, d.dept_code
     FROM Academic_Counselors ac
     INNER JOIN Users u ON ac.user_id = u.user_id
     INNER JOIN Departments d ON ac.department_id = d.department_id
     WHERE u.is_active = 1
     ORDER BY u.full_name'
)->fetchAll();

$assignments = $pdo->query(
    'SELECT aa.*, st.roll_number, su.full_name AS student_name, cu.full_name AS counselor_name, d.dept_code
     FROM Academic_Assignments aa
     INNER JOIN Students st ON aa.student_id = st.student_id
     INNER JOIN Users su ON st.user_id = su.user_id
     INNER JOIN Departments d ON st.department_id = d.department_id
     INNER JOIN Academic_Counselors ac ON aa.counselor_id = ac.counselor_id
     INNER JOIN Users cu ON ac.user_id = cu.user_id
     ORDER BY aa.is_active DESC, aa.start_date DESC, st.roll_number'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Assign Student to Counselor</div>
            <div class="card-body">
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="assign">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Student</label>
                        <select name="student_id" class="form-select form-select-sm" required>
                            <?php foreach ($students as $st): ?>
                                <option value="<?= (int)$st['student_id'] ?>"><?= e($st['roll_number']) ?> — <?= e($st['full_name']) ?> (<?= e($st['dept_code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Academic Counselor</label>
                        <select name="counselor_id" class="form-select form-select-sm" required>
                            <?php foreach ($counselors as $c): ?>
                                <option value="<?= (int)$c['counselor_id'] ?>"><?= e($c['full_name']) ?> (<?= e($c['dept_code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Start Date</label>
                            <input type="date" name="start_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">End Date (Optional)</label>
                            <input type="date" name="end_date" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notes</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Mentorship note">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Save Assignment</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Assignment History (<?= count($assignments) ?>)</span>
                <input type="search" class="form-control form-control-sm w-auto" placeholder="Filter..." data-table-search="assignTable">
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0" id="assignTable">
                    <thead class="table-light">
                        <tr><th>Student</th><th>Counselor</th><th>Period</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $a): ?>
                            <tr>
                                <td><strong><?= e($a['roll_number']) ?></strong> <?= e($a['student_name']) ?> <span class="badge bg-light text-dark border"><?= e($a['dept_code']) ?></span></td>
                                <td class="small"><?= e($a['counselor_name']) ?></td>
                                <td class="small text-muted"><?= e($a['start_date']) ?> &rarr; <?= e($a['end_date'] ?? 'Ongoing') ?></td>
                                <td>
                                    <span class="badge <?= (int)$a['is_active'] === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                        <?= (int)$a['is_active'] === 1 ? 'Active' : 'Ended' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if ((int)$a['is_active'] === 1): ?>
                                        <form method="post" action="" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="end_assignment">
                                            <input type="hidden" name="assignment_id" value="<?= (int)$a['assignment_id'] ?>">
                                            <button class="btn btn-outline-secondary btn-sm">End</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
