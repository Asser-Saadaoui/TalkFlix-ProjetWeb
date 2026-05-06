<?php
require_once 'config.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($q === '') exit;

$escaped = mysqli_real_escape_string($conn, $q);

$res = mysqli_query($conn,
    "SELECT * FROM media WHERE title LIKE '%$escaped%' ORDER BY rating_imdb DESC LIMIT 20"
);

if (!$res || mysqli_num_rows($res) === 0) exit;

while ($item = mysqli_fetch_assoc($res)) {
    include 'media_card.php';
}
