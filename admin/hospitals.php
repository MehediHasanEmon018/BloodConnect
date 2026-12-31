<?php
require __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;

    if ($action === 'save') {
        // optional new photo -> resized file under uploads/hospitals
        [$okImg, $photo] = bc_image_from_request('photo', 'hospitals');
        if (!$okImg) {
            admin_flash('Photo: ' . $photo, 'err');
            $_SESSION['admin_form'] = $_POST;
            admin_redirect('hospitals.php?' . ($id ? 'edit=' . $id : 'new=1'));
        }
        $res = bc_admin_hospital_save($conn, $_POST, $id, $ADMIN_ID, $photo);
        if ($res[0]) admin_finish([true, ''], 'hospitals.php', $id ? 'Hospital updated.' : 'Hospital added.');
        bc_delete_upload($photo);
        admin_flash($res[1], 'err');
        $_SESSION['admin_form'] = $_POST;
        admin_redirect('hospitals.php?' . ($id ? 'edit=' . $id : 'new=1'));
    }
    if ($action === 'delete' && $id) admin_finish(bc_admin_hospital_delete($conn, $id, $ADMIN_ID), 'hospitals.php');
    admin_redirect('hospitals.php');
}

if (isset($_GET['new']) || isset($_GET['edit'])) {
    $id = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
    $hs = ['name' => '', 'location' => '', 'type' => 'Private', 'status' => 'open', 'status_label' => 'Open', 'rating' => '',
           'description' => '', 'blood_groups' => '', 'phone' => '', 'photo' => '', 'lat' => '', 'lng' => ''];
    if ($id) {
        $s = $conn->prepare("SELECT * FROM hospitals WHERE id = ?");
        $s->bind_param("i", $id);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        if (!$row) { admin_flash('Hospital not found.', 'err'); admin_redirect('hospitals.php'); }
        $hs = $row;
    }
    if (!empty($_SESSION['admin_form'])) { $hs = array_merge($hs, $_SESSION['admin_form']); unset($_SESSION['admin_form']); }
    $groups = is_array($hs['blood_groups']) ? $hs['blood_groups'] : array_map('trim', explode(',', (string)$hs['blood_groups']));
    $phone = preg_replace('/^tel:/i', '', (string)$hs['phone']);

    admin_header($id ? 'Edit hospital' : 'New hospital', 'hospitals');
    ?>
    <h1><?php echo $id ? 'Edit hospital' : 'New partner hospital'; ?></h1>
    <form method="post" enctype="multipart/form-data" class="card">
        <?php echo bc_csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?php echo $id ?: ''; ?>">
        <div class="form">
            <label class="wide">Name <input name="name" required maxlength="150" value="<?php echo h($hs['name']); ?>"></label>
            <label>Location <input name="location" maxlength="150" value="<?php echo h($hs['location']); ?>"></label>
            <label>Type <?php echo admin_select('type', ['Government', 'Private'], $hs['type'], true); ?></label>
            <label>Status <?php echo admin_select('status', ['open' => 'Open', 'emergency' => 'Emergency', 'closed' => 'Closed'], $hs['status']); ?></label>
            <label>Status label (shown on the card) <input name="status_label" maxlength="50" value="<?php echo h($hs['status_label']); ?>"></label>
            <label>Rating (0-5) <input name="rating" inputmode="decimal" maxlength="4" value="<?php echo h($hs['rating']); ?>"></label>
            <label>Phone <input name="phone" maxlength="30" placeholder="+880 821-000000" value="<?php echo h($phone); ?>"></label>
            <label>Latitude <input name="lat" inputmode="decimal" value="<?php echo h((string)$hs['lat']); ?>"></label>
            <label>Longitude <input name="lng" inputmode="decimal" value="<?php echo h((string)$hs['lng']); ?>"></label>
            <label class="wide">Description <textarea name="description" maxlength="2000"><?php echo h($hs['description']); ?></textarea></label>
            <label class="wide checks">Blood groups usually in stock:
                <?php foreach (BC_GROUPS as $g): ?>
                    <span><input type="checkbox" name="blood_groups[]" value="<?php echo h($g); ?>" <?php echo in_array($g, $groups, true) ? 'checked' : ''; ?>> <?php echo h($g); ?></span>
                <?php endforeach; ?>
            </label>
            <label>Photo (JPG/PNG/WebP, resized automatically)
                <input type="file" name="photo" accept="image/*">
            </label>
            <?php if (!empty($hs['photo'])): ?>
                <div><img class="thumb" style="width:120px;height:80px" src="<?php echo h(bc_media_url($hs['photo'], '', '../')); ?>" alt="" onerror="this.style.display='none'"><br>
                <span class="muted"><?php echo h($hs['photo']); ?></span></div>
            <?php endif; ?>
        </div>
        <div class="actions">
            <button class="btn primary" type="submit"><?php echo $id ? 'Save changes' : 'Add hospital'; ?></button>
            <a class="btn" href="hospitals.php">Cancel</a>
        </div>
    </form>
    <?php
    admin_footer();
    exit;
}

$cards = bc_hospital_cards($conn);
admin_header('Hospitals', 'hospitals');
?>
<h1>Partner hospitals <span class="muted" style="font-weight:400">(<?php echo count($cards); ?>)</span></h1>
<div class="tools"><span class="spacer"></span><a class="btn primary" href="hospitals.php?new=1">+ Add hospital</a></div>
<table>
    <tr><th></th><th>Name</th><th>Type</th><th>Status</th><th>Groups</th><th class="num">Active requests</th><th class="num">Donations</th><th></th></tr>
    <?php foreach ($cards as $c): ?>
    <tr>
        <td><img class="thumb" src="<?php echo h('../' . $c['photo']); ?>" alt="" onerror="this.style.visibility='hidden'"></td>
        <td><b><?php echo h($c['name']); ?></b><br><span class="muted"><?php echo h($c['location']); ?></span></td>
        <td><?php echo h($c['type']); ?></td>
        <td><span class="pill <?php echo $c['status'] === 'emergency' ? 'red' : ($c['status'] === 'closed' ? '' : 'green'); ?>"><?php echo h($c['statusLabel']); ?></span></td>
        <td><?php echo h(implode(', ', $c['bloodGroups'])); ?></td>
        <td class="num"><?php echo $c['activeRequests']; ?></td>
        <td class="num"><?php echo $c['donations']; ?></td>
        <td style="white-space:nowrap">
            <a class="btn" href="hospitals.php?edit=<?php echo $c['id']; ?>">Edit</a>
            <?php echo admin_post_button('delete', ['id' => $c['id']], 'Delete', 'danger', 'Delete ' . $c['name'] . '?'); ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$cards): ?><tr><td colspan="8" class="muted">No hospitals yet.</td></tr><?php endif; ?>
</table>
<?php admin_footer();
