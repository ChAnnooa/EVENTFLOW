<?php
// views/admin_users.php
if (!$user || $user['role'] !== 'admin') {
    return;
}

require_once 'backend/get_users.php';
$allUsers = get_all_users();

// Statistics for the header
$totalUsers = count($allUsers);
$adminCount = 0;
$organizerCount = 0;
$joinerCount = 0;

foreach ($allUsers as $u) {
    if ($u['role'] === 'admin') $adminCount++;
    elseif ($u['role'] === 'organizer') $organizerCount++;
    else $joinerCount++;
}

// Pagination & Search Logic
$searchQuery = isset($_GET['q']) ? $_GET['q'] : '';
if (!empty($searchQuery)) {
    $searchLower = strtolower($searchQuery);
    $allUsers = array_filter($allUsers, function($u) use ($searchLower) {
        return strpos(strtolower($u['name']), $searchLower) !== false || 
               strpos(strtolower($u['email']), $searchLower) !== false ||
               strpos(strtolower($u['role']), $searchLower) !== false;
    });
}

$limit = 10;
$totalRecords = count($allUsers);
$totalPages = ceil($totalRecords / $limit);
$currentPage = isset($_GET['p']) ? max(1, min($totalPages, intval($_GET['p']))) : 1;
if ($totalPages == 0) $currentPage = 1; // Handle empty search
$offset = ($currentPage - 1) * $limit;
$pagedUsers = array_slice($allUsers, $offset, $limit);

// Build search parameter for links
$searchParam = !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '';
?>

<style>
    /* Direct override for extreme table compaction */
    #usersTable .table > :not(caption) > * > * {
        padding: 20px !important; /* Set to exactly 20px as requested */
        line-height: 1.2;
    }
    #usersTable thead th {
        padding: 20px !important;
        font-weight: 800 !important;
        letter-spacing: 0.05em;
    }
    .user-name {
        font-size: 0.95rem !important; /* Larger and bold as per screenshot */
        margin-left: 0 !important;
    }
    .user-email {
        font-size: 0.85rem !important;
        opacity: 0.9;
    }
    .role-badge {
        font-size: 0.65rem !important;
        padding: 3px 10px !important;
        letter-spacing: 0.02em;
    }
    .joined-date {
        font-size: 0.85rem !important;
        opacity: 0.9;
    }
</style>

