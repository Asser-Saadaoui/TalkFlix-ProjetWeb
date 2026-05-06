<?php
session_start();
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$media_id      = isset($_POST['media_id'])      ? (int)$_POST['media_id']                                        : 0;
$reviewer_name = '';
if (!empty($_SESSION['user_username'])) {
    $reviewer_name = trim(mysqli_real_escape_string($conn, $_SESSION['user_username']));
} elseif (isset($_POST['reviewer_name'])) {
    $reviewer_name = trim(mysqli_real_escape_string($conn, $_POST['reviewer_name']));
}
$stars         = isset($_POST['stars'])         ? (int)$_POST['stars']                                           : 0;
$review_text   = isset($_POST['review_text'])   ? trim(mysqli_real_escape_string($conn, $_POST['review_text']))   : '';

if (!$media_id || !$reviewer_name || $stars < 1 || $stars > 5) {
    echo json_encode(['success' => false, 'message' => 'Missing or invalid fields.']);
    exit;
}

$sql = "INSERT INTO reviews (media_id, reviewer_name, stars, review_text, review_date)
        VALUES ($media_id, '$reviewer_name', $stars, '$review_text', NOW())";

if (mysqli_query($conn, $sql)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error.']);
}
