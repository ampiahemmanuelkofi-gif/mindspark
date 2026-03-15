<?php
/**
 * About Us Manager — Admin Panel
 * Manage Hero, Mission, Core Values, and Team members.
 */
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: /mind/admin/login.php');
    exit;
}

$page_title  = 'About Us — Admin Panel';
$success_msg = '';
$error_msg   = '';

// ── Handle About Settings (Hero, Mission)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'about_settings') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid request token.';
    } else {
        try {
            $keys = ['hero_title', 'hero_subtitle', 'mission_title', 'mission_text', 'mission_text_2', 'promise_text'];
            foreach ($keys as $key) {
                $val = trim($_POST[$key] ?? '');
                $pdo->prepare("INSERT INTO about_settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)")->execute([$key, $val]);
            }
            $success_msg = 'Page content saved.';
        } catch (Exception $e) { $error_msg = 'Save failed: ' . $e->getMessage(); }
    }
}

// ── Handle Core Values
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'about_value') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid request token.';
    } else {
        $val_id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
        $title  = sanitize($_POST['title'] ?? '');
        $icon   = sanitize($_POST['icon'] ?? 'fas fa-star');
        $color  = $_POST['color'] ?? '#0072CE';
        $desc   = trim($_POST['description'] ?? '');
        $sort   = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '') {
            $error_msg = 'Value title is required.';
        } else {
            try {
                if ($val_id > 0) {
                    $pdo->prepare("UPDATE about_values SET title=?,icon=?,color=?,description=?,sort_order=?,is_active=? WHERE id=?")
                        ->execute([$title, $icon, $color, $desc, $sort, $active, $val_id]);
                    $success_msg = 'Core value updated.';
                } else {
                    $pdo->prepare("INSERT INTO about_values (title,icon,color,description,sort_order,is_active) VALUES (?,?,?,?,?,?)")
                        ->execute([$title, $icon, $color, $desc, $sort, $active]);
                    $success_msg = 'Core value added.';
                }
                header('Location: about.php?tab=values&saved=1'); exit;
            } catch (Exception $e) { $error_msg = 'Save failed: ' . $e->getMessage(); }
        }
    }
}

// ── Handle Team Members
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'team_member') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error_msg = 'Invalid request token.';
    } else {
        $edit_id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
        $name    = sanitize($_POST['name'] ?? '');
        $role    = sanitize($_POST['role'] ?? '');
        $bio     = trim($_POST['bio'] ?? '');
        $initial = strtoupper(substr(sanitize($_POST['avatar_initial'] ?? $name), 0, 2));
        $color   = $_POST['color'] ?? '#0072CE';
        $sort    = (int)($_POST['sort_order'] ?? 0);
        $active  = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '') {
            $error_msg = 'Name is required.';
        } else {
            try {
                if ($edit_id > 0) {
                    $pdo->prepare("UPDATE team_members SET name=:n,role=:r,bio=:b,avatar_initial=:i,color=:c,sort_order=:s,is_active=:a WHERE id=:id")
                        ->execute([':n'=>$name,':r'=>$role,':b'=>$bio,':i'=>$initial,':c'=>$color,':s'=>$sort,':a'=>$active,':id'=>$edit_id]);
                    $success_msg = 'Team member updated.';
                } else {
                    $pdo->prepare("INSERT INTO team_members (name,role,bio,avatar_initial,color,sort_order,is_active) VALUES (:n,:r,:b,:i,:c,:s,:a)")
                        ->execute([':n'=>$name,':r'=>$role,':b'=>$bio,':i'=>$initial,':c'=>$color,':s'=>$sort,':a'=>$active]);
                    $success_msg = 'Team member added.';
                }
                header('Location: about.php?tab=team&saved=1'); exit;
            } catch (Exception $e) { $error_msg = 'Save failed: ' . $e->getMessage(); }
        }
    }
}

