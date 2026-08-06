<?php
/**
 * FitTrack - Member Directory & Search
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once PATH_INCLUDES . '/auth_guard.php';
require_once PATH_CLASSES . '/Member.php';

requireRole(['Admin', 'Receptionist']);

$pageTitle = 'Member Directory';
$activePage = 'members';

// Filters & Pagination
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$members = Member::search($search, $status, $limit, $offset);
$totalMembers = Member::countSearch($search, $status);
$totalPages = ceil($totalMembers / $limit);

// Quick Stats
$totalActive = (int) Database::fetchColumn("SELECT COUNT(*) FROM members WHERE status = 'Active'");
$totalExpired = (int) Database::fetchColumn("SELECT COUNT(*) FROM members WHERE status = 'Expired'");
$totalInactive = (int) Database::fetchColumn("SELECT COUNT(*) FROM members WHERE status = 'Inactive'");
$newThisMonth = (int) Database::fetchColumn("SELECT COUNT(*) FROM members WHERE joined_date >= :m", [':m' => date('Y-m-01')]);

$flash = getFlash();

require_once PATH_INCLUDES . '/header.php';
require_once PATH_INCLUDES . '/sidebar.php';
?>

<div class="main-wrapper">
    <?php require_once PATH_INCLUDES . '/navbar.php'; ?>

    <main class="page-content">
        <!-- Page Header -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h3 class="fw-bold mb-1">Member Directory</h3>
                <p class="text-secondary mb-0">Manage registered gym members, active plans, subscription expiries, and health records.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>/views/members/create.php" class="btn btn-primary-custom">
                    <i class="fa-solid fa-user-plus me-1"></i> Add New Member
                </a>
            </div>
        </div>

        <!-- Flash Message -->
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show d-flex align-items-center mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2 fs-5"></i>
                <div><?= e($flash['message']) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Stat Highlights Row -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">Active Members</span>
                    <h3 class="fw-bold text-success mb-0"><?= $totalActive ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">Expired / Overdue</span>
                    <h3 class="fw-bold text-warning mb-0"><?= $totalExpired ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">New This Month</span>
                    <h3 class="fw-bold text-primary mb-0"><?= $newThisMonth ?></h3>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-custom p-3">
                    <span class="text-muted small fw-medium">Total Registered</span>
                    <h3 class="fw-bold text-dark mb-0"><?= ($totalActive + $totalExpired + $totalInactive) ?></h3>
                </div>
            </div>
        </div>

        <!-- Filters & Search Bar Card (Search Left, Filter Right) -->
        <div class="card card-custom p-3 mb-4">
            <form action="<?= BASE_URL ?>/views/members/index.php" method="GET" class="row g-2 align-items-center justify-content-between">
                <div class="col-12 col-md-6 col-lg-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" class="form-control form-control-custom border-start-0 ps-0" name="search" value="<?= e($search) ?>" placeholder="Search name, code, NIC, phone, email...">
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-5 d-flex justify-content-md-end align-items-center gap-2">
                    <select class="form-select form-select-custom" style="max-width: 200px;" name="status" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="Active" <?= ($status === 'Active') ? 'selected' : '' ?>>Active Members</option>
                        <option value="Expired" <?= ($status === 'Expired') ? 'selected' : '' ?>>Expired Members</option>
                        <option value="Inactive" <?= ($status === 'Inactive') ? 'selected' : '' ?>>Inactive Members</option>
                        <option value="Banned" <?= ($status === 'Banned') ? 'selected' : '' ?>>Banned Members</option>
                    </select>

                    <button type="submit" class="btn btn-primary-custom px-3">Filter</button>
                    <?php if (!empty($search) || !empty($status)): ?>
                        <a href="<?= BASE_URL ?>/views/members/index.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Members Table Card -->
        <div class="card card-custom overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Member</th>
                            <th>Contact Info</th>
                            <th>Active Plan</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Balance</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($members)): ?>
                            <?php foreach ($members as $m): 
                                $statusBadge = 'bg-success-subtle text-success';
                                if ($m['status'] === 'Expired') $statusBadge = 'bg-warning-subtle text-warning-emphasis';
                                if ($m['status'] === 'Inactive') $statusBadge = 'bg-secondary-subtle text-secondary';
                                if ($m['status'] === 'Banned') $statusBadge = 'bg-danger-subtle text-danger';

                                $photoUrl = BASE_URL . '/assets/img/avatar.svg';
                                if (!empty($m['profile_photo']) && $m['profile_photo'] !== 'default_member.png' && file_exists(PATH_UPLOADS . '/members/' . $m['profile_photo'])) {
                                    $photoUrl = BASE_URL . '/uploads/members/' . $m['profile_photo'];
                                }
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= $photoUrl ?>" alt="Avatar" class="rounded-circle border" style="width: 42px; height: 42px; object-fit: cover;">
                                        <div>
                                            <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $m['id'] ?>" class="fw-bold text-dark text-decoration-none">
                                                <?= e($m['first_name'] . ' ' . $m['last_name']) ?>
                                            </a>
                                            <div class="small text-muted font-monospace"><?= e($m['member_code']) ?> &bull; <?= e($m['gender']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="small">
                                        <div><i class="fa-solid fa-phone text-muted me-1"></i> <?= e($m['phone']) ?></div>
                                        <div class="text-muted"><i class="fa-solid fa-envelope text-muted me-1"></i> <?= e($m['email']) ?></div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($m['plan_name'])): ?>
                                        <span class="badge bg-primary-subtle text-primary fw-medium"><?= e($m['plan_name']) ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">No Active Plan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($m['end_date'])): ?>
                                        <div class="small fw-semibold <?= (strtotime($m['end_date']) < time()) ? 'text-danger' : 'text-dark' ?>">
                                            <?= date('M d, Y', strtotime($m['end_date'])) ?>
                                        </div>
                                        <small class="text-muted">
                                            <?= (strtotime($m['end_date']) < time()) ? 'Expired' : 'Expires in ' . ceil((strtotime($m['end_date']) - time()) / 86400) . ' days' ?>
                                        </small>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $statusBadge ?> px-2 py-1"><?= e($m['status']) ?></span>
                                </td>
                                <td>
                                    <?php if (isset($m['balance_amount']) && $m['balance_amount'] > 0): ?>
                                        <span class="badge bg-danger-subtle text-danger fw-bold">LKR <?= number_format($m['balance_amount'], 0) ?> Due</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success">Paid</span>
                                    <?php endif; ?>
                                </td>
                                 <td class="text-end pe-4">
                                     <div class="btn-group btn-group-sm">
                                         <a href="<?= BASE_URL ?>/views/members/card.php?id=<?= $m['id'] ?>" class="btn btn-outline-dark" title="Print Member ID Card / Pass" target="_blank">
                                             <i class="fa-solid fa-id-card"></i>
                                         </a>
                                         <a href="<?= BASE_URL ?>/views/members/view.php?id=<?= $m['id'] ?>" class="btn btn-outline-secondary" title="View 360 Profile">
                                             <i class="fa-solid fa-eye"></i>
                                         </a>
                                         <a href="<?= BASE_URL ?>/views/members/edit.php?id=<?= $m['id'] ?>" class="btn btn-outline-secondary" title="Edit Member">
                                             <i class="fa-solid fa-pen-to-square"></i>
                                         </a>
                                         <a href="<?= BASE_URL ?>/views/memberships/assign.php?member_id=<?= $m['id'] ?>" class="btn btn-outline-primary" title="Renew / Change Plan">
                                             <i class="fa-solid fa-rotate"></i>
                                         </a>
                                     </div>
                                 </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-users-slash fs-2 mb-2 d-block opacity-50"></i>
                                    No members found matching your search criteria.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            <?php if ($totalPages > 1): ?>
                <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3">
                    <small class="text-muted">Showing <?= min($offset + 1, $totalMembers) ?> to <?= min($offset + $limit, $totalMembers) ?> of <?= $totalMembers ?> members</small>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                <a class="page-link" href="?search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&page=<?= $page - 1 ?>">Previous</a>
                            </li>
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <li class="page-item <?= ($p == $page) ? 'active' : '' ?>">
                                    <a class="page-link" href="?search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&page=<?= $p ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                <a class="page-link" href="?search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&page=<?= $page + 1 ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require_once PATH_INCLUDES . '/footer.php'; ?>
</div>
