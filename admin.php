<?php
session_start();
if (empty($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}
require_once 'config.php';

$success = '';
$error   = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ADD */
    if ($action === 'add') {
        $title       = trim(mysqli_real_escape_string($conn, $_POST['title']       ?? ''));
        $type        = trim(mysqli_real_escape_string($conn, $_POST['type']        ?? ''));
        $genre       = trim(mysqli_real_escape_string($conn, $_POST['genre']       ?? ''));
        $year        = (int)($_POST['year']     ?? 0);
        $duration    = trim(mysqli_real_escape_string($conn, $_POST['duration']    ?? ''));
        $rating      = (float)($_POST['rating'] ?? 0);
        $description = trim(mysqli_real_escape_string($conn, $_POST['description'] ?? ''));
        $image_url   = trim(mysqli_real_escape_string($conn, $_POST['image_url']   ?? ''));
        $featured    = isset($_POST['featured']) ? 1 : 0;

        if (!$title || !$type || !$genre || !$year || !$rating || !$description || !$image_url) {
            $error = 'All fields are required.';
        } elseif ($rating < 0 || $rating > 10) {
            $error = 'Rating must be between 0 and 10.';
        } else {
            $sql = "INSERT INTO media (title, type, genre, year_release, duration, rating_imdb, description, image_url, featured)
                    VALUES ('$title','$type','$genre',$year,'$duration',$rating,'$description','$image_url',$featured)";
            if (mysqli_query($conn, $sql)) {
                $success = "\"$_POST[title]\" added successfully.";
            } else {
                $error = 'Database error: ' . mysqli_error($conn);
            }
        }
    }

    /* DELETE */
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id && mysqli_query($conn, "DELETE FROM media WHERE id=$id")) {
            $success = 'Title deleted.';
        } else {
            $error = 'Could not delete.';
        }
    }

    /* TOGGLE FEATURED */
    if ($action === 'toggle_featured') {
        $id      = (int)($_POST['id']  ?? 0);
        $current = (int)($_POST['val'] ?? 0);
        $new     = $current ? 0 : 1;
        mysqli_query($conn, "UPDATE media SET featured=$new WHERE id=$id");
        $success = 'Featured status updated.';
    }

    /* LOGOUT */
    if ($action === 'logout') {
        session_destroy();
        header('Location: admin_login.php');
        exit;
    }
}

/* ── Fetch all media ── */
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter = isset($_GET['type']) ? trim($_GET['type']) : 'all';

$where = [];
if ($search) {
    $s = mysqli_real_escape_string($conn, $search);
    $where[] = "title LIKE '%$s%'";
}
if ($filter !== 'all') {
    $t = mysqli_real_escape_string($conn, $filter);
    $where[] = "type='$t'";
}
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$mediaRes = mysqli_query($conn, "SELECT * FROM media $whereSQL ORDER BY id DESC");

