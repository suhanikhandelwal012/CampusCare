<?php
/**
 * File: admin/announcements.php
 * Purpose: Admin CRUD for campus-wide and role-targeted Announcements.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = get_db('admin');
$pageTitle = 'Announcements';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $target = (string)($_POST['target_role'] ?? 'all');
            $title = trim((string)($_POST['title'] ?? ''));
            $body = trim((string)($_POST['body'] ?? ''));
            if (!in_array($target, ['all', 'student', 'academic_counselor', 'psychological_counselor'], true) || $title === '' || $body === '') {
                throw new RuntimeException('All announcement fields are required.');
            }
            // SQL: Insert announcement into Announcements
            $pdo->prepare('INSERT INTO Announcements (posted_by, target_role, title, body, is_active) VALUES (?, ?, ?, ?, 1)')
                ->execute([(int)$_SESSION['user_id'], $target, $title, $body]);
            set_flash('success', 'Announcement posted.');
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['announcement_id'] ?? 0);
            $newState = (int)($_POST['new_state'] ?? 0);
            $pdo->prepare('UPDATE Announcements SET is_active = ? WHERE announcement_id = ?')->execute([$newState ? 1 : 0, $id]);
            set_flash('info', 'Announcement visibility updated.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['announcement_id'] ?? 0);
            $pdo->prepare('DELETE FROM Announcements WHERE announcement_id = ?')->execute([$id]);
            set_flash('success', 'Announcement deleted.');
        }
    } catch (Throwable $ex) {
        set_flash('danger', 'Error: ' . $ex->getMessage());
    }
    redirect('admin/announcements.php');
}

$announcements = $pdo->query(
    'SELECT a.*, u.full_name AS author_name FROM Announcements a LEFT JOIN Users u ON a.posted_by = u.user_id ORDER BY a.created_at DESC'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Post Announcement</div>
            <div class="card-body">
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Target Audience</label>
                        <select name="target_role" class="form-select form-select-sm">
                            <option value="all">All Roles</option>
                            <option value="student">Students Only</option>
                            <option value="academic_counselor">Academic Counselors Only</option>
                            <option value="psychological_counselor">Psychological Counselors Only</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Title</label>
                        <input type="text" name="title" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Message</label>
                        <textarea name="body" rows="4" class="form-control form-control-sm" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Publish Announcement</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold">All Announcements (<?= count($announcements) ?>)</div>
            <div class="list-group list-group-flush">
                <?php foreach ($announcements as $ann): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1 fw-bold"><?= e($ann['title']) ?></h6>
                                <span class="badge bg-info-subtle text-info-emphasis me-1"><?= e($ann['target_role']) ?></span>
                                <span class="badge <?= (int)$ann['is_active'] === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                                    <?= (int)$ann['is_active'] === 1 ? 'Active' : 'Archived' ?>
                                </span>
                                <small class="text-muted ms-2"><?= e($ann['created_at']) ?></small>
                            </div>
                            <div class="text-nowrap">
                                <form method="post" action="" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="announcement_id" value="<?= (int)$ann['announcement_id'] ?>">
                                    <input type="hidden" name="new_state" value="<?= (int)$ann['is_active'] === 1 ? 0 : 1 ?>">
                                    <button class="btn btn-outline-secondary btn-sm"><?= (int)$ann['is_active'] === 1 ? 'Archive' : 'Activate' ?></button>
                                </form>
                                <form method="post" action="" class="d-inline" onsubmit="return confirm('Delete announcement?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="announcement_id" value="<?= (int)$ann['announcement_id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm">Del</button>
                                </form>
                            </div>
                        </div>
                        <p class="small mb-0 mt-2 text-muted"><?= nl2br(e($ann['body'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
