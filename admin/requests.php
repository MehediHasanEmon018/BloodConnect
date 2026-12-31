<?php
require __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
    $back = 'requests.php' . (!empty($_POST['back']) && preg_match('/^\?[\w=&%+.-]*$/', $_POST['back']) ? $_POST['back'] : '');

    if ($action === 'save') {
        $res = bc_admin_request_save($conn, $_POST, $id, $ADMIN_ID);
        if ($res[0]) admin_finish([true, ''], 'requests.php?edit=' . $res[1], $id ? 'Request updated.' : 'Request created.');
        admin_flash($res[1], 'err');
        $_SESSION['admin_form'] = $_POST;
        admin_redirect('requests.php?' . ($id ? 'edit=' . $id : 'new=1'));
    }
    if ($action === 'delete' && $id) admin_finish(bc_admin_request_delete($conn, $id, $ADMIN_ID), $back);
    admin_redirect('requests.php');
}

$hospitalOptions = [];
foreach ($conn->query("SELECT id, name FROM hospitals ORDER BY name")->fetch_all(MYSQLI_ASSOC) as $hrow) $hospitalOptions[$hrow['id']] = $hrow['name'];

if (isset($_GET['new']) || isset($_GET['edit'])) {
    $id = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
    $r = ['requester_email' => '', 'type' => 'Blood Request', 'patient_name' => '', 'blood_group' => '', 'units' => 1, 'hospital_id' => '',
          'hospital' => '', 'location' => '', 'phone' => '', 'urgency' => 'Normal', 'needed_date' => date('Y-m-d'), 'notes' => '', 'status' => 'Pending'];
    $responses = [];
    if ($id) {
        $s = $conn->prepare("SELECT br.*, u.email AS requester_email, u.name AS requester_name FROM blood_requests br JOIN users u ON u.id = br.requester_id WHERE br.id = ?");
        $s->bind_param("i", $id);
        $s->execute();
        $row = $s->get_result()->fetch_assoc();
        if (!$row) { admin_flash('Request not found.', 'err'); admin_redirect('requests.php'); }
        $r = $row;
        $rs = $conn->prepare("SELECT rr.status, rr.created_at, u.id, u.name, u.email, u.blood_group FROM request_responses rr JOIN users u ON u.id = rr.donor_id WHERE rr.request_id = ? ORDER BY rr.created_at");
        $rs->bind_param("i", $id);
        $rs->execute();
        $responses = $rs->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    if (!empty($_SESSION['admin_form'])) { $r = array_merge($r, $_SESSION['admin_form']); unset($_SESSION['admin_form']); }

    admin_header($id ? 'Edit request' : 'New request', 'requests');
    ?>
    <h1><?php echo $id ? 'Edit request #' . $id : 'New blood request'; ?></h1>
    <form method="post" class="card">
        <?php echo bc_csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?php echo $id ?: ''; ?>">
        <div class="form">
            <?php if ($id): ?>
                <label>Requester <input value="<?php echo h($r['requester_name'] . ' <' . $r['requester_email'] . '>'); ?>" disabled></label>
            <?php else: ?>
                <label>Requester e-mail (existing account) <input name="requester_email" type="email" required value="<?php echo h($r['requester_email']); ?>"></label>
            <?php endif; ?>
            <label>Type <?php echo admin_select('type', BC_REQUEST_TYPES, $r['type']); ?></label>
            <label>Status <?php echo admin_select('status', BC_REQUEST_STATUSES, $r['status']); ?></label>
            <label>Patient name <input name="patient_name" required maxlength="120" value="<?php echo h($r['patient_name']); ?>"></label>
            <label>Blood group <?php echo admin_select('blood_group', BC_GROUPS, $r['blood_group'], true); ?></label>
            <label>Units <input name="units" type="number" min="1" max="20" required value="<?php echo (int)$r['units']; ?>"></label>
            <label>Partner hospital <?php echo admin_select('hospital_id', $hospitalOptions, (string)$r['hospital_id'], true, 'Other (type below)'); ?></label>
            <label>Hospital name (if not a partner) <input name="hospital" maxlength="150" value="<?php echo h($r['hospital']); ?>"></label>
            <label>Location <input name="location" required maxlength="150" value="<?php echo h($r['location']); ?>"></label>
            <label>Contact phone <input name="phone" required maxlength="30" value="<?php echo h($r['phone']); ?>"></label>
            <label>Urgency <?php echo admin_select('urgency', ['Normal', 'Urgent', 'Emergency'], $r['urgency']); ?></label>
            <label>Needed by <input name="needed_date" type="date" required value="<?php echo h($r['needed_date']); ?>"></label>
            <label class="wide">Notes <textarea name="notes" maxlength="2000"><?php echo h($r['notes']); ?></textarea></label>
        </div>
        <p class="muted" style="margin:12px 0 0">Tip: to record a verified donation, let the requester confirm a donor on the Blood Requests page -
            that path enforces the minimum donation gap and updates the donor's history. Setting "Completed" here only closes the request.</p>
        <div class="actions">
            <button class="btn primary" type="submit"><?php echo $id ? 'Save changes' : 'Create request'; ?></button>
            <a class="btn" href="requests.php">Cancel</a>
        </div>
    </form>
    <?php if ($id): ?>
        <h2>Donor offers (<?php echo count($responses); ?>)</h2>
        <table>
            <tr><th>Donor</th><th>Group</th><th>Status</th><th>When</th></tr>
            <?php foreach ($responses as $o): ?>
                <tr><td><?php echo h($o['name']); ?> <span class="muted"><?php echo h($o['email']); ?></span></td><td><?php echo h($o['blood_group']); ?></td>
                    <td><span class="pill <?php echo $o['status'] === 'Confirmed' ? 'green' : ($o['status'] === 'Declined' ? 'red' : ''); ?>"><?php echo h($o['status']); ?></span></td>
                    <td class="muted"><?php echo h($o['created_at']); ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$responses): ?><tr><td colspan="4" class="muted">No offers yet.</td></tr><?php endif; ?>
        </table>
        <h2>Danger zone</h2>
        <div class="card"><?php echo admin_post_button('delete', ['id' => $id], 'Delete this request', 'danger', 'Delete request #' . $id . '?'); ?></div>
    <?php endif;
    admin_footer();
    exit;
}

