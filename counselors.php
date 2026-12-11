<?php
/**
 * File: admin/counselors.php
 * Purpose: Admin CRUD for Academic Counselors and Psychological Counselors + role/active toggles.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = get_db('admin');
$pageTitle = 'Manage Counselors';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create_academic') {
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $empCode = strtoupper(trim((string)($_POST['employee_code'] ?? '')));
            $deptId = (int)($_POST['department_id'] ?? 0);
            $designation = trim((string)($_POST['designation'] ?? 'Assistant Professor'));
            $office = trim((string)($_POST['office_room'] ?? ''));

            if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || $empCode === '' || $deptId <= 0) {
                throw new RuntimeException('Please complete all required Academic Counselor fields.');
            }

            $pdo->beginTransaction();
            // SQL: Insert user with role = academic_counselor
            $uStmt = $pdo->prepare('INSERT INTO Users (email, password_hash, role, full_name, is_active) VALUES (?, ?, "academic_counselor", ?, 1)');
            $uStmt->execute([$email, password_hash($password, PASSWORD_BCRYPT), $fullName]);
            $uid = (int)$pdo->lastInsertId();

            // SQL: Insert subtype row into Academic_Counselors
            $cStmt = $pdo->prepare('INSERT INTO Academic_Counselors (user_id, employee_code, department_id, designation, office_room) VALUES (?, ?, ?, ?, ?)');
            $cStmt->execute([$uid, $empCode, $deptId, $designation, $office ?: null]);
            $pdo->commit();

            log_audit($pdo, (int)$_SESSION['user_id'], 'admin', 'CREATE_ACAD_COUNSELOR', 'Academic_Counselors', $uid, "Added academic counselor $empCode");
            set_flash('success', "Academic Counselor $fullName added.");
        } elseif ($action === 'create_psych') {
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $license = strtoupper(trim((string)($_POST['license_number'] ?? '')));
            $spec = trim((string)($_POST['specialization'] ?? 'Student Well-being'));
            $office = trim((string)($_POST['office_room'] ?? ''));

            if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || $license === '') {
                throw new RuntimeException('Please complete all required Psychological Counselor fields.');
            }

            $pdo->beginTransaction();
            // SQL: Insert user with role = psychological_counselor
            $uStmt = $pdo->prepare('INSERT INTO Users (email, password_hash, role, full_name, is_active) VALUES (?, ?, "psychological_counselor", ?, 1)');
            $uStmt->execute([$email, password_hash($password, PASSWORD_BCRYPT), $fullName]);
            $uid = (int)$pdo->lastInsertId();

            // SQL: Insert subtype row into Psychological_Counselors
            $pStmt = $pdo->prepare('INSERT INTO Psychological_Counselors (user_id, license_number, specialization, office_room) VALUES (?, ?, ?, ?)');
            $pStmt->execute([$uid, $license, $spec, $office ?: null]);
            $pdo->commit();

            log_audit($pdo, (int)$_SESSION['user_id'], 'admin', 'CREATE_PSYCH_COUNSELOR', 'Psychological_Counselors', $uid, "Added psych counselor $license");
            set_flash('success', "Psychological Counselor $fullName added.");
        } elseif ($action === 'toggle_active') {
            $uid = (int)($_POST['user_id'] ?? 0);
            $newState = (int)($_POST['new_state'] ?? 1);
            // SQL: Toggle account active flag (also triggers trg_audit_user_update)
            $stmt = $pdo->prepare('UPDATE Users SET is_active = ? WHERE user_id = ? AND role IN ("academic_counselor", "psychological_counselor")');
            $stmt->execute([$newState ? 1 : 0, $uid]);
            set_flash('success', 'Counselor account status updated.');
        } elseif ($action === 'delete_counselor') {
            $uid = (int)($_POST['user_id'] ?? 0);
            // SQL: Delete counselor user (FK ON DELETE RESTRICT prevents deleting counselors with active assignments/sessions)
            $stmt = $pdo->prepare('DELETE FROM Users WHERE user_id = ? AND role IN ("academic_counselor", "psychological_counselor")');
            $stmt->execute([$uid]);
            log_audit($pdo, (int)$_SESSION['user_id'], 'admin', 'DELETE_COUNSELOR', 'Users', $uid, "Deleted counselor user #$uid");
            set_flash('success', 'Counselor removed.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Operation failed: ' . $ex->getMessage());
    }
    redirect('admin/counselors.php');
}

$departments = $pdo->query('SELECT department_id, dept_code, dept_name FROM Departments ORDER BY dept_code')->fetchAll();

// SQL: LEFT JOIN Academic_Counselors with active student counts
$acadList = $pdo->query(
    'SELECT ac.counselor_id, ac.user_id, ac.employee_code, ac.designation, ac.office_room,
            u.full_name, u.email, u.is_active, d.dept_code,
            COUNT(aa.assignment_id) AS active_mentees
     FROM Academic_Counselors ac
     INNER JOIN Users u ON ac.user_id = u.user_id
     INNER JOIN Departments d ON ac.department_id = d.department_id
     LEFT JOIN Academic_Assignments aa ON ac.counselor_id = aa.counselor_id AND aa.is_active = 1
     GROUP BY ac.counselor_id, ac.user_id, ac.employee_code, ac.designation, ac.office_room, u.full_name, u.email, u.is_active, d.dept_code
     ORDER BY u.full_name'
)->fetchAll();

// SQL: Read Psychological_Counselors joined with Users (no session notes or student names exposed)
$psychList = $pdo->query(
    'SELECT pc.psych_counselor_id, pc.user_id, pc.license_number, pc.specialization, pc.office_room,
            u.full_name, u.email, u.is_active
     FROM Psychological_Counselors pc
     INNER JOIN Users u ON pc.user_id = u.user_id
     ORDER BY u.full_name'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4 mb-4">
    <!-- Academic Counselors -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Academic Counselors (<?= count($acadList) ?>)</div>
            <div class="card-body">
                <form method="post" action="" class="row g-2 mb-3 pb-3 border-bottom">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_academic">
                    <div class="col-md-6"><input type="text" name="full_name" class="form-control form-control-sm" placeholder="Full Name" required></div>
                    <div class="col-md-6"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email" required></div>
                    <div class="col-md-4"><input type="text" name="employee_code" class="form-control form-control-sm" placeholder="Emp Code" required></div>
                    <div class="col-md-4">
                        <select name="department_id" class="form-select form-select-sm" required>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int)$d['department_id'] ?>"><?= e($d['dept_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><input type="password" name="password" class="form-control form-control-sm" value="Password@123" minlength="6" required></div>
                    <div class="col-md-5"><input type="text" name="designation" class="form-control form-control-sm" placeholder="Designation" value="Assistant Professor"></div>
                    <div class="col-md-4"><input type="text" name="office_room" class="form-control form-control-sm" placeholder="Office Room"></div>
                    <div class="col-md-3"><button type="submit" class="btn btn-primary btn-sm w-100">Add</button></div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Counselor</th><th>Dept</th><th>Mentees</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($acadList as $ac): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($ac['full_name']) ?></div>
                                        <div class="small text-muted"><?= e($ac['employee_code']) ?> &bull; <?= e($ac['email']) ?></div>
                                    </td>
                                    <td class="small"><?= e($ac['dept_code']) ?></td>
                                    <td><span class="badge bg-info-subtle text-info-emphasis"><?= (int)$ac['active_mentees'] ?></span></td>
                                    <td>
                                        <span class="badge <?= (int)$ac['is_active'] === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                            <?= (int)$ac['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <form method="post" action="" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_active">
                                            <input type="hidden" name="user_id" value="<?= (int)$ac['user_id'] ?>">
                                            <input type="hidden" name="new_state" value="<?= (int)$ac['is_active'] === 1 ? 0 : 1 ?>">
                                            <button type="submit" class="btn btn-outline-secondary btn-sm"><?= (int)$ac['is_active'] === 1 ? 'Disable' : 'Enable' ?></button>
                                        </form>
                                        <form method="post" action="" class="d-inline" onsubmit="return confirm('Delete counselor?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_counselor">
                                            <input type="hidden" name="user_id" value="<?= (int)$ac['user_id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Del</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Psychological Counselors -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Psychological Counselors (<?= count($psychList) ?>)</div>
            <div class="card-body">
                <form method="post" action="" class="row g-2 mb-3 pb-3 border-bottom">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_psych">
                    <div class="col-md-6"><input type="text" name="full_name" class="form-control form-control-sm" placeholder="Full Name" required></div>
                    <div class="col-md-6"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email" required></div>
                    <div class="col-md-4"><input type="text" name="license_number" class="form-control form-control-sm" placeholder="License No" required></div>
                    <div class="col-md-4"><input type="text" name="office_room" class="form-control form-control-sm" placeholder="Office Room"></div>
                    <div class="col-md-4"><input type="password" name="password" class="form-control form-control-sm" value="Password@123" minlength="6" required></div>
                    <div class="col-md-9"><input type="text" name="specialization" class="form-control form-control-sm" placeholder="Specialization" value="Student Well-being & Support"></div>
                    <div class="col-md-3"><button type="submit" class="btn btn-success btn-sm w-100">Add</button></div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Counselor</th><th>License</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($psychList as $pc): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($pc['full_name']) ?></div>
                                        <div class="small text-muted"><?= e($pc['specialization']) ?> &bull; <?= e($pc['email']) ?></div>
                                    </td>
                                    <td class="small"><?= e($pc['license_number']) ?></td>
                                    <td>
                                        <span class="badge <?= (int)$pc['is_active'] === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                            <?= (int)$pc['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <form method="post" action="" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_active">
                                            <input type="hidden" name="user_id" value="<?= (int)$pc['user_id'] ?>">
                                            <input type="hidden" name="new_state" value="<?= (int)$pc['is_active'] === 1 ? 0 : 1 ?>">
                                            <button type="submit" class="btn btn-outline-secondary btn-sm"><?= (int)$pc['is_active'] === 1 ? 'Disable' : 'Enable' ?></button>
                                        </form>
                                        <form method="post" action="" class="d-inline" onsubmit="return confirm('Delete counselor?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_counselor">
                                            <input type="hidden" name="user_id" value="<?= (int)$pc['user_id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Del</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