<div class="animate slideIn">
    <div class="row mb-2">
        <div class="col-12">
            <h4 class="fw-bold mb-0 d-flex align-items-center text-white">
                <i class="bi bi-people-fill me-2 text-primary"></i> User Management
            </h4>
            <div class="d-flex align-items-center mt-2">
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-20 px-3 py-2 rounded-pill x-small fw-bold">
                    <i class="bi bi-shield-check me-1"></i> Admin Console
                </span>
                <p class="text-secondary small mb-0 ms-3">Track platform members and roles</p>
            </div>
        </div>
    </div>

    <!-- Stats Row -->
    <div class="row g-2 mb-3 text-white">
        <div class="col-md-3 col-sm-6 animate slideIn" style="animation-delay: 0.1s">
            <div class="glass-card p-3 d-flex align-items-center h-100">
                <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-person-lines-fill text-primary fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0"><?= $totalUsers ?></h3>
                    <p class="text-secondary small mb-0">Total Users</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 animate slideIn" style="animation-delay: 0.2s">
            <div class="glass-card p-3 d-flex align-items-center h-100">
                <div class="bg-success bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-calendar-star text-success fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0"><?= $organizerCount ?></h3>
                    <p class="text-secondary small mb-0">Organizers</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 animate slideIn" style="animation-delay: 0.3s">
            <div class="glass-card p-3 d-flex align-items-center h-100">
                <div class="bg-info bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-person-walking text-info fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0"><?= $joinerCount ?></h3>
                    <p class="text-secondary small mb-0">Joiners</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 animate slideIn" style="animation-delay: 0.4s">
            <div class="glass-card p-3 d-flex align-items-center h-100">
                <div class="bg-danger bg-opacity-10 p-3 rounded-circle me-3">
                    <i class="bi bi-shield-lock text-danger fs-3"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0"><?= $adminCount ?></h3>
                    <p class="text-secondary small mb-0">Admins</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Users Table -->
    <div class="row animate slideIn" style="animation-delay: 0.5s">
        <div class="col-12">
            <div class="glass-card p-0 overflow-hidden border-0 shadow-lg" style="background: rgba(15, 23, 42, 0.4);">
                <div class="p-2 px-3 border-bottom border-white border-opacity-10 d-flex justify-content-between align-items-center">
                    <form action="index.php" method="GET" class="input-group" style="max-width: 300px;">
                        <input type="hidden" name="view" value="admin_users">
                        <span class="input-group-text bg-dark border-secondary border-opacity-25 text-primary border-end-0">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="q" id="userSearchInput" class="form-control bg-dark border-secondary border-opacity-25 text-white border-start-0 shadow-none ps-2" placeholder="Search across all pages..." value="<?= htmlspecialchars($searchQuery) ?>">
                    </form>
                </div>
                <div class="table-responsive" id="usersTable">
                    <table class="table table-dark table-hover mb-0 align-middle" style="background: transparent;">
                        <thead>
                            <tr style="border-bottom: 2px solid rgba(255,255,255,0.05); height: 26px;">
                                <th scope="col" class="px-2 py-0 align-middle text-secondary x-small text-uppercase tracking-wider border-0" style="font-size: 0.6rem; opacity: 0.7;">User</th>
                                <th scope="col" class="px-2 py-0 align-middle text-secondary x-small text-uppercase tracking-wider border-0" style="font-size: 0.6rem; opacity: 0.7;">Email</th>
                                <th scope="col" class="px-2 py-0 align-middle text-secondary x-small text-uppercase tracking-wider border-0" style="font-size: 0.6rem; opacity: 0.7;">Role</th>
                                <th scope="col" class="text-end px-2 py-0 align-middle text-secondary x-small text-uppercase tracking-wider border-0" style="font-size: 0.6rem; opacity: 0.7;">Joined</th>
                                <th scope="col" class="text-end px-2 py-0 align-middle text-secondary x-small text-uppercase tracking-wider border-0" style="width: 70px; font-size: 0.6rem; opacity: 0.7;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <?php if (empty($pagedUsers)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-secondary">
                                        <i class="bi bi-inbox fs-2 mb-2 d-block opacity-50"></i>
                                        No users found.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pagedUsers as $index => $u): 
                                    // Determine role badge style
                                    $roleClass = "bg-secondary";
                                    $roleText = ucfirst($u['role']);
                                    if ($u['role'] === 'admin') {
                                        $roleClass = "bg-danger";
                                    } elseif ($u['role'] === 'organizer') {
                                        $roleClass = "bg-success";
                                    } elseif ($u['role'] === 'joiner') {
                                        $roleClass = "bg-info";
                                    }
                                    
                                    $avatar = !empty($u['profile_pic']) ? htmlspecialchars($u['profile_pic']) : 'https://ui-avatars.com/api/?name=' . urlencode($u['name']) . '&background=random';
                                ?>
                                    <tr class="user-row border-bottom border-white border-opacity-5 transition hover-scale-subtle">
                                        <td class="px-2 py-0 align-middle border-0">
                                            <div class="d-flex align-items-center py-1">
                                                <img src="<?= $avatar ?>" class="rounded-circle me-1 border border-secondary border-opacity-25" width="20" height="20" style="object-fit:cover">
                                                <h6 class="mb-0 text-white fw-bold user-name"><?= htmlspecialchars($u['name']) ?></h6>
                                            </div>
                                        </td>
                                        <td class="px-2 py-0 align-middle border-0">
                                            <span class="text-secondary user-email"><?= htmlspecialchars($u['email']) ?></span>
                                        </td>
                                        <td class="px-2 py-0 align-middle border-0">
                                            <span class="badge <?= $roleClass ?> text-dark px-2 rounded-pill border border-dark border-opacity-10 fw-bold role-badge"><?= $roleText ?></span>
                                        </td>
                                        <td class="text-end px-2 py-0 align-middle border-0">
                                            <span class="text-secondary joined-date"><?= date('M d, y', strtotime($u['created_at'])) ?></span>
                                        </td>
                                        <td class="text-end px-2 py-0 align-middle border-0">
                                            <div class="d-flex justify-content-end gap-1">
                                                <a href="index.php?view=admin_users&modal=edit_user&userId=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary border-0 shadow-none hover-white p-1" title="Edit User">
                                                    <i class="bi bi-pencil" style="font-size: 0.75rem;"></i>
                                                </a>
                                                <?php if ($u['id'] !== $user['id']): ?>
                                                <form action="backend/user_actions.php" method="POST" class="m-0" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger border-0 shadow-none p-1" title="Delete User">
                                                        <i class="bi bi-trash" style="font-size: 0.75rem;"></i>
                                                    </button>
                                                </form>
                                                <?php else: ?>
                                                    <!-- Optional spacing to keep alignment if needed, or disable the delete button for themselves -->
                                                    <button type="button" class="btn btn-sm btn-outline-secondary border-0 shadow-none p-1 disabled" title="Cannot delete yourself">
                                                        <i class="bi bi-trash" style="font-size: 0.75rem;"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination Controls -->
                <?php if ($totalPages > 1): ?>
                <div class="px-3 py-3 border-top border-white border-opacity-10 d-flex flex-column align-items-center bg-dark bg-opacity-25">
                    <nav aria-label="Table navigation" class="mb-2">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= ($currentPage <= 1) ? 'disabled' : '' ?>">
                                <a class="page-link bg-transparent border-secondary border-opacity-25 text-secondary" href="index.php?view=admin_users&p=<?= $currentPage - 1 ?><?= $searchParam ?>" tabindex="-1">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= ($i == $currentPage) ? 'active' : '' ?>">
                                    <a class="page-link <?= ($i == $currentPage) ? 'bg-primary border-primary' : 'bg-transparent border-secondary border-opacity-25 text-secondary' ?>" href="index.php?view=admin_users&p=<?= $i ?><?= $searchParam ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= ($currentPage >= $totalPages) ? 'disabled' : '' ?>">
                                <a class="page-link bg-transparent border-secondary border-opacity-25 text-secondary" href="index.php?view=admin_users&p=<?= $currentPage + 1 ?><?= $searchParam ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                    <p class="text-secondary x-small mb-0">
                        Showing <span class="text-white"><?= $offset + 1 ?></span> to <span class="text-white"><?= min($offset + $limit, $totalRecords) ?></span> of <span class="text-white"><?= $totalRecords ?></span> users
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Search input auto-submit (optional but nice)
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('userSearchInput');
    if (searchInput) {
        let timeout = null;
        searchInput.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                this.form.submit();
            }, 800);
        });
        
        // Put cursor at end of input on focus
        const val = searchInput.value;
        searchInput.value = '';
        searchInput.value = val;
        searchInput.focus();
    }
});
</script>

