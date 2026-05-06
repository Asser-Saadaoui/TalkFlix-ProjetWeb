<?php
session_start();
require_once 'config.php';

$hero = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM media WHERE featured=1 ORDER BY rating_imdb DESC LIMIT 1"));


$featuredRes = mysqli_query($conn,
    "SELECT * FROM media WHERE featured=1 ORDER BY rating_imdb DESC LIMIT 3");


$trendingRes = mysqli_query($conn, "SELECT * FROM media ORDER BY rating_imdb DESC LIMIT 8");
$moviesRes   = mysqli_query($conn, "SELECT * FROM media WHERE type='movie' ORDER BY rating_imdb DESC LIMIT 8");
$seriesRes   = mysqli_query($conn, "SELECT * FROM media WHERE type='series' ORDER BY rating_imdb DESC LIMIT 8");

$allSeriesRes = mysqli_query($conn, "SELECT * FROM media WHERE type='series' ORDER BY rating_imdb DESC");
$allAnimeRes  = mysqli_query($conn, "SELECT * FROM media WHERE type='anime'  ORDER BY rating_imdb DESC");
$allMoviesRes = mysqli_query($conn, "SELECT * FROM media WHERE type='movie'  ORDER BY rating_imdb DESC");


$stats = [
    'total'  => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM reviews"))['c'],
    'movies' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM reviews r JOIN media m ON r.media_id=m.id WHERE m.type='movie'"))['c'],
    'series' => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM reviews r JOIN media m ON r.media_id=m.id WHERE m.type='series'"))['c'],
    'anime'  => mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM reviews r JOIN media m ON r.media_id=m.id WHERE m.type='anime'"))['c'],
];
$reviewsRes = mysqli_query($conn,
    "SELECT r.*, m.title, m.type, m.image_url
     FROM reviews r JOIN media m ON r.media_id=m.id
     ORDER BY r.review_date DESC LIMIT 30");

function renderCards($res) {
    while ($item = mysqli_fetch_assoc($res)) include 'media_card.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TalkFlix</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
  <div class="nav-logo" onclick="navigate('home')">TALKFLIX</div>
  <ul class="nav-links">
    <li><a href="#" data-page="home" class="active">Home</a></li>
    <li><a href="#" data-page="series">Series</a></li>
    <li><a href="#" data-page="anime">Anime</a></li>
    <li><a href="#" data-page="movies">Movies</a></li>
  </ul>
  <div class="nav-right">
    <div class="nav-search">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      <input id="search-input" type="text" placeholder="Search titles, genres…">
    </div>
    <button class="nav-reviewed-btn" onclick="navigate('reviews')">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
      <span>Latest Reviews</span>
    </button>
    <?php if (!empty($_SESSION['user_id'])): ?>
    <div class="nav-user">
      <span class="nav-user-name">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <?= htmlspecialchars($_SESSION['user_username']) ?>
      </span>
      <a href="logout.php" class="nav-logout">Sign out</a>
    </div>
    <?php else: ?>
    <div class="nav-auth">
      <a href="login.php" class="nav-auth-link">Sign in</a>
      <a href="register.php" class="nav-auth-register">Register</a>
    </div>
    <?php endif; ?>
  </div>
</nav>

<div id="page-home" class="page active">
  <?php if ($hero): $s = round($hero['rating_imdb']/2); ?>
  <section class="hero">
    <div class="hero-bg" style="background-image:url('<?= $hero['image_url'] ?>')"></div>
    <div class="hero-gradient"></div>
    <div class="hero-content">
      <div class="hero-badge">
        <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/></svg>
        Featured Tonight
      </div>
      <h1 class="hero-title"><?=$hero['title']?></h1>
      <div class="hero-meta">
        <span class="stars"><?= str_repeat('★',$s).str_repeat('☆',5-$s) ?></span>
        <span class="sep">|</span><span><?= number_format($hero['rating_imdb'],1) ?> / 10</span>
        <span class="sep">|</span><span><?= (int)$hero['year_release'] ?></span>
        <span class="sep">|</span><span><?= (int)$hero['duration'] ?> min</span>
      </div>
      <p class="hero-desc"><?= $hero['description'] ?></p>
      <div class="hero-actions">
        <button class="btn-primary" onclick="openModal(<?= (int)$hero['id'] ?>)">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/></svg>
          Write a Review
        </button>
        <button class="btn-ghost" onclick="openModal(<?= (int)$hero['id'] ?>)">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
          More Info
        </button>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section class="section" style="padding-top:0">
    <div class="section-header"><h2 class="section-title">Featured</h2></div>
    <div class="featured-row">
      <?php while ($item = mysqli_fetch_assoc($featuredRes)): ?>
      <div class="featured-card" onclick="openModal(<?= (int)$item['id'] ?>)">
        <img src="<?= $item['image_url'] ?>" alt="<?= $item['title'] ?>" loading="lazy">
        <div class="featured-card-info">
          <div class="card-title"><?=$item['title'] ?></div>
          <div class="card-meta">
            <span class="stars"><?= str_repeat('★', round($item['rating_imdb']/2)) ?></span>
            <span><?= number_format($item['rating_imdb'],1) ?></span>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  </section>

  <section class="section">
    <div class="section-header">
      <h2 class="section-title" data-trending>Trending Now</h2>
      <a href="#" class="section-link" data-nav="movies">See all →</a>
    </div>
    <div class="grid" id="home-trending"><?php renderCards($trendingRes); ?></div>
  </section>

  <section class="section">
    <div class="section-header">
      <h2 class="section-title">Top Movies</h2>
      <a href="#" class="section-link" data-nav="movies">See all →</a>
    </div>
    <div class="grid" id="home-movies"><?php renderCards($moviesRes); ?></div>
  </section>

  <section class="section">
    <div class="section-header">
      <h2 class="section-title">Top Series</h2>
      <a href="#" class="section-link" data-nav="series">See all →</a>
    </div>
    <div class="grid" id="home-series"><?php renderCards($seriesRes); ?></div>
  </section>
</div>

<div id="page-series" class="page">
  <div class="page-hero" style="--hero-bg:linear-gradient(135deg,#0a1628,#0d1a35,#080a0f)">
    <div class="page-hero-bg"></div><div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <div class="page-hero-label">Browse</div>
      <h1 class="page-hero-title">TV SERIES</h1>
      <p class="page-hero-sub">Award-winning dramas, thrillers &amp; comedies</p>
    </div>
  </div>
  <section class="section">
    <div class="filter-bar">
      <button class="filter-pill active" data-genre="all">All</button>
      <button class="filter-pill" data-genre="Drama">Drama</button>
      <button class="filter-pill" data-genre="Thriller">Thriller</button>
      <button class="filter-pill" data-genre="Sci-Fi">Sci-Fi</button>
      <button class="filter-pill" data-genre="Comedy">Comedy</button>
      <button class="filter-pill" data-genre="Fantasy">Fantasy</button>
      <button class="filter-pill" data-genre="Mystery">Mystery</button>
      <button class="filter-pill" data-genre="History">History</button>
    </div>
    <div class="grid wide" id="series-grid"><?php renderCards($allSeriesRes); ?></div>
  </section>
</div>


<div id="page-anime" class="page">
  <div class="page-hero" style="--hero-bg:linear-gradient(135deg,#1a0a2e,#0f1040,#080a0f)">
    <div class="page-hero-bg"></div><div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <div class="page-hero-label">Browse</div>
      <h1 class="page-hero-title">ANIME</h1>
      <p class="page-hero-sub">The finest in Japanese animation</p>
    </div>
  </div>
  <section class="section">
    <div class="filter-bar">
      <button class="filter-pill active" data-genre="all">All</button>
      <button class="filter-pill" data-genre="Action">Action</button>
      <button class="filter-pill" data-genre="Fantasy">Fantasy</button>
      <button class="filter-pill" data-genre="Drama">Drama</button>
      <button class="filter-pill" data-genre="Horror">Horror</button>
      <button class="filter-pill" data-genre="Sports">Sports</button>
      <button class="filter-pill" data-genre="Mystery">Mystery</button>
      <button class="filter-pill" data-genre="History">History</button>
    </div>
    <div class="grid wide" id="anime-grid"><?php renderCards($allAnimeRes); ?></div>
  </section>
</div>

<div id="page-movies" class="page">
  <div class="page-hero" style="--hero-bg:linear-gradient(135deg,#1a0808,#280d0d,#080a0f)">
    <div class="page-hero-bg"></div><div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <div class="page-hero-label">Browse</div>
      <h1 class="page-hero-title">MOVIES</h1>
      <p class="page-hero-sub">From arthouse gems to blockbuster hits</p>
    </div>
  </div>
  <section class="section">
    <div class="filter-bar">
      <button class="filter-pill active" data-genre="all">All</button>
      <button class="filter-pill" data-genre="Drama">Drama</button>
      <button class="filter-pill" data-genre="Thriller">Thriller</button>
      <button class="filter-pill" data-genre="Sci-Fi">Sci-Fi</button>
      <button class="filter-pill" data-genre="Romance">Romance</button>
      <button class="filter-pill" data-genre="History">History</button>
      <button class="filter-pill" data-genre="Crime">Crime</button>
      <button class="filter-pill" data-genre="Fantasy">Fantasy</button>
    </div>
    <div class="grid wide" id="movies-grid"><?php renderCards($allMoviesRes); ?></div>
  </section>
</div>

<div id="page-reviews" class="page">
  <div class="page-hero" style="--hero-bg:linear-gradient(135deg,#0f1810,#0d1a10,#080a0f)">
    <div class="page-hero-bg"></div><div class="page-hero-overlay"></div>
    <div class="page-hero-content">
      <div class="page-hero-label">Community</div>
      <h1 class="page-hero-title">LATEST REVIEWS</h1>
      <p class="page-hero-sub">What everyone has been watching and rating</p>
    </div>
  </div>
  <section class="section">
    <div class="stats-bar" id="stats-bar">
      <div class="stat"><div class="stat-number"><?= $stats['total'] ?></div><div class="stat-label">Total Reviews</div></div>
      <div class="stat"><div class="stat-number"><?= $stats['movies'] ?></div><div class="stat-label">Movies</div></div>
      <div class="stat"><div class="stat-number"><?= $stats['series'] ?></div><div class="stat-label">Series</div></div>
      <div class="stat"><div class="stat-number"><?= $stats['anime'] ?></div><div class="stat-label">Anime</div></div>
    </div>
    <div class="reviewed-grid" id="reviews-list">
      <?php if (mysqli_num_rows($reviewsRes) === 0): ?>
      <div class="empty-state" style="grid-column:1/-1">
        <div class="empty-state-icon">★</div>
        <h3>No Reviews Yet</h3>
        <p>Be the first to review a title.</p>
      </div>
      <?php else: while ($r = mysqli_fetch_assoc($reviewsRes)): ?>
      <div class="reviewed-card" onclick="openModal(<?= (int)$r['media_id'] ?>)">
        <div class="reviewed-card-poster"><img src="<?= $r['image_url'] ?>" alt="<?= $r['title'] ?>"></div>
        <div class="reviewed-card-body">
          <div class="reviewed-card-type"><?= ucfirst($r['type']) ?></div>
          <div class="reviewed-card-title"><?= $r['title'] ?></div>
          <div class="reviewed-card-stars"><?= str_repeat('★',(int)$r['stars']).str_repeat('☆',5-(int)$r['stars']) ?></div>
          <div class="reviewed-card-review">
            <?= $r['reviewer_name'] ?>
            <?php if ($r['review_text']): ?> — "<?= $r['review_text'] ?>"<?php endif; ?>
          </div>
          <div class="reviewed-card-date"><?= date('M j, Y', strtotime($r['review_date'])) ?></div>
        </div>
      </div>
      <?php endwhile; endif; ?>
    </div>
  </section>
</div>


<div id="modal-backdrop" class="modal-backdrop" aria-modal="true" role="dialog">
  <div class="modal" id="modal-inner"></div>
</div>

<script>window.TALKFLIX_USER = <?= json_encode($_SESSION['user_username'] ?? '') ?>;</script>
<script src="main.js"></script>
</body>
</html>