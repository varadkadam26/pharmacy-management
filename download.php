<?php
/**
 * Authorized Private File Download Endpoint
 *
 * Usage:
 *   download.php?type=prescription&id=<order_id>
 *   download.php?type=payment&id=<payment_id>
 *   download.php?type=message&id=<message_id>
 */

require_once __DIR__ . '/db_Config/bootstrap.php';
require_login('./signin.php');
require_once __DIR__ . '/db_Config/config.php';

$type = isset($_GET['type']) ? (string)$_GET['type'] : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0 || !in_array($type, ['prescription', 'payment', 'message'], true)) {
    http_response_code(400);
    exit('Invalid file request.');
}

$currentUser = (string)$_SESSION['username'];
$currentRole = (string)$_SESSION['user_type'];
$isStaff = in_array($currentRole, ['Admin', 'Manager'], true);

$filename = null;
$owner = null;
$privateSubdir = '';
$legacyDir = '';

if ($type === 'prescription') {
    $stmt = $Connection->prepare('SELECT user_name, prescription_url FROM Orders WHERE order_id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        $owner = (string)$row['user_name'];
        $filename = $row['prescription_url'];
    }
    $privateSubdir = 'prescriptions';
    $legacyDir = __DIR__ . '/Images/PrescriptionOrders';
} elseif ($type === 'payment') {
    $stmt = $Connection->prepare(
        'SELECT o.user_name, p.receipt_url
         FROM Payment p
         INNER JOIN Orders o ON o.order_id = p.order_id
         WHERE p.payment_id = ?
         LIMIT 1'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        $owner = (string)$row['user_name'];
        $filename = $row['receipt_url'];
    }
    $privateSubdir = 'paymentslips';
    $legacyDir = __DIR__ . '/Images/PaymentSlips';
} elseif ($type === 'message') {
    $stmt = $Connection->prepare('SELECT user_name, Uploads_url FROM Messages WHERE message_id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        $owner = (string)$row['user_name'];
        $filename = $row['Uploads_url'];
    }
    $privateSubdir = 'messages';
    $legacyDir = __DIR__ . '/Images/PrescriptionMessage';
}

if (!$filename) {
    http_response_code(404);
    exit('File not found.');
}

// Enforce authorization: staff can view all; customers only their own
if (!$isStaff && $owner !== $currentUser) {
    http_response_code(403);
    exit('Access denied.');
}

$safeBasename = basename((string)$filename);
if ($safeBasename === '' || $safeBasename === '.' || $safeBasename === '..') {
    http_response_code(404);
    exit('File not found.');
}

$searchDirs = [
    private_upload_dir($privateSubdir),
    $legacyDir,
];

$resolvedPath = null;
foreach ($searchDirs as $dir) {
    $realDir = realpath($dir);
    if ($realDir === false) {
        continue;
    }
    $candidate = realpath($realDir . DIRECTORY_SEPARATOR . $safeBasename);
    if ($candidate !== false && strpos($candidate, $realDir . DIRECTORY_SEPARATOR) === 0 && is_file($candidate)) {
        $resolvedPath = $candidate;
        break;
    }
}

if ($resolvedPath === null) {
    http_response_code(404);
    exit('File not found.');
}

$ext = strtolower(pathinfo($resolvedPath, PATHINFO_EXTENSION));
$allowedMimeMap = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
];

if (!isset($allowedMimeMap[$ext])) {
    http_response_code(403);
    exit('File type not permitted for download.');
}

$mime = $allowedMimeMap[$ext];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$detectedMime = $finfo->file($resolvedPath);
if ($detectedMime !== false && in_array($detectedMime, $allowedMimeMap, true)) {
    $mime = $detectedMime;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($resolvedPath));
header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $safeBasename) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, no-cache, must-revalidate');

readfile($resolvedPath);
exit();

