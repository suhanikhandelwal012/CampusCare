<?php
/**
 * File: admin/students.php
 * Purpose: Full CRUD for Student accounts, including automatic Consent_Preferences
 *          initialization and department subject enrollment in the current semester.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = get_db('admin');
$pageTitle = 'Manage Students';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create') {
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $phone = trim((string)($_POST['phone'] ?? ''));
            $roll = strtoupper(trim((string)($_POST['roll_number'] ?? '')));
            $deptId = (int)($_POST['department_id'] ?? 0);
            $sem = (int)($_POST['current_semester'] ?? 1);
            $batchYear = (int)($_POST['batch_year'] ?? date('Y'));
            $guardian = trim((string)($_POST['guardian_contact'] ?? ''));

            if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || $roll === '' || $deptId <= 0 || $sem < 1 || $sem > 8) {
                throw new RuntimeException('Please provide valid name, email, password (min 6 chars), roll number, department, and semester (1-8).');
            }

            $pdo->beginTransaction();

            // SQL: Insert base login account into Users (Supertype table)
            $uStmt = $pdo->prepare('INSERT INTO Users (email, password_hash, role, full_name, phone, is_active) VALUES (?, ?, "student", ?, ?, 1)');
            $uStmt->execute([$email, password_hash($password, PASSWORD_BCRYPT), $fullName, $phone ?: null]);
            $newUserId = (int)$pdo->lastInsertId();

            // SQL: Insert student profile into Students (1:1 Subtype table)
            $sStmt = $pdo->prepare('INSERT INTO Students (user_id, roll_number, department_id, current_semester, batch_year, guardian_contact) VALUES (?, ?, ?, ?, ?, ?)');
            $sStmt->execute([$newUserId, $roll, $deptId, $sem, $batchYear, $guardian ?: null]);
            $newStudentId = (int)$pdo->lastInsertId();

            // SQL: Enroll student in all subjects of their department for the current active semester
            $curSemId = (int)$pdo->query('SELECT semester_id FROM Semesters WHERE is_current = 1 ORDER BY semester_id DESC LIMIT 1')->fetchColumn();
            if ($curSemId > 0) {
                $enrollStmt = $pdo->prepare(
                    'INSERT INTO Enrollments (student_id, subject_id, semester_id, attendance_pct)
                     SELECT ?, subject_id, ?, 100.00 FROM Subjects WHERE department_id = ?'
                );
                $enrollStmt->execute([$newStudentId, $curSemId, $deptId]);
            }

            $pdo->commit();
            log_audit($pdo, (int)$_SESSION['user_id'], 'admin', 'CREATE_STUDENT', 'Students', $newStudentId, "Created student $roll ($email)");
            set_flash('success', "Student $fullName ($roll) created successfully.");
        } elseif ($action === 'update') {
            $studentId = (int)($_POST['student_id'] ?? 0);
            $userId = (int)($_POST['user_id'] ?? 0);
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $roll = strtoupper(trim((string)($_POST['roll_number'] ?? '')));
            $deptId = (int)($_POST['department_id'] ?? 0);
            $sem = (int)($_POST['current_semester'] ?? 1);
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            if ($studentId <= 0 || $userId <= 0 || $fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $roll === '' || $sem < 1 || $sem > 8) {
                throw new RuntimeException('Invalid student update input.');
            }

            $pdo->beginTransaction();

            // SQL: Update Users account fields (also fires trg_audit_user_update if active status changes)
            $uStmt = $pdo->prepare('UPDATE Users SET full_name = ?, email = ?, phone = ?, is_active = ? WHERE user_id = ? AND role = "student"');
            $uStmt->execute([$fullName, $email, $phone ?: null, $isActive, $userId]);

            // SQL: Update Students subtype attributes
            $sStmt = $pdo->prepare('UPDATE Students SET roll_number = ?, department_id = ?, current_semester = ? WHERE student_id = ?');
            $sStmt->execute([$roll, $deptId, $sem, $studentId]);

            $pdo->commit();
            log_audit($pdo, (int)$_SESSION['user_id'], 'admin', 'UPDATE_STUDENT', 'Students', $studentId, "Updated student $roll");
            set_flash('success', "Student $roll updated.");
        } elseif ($action === 'delete') {
            $userId = (int)($_POST['user_id'] ?? 0);
            if ($userId <= 0) {
                throw new RuntimeException('Invalid user ID.');
            }
            // SQL: Delete user account; ON DELETE CASCADE removes Students & child records
            $delStmt = $pdo->prepare('DELETE FROM Users WHERE user_id = ? AND role = "student"');
            $delStmt->execute([$userId]);
            log_audit($pdo, (int)$_SESSION['user_id'], 'admin', 'DELETE_STUDENT', 'Users', $userId, "Deleted student user #$userId");
            set_flash('success', 'Student record deleted.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Error: ' . $ex->getMessage());
    }
    redirect('admin/students.php');
}

// SQL: Read all departments for dropdowns
$departments = $pdo->query('SELECT department_id, dept_code, dept_name FROM Departments ORDER BY dept_code')->fetchAll();

// SQL: Multi-table JOIN listing students with department and current academic counselor
$students = $pdo->query(
    'SELECT st.student_id, st.user_id, st.roll_number, st.department_id, st.current_semester, st.batch_year, st.guardian_contact,
            u.full_name, u.email, u.phone, u.is_active,
            d.dept_code,
            cu.full_name AS counselor_name
     FROM Students st
     INNER JOIN Users u ON st.user_id = u.user_id
     INNER JOIN Departments d ON st.department_id = d.department_id
     LEFT JOIN Academic_Assignments aa ON st.student_id = aa.student_id AND aa.is_active = 1
     LEFT JOIN Academic_Counselors ac ON aa.counselor_id = ac.counselor_id
     LEFT JOIN Users cu ON ac.user_id = cu.user_id
     ORDER BY st.roll_number'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <!-- Create Student Form -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-person-plus me-2"></i>Add New Student</div>
            <div class="card-body">
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="full_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Initial Password</label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="6" value="Password@123" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Roll Number</label>
                            <input type="text" name="roll_number" class="form-control form-control-sm" placeholder="CS2499" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Batch Year</label>
                            <input type="number" name="batch_year" class="form-control form-control-sm" value="2024" min="2020" max="2030" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Department</label>
                            <select name="department_id" class="form-select form-select-sm" required>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= (int)$d['department_id'] ?>"><?= e($d['dept_code']) ?> — <?= e($d['dept_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Semester (1-8)</label>
                            <input type="number" name="current_semester" class="form-control form-control-sm" value="5" min="1" max="8" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Phone</label>
                            <input type="text" name="phone" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Guardian Contact</label>
                            <input type="text" name="guardian_contact" class="form-control form-control-sm">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Create Student</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Students Directory -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold">Students Directory (<?= count($students) ?>)</span>
                <input type="search" class="form-control form-control-sm w-auto" placeholder="Search roll, name, dept..." data-table-search="studentsTable">
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0" id="studentsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Roll</th>
                            <th>Name &amp; Email</th>
                            <th>Dept / Sem</th>
                            <th>Counselor</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $st): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($st['roll_number']) ?></td>
                                <td>
                                    <div><?= e($st['full_name']) ?></div>
                                    <div class="small text-muted"><?= e($st['email']) ?></div>
                                </td>
                                <td class="small"><?= e($st['dept_code']) ?> / Sem <?= (int)$st['current_semester'] ?></td>
                                <td class="small"><?= e($st['counselor_name'] ?? 'Unassigned') ?></td>
                                <td>
                                    <span class="badge <?= (int)$st['is_active'] === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                        <?= (int)$st['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?= (int)$st['student_id'] ?>">
                                        Edit
                                    </button>
                                    <form method="post" action="" class="d-inline" onsubmit="return confirm('Delete student <?= e($st['roll_number']) ?>?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= (int)$st['user_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Del</button>
                                    </form>
                                </td>
                            </tr>

                            <!-- Edit Modal -->
                            <div class="modal fade" id="editModal<?= (int)$st['student_id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="post" action="" class="modal-content">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="student_id" value="<?= (int)$st['student_id'] ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$st['user_id'] ?>">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Student — <?= e($st['roll_number']) ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-2">
                                                <label class="form-label small">Full Name</label>
                                                <input type="text" name="full_name" class="form-control form-control-sm" value="<?= e($st['full_name']) ?>" required>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label small">Email</label>
                                                <input type="email" name="email" class="form-control form-control-sm" value="<?= e($st['email']) ?>" required>
                                            </div>
                                            <div class="row g-2 mb-2">
                                                <div class="col-6">
                                                    <label class="form-label small">Roll Number</label>
                                                    <input type="text" name="roll_number" class="form-control form-control-sm" value="<?= e($st['roll_number']) ?>" required>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small">Phone</label>
                                                    <input type="text" name="phone" class="form-control form-control-sm" value="<?= e($st['phone']) ?>">
                                                </div>
                                            </div>
                                            <div class="row g-2 mb-2">
                                                <div class="col-7">
                                                    <label class="form-label small">Department</label>
                                                    <select name="department_id" class="form-select form-select-sm">
                                                        <?php foreach ($departments as $d): ?>
                                                            <option value="<?= (int)$d['department_id'] ?>" <?= (int)$d['department_id'] === (int)$st['department_id'] ? 'selected' : '' ?>>
                                                                <?= e($d['dept_code']) ?> — <?= e($d['dept_name']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-5">
                                                    <label class="form-label small">Semester</label>
                                                    <input type="number" name="current_semester" class="form-control form-control-sm" min="1" max="8" value="<?= (int)$st['current_semester'] ?>" required>
                                                </div>
                                            </div>
                                            <div class="form-check mt-2">
                                                <input class="form-check-input" type="checkbox" name="is_active" id="active<?= (int)$st['student_id'] ?>" <?= (int)$st['is_active'] === 1 ? 'checked' : '' ?>>
                                                <label class="form-check-label small" for="active<?= (int)$st['student_id'] ?>">Account Active</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
