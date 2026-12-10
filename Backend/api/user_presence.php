<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST'); http_response_code(405);
    echo json_encode(['status'=>'method_not_allowed']); exit;
}
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$userId = filter_var($_SESSION['id_user'] ?? null, FILTER_VALIDATE_INT);
if ($userId === false || $userId === null || $userId < 1) {
    http_response_code(401); echo json_encode(['status'=>'unauthenticated']); exit;
}
try {
    require_once __DIR__ . '/../database/koneksi.php';
    if (!($conn instanceof mysqli)) throw new RuntimeException('Database unavailable');
    $conn->set_charset('utf8mb4');
    $sessionKey = hash('sha256', session_id());
    $stmt = $conn->prepare("INSERT INTO `user_presence` (`session_key`,`user_id`,`last_seen`) VALUES (?,?,?) ON DUPLICATE KEY UPDATE `user_id`=VALUES(`user_id`), `last_seen`=VALUES(`last_seen`)");
    $lastSeenNow = date('Y-m-d H:i:s');
    $stmt->bind_param('sis', $sessionKey, $userId, $lastSeenNow);
    $stmt->execute(); $stmt->close();
    echo json_encode(['status'=>'success','last_seen'=>date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('User presence heartbeat: '.$e->getMessage());
    http_response_code(500); echo json_encode(['status'=>'server_error','message'=>'Gagal memperbarui status aktivitas.']);
}