<?php if (isset($_GET['modal']) && $_GET['modal'] === 'edit_user' && isset($_GET['userId'])): 
    // Fetch the specific user data to edit
    $editUserId = intval($_GET['userId']);
    $editUser = null;
    foreach ($allUsers as $u) {
        if ($u['id'] == $editUserId) {
            $editUser = $u;
            break;
        }
    }
    
    if ($editUser):
?>
<div class="modal modal-logic fade show" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true" style="display: block;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card border border-white border-opacity-10 shadow-2xl">
            <div class="modal-header border-bottom border-white border-opacity-10 d-flex align-items-center">
                <a href="index.php?view=admin_users" class="btn-close btn-close-white shadow-none ms-0 me-3"></a>
                <h5 class="modal-title text-white fw-bold mb-0" id="editUserModalLabel">
                    <i class="bi bi-person-gear text-primary me-2"></i> Edit User
                </h5>
            </div>
            <div class="modal-body p-4">
                <form action="backend/user_actions.php" method="POST">
                    <input type="hidden" name="action" value="edit_user">
                    <input type="hidden" name="user_id" value="<?= $editUser['id'] ?>">
                    
                    <div class="mb-3">
                        <label for="editName" class="form-label text-secondary small fw-bold">Full Name</label>
                        <input type="text" class="form-control bg-dark border-secondary border-opacity-25 text-white shadow-none" id="editName" name="name" value="<?= htmlspecialchars($editUser['name']) ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editEmail" class="form-label text-secondary small fw-bold">Email Address</label>
                        <input type="email" class="form-control bg-dark border-secondary border-opacity-25 text-white shadow-none" id="editEmail" name="email" value="<?= htmlspecialchars($editUser['email']) ?>" required>
                    </div>
                    
                    <div class="mb-4">
                        <label for="editRole" class="form-label text-secondary small fw-bold">Role</label>
                        <select class="form-select bg-dark border-secondary border-opacity-25 text-white shadow-none" id="editRole" name="role" required>
                            <option value="joiner" <?= $editUser['role'] === 'joiner' ? 'selected' : '' ?>>Joiner</option>
                            <option value="organizer" <?= $editUser['role'] === 'organizer' ? 'selected' : '' ?>>Organizer</option>
                            <option value="admin" <?= $editUser['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                        <?php if ($editUser['id'] === $user['id']): ?>
                        <div class="form-text text-warning mt-2" style="font-size: 0.75rem;">
                            <i class="bi bi-exclamation-triangle"></i> Warning: Changing your own role may restrict your access.
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="d-grid mt-2">
                        <button type="submit" class="btn btn-primary rounded-pill fw-bold py-2 shadow-sm">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
    // No JS show() needed because of .modal-logic CSS in index.php
    // We only keep the redirect on close if needed, but the X link already goes to index.php?view=admin_users
</script>
<?php endif; endif; ?>
