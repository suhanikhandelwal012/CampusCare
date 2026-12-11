<?php
/**
 * File: admin/academics_setup.php
 * Purpose: CRUD for Departments, Subjects, and Semesters.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = get_db('admin');
$pageTitle = 'Departments, Subjects & Semesters';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_dept') {
            $code = strtoupper(trim((string)($_POST['dept_code'] ?? '')));
            $name = trim((string)($_POST['dept_name'] ?? ''));
            if ($code === '' || $name === '') throw new RuntimeException('Department code and name are required.');
            // SQL: Insert department (UNIQUE dept_code, dept_name)
            $pdo->prepare('INSERT INTO Departments (dept_code, dept_name) VALUES (?, ?)')->execute([$code, $name]);
            set_flash('success', "Department $code added.");
        } elseif ($action === 'del_dept') {
            $id = (int)($_POST['department_id'] ?? 0);
            // SQL: Delete department (RESTRICT FK prevents deleting if students/subjects exist)
            $pdo->prepare('DELETE FROM Departments WHERE department_id = ?')->execute([$id]);
            set_flash('success', 'Department deleted.');
        } elseif ($action === 'add_subject') {
            $code = strtoupper(trim((string)($_POST['subject_code'] ?? '')));
            $name = trim((string)($_POST['subject_name'] ?? ''));
            $deptId = (int)($_POST['department_id'] ?? 0);
            $credits = (int)($_POST['credits'] ?? 4);
            if ($code === '' || $name === '' || $deptId <= 0 || $credits < 1 || $credits > 10) {
                throw new RuntimeException('Invalid subject details.');
            }
            // SQL: Insert subject with CHECK(credits BETWEEN 1 AND 10)
            $pdo->prepare('INSERT INTO Subjects (subject_code, subject_name, department_id, credits) VALUES (?, ?, ?, ?)')->execute([$code, $name, $deptId, $credits]);
            set_flash('success', "Subject $code added.");
        } elseif ($action === 'del_subject') {
            $id = (int)($_POST['subject_id'] ?? 0);
            $pdo->prepare('DELETE FROM Subjects WHERE subject_id = ?')->execute([$id]);
            set_flash('success', 'Subject deleted.');
        } elseif ($action === 'add_semester') {
            $name = trim((string)($_POST['semester_name'] ?? ''));
            $year = trim((string)($_POST['academic_year'] ?? ''));
            $start = (string)($_POST['start_date'] ?? '');
            $end = (string)($_POST['end_date'] ?? '');
            $isCur = isset($_POST['is_current']) ? 1 : 0;
            if ($name === '' || $year === '' || $start === '' || $end === '' || $end <= $start) {
                throw new RuntimeException('Invalid semester dates (end date must be after start date).');
            }
            $pdo->beginTransaction();
            if ($isCur === 1) {
                $pdo->exec('UPDATE Semesters SET is_current = 0');
            }
            // SQL: Insert semester with CHECK(end_date > start_date)
            $pdo->prepare('INSERT INTO Semesters (semester_name, academic_year, start_date, end_date, is_current) VALUES (?, ?, ?, ?, ?)')->execute([$name, $year, $start, $end, $isCur]);
            $pdo->commit();
            set_flash('success', "Semester $name added.");
        } elseif ($action === 'set_current_sem') {
            $id = (int)($_POST['semester_id'] ?? 0);
            $pdo->beginTransaction();
            $pdo->exec('UPDATE Semesters SET is_current = 0');
            $pdo->prepare('UPDATE Semesters SET is_current = 1 WHERE semester_id = ?')->execute([$id]);
            $pdo->commit();
            set_flash('success', 'Active semester updated.');
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', 'Error: ' . $ex->getMessage());
    }
    redirect('admin/academics_setup.php');
}

$departments = $pdo->query('SELECT * FROM Departments ORDER BY dept_code')->fetchAll();
$subjects = $pdo->query(
    'SELECT s.*, d.dept_code FROM Subjects s INNER JOIN Departments d ON s.department_id = d.department_id ORDER BY s.subject_code'
)->fetchAll();
$semesters = $pdo->query('SELECT * FROM Semesters ORDER BY start_date DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <!-- Departments -->
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold">Departments</div>
            <div class="card-body">
                <form method="post" action="" class="row g-2 mb-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_dept">
                    <div class="col-4"><input type="text" name="dept_code" class="form-control form-control-sm" placeholder="Code (ME)" required></div>
                    <div class="col-5"><input type="text" name="dept_name" class="form-control form-control-sm" placeholder="Department Name" required></div>
                    <div class="col-3"><button type="submit" class="btn btn-primary btn-sm w-100">Add</button></div>
                </form>
                <table class="table table-sm mb-0 align-middle">
                    <thead class="table-light"><tr><th>Code</th><th>Name</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($departments as $d): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($d['dept_code']) ?></td>
                                <td class="small"><?= e($d['dept_name']) ?></td>
                                <td class="text-end">
                                    <form method="post" action="" class="d-inline" onsubmit="return confirm('Delete department?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="del_dept">
                                        <input type="hidden" name="department_id" value="<?= (int)$d['department_id'] ?>">
                                        <button class="btn btn-outline-danger btn-sm">Del</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Semesters -->
        <div class="card">
            <div class="card-header bg-white fw-semibold">Semesters</div>
            <div class="card-body">
                <form method="post" action="" class="row g-2 mb-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_semester">
                    <div class="col-6"><input type="text" name="semester_name" class="form-control form-control-sm" placeholder="Spring 2027" required></div>
                    <div class="col-6"><input type="text" name="academic_year" class="form-control form-control-sm" placeholder="2026-27" required></div>
                    <div class="col-6"><input type="date" name="start_date" class="form-control form-control-sm" required></div>
                    <div class="col-6"><input type="date" name="end_date" class="form-control form-control-sm" required></div>
                    <div class="col-8 d-flex align-items-center">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_current" id="semCur">
                            <label class="form-check-label small" for="semCur">Set as Current</label>
                        </div>
                    </div>
                    <div class="col-4"><button type="submit" class="btn btn-primary btn-sm w-100">Add</button></div>
                </form>
                <table class="table table-sm mb-0 align-middle">
                    <thead class="table-light"><tr><th>Semester</th><th>Dates</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($semesters as $sem): ?>
                            <tr>
                                <td class="small">
                                    <strong><?= e($sem['semester_name']) ?></strong> (<?= e($sem['academic_year']) ?>)
                                    <?php if ((int)$sem['is_current'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success-emphasis">Current</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= e($sem['start_date']) ?> to <?= e($sem['end_date']) ?></td>
                                <td class="text-end">
                                    <?php if ((int)$sem['is_current'] === 0): ?>
                                        <form method="post" action="" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="set_current_sem">
                                            <input type="hidden" name="semester_id" value="<?= (int)$sem['semester_id'] ?>">
                                            <button class="btn btn-outline-success btn-sm">Activate</button>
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

    <!-- Subjects -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Subjects (<?= count($subjects) ?>)</div>
            <div class="card-body">
                <form method="post" action="" class="row g-2 mb-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_subject">
                    <div class="col-md-3"><input type="text" name="subject_code" class="form-control form-control-sm" placeholder="Code (CS304)" required></div>
                    <div class="col-md-4"><input type="text" name="subject_name" class="form-control form-control-sm" placeholder="Subject Name" required></div>
                    <div class="col-md-3">
                        <select name="department_id" class="form-select form-select-sm" required>
                            <?php foreach ($departments as $d): ?>
                                <option value="<?= (int)$d['department_id'] ?>"><?= e($d['dept_code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2"><input type="number" name="credits" class="form-control form-control-sm" value="4" min="1" max="10" required></div>
                    <div class="col-12"><button type="submit" class="btn btn-primary btn-sm">Add Subject</button></div>
                </form>

                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light"><tr><th>Code</th><th>Subject Name</th><th>Dept</th><th>Credits</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($subjects as $sub): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($sub['subject_code']) ?></td>
                                    <td><?= e($sub['subject_name']) ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= e($sub['dept_code']) ?></span></td>
                                    <td><?= (int)$sub['credits'] ?></td>
                                    <td class="text-end">
                                        <form method="post" action="" class="d-inline" onsubmit="return confirm('Delete subject?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="del_subject">
                                            <input type="hidden" name="subject_id" value="<?= (int)$sub['subject_id'] ?>">
                                            <button class="btn btn-outline-danger btn-sm">Del</button>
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
