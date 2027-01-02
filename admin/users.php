<?php
require __DIR__ . '/_layout.php';

/** Keep the auto-created donor listing in step with "Available to donate" (as api/toggle_donor.php does). */
function admin_sync_donor_post(mysqli $conn, int $userId): void {
    $s = $conn->prepare("SELECT blood_group, phone, division, district, available_to_donate FROM users WHERE id = ?");
    $s->bind_param("i", $userId);
    $s->execute();
    $u = $s->get_result()->fetch_assoc();
    if (!$u) return;

    $marker = "Available to donate blood. (auto-listed from profile)";
    $location = trim($u['division'] . ($u['division'] && $u['district'] ? ', ' : '') . $u['district']);

    $e = $conn->prepare("SELECT id FROM posts WHERE user_id = ? AND description = ? LIMIT 1");
    $e->bind_param("is", $userId, $marker);
    $e->execute();
    $post = $e->get_result()->fetch_assoc();

    if (!$u['available_to_donate']) {
        if ($post) {
            $d = $conn->prepare("DELETE FROM posts WHERE id = ?");
            $d->bind_param("i", $post['id']);
            $d->execute();
        }
    } elseif ($post) {
        $p = $conn->prepare("UPDATE posts SET blood_group=?, location=?, contact=? WHERE id=?");
        $p->bind_param("sssi", $u['blood_group'], $location, $u['phone'], $post['id']);
        $p->execute();
    } else {
        $p = $conn->prepare("INSERT INTO posts (user_id, post_type, blood_group, hospital, location, contact, urgency, description, emergency)
                             VALUES (?, 'Blood Available', ?, '', ?, ?, 'Normal', ?, 0)");
        $p->bind_param("issss", $userId, $u['blood_group'], $location, $u['phone'], $marker);
        $p->execute();
    }
}

// ---------------- actions (POST only; CSRF checked in includes/auth.php) ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
    $back = 'users.php' . (!empty($_POST['back']) && preg_match('/^\?[\w=&%+.-]*$/', $_POST['back']) ? $_POST['back'] : '');

    if ($action === 'save') {
        $res = bc_admin_user_save($conn, $_POST, $id, $ADMIN_ID);
        if ($res[0]) admin_sync_donor_post($conn, (int)$res[1]);
        if ($res[0]) admin_finish([true, ''], 'users.php?edit=' . $res[1], $id ? 'User updated.' : 'User created.');
        admin_flash($res[1], 'err');
        $_SESSION['admin_form'] = $_POST;                 // keep what was typed
        unset($_SESSION['admin_form']['password']);       // never keep the password
        admin_redirect('users.php?' . ($id ? 'edit=' . $id : 'new=1'));
    }
    if ($action === 'delete' && $id) admin_finish(bc_admin_user_delete($conn, $id, $ADMIN_ID), $back);
    admin_redirect('users.php');
}

// ---------------- create / edit form ----------------
if (isset($_GET['new']) || isset($_GET['edit'])) {
    $id = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
    $u = ['name' => '', 'email' => '', 'phone' => '', 'blood_group' => '', 'gender' => '', 'dob' => '', 'division' => '', 'district' => '',
          'last_donation' => '', 'role' => 'user', 'available_to_donate' => 0];
    if ($id) {
        $s = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $s->bind_param("i", $id);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        if (!$row) { admin_flash('User not found.', 'err'); admin_redirect('users.php'); }
        $u = $row;
    }
    if (!empty($_SESSION['admin_form'])) { $u = array_merge($u, $_SESSION['admin_form']); unset($_SESSION['admin_form']); }

    admin_header($id ? 'Edit user' : 'New user', 'users');
    ?>
    <h1><?php echo $id ? 'Edit user #' . $id : 'New user'; ?></h1>
    <form method="post" class="card">
        <?php echo bc_csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?php echo $id ?: ''; ?>">
        <div class="form">
            <label>Full name <input name="name" required maxlength="120" value="<?php echo h($u['name']); ?>"></label>
            <label>E-mail <input name="email" type="email" required maxlength="150" value="<?php echo h($u['email']); ?>"></label>
            <label>Phone <input name="phone" required maxlength="30" value="<?php echo h($u['phone']); ?>"></label>
            <label>Blood group <?php echo admin_select('blood_group', BC_GROUPS, $u['blood_group'], true); ?></label>
            <label>Gender <?php echo admin_select('gender', ['Male', 'Female', 'Other'], $u['gender'], true); ?></label>
            <label>Date of birth <input name="dob" type="date" required value="<?php echo h($u['dob']); ?>"></label>
            <label>Division <input name="division" required maxlength="80" value="<?php echo h($u['division']); ?>"></label>
            <label>District <input name="district" required maxlength="80" value="<?php echo h($u['district']); ?>"></label>
            <label>Last donation <input name="last_donation" type="date" value="<?php echo h($u['last_donation']); ?>"></label>
            <label>Role <?php echo admin_select('role', ['user' => 'User', 'admin' => 'Admin'], $u['role']); ?></label>
            <label><?php echo $id ? 'New password (leave empty to keep)' : 'Password (min 8 characters)'; ?>
                <input name="password" type="password" autocomplete="new-password" <?php echo $id ? '' : 'required minlength="8"'; ?>></label>
            <label class="checks">
                <span><input type="checkbox" name="available_to_donate" value="1" <?php echo !empty($u['available_to_donate']) ? 'checked' : ''; ?>> Available to donate</span>
            </label>
        </div>
        <div class="actions">
            <button class="btn primary" type="submit"><?php echo $id ? 'Save changes' : 'Create user'; ?></button>
            <a class="btn" href="users.php">Cancel</a>
        </div>
    </form>
    <?php if ($id): ?>
        <h2>Danger zone</h2>
        <div class="card"><?php echo admin_post_button('delete', ['id' => $id], 'Delete this user and all their posts, requests and messages', 'danger',
            'Delete this user permanently? This cannot be undone.'); ?></div>
    <?php endif;
    admin_footer();
    exit;
}

