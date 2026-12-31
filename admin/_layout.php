<?php
// Shared bootstrap + layout for the admin panel. Every admin page starts with:
//   require __DIR__ . '/_layout.php';
// All POST forms carry the CSRF token (bc_csrf_field()); auth.php rejects any POST without it.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/stats.php';
requireAdmin();

$ADMIN = getCurrentUser($conn);
$ADMIN_ID = (int)$ADMIN['id'];
header('Cache-Control: no-store');

function admin_flash(?string $msg = null, string $type = 'ok'): ?array {
    if ($msg !== null) { $_SESSION['admin_flash'] = [$type, $msg]; return null; }
    $f = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $f;
}

function admin_redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/** Run a [ok, message] action, flash the result and redirect (POST-redirect-GET). */
function admin_finish(array $result, string $url, ?string $okMessage = null): void {
    [$ok, $msg] = $result;
    admin_flash($ok ? ($okMessage ?? (is_string($msg) ? $msg : 'Saved.')) : (string)$msg, $ok ? 'ok' : 'err');
    admin_redirect($url);
}

function admin_page(int $total, int $perPage): array {
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
    return [$page, $pages, ($page - 1) * $perPage];
}

function admin_pager(int $page, int $pages): string {
    if ($pages <= 1) return '';
    $q = $_GET;
    $out = '<div class="pager">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($pages > 12 && $i > 2 && $i < $pages - 1 && abs($i - $page) > 2) { if ($i === 3 || $i === $pages - 2) $out .= '<span>…</span>'; continue; }
        $q['page'] = $i;
        $out .= $i === $page ? "<b>$i</b>" : '<a href="?' . h(http_build_query($q)) . '">' . $i . '</a>';
    }
    return $out . '</div>';
}

function admin_select(string $name, array $options, ?string $current, bool $allowEmpty = false, string $emptyLabel = '—'): string {
    $html = '<select name="' . h($name) . '">';
    if ($allowEmpty) $html .= '<option value="">' . h($emptyLabel) . '</option>';
    foreach ($options as $value => $label) {
        if (is_int($value)) $value = $label;
        $html .= '<option value="' . h($value) . '"' . ((string)$current === (string)$value ? ' selected' : '') . '>' . h($label) . '</option>';
    }
    return $html . '</select>';
}

/** Small POST button (delete / toggle) with confirmation. */
function admin_post_button(string $action, array $fields, string $label, string $class = '', string $confirm = ''): string {
    $html = '<form method="post" class="inline"' . ($confirm ? ' onsubmit="return confirm(\'' . h(addslashes($confirm)) . '\')"' : '') . '>'
          . bc_csrf_field() . '<input type="hidden" name="action" value="' . h($action) . '">';
    foreach ($fields as $k => $v) $html .= '<input type="hidden" name="' . h($k) . '" value="' . h((string)$v) . '">';
    return $html . '<button type="submit" class="btn ' . h($class) . '">' . h($label) . '</button></form>';
}

