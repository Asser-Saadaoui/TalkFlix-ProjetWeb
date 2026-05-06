<?php
require_once 'config.php';
header('Content-Type: application/json');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    echo json_encode(['error' => 'Invalid ID.']);
    exit;
}

$media = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM media WHERE id = $id LIMIT 1"));

if (!$media) {
    echo json_encode(['error' => 'Not found.']);
    exit;
}

$res     = mysqli_query($conn, "SELECT * FROM reviews WHERE media_id = $id ORDER BY review_date DESC");
$reviews = [];
while ($row = mysqli_fetch_assoc($res)) {
    $reviews[] = $row;
}

echo json_encode(['media' => $media, 'reviews' => $reviews]);
