<?php
// /api/uploads/upload.php
session_start();
require_once '../config.php';
require_once '../cors.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$userData = verifyToken();

if (!isset($_FILES['file'])) {
    jsonResponse(['error' => 'No file uploaded'], 400);
}

$file = $_FILES['file'];
$uploadDir = '../../public/uploads/'; // Adjust based on your structure

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$fileName = time() . '_' . basename($file['name']);
$targetPath = $uploadDir . $fileName;

if (move_uploaded_file($file['tmp_name'], $targetPath)) {
    jsonResponse([
        'message' => 'File uploaded successfully',
        'url' => '/uploads/' . $fileName
    ]);
} else {
    jsonResponse(['error' => 'Failed to move uploaded file'], 500);
}
?>