function admin_header(string $title, string $active): void {
    global $ADMIN;
    $nav = ['index' => 'Dashboard', 'users' => 'Users', 'hospitals' => 'Hospitals', 'requests' => 'Requests'];
    ?><!DOCTYPE html>
<html lang="en">
<head>
    <?php echo bc_csrf_meta('../'); ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?php echo h($title); ?> - BloodConnect Admin</title>
    <style>
        :root { --red:#c81e1e; --red-d:#9b1515; --ink:#1f2328; --mut:#6b7280; --line:#e5e7eb; --bg:#f6f7f9; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; color:var(--ink); background:var(--bg); font-size:14.5px; }
        header { background:#fff; border-bottom:1px solid var(--line); position:sticky; top:0; z-index:5; }
        .bar { max-width:1200px; margin:auto; display:flex; align-items:center; gap:22px; padding:0 18px; height:58px; }
        .brand { font-weight:700; color:var(--red); text-decoration:none; font-size:17px; }
        nav a { color:var(--mut); text-decoration:none; padding:19px 2px; border-bottom:2px solid transparent; margin-right:14px; }
        nav a.on, nav a:hover { color:var(--ink); border-bottom-color:var(--red); }
        .who { margin-left:auto; color:var(--mut); font-size:13px; }
        .who a { color:var(--red); }
        main { max-width:1200px; margin:22px auto 60px; padding:0 18px; }
        h1 { font-size:22px; margin:0 0 16px; }
        h2 { font-size:16px; margin:26px 0 10px; }
        .card { background:#fff; border:1px solid var(--line); border-radius:10px; padding:18px; }
        .grid { display:grid; gap:14px; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); }
        .stat b { display:block; font-size:26px; font-variant-numeric:tabular-nums; }
        .stat span { color:var(--mut); font-size:13px; }
        table { width:100%; border-collapse:collapse; background:#fff; border:1px solid var(--line); border-radius:10px; overflow:hidden; }
        th, td { text-align:left; padding:9px 11px; border-bottom:1px solid var(--line); vertical-align:middle; }
        th { background:#fafafa; font-size:12.5px; text-transform:uppercase; letter-spacing:.03em; color:var(--mut); }
        td.num { font-variant-numeric:tabular-nums; text-align:right; }
        tr:last-child td { border-bottom:0; }
        .btn { display:inline-block; border:1px solid var(--line); background:#fff; color:var(--ink); padding:6px 11px; border-radius:7px; font-size:13px; cursor:pointer; text-decoration:none; }
        .btn:hover { border-color:#c7cbd1; }
        .btn.primary { background:var(--red); border-color:var(--red); color:#fff; }
        .btn.primary:hover { background:var(--red-d); }
        .btn.danger { color:var(--red); }
        form.inline { display:inline; margin:0; }
        .tools { display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-bottom:14px; }
        .tools input, .tools select { padding:7px 9px; border:1px solid var(--line); border-radius:7px; font:inherit; }
        .tools .spacer { flex:1; }
        .form { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:12px 16px; }
        .form label { display:flex; flex-direction:column; gap:5px; font-size:13px; color:var(--mut); }
        .form input, .form select, .form textarea { padding:8px 10px; border:1px solid var(--line); border-radius:7px; font:inherit; color:var(--ink); }
        .form textarea { min-height:80px; }
        .form .wide { grid-column:1/-1; }
        .form .checks { flex-direction:row; flex-wrap:wrap; gap:14px; align-items:center; color:var(--ink); }
        .actions { margin-top:16px; display:flex; gap:10px; }
        .flash { padding:10px 14px; border-radius:8px; margin-bottom:16px; }
        .flash.ok { background:#ecfdf3; border:1px solid #abefc6; color:#067647; }
        .flash.err { background:#fef3f2; border:1px solid #fecdca; color:#b42318; }
        .pill { display:inline-block; padding:2px 8px; border-radius:999px; font-size:12px; background:#f2f4f7; color:#344054; }
        .pill.red { background:#fef3f2; color:#b42318; } .pill.green { background:#ecfdf3; color:#067647; } .pill.amber { background:#fffaeb; color:#b54708; }
        .pager { margin-top:12px; display:flex; gap:6px; }
        .pager a, .pager b, .pager span { padding:5px 10px; border:1px solid var(--line); border-radius:6px; background:#fff; text-decoration:none; color:var(--ink); }
        .pager b { background:var(--red); color:#fff; border-color:var(--red); }
        .muted { color:var(--mut); }
        img.thumb { width:44px; height:44px; object-fit:cover; border-radius:6px; background:#eee; }
        @media (max-width:760px) { nav a { margin-right:6px; font-size:13px; } .who { display:none; } table { font-size:13px; } }
    </style>
</head>
<body>
<header><div class="bar">
    <a class="brand" href="index.php">BloodConnect Admin</a>
    <nav><?php foreach ($nav as $k => $label): ?><a href="<?php echo $k; ?>.php" class="<?php echo $k === $active ? 'on' : ''; ?>"><?php echo h($label); ?></a><?php endforeach; ?></nav>
    <div class="who"><?php echo h($ADMIN['name']); ?> · <a href="../home.php">Back to site</a></div>
</div></header>
<main>
<?php if ($f = admin_flash()): ?><div class="flash <?php echo h($f[0]); ?>"><?php echo h($f[1]); ?></div><?php endif; ?>
<?php
}

function admin_footer(): void {
    echo "</main>\n</body>\n</html>";
}