/* ── Stats ── */
$totalMedia   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM media"))['c'];
$totalReviews = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM reviews"))['c'];
$totalMovies  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM media WHERE type='movie'"))['c'];
$totalSeries  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM media WHERE type='series'"))['c'];
$totalAnime   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM media WHERE type='anime'"))['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TalkFlix — Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg:      #080a0f;
      --surface: #0f1219;
      --surf2:   #161b26;
      --surf3:   #1c2230;
      --border:  #1e2533;
      --text:    #e8eaf0;
      --muted:   #6b7280;
      --accent:  #e8c468;
      --red:     #ef4444;
      --green:   #22c55e;
      --fh:      'Bebas Neue', sans-serif;
      --fb:      'DM Sans', sans-serif;
      --nav:     64px;
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: var(--fb); background: var(--bg); color: var(--text); min-height: 100vh; }
    a { color: inherit; text-decoration: none; }
    ::-webkit-scrollbar { width: 6px; }
    ::-webkit-scrollbar-track { background: var(--bg); }
    ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }

    /* ─ NAV ─ */
    .admin-nav {
      position: fixed; top: 0; left: 0; right: 0; z-index: 100;
      height: var(--nav);
      background: linear-gradient(180deg, rgba(8,10,15,.99), rgba(8,10,15,.9));
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
      padding: 0 32px;
    }
    .nav-brand { display: flex; align-items: center; gap: 14px; }
    .nav-logo { font-family: var(--fh); font-size: 1.8rem; letter-spacing: 3px; color: var(--accent); }
    .nav-tag {
      font-size: .62rem; font-weight: 600; letter-spacing: 2px; text-transform: uppercase;
      background: rgba(232,196,104,.12); border: 1px solid rgba(232,196,104,.25);
      color: var(--accent); padding: 4px 10px; border-radius: 20px;
    }
    .nav-actions { display: flex; align-items: center; gap: 12px; }
    .nav-site-link {
      display: flex; align-items: center; gap: 7px;
      font-size: .72rem; font-weight: 500; letter-spacing: 1px; text-transform: uppercase;
      color: var(--muted); padding: 8px 14px; border-radius: 8px;
      border: 1px solid var(--border); transition: color .2s, border-color .2s;
    }
    .nav-site-link:hover { color: var(--text); border-color: var(--muted); }
    .btn-logout {
      display: flex; align-items: center; gap: 7px;
      font-family: var(--fb); font-size: .72rem; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase;
      background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.2); color: #f87171;
      padding: 8px 16px; border-radius: 8px; cursor: pointer; transition: background .2s;
    }
    .btn-logout:hover { background: rgba(239,68,68,.18); }

    /* ─ LAYOUT ─ */
    .admin-layout { display: grid; grid-template-columns: 280px 1fr; min-height: 100vh; padding-top: var(--nav); }

    /* ─ SIDEBAR ─ */
    .sidebar {
      background: var(--surface);
      border-right: 1px solid var(--border);
      padding: 28px 20px;
      position: sticky; top: var(--nav); height: calc(100vh - var(--nav)); overflow-y: auto;
    }
    .sidebar-section { margin-bottom: 32px; }
    .sidebar-label {
      font-size: .62rem; font-weight: 600; letter-spacing: 3px; text-transform: uppercase;
      color: var(--muted); margin-bottom: 12px; padding: 0 4px;
    }

    .stat-card {
      background: var(--surf2); border: 1px solid var(--border); border-radius: 10px;
      padding: 14px 16px; margin-bottom: 8px;
      display: flex; align-items: center; justify-content: space-between;
    }
    .stat-card-label { font-size: .75rem; color: var(--muted); }
    .stat-card-num { font-family: var(--fh); font-size: 1.5rem; letter-spacing: 1px; color: var(--accent); }

    .filter-nav { display: flex; flex-direction: column; gap: 4px; }
    .filter-nav a {
      display: flex; align-items: center; gap: 10px;
      font-size: .78rem; font-weight: 500;
      color: var(--muted); padding: 9px 12px; border-radius: 8px;
      transition: color .2s, background .2s;
    }
    .filter-nav a:hover, .filter-nav a.active { color: var(--text); background: var(--surf2); }
    .filter-nav a.active { color: var(--accent); }
    .filter-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--border); }
    .filter-nav a.active .filter-dot, .filter-nav a:hover .filter-dot { background: var(--accent); }

    /* ─ MAIN ─ */
    .main { padding: 28px 32px; }

    /* ─ ALERTS ─ */
    .alert {
      padding: 12px 16px; border-radius: 8px; margin-bottom: 20px;
      display: flex; align-items: center; gap: 10px; font-size: .82rem;
    }
    .alert-success { background: rgba(34,197,94,.1); border: 1px solid rgba(34,197,94,.2); color: #4ade80; }
    .alert-error   { background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.2); color: #f87171; }

    /* ─ ADD FORM ─ */
    .panel {
      background: var(--surface); border: 1px solid var(--border); border-radius: 14px;
      margin-bottom: 28px; overflow: hidden;
    }
    .panel-header {
      padding: 18px 24px; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
    }
    .panel-title {
      font-family: var(--fh); font-size: 1.2rem; letter-spacing: 2px;
      display: flex; align-items: center; gap: 10px;
    }
    .panel-title::before {
      content: ''; display: inline-block; width: 3px; height: 18px;
      background: var(--accent); border-radius: 2px;
    }
    .panel-toggle {
      font-size: .72rem; font-weight: 600; letter-spacing: 1px; text-transform: uppercase;
      color: var(--accent); background: none; border: none; cursor: pointer;
      opacity: .8; transition: opacity .2s;
    }
    .panel-toggle:hover { opacity: 1; }
    .panel-body { padding: 24px; }

    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .form-grid.full { grid-template-columns: 1fr; }
    .field { display: flex; flex-direction: column; gap: 6px; }
    .field.span2 { grid-column: span 2; }
    .field label {
      font-size: .65rem; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: var(--muted);
    }
    .field input, .field select, .field textarea {
      background: var(--surf2); border: 1px solid var(--border);
      border-radius: 8px; color: var(--text);
      font-family: var(--fb); font-size: .85rem; padding: 10px 14px;
      outline: none; transition: border-color .2s;
    }
    .field input::placeholder, .field textarea::placeholder { color: var(--muted); }
    .field input:focus, .field select:focus, .field textarea:focus { border-color: var(--accent); }
    .field select { cursor: pointer; }
    .field textarea { resize: vertical; min-height: 80px; }
    .field select option { background: var(--surf2); }

    .checkbox-row { display: flex; align-items: center; gap: 10px; padding: 10px 0; }
    .checkbox-row input[type=checkbox] {
      width: 16px; height: 16px; accent-color: var(--accent); cursor: pointer;
    }
    .checkbox-row label { font-size: .82rem; color: var(--muted); cursor: pointer; }

    .btn-add {
      display: inline-flex; align-items: center; gap: 8px;
      background: var(--accent); color: #000; border: none; border-radius: 8px;
      font-family: var(--fb); font-size: .78rem; font-weight: 700;
      letter-spacing: 1.5px; text-transform: uppercase;
      padding: 12px 24px; cursor: pointer;
      transition: opacity .2s, transform .15s, box-shadow .2s;
      margin-top: 8px;
    }
    .btn-add:hover { opacity: .88; transform: translateY(-1px); box-shadow: 0 6px 24px rgba(232,196,104,.25); }

    /* ─ SEARCH BAR ─ */
    .table-controls {
      display: flex; align-items: center; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;
    }
    .search-wrap {
      display: flex; align-items: center; gap: 8px;
      background: var(--surface); border: 1px solid var(--border); border-radius: 8px; padding: 9px 14px;
      flex: 1; min-width: 200px; transition: border-color .2s;
    }
    .search-wrap:focus-within { border-color: var(--accent); }
    .search-wrap input {
      background: none; border: none; outline: none;
      color: var(--text); font-family: var(--fb); font-size: .85rem; width: 100%;
    }
    .search-wrap input::placeholder { color: var(--muted); }

    .table-count { font-size: .75rem; color: var(--muted); white-space: nowrap; }

    /* ─ TABLE ─ */
    .table-wrap { overflow-x: auto; border-radius: 12px; border: 1px solid var(--border); }
    table { width: 100%; border-collapse: collapse; }
    thead { background: var(--surf2); }
    thead th {
      padding: 12px 16px; text-align: left;
      font-size: .62rem; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: var(--muted);
      white-space: nowrap;
    }
    tbody tr { border-top: 1px solid var(--border); transition: background .15s; }
    tbody tr:hover { background: rgba(255,255,255,.02); }
    tbody td { padding: 14px 16px; font-size: .82rem; vertical-align: middle; }

    .td-thumb {
      width: 44px; height: 62px; object-fit: cover;
      border-radius: 6px; display: block;
    }
    .td-title { font-weight: 500; max-width: 220px; }
    .td-genre { color: var(--muted); font-size: .75rem; max-width: 160px; }
    .type-pill {
      font-size: .62rem; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase;
      padding: 3px 9px; border-radius: 20px;
    }
    .type-movie  { background: rgba(99,102,241,.15); border: 1px solid rgba(99,102,241,.3); color: #a5b4fc; }
    .type-series { background: rgba(34,197,94,.1);  border: 1px solid rgba(34,197,94,.25); color: #86efac; }
    .type-anime  { background: rgba(236,72,153,.1); border: 1px solid rgba(236,72,153,.25); color: #f9a8d4; }
    .rating-val { color: var(--accent); font-weight: 600; }

    .featured-btn {
      background: none; border: 1px solid var(--border); border-radius: 6px;
      font-family: var(--fb); font-size: .68rem; font-weight: 600; letter-spacing: 1px; text-transform: uppercase;
      padding: 5px 10px; cursor: pointer; transition: all .2s;
      color: var(--muted);
    }
    .featured-btn.on  { background: rgba(232,196,104,.1); border-color: rgba(232,196,104,.3); color: var(--accent); }
    .featured-btn:hover { border-color: var(--accent); color: var(--accent); }

    .btn-delete {
      background: rgba(239,68,68,.08); border: 1px solid rgba(239,68,68,.2);
      color: #f87171; border-radius: 6px;
      font-family: var(--fb); font-size: .68rem; font-weight: 600; letter-spacing: 1px; text-transform: uppercase;
      padding: 5px 10px; cursor: pointer; transition: background .2s;
    }
    .btn-delete:hover { background: rgba(239,68,68,.18); }

    .empty-row td {
      text-align: center; padding: 60px 20px;
      color: var(--muted); font-size: .88rem;
    }

    /* ─ PANEL COLLAPSE ─ */
    .panel-body.collapsed { display: none; }
  </style>
</head>
<body>

<nav class="admin-nav">
  <div class="nav-brand">
    <div class="nav-logo">TALKFLIX</div>
    <span class="nav-tag">Admin</span>
  </div>
  <div class="nav-actions">
    <a href="index.php" class="nav-site-link" target="_blank">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
      View Site
    </a>
    <form method="POST" style="display:inline">
      <input type="hidden" name="action" value="logout">
      <button type="submit" class="btn-logout">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        Logout
      </button>
    </form>
  </div>
</nav>

<div class="admin-layout">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="sidebar-section">
      <div class="sidebar-label">Overview</div>
      <div class="stat-card"><span class="stat-card-label">Total Titles</span><span class="stat-card-num"><?= $totalMedia ?></span></div>
      <div class="stat-card"><span class="stat-card-label">Total Reviews</span><span class="stat-card-num"><?= $totalReviews ?></span></div>
    </div>
    <div class="sidebar-section">
      <div class="sidebar-label">Filter by Type</div>
      <nav class="filter-nav">
        <a href="admin.php" class="<?= $filter === 'all' ? 'active' : '' ?>">
          <span class="filter-dot"></span> All Titles <small style="margin-left:auto;color:var(--muted)"><?= $totalMedia ?></small>
        </a>
        <a href="admin.php?type=movie" class="<?= $filter === 'movie' ? 'active' : '' ?>">
          <span class="filter-dot"></span> Movies <small style="margin-left:auto;color:var(--muted)"><?= $totalMovies ?></small>
        </a>
        <a href="admin.php?type=series" class="<?= $filter === 'series' ? 'active' : '' ?>">
          <span class="filter-dot"></span> Series <small style="margin-left:auto;color:var(--muted)"><?= $totalSeries ?></small>
        </a>
        <a href="admin.php?type=anime" class="<?= $filter === 'anime' ? 'active' : '' ?>">
          <span class="filter-dot"></span> Anime <small style="margin-left:auto;color:var(--muted)"><?= $totalAnime ?></small>
        </a>
      </nav>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="main">

    <?php if ($success): ?>
    <div class="alert alert-success">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
      <?= htmlspecialchars($success) ?>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-error">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <!-- ADD MEDIA PANEL -->
    <div class="panel">
      <div class="panel-header">
        <div class="panel-title">Add New Title</div>
        <button class="panel-toggle" onclick="togglePanel(this)">Collapse ▲</button>
      </div>
      <div class="panel-body" id="add-panel">
        <form method="POST" action="">
          <input type="hidden" name="action" value="add">
          <div class="form-grid">
            <div class="field">
              <label>Title *</label>
              <input type="text" name="title" placeholder="e.g. Inception" required>
            </div>
            <div class="field">
              <label>Type *</label>
              <select name="type" required>
                <option value="">— Select type —</option>
                <option value="movie">Movie</option>
                <option value="series">TV Series</option>
                <option value="anime">Anime</option>
              </select>
            </div>
            <div class="field">
              <label>Genre(s) * <small style="letter-spacing:0;text-transform:none;font-weight:400">(comma-separated)</small></label>
              <input type="text" name="genre" placeholder="e.g. Drama,Thriller,Sci-Fi" required>
            </div>
            <div class="field">
              <label>Year *</label>
              <input type="number" name="year" placeholder="e.g. 2023" min="1900" max="2099" required>
            </div>
            <div class="field">
              <label>Duration</label>
              <input type="text" name="duration" placeholder="e.g. 148 min or 4 Seasons">
            </div>
            <div class="field">
              <label>IMDb Rating * <small style="letter-spacing:0;text-transform:none;font-weight:400">(0 – 10)</small></label>
              <input type="number" name="rating" placeholder="e.g. 8.7" min="0" max="10" step="0.1" required>
            </div>
            <div class="field span2">
              <label>Image URL *</label>
              <input type="url" name="image_url" placeholder="https://image.tmdb.org/t/p/w500/..." required>
            </div>
            <div class="field span2">
              <label>Description *</label>
              <textarea name="description" rows="3" placeholder="Write a brief synopsis of the title…" required></textarea>
            </div>
          </div>
          <div class="checkbox-row">
            <input type="checkbox" name="featured" id="featured-check">
            <label for="featured-check">Mark as Featured (shown on homepage hero &amp; featured row)</label>
          </div>
          <button type="submit" class="btn-add">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add Title
          </button>
        </form>
      </div>
    </div>

    <!-- MEDIA TABLE -->
    <div class="panel">
      <div class="panel-header">
        <div class="panel-title">Manage Titles</div>
      </div>
      <div class="panel-body">
        <div class="table-controls">
          <form method="GET" action="" style="display:flex;align-items:center;gap:10px;flex:1">
            <?php if ($filter !== 'all'): ?><input type="hidden" name="type" value="<?= htmlspecialchars($filter) ?>"><?php endif; ?>
            <div class="search-wrap">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--muted);flex-shrink:0"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
              <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search titles…">
            </div>
            <button type="submit" class="btn-add" style="margin-top:0;padding:10px 18px">Search</button>
            <?php if ($search): ?><a href="admin.php<?= $filter !== 'all' ? '?type='.$filter : '' ?>" style="font-size:.78rem;color:var(--muted)">Clear</a><?php endif; ?>
          </form>
          <span class="table-count"><?= mysqli_num_rows($mediaRes) ?> result<?= mysqli_num_rows($mediaRes) !== 1 ? 's' : '' ?></span>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Poster</th>
                <th>Title</th>
                <th>Type</th>
                <th>Genre</th>
                <th>Year</th>
                <th>Rating</th>
                <th>Featured</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($mediaRes) === 0): ?>
              <tr class="empty-row"><td colspan="8">No titles found.</td></tr>
              <?php else: while ($m = mysqli_fetch_assoc($mediaRes)): ?>
              <tr>
                <td>
                  <img class="td-thumb" src="<?= htmlspecialchars($m['image_url']) ?>" alt="<?= htmlspecialchars($m['title']) ?>"
                       onerror="this.src='https://via.placeholder.com/44x62/0f1219/6b7280?text=N/A'">
                </td>
                <td>
                  <div class="td-title"><?= htmlspecialchars($m['title']) ?></div>
                  <div style="font-size:.72rem;color:var(--muted);margin-top:2px"><?= $m['duration'] ? htmlspecialchars($m['duration']) : '—' ?></div>
                </td>
                <td><span class="type-pill type-<?= $m['type'] ?>"><?= $m['type'] === 'series' ? 'Series' : ucfirst($m['type']) ?></span></td>
                <td><div class="td-genre"><?= htmlspecialchars($m['genre']) ?></div></td>
                <td><?= (int)$m['year_release'] ?></td>
                <td><span class="rating-val"><?= number_format($m['rating_imdb'],1) ?></span></td>
                <td>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="action" value="toggle_featured">
                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                    <input type="hidden" name="val" value="<?= (int)$m['featured'] ?>">
                    <button type="submit" class="featured-btn <?= $m['featured'] ? 'on' : '' ?>">
                      <?= $m['featured'] ? '★ Featured' : '☆ Set' ?>
                    </button>
                  </form>
                </td>
                <td>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Delete \"<?= addslashes($m['title']) ?>\"? All its reviews will also be removed.')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                    <button type="submit" class="btn-delete">Delete</button>
                  </form>
                </td>
              </tr>
              <?php endwhile; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </main>
</div>

<script>
function togglePanel(btn) {
  const body = document.getElementById('add-panel');
  const collapsed = body.classList.toggle('collapsed');
  btn.textContent = collapsed ? 'Expand ▼' : 'Collapse ▲';
}
</script>
</body>
</html>