// ---------------- list ----------------
$q = trim($_GET['q'] ?? '');
$bg = $_GET['bg'] ?? '';
$role = $_GET['role'] ?? '';
$where = ['1=1']; $types = ''; $params = [];
if ($q !== '')                       { $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)'; $like = "%$q%"; array_push($params, $like, $like, $like); $types .= 'sss'; }
if (in_array($bg, BC_GROUPS, true))  { $where[] = 'blood_group = ?'; $params[] = $bg; $types .= 's'; }
if ($role === 'admin')               { $where[] = "role = 'admin'"; }
$w = implode(' AND ', $where);

$c = $conn->prepare("SELECT COUNT(*) FROM users WHERE $w");
if ($types) $c->bind_param($types, ...$params);
$c->execute();
$total = (int)$c->get_result()->fetch_row()[0];
[$page, $pages, $offset] = admin_page($total, 25);

$s = $conn->prepare("SELECT id, name, email, phone, blood_group, district, photo, role, available_to_donate, created_at
                     FROM users WHERE $w ORDER BY id DESC LIMIT 25 OFFSET $offset");
if ($types) $s->bind_param($types, ...$params);
$s->execute();
$users = $s->get_result()->fetch_all(MYSQLI_ASSOC);
$back = '?' . http_build_query($_GET);

admin_header('Users', 'users');
?>
<h1>Users <span class="muted" style="font-weight:400">(<?php echo $total; ?>)</span></h1>
<form class="tools" method="get">
    <input name="q" placeholder="Name, e-mail or phone" value="<?php echo h($q); ?>">
    <?php echo admin_select('bg', BC_GROUPS, $bg, true, 'All groups'); ?>
    <?php echo admin_select('role', ['admin' => 'Admins'], $role, true, 'Everyone'); ?>
    <button class="btn" type="submit">Filter</button>
    <span class="spacer"></span>
    <a class="btn primary" href="users.php?new=1">+ New user</a>
</form>
<table>
    <tr><th></th><th>Name</th><th>E-mail / phone</th><th>Group</th><th>District</th><th>Donor</th><th>Joined</th><th></th></tr>
    <?php foreach ($users as $u): ?>
    <tr>
        <td><img class="thumb" src="<?php echo h(bc_media_url($u['photo'], '../images/user.png', '../')); ?>" alt="" onerror="this.style.visibility='hidden'"></td>
        <td><?php echo h($u['name']); ?> <?php if ($u['role'] === 'admin'): ?><span class="pill amber">admin</span><?php endif; ?></td>
        <td><?php echo h($u['email']); ?><br><span class="muted"><?php echo h($u['phone']); ?></span></td>
        <td><b><?php echo h($u['blood_group']); ?></b></td>
        <td><?php echo h($u['district']); ?></td>
        <td>
            <?php echo $u['available_to_donate'] ? '<span class="pill green">available</span>' : '<span class="muted">—</span>'; ?>
        </td>
        <td class="muted"><?php echo h(substr($u['created_at'], 0, 10)); ?></td>
        <td style="white-space:nowrap">
            <a class="btn" href="users.php?edit=<?php echo (int)$u['id']; ?>">Edit</a>
            <?php if ((int)$u['id'] !== $ADMIN_ID): ?>
                <?php echo admin_post_button('delete', ['id' => $u['id'], 'back' => $back], 'Delete', 'danger', 'Delete ' . $u['email'] . ' permanently?'); ?>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="8" class="muted">No users match.</td></tr><?php endif; ?>
</table>
<?php echo admin_pager($page, $pages); admin_footer();