// ── Handle Quick Actions (Delete/Toggle)
if (isset($_GET['action'], $_GET['id']) && ctype_digit($_GET['id'])) {
    $id = (int)$_GET['id'];
    $tab = $_GET['tab'] ?? 'content';
    try {
        if ($_GET['action'] === 'delete_team') {
            $pdo->prepare("DELETE FROM team_members WHERE id=?")->execute([$id]);
            $success_msg = 'Team member deleted.';
        } elseif ($_GET['action'] === 'toggle_team') {
            $pdo->prepare("UPDATE team_members SET is_active = 1 - is_active WHERE id=?")->execute([$id]);
            $success_msg = 'Status updated.';
        } elseif ($_GET['action'] === 'delete_value') {
            $pdo->prepare("DELETE FROM about_values WHERE id=?")->execute([$id]);
            $success_msg = 'Core value deleted.';
        } elseif ($_GET['action'] === 'toggle_value') {
            $pdo->prepare("UPDATE about_values SET is_active = 1 - is_active WHERE id=?")->execute([$id]);
            $success_msg = 'Status updated.';
        }
    } catch (Exception $e) { $error_msg = 'Action failed: ' . $e->getMessage(); }
}

if (isset($_GET['saved'])) $success_msg = 'Saved successfully.';

// ── Load Data
$settings = $pdo->query("SELECT `key`,`value` FROM about_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$values   = $pdo->query("SELECT * FROM about_values ORDER BY sort_order ASC, id ASC")->fetchAll();
$members  = $pdo->query("SELECT * FROM team_members ORDER BY sort_order ASC, id ASC")->fetchAll();

// Edit state
$edit_team = null;
if (isset($_GET['edit_team']) && ctype_digit($_GET['edit_team'])) {
    $s = $pdo->prepare("SELECT * FROM team_members WHERE id=?"); $s->execute([(int)$_GET['edit_team']]); $edit_team = $s->fetch();
}
$edit_value = null;
if (isset($_GET['edit_value']) && ctype_digit($_GET['edit_value'])) {
    $s = $pdo->prepare("SELECT * FROM about_values WHERE id=?"); $s->execute([(int)$_GET['edit_value']]); $edit_value = $s->fetch();
}

$active_tab = $_GET['tab'] ?? 'content';

include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-info-circle text-primary me-2"></i>About Us Manager</h2>
            <p class="text-muted mb-0">Manage everything on the <a href="/mind/page.php?slug=about" target="_blank" class="text-primary fw-bold">About Us page</a>.</p>
        </div>
        <a href="/mind/page.php?slug=about" target="_blank" class="btn btn-outline-primary">
            <i class="fas fa-external-link-alt me-2"></i>View Live Page
        </a>
    </div>

    <?php if ($success_msg): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4">
        <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error_msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Tabs Nav -->
    <ul class="nav nav-pills gap-2 mb-4 p-1 bg-white rounded-3 shadow-sm d-inline-flex border" id="aboutTabs">
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab==='content'?'active':''; ?>" href="?tab=content">
                <i class="fas fa-file-alt me-2"></i>Page Content
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab==='values'?'active':''; ?>" href="?tab=values">
                <i class="fas fa-gem me-2"></i>Core Values
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $active_tab==='team'?'active':''; ?>" href="?tab=team">
                <i class="fas fa-users me-2"></i>Team Members
            </a>
        </li>
    </ul>

    <div class="tab-content">
        
        <!-- ─── TAB: Page Content (Hero/Mission) ─── -->
        <?php if ($active_tab === 'content'): ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="fw-bold mb-0">Hero & Mission Section</h5>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <?php echo getCsrfField(); ?>
                            <input type="hidden" name="form_type" value="about_settings">
                            
                            <h6 class="text-primary fw-bold mb-3">Hero Section</h6>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Hero Title</label>
                                <input type="text" name="hero_title" class="form-control" value="<?php echo htmlspecialchars($settings['hero_title'] ?? ''); ?>">
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-bold text-uppercase">Hero Subtitle</label>
                                <textarea name="hero_subtitle" class="form-control" rows="2"><?php echo htmlspecialchars($settings['hero_subtitle'] ?? ''); ?></textarea>
                            </div>

                            <hr class="my-4">
                            <h6 class="text-primary fw-bold mb-3">Mission Section</h6>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Mission Title</label>
                                <input type="text" name="mission_title" class="form-control" value="<?php echo htmlspecialchars($settings['mission_title'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Mission Description (Part 1)</label>
                                <textarea name="mission_text" class="form-control" rows="3"><?php echo htmlspecialchars($settings['mission_text'] ?? ''); ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Mission Description (Part 2)</label>
                                <textarea name="mission_text_2" class="form-control" rows="3"><?php echo htmlspecialchars($settings['mission_text_2'] ?? ''); ?></textarea>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-bold text-uppercase">Our Promise (Quote Box)</label>
                                <textarea name="promise_text" class="form-control" rows="3"><?php echo htmlspecialchars($settings['promise_text'] ?? ''); ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary px-5 fw-bold">
                                <i class="fas fa-save me-2"></i>Save Page Content
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="bg-primary bg-opacity-10 rounded-4 p-4 sticky-top text-center" style="top:20px;">
                    <i class="fas fa-lightbulb fa-3x text-primary mb-3"></i>
                    <h5 class="fw-bold">Management Tip</h5>
                    <p class="text-muted small">Update these fields to keep your About page fresh. These changes reflect immediately in the hero and mission sections of the live page.</p>
                </div>
            </div>
        </div>

        <!-- ─── TAB: Core Values ─── -->
        <?php elseif ($active_tab === 'values'): ?>
        <div class="row g-4">
            <!-- Form -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm sticky-top" style="top:20px;">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><?php echo $edit_value ? 'Edit Core Value' : 'Add Core Value'; ?></h6>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <?php echo getCsrfField(); ?>
                            <input type="hidden" name="form_type" value="about_value">
                            <input type="hidden" name="id" value="<?php echo $edit_value['id'] ?? 0; ?>">
                            
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Title</label>
                                <input type="text" name="title" class="form-control" required value="<?php echo htmlspecialchars($edit_value['title'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Icon (FontAwesome)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="<?php echo $edit_value['icon'] ?? 'fas fa-star'; ?>"></i></span>
                                    <input type="text" name="icon" class="form-control" value="<?php echo htmlspecialchars($edit_value['icon'] ?? 'fas fa-star'); ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Icon Color</label>
                                <input type="color" name="color" class="form-control form-control-color w-100" value="<?php echo $edit_value['color'] ?? '#0072CE'; ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Description</label>
                                <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($edit_value['description'] ?? ''); ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Sort Order</label>
                                <input type="number" name="sort_order" class="form-control" value="<?php echo (int)($edit_value['sort_order'] ?? count($values)); ?>">
                            </div>
                            <div class="form-check form-switch mb-4">
                                <input class="form-check-input" type="checkbox" name="is_active" id="valActive" <?php echo (!isset($edit_value) || !empty($edit_value['is_active'])) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="valActive">Visible on page</label>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary fw-bold">Save Value</button>
                                <?php if ($edit_value): ?>
                                <a href="?tab=values" class="btn btn-light border">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- List -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4">Value</th>
                                        <th class="text-center">Order</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($values as $v): ?>
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <div style="width:40px;height:40px;border-radius:10px;background:<?php echo $v['color']; ?>15;color:<?php echo $v['color']; ?>;" class="d-flex align-items-center justify-content-center">
                                                    <i class="<?php echo $v['icon']; ?>"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($v['title']); ?></div>
                                                    <div class="text-muted small"><?php echo htmlspecialchars($v['description']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center small"><?php echo $v['sort_order']; ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-<?php echo $v['is_active']?'success':'secondary'; ?> bg-opacity-10 text-<?php echo $v['is_active']?'success':'secondary'; ?> rounded-pill">
                                                <?php echo $v['is_active']?'Active':'Hidden'; ?>
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="btn-group shadow-sm">
                                                <a href="?tab=values&edit_value=<?php echo $v['id']; ?>" class="btn btn-sm btn-white border"><i class="fas fa-edit text-primary"></i></a>
                                                <a href="?tab=values&action=toggle_value&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-white border"><i class="fas fa-eye<?php echo $v['is_active']?'':'-slash'; ?> text-muted"></i></a>
                                                <a href="?tab=values&action=delete_value&id=<?php echo $v['id']; ?>" class="btn btn-sm btn-white border" onclick="return confirm('Delete value?')"><i class="fas fa-trash text-danger"></i></a>
                                            </div>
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

        <!-- ─── TAB: Team Members ─── -->
        <?php elseif ($active_tab === 'team'): ?>
        <div class="row g-4">
            <!-- Form -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm sticky-top" style="top:20px;">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="fw-bold mb-0"><?php echo $edit_team ? 'Edit Team Member' : 'Add Team Member'; ?></h6>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <?php echo getCsrfField(); ?>
                            <input type="hidden" name="form_type" value="team_member">
                            <input type="hidden" name="id" value="<?php echo $edit_team['id'] ?? 0; ?>">
                            
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Full Name</label>
                                <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($edit_team['name'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Role</label>
                                <input type="text" name="role" class="form-control" value="<?php echo htmlspecialchars($edit_team['role'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Bio</label>
                                <textarea name="bio" class="form-control" rows="3"><?php echo htmlspecialchars($edit_team['bio'] ?? ''); ?></textarea>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-bold text-uppercase">Avatar Initial</label>
                                    <input type="text" name="avatar_initial" class="form-control" maxlength="2" value="<?php echo htmlspecialchars($edit_team['avatar_initial'] ?? ''); ?>">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold text-uppercase">Color</label>
                                    <input type="color" name="color" class="form-control form-control-color w-100" value="<?php echo $edit_team['color'] ?? '#0072CE'; ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-uppercase">Sort Order</label>
                                <input type="number" name="sort_order" class="form-control" value="<?php echo (int)($edit_team['sort_order'] ?? count($members)); ?>">
                            </div>
                            <div class="form-check form-switch mb-4">
                                <input class="form-check-input" type="checkbox" name="is_active" id="teamActive" <?php echo (!isset($edit_team) || !empty($edit_team['is_active'])) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="teamActive">Visible on page</label>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary fw-bold">Save Member</button>
                                <?php if ($edit_team): ?>
                                <a href="?tab=team" class="btn btn-light border">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- List -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4">Member</th>
                                        <th class="text-center">Order</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($members as $m): ?>
                                    <tr>
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <div style="width:40px;height:40px;border-radius:50%;background:<?php echo $m['color']; ?>;color:#fff;" class="d-flex align-items-center justify-content-center fw-bold">
                                                    <?php echo htmlspecialchars($m['avatar_initial'] ?: substr($m['name'],0,1)); ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($m['name']); ?></div>
                                                    <div class="text-muted small"><?php echo htmlspecialchars($m['role']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center small"><?php echo $m['sort_order']; ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-<?php echo $m['is_active']?'success':'secondary'; ?> bg-opacity-10 text-<?php echo $m['is_active']?'success':'secondary'; ?> rounded-pill">
                                                <?php echo $m['is_active']?'Active':'Hidden'; ?>
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="btn-group shadow-sm">
                                                <a href="?tab=team&edit_team=<?php echo $m['id']; ?>" class="btn btn-sm btn-white border"><i class="fas fa-edit text-primary"></i></a>
                                                <a href="?tab=team&action=toggle_team&id=<?php echo $m['id']; ?>" class="btn btn-sm btn-white border"><i class="fas fa-eye<?php echo $m['is_active']?'':'-slash'; ?> text-muted"></i></a>
                                                <a href="?tab=team&action=delete_team&id=<?php echo $m['id']; ?>" class="btn btn-sm btn-white border" onclick="return confirm('Delete member?')"><i class="fas fa-trash text-danger"></i></a>
                                            </div>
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
        <?php endif; ?>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