// ---------------- list ----------------
$status = $_GET['status'] ?? '';
$bg = $_GET['bg'] ?? '';
$type = $_GET['type'] ?? '';
$q = trim($_GET['q'] ?? '');
$where = ['1=1']; $types = ''; $params = [];
if (in_array($status, BC_REQUEST_STATUSES, true)) { $where[] = 'br.status = ?'; $params[] = $status; $types .= 's'; }
if (in_array($bg, BC_GROUPS, true))               { $where[] = 'br.blood_group = ?'; $params[] = $bg; $types .= 's'; }
if (in_array($type, BC_REQUEST_TYPES, true))      { $where[] = 'br.type = ?'; $params[] = $type; $types .= 's'; }
if ($q !== '') { $where[] = '(br.patient_name LIKE ? OR br.hospital LIKE ? OR u.email LIKE ?)'; $like = "%$q%"; array_push($params, $like, $like, $like); $types .= 'sss'; }
$w = implode(' AND ', $where);

$c = $conn->prepare("SELECT COUNT(*) FROM blood_requests br JOIN users u ON u.id = br.requester_id WHERE $w");
if ($types) $c->bind_param($types, ...$params);
$c->execute();
$total = (int)$c->get_result()->fetch_row()[0];
[$page, $pages, $offset] = admin_page($total, 25);

$s = $conn->prepare("SELECT br.id, br.type, br.patient_name, br.blood_group, br.units, br.hospital, br.urgency, br.needed_date, br.status, u.name AS requester,
                            (SELECT COUNT(*) FROM request_responses rr WHERE rr.request_id = br.id AND rr.status <> 'Declined') AS offers
                     FROM blood_requests br JOIN users u ON u.id = br.requester_id
                     WHERE $w ORDER BY br.id DESC LIMIT 25 OFFSET $offset");
if ($types) $s->bind_param($types, ...$params);
$s->execute();
$rows = $s->get_result()->fetch_all(MYSQLI_ASSOC);
$back = '?' . http_build_query($_GET);
$st = bc_request_stats($conn);

admin_header('Requests', 'requests');
?>
<h1>Blood requests <span class="muted" style="font-weight:400">(<?php echo $total; ?> shown · <?php echo $st['pending']; ?> pending · <?php echo $st['matched']; ?> matched · <?php echo $st['completed']; ?> completed)</span></h1>
<form class="tools" method="get">
    <input name="q" placeholder="Patient, hospital or requester e-mail" value="<?php echo h($q); ?>">
    <?php echo admin_select('status', BC_REQUEST_STATUSES, $status, true, 'Any status'); ?>
    <?php echo admin_select('bg', BC_GROUPS, $bg, true, 'All groups'); ?>
    <?php echo admin_select('type', BC_REQUEST_TYPES, $type, true, 'Any type'); ?>
    <button class="btn" type="submit">Filter</button>
    <span class="spacer"></span>
    <a class="btn primary" href="requests.php?new=1">+ New request</a>
</form>
<table>
    <tr><th>#</th><th>Type</th><th>Patient</th><th>Group</th><th>Hospital</th><th>Requester</th><th>Needed</th><th class="num">Offers</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td class="muted"><?php echo (int)$r['id']; ?></td>
        <td><?php echo h($r['type']); ?></td>
        <td><?php echo h($r['patient_name']); ?></td>
        <td><b><?php echo h($r['blood_group']); ?></b> × <?php echo (int)$r['units']; ?></td>
        <td><?php echo h($r['hospital']); ?></td>
        <td><?php echo h($r['requester']); ?></td>
        <td class="muted"><?php echo h($r['needed_date']); ?> <?php if ($r['urgency'] === 'Emergency'): ?><span class="pill red">emergency</span><?php endif; ?></td>
        <td class="num"><?php echo (int)$r['offers']; ?></td>
        <td><span class="pill <?php echo $r['status'] === 'Completed' ? 'green' : ($r['status'] === 'Matched' ? 'amber' : ''); ?>"><?php echo h($r['status']); ?></span></td>
        <td style="white-space:nowrap">
            <a class="btn" href="requests.php?edit=<?php echo (int)$r['id']; ?>">Edit</a>
            <?php echo admin_post_button('delete', ['id' => $r['id'], 'back' => $back], 'Delete', 'danger', 'Delete request #' . $r['id'] . '?'); ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="10" class="muted">No requests match.</td></tr><?php endif; ?>
</table>
<?php echo admin_pager($page, $pages); admin_footer();
