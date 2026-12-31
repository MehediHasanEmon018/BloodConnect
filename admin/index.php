<?php
require __DIR__ . '/_layout.php';

$net  = bc_network_stats($conn);
$req  = bc_request_stats($conn);
$inv  = bc_inventory($conn);
$recentUsers = $conn->query("SELECT id, name, email, blood_group, role, created_at FROM users ORDER BY id DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
$recentReqs  = $conn->query("SELECT br.id, br.blood_group, br.units, br.hospital, br.status, br.urgency, br.created_at, u.name AS requester
                             FROM blood_requests br JOIN users u ON u.id = br.requester_id ORDER BY br.id DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);

admin_header('Dashboard', 'index');
?>
<h1>Dashboard</h1>
<div class="grid">
    <div class="card stat"><b><?php echo $net['registered_donors']; ?></b><span>Registered users</span></div>
    <div class="card stat"><b><?php echo $net['available_donors']; ?></b><span>Available donors</span></div>
    <div class="card stat"><b><?php echo $req['pending']; ?> / <?php echo $req['matched']; ?></b><span>Pending / matched requests</span></div>
    <div class="card stat"><b><?php echo $req['completed']; ?></b><span>Completed requests</span></div>
    <div class="card stat"><b><?php echo $net['successful_donations']; ?></b><span>Verified donations</span></div>
    <div class="card stat"><b><?php echo $net['hospitals']; ?></b><span>Partner hospitals</span></div>
</div>

<h2>Blood inventory (live)</h2>
<table>
    <tr><th>Group</th><th class="num">Available donors</th><th class="num">Eligible today</th><th class="num">Open requests</th><th class="num">Units needed</th></tr>
    <?php foreach ($inv as $g => $r): ?>
    <tr>
        <td><b><?php echo h($g); ?></b></td>
        <td class="num"><?php echo $r['available']; ?></td>
        <td class="num"><?php echo $r['eligible']; ?></td>
        <td class="num"><?php echo $r['open_requests']; ?></td>
        <td class="num"><?php if ($r['units_needed'] > $r['eligible']): ?><span class="pill red"><?php echo $r['units_needed']; ?></span><?php else: echo $r['units_needed']; endif; ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<h2>Newest users</h2>
<table>
    <tr><th>Name</th><th>E-mail</th><th>Group</th><th>Role</th><th>Joined</th><th></th></tr>
    <?php foreach ($recentUsers as $u): ?>
    <tr>
        <td><?php echo h($u['name']); ?></td>
        <td><?php echo h($u['email']); ?></td>
        <td><?php echo h($u['blood_group']); ?></td>
        <td><?php echo $u['role'] === 'admin' ? '<span class="pill amber">admin</span>' : 'user'; ?></td>
        <td class="muted"><?php echo h(substr($u['created_at'], 0, 10)); ?></td>
        <td><a class="btn" href="users.php?edit=<?php echo (int)$u['id']; ?>">Edit</a></td>
    </tr>
    <?php endforeach; ?>
</table>

<h2>Latest requests</h2>
<table>
    <tr><th>#</th><th>Group</th><th>Hospital</th><th>Requester</th><th>Urgency</th><th>Status</th><th></th></tr>
    <?php foreach ($recentReqs as $r): ?>
    <tr>
        <td class="muted"><?php echo (int)$r['id']; ?></td>
        <td><b><?php echo h($r['blood_group']); ?></b> × <?php echo (int)$r['units']; ?></td>
        <td><?php echo h($r['hospital']); ?></td>
        <td><?php echo h($r['requester']); ?></td>
        <td><?php echo h($r['urgency']); ?></td>
        <td><span class="pill <?php echo $r['status'] === 'Completed' ? 'green' : ($r['status'] === 'Matched' ? 'amber' : ''); ?>"><?php echo h($r['status']); ?></span></td>
        <td><a class="btn" href="requests.php?edit=<?php echo (int)$r['id']; ?>">Edit</a></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php admin_footer();
