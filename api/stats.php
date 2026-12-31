<?php
// Live numbers for the dashboard pages (refreshed by JS on focus / every minute).
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/stats.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }
session_write_close();

$want = array_filter(explode(',', (string)($_GET['include'] ?? 'home,network,requests,inventory')));
$out = ["success" => true];
if (in_array('home', $want, true))      $out['home']      = bc_home_stats($conn);
if (in_array('network', $want, true))   $out['network']   = bc_network_stats($conn);
if (in_array('requests', $want, true))  $out['requests']  = bc_request_stats($conn);
if (in_array('inventory', $want, true)) $out['inventory'] = bc_inventory($conn);
if (in_array('emergency', $want, true)) $out['emergency'] = bc_emergency_stats($conn);
if (in_array('hospitals', $want, true)) $out['hospitals'] = bc_hospital_cards($conn);
echo json_encode($out);
