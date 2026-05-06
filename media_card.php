<?php?>
<div class="card" data-genre="<?= htmlspecialchars($item['genre']) ?>" onclick="openModal(<?= (int)$item['id'] ?>)">
  <img class="card-img" src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading="lazy">
  <span class="card-rating"><?= number_format($item['rating_imdb'],1) ?></span>
  <div class="card-overlay">
    <div class="card-title"><?= htmlspecialchars($item['title']) ?></div>
    <div class="card-meta">
      <span class="stars"><?= str_repeat('★', round($item['rating_imdb']/2)).str_repeat('☆', 5-round($item['rating_imdb']/2)) ?></span>
      <span><?= number_format($item['rating_imdb'],1) ?></span>
    </div>
    <button class="btn-review" onclick="event.stopPropagation();openModal(<?= (int)$item['id'] ?>)">Write a Review</button>
  </div>
</div>
