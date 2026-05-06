const state = { page: 'home', modal: null, starSelected: 0 };
const $ = id => document.getElementById(id);

function escHtml(s) {
    if (!s) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function starsHTML(n) { return '★'.repeat(n) + '☆'.repeat(5 - n); }
function formatDate(d) { return new Date(d).toLocaleDateString('en-US', { month:'short', day:'numeric', year:'numeric' }); }


function navigate(page) {
    state.page = page;
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.nav-links a').forEach(a => a.classList.toggle('active', a.dataset.page === page));
    const el = $(`page-${page}`);
    if (el) el.classList.add('active');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}


function openModal(id) {
    state.starSelected = 0;
    $('modal-inner').innerHTML = `<div class="modal-body" style="display:flex;align-items:center;justify-content:center;min-height:200px;"><div style="color:var(--muted)">Loading…</div></div>`;
    $('modal-backdrop').classList.add('open');
    document.body.style.overflow = 'hidden';
    fetch(`get_media.php?id=${id}`)
        .then(r => r.json())
        .then(data => { if (data.error) { closeModal(); return; } state.modal = data.media; renderModal(data.media, data.reviews); })
        .catch(() => closeModal());
}

function renderModal(item, reviews) {
    const typeLabel = { movie:'Movie', series:'TV Series', anime:'Anime' }[item.type] || item.type;
    const genres    = item.genre ? item.genre.split(',').map(g => g.trim()) : [];
    const imdbStars = Math.round(item.rating_imdb / 2);
    $('modal-inner').innerHTML = `
        <div class="modal-poster">
            <img src="${escHtml(item.image_url)}" alt="${escHtml(item.title)}">
            <div class="modal-poster-overlay"></div>
        </div>
        <div class="modal-body">
            <button class="modal-close" onclick="closeModal()">✕</button>
            <div class="modal-badges">
                <span class="badge accent">${typeLabel}</span>
                ${genres.map(g => `<span class="badge">${escHtml(g)}</span>`).join('')}
                <span class="badge">${item.year_release}</span>
            </div>
            <div class="modal-title">${escHtml(item.title)}</div>
            <div class="modal-meta">
                <span class="stars">${starsHTML(imdbStars)}</span>
                <span class="sep">|</span>
                <span>${parseFloat(item.rating_imdb).toFixed(1)} / 10 IMDb</span>
            </div>
            <p class="modal-description">${escHtml(item.description)}</p>
            <div class="modal-divider"></div>
            <div>
                <div class="modal-section-title">Your Name</div>
                <input type="text" id="reviewer-name" class="review-input" placeholder="Enter your name…" value="${escHtml(window.TALKFLIX_USER || '')}">
            </div>
            <div>
                <div class="modal-section-title">Your Rating</div>
                <div class="star-rating" id="star-row">
                    ${[1,2,3,4,5].map(i => `<span class="star" onmouseenter="renderStars(${i})" onmouseleave="renderStars(state.starSelected)" onclick="selectStar(${i})">★</span>`).join('')}
                </div>
            </div>
            <div>
                <div class="modal-section-title">Your Review</div>
                <textarea class="review-input" id="review-text" placeholder="Write your thoughts…" rows="3"></textarea>
            </div>
            <button class="modal-submit" onclick="submitReview(${item.id})">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                Save Review
            </button>
            <div class="modal-divider"></div>
            <div class="modal-section-title">Community Reviews (<span id="review-count">${reviews.length}</span>)</div>
            <div id="modal-reviews-list">
                ${renderReviewItems(reviews)}
            </div>
        </div>`;
}

function renderReviewItems(reviews) {
    if (!reviews.length) return '<p style="font-size:.82rem;color:var(--muted)">No reviews yet. Be the first!</p>';
    return reviews.map(r => `
        <div class="modal-review-item">
            <div class="modal-review-item-header">
                <span class="modal-review-item-name">${escHtml(r.reviewer_name)}</span>
            </div>
            <div class="modal-review-item-stars">${starsHTML(parseInt(r.stars))}</div>
            ${r.review_text ? `<p class="modal-review-item-text">"${escHtml(r.review_text)}"</p>` : ''}
        </div>`).join('');
}

function closeModal() {
    $('modal-backdrop').classList.remove('open');
    document.body.style.overflow = '';
    state.modal = null;
}


function selectStar(n) { state.starSelected = n; renderStars(n); }
function renderStars(active) {
    document.querySelectorAll('#star-row .star').forEach((s, i) => s.classList.toggle('active', i < active));
}


function submitReview(mediaId) {
    const stars        = state.starSelected;
    const reviewerName = $('reviewer-name')?.value.trim() || '';
    const reviewText   = $('review-text')?.value.trim()   || '';
    if (!reviewerName || !stars) return;

    const fd = new FormData();
    fd.append('media_id',      mediaId);
    fd.append('reviewer_name', reviewerName);
    fd.append('stars',         stars);
    fd.append('review_text',   reviewText);

    fetch('submit_review.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;

            // 1. Prepend to modal reviews list immediately
            const newReview = { reviewer_name: reviewerName, stars, review_text: reviewText };
            const list = $('modal-reviews-list');
            if (list) list.insertAdjacentHTML('afterbegin', renderReviewItems([newReview]));

            // 2. Update review count in modal
            const countEl = $('review-count');
            if (countEl) countEl.textContent = parseInt(countEl.textContent) + 1;

            // 3. Prepend to Latest Reviews page list instantly
            const reviewsList = $('reviews-list');
            if (reviewsList && state.modal) {
                const m = state.modal;
                const typeLabel = { movie:'Movie', series:'TV Series', anime:'Anime' }[m.type] || m.type;
                const card = document.createElement('div');
                card.className = 'reviewed-card';
                card.setAttribute('onclick', `openModal(${mediaId})`);
                card.innerHTML = `
                    <div class="reviewed-card-poster"><img src="${escHtml(m.image_url)}" alt="${escHtml(m.title)}"></div>
                    <div class="reviewed-card-body">
                        <div class="reviewed-card-type">${typeLabel}</div>
                        <div class="reviewed-card-title">${escHtml(m.title)}</div>
                        <div class="reviewed-card-stars">${starsHTML(stars)}</div>
                        <div class="reviewed-card-review">${escHtml(reviewerName)}${reviewText ? ` — "${escHtml(reviewText)}"` : ''}</div>
                        <div class="reviewed-card-date">Just now</div>
                    </div>`;
                reviewsList.insertBefore(card, reviewsList.firstChild);
            }

            // 4. Clear form inputs
            if ($('reviewer-name')) $('reviewer-name').value = '';
            if ($('review-text'))   $('review-text').value   = '';
            state.starSelected = 0;
            renderStars(0);
        });
}


document.querySelectorAll('.filter-bar').forEach(bar => {
    bar.addEventListener('click', e => {
        const pill = e.target.closest('.filter-pill');
        if (!pill) return;
        bar.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
        pill.classList.add('active');
        const genre = pill.dataset.genre;
        const grid  = pill.closest('.page').querySelector('.grid');
        if (!grid) return;
        grid.querySelectorAll('.card').forEach(card => {
            card.style.display = (genre === 'all' || (card.dataset.genre || '').includes(genre)) ? '' : 'none';
        });
    });
});


let searchTimer = null;
$('search-input').addEventListener('input', e => {
    const q = e.target.value.trim();
    clearTimeout(searchTimer);
    const grid  = $('home-trending');
    const title = document.querySelector('.section-title[data-trending]');
    if (!q) { location.reload(); return; }
    searchTimer = setTimeout(() => {
        fetch(`search.php?q=${encodeURIComponent(q)}`)
            .then(r => r.text())
            .then(html => {
                navigate('home');
                if (grid)  grid.innerHTML = html || '<p style="color:var(--muted);padding:20px">No results found.</p>';
                if (title) title.textContent = `Search: "${e.target.value}"`;
            });
    }, 300);
});

document.querySelectorAll('.nav-links a').forEach(a =>
    a.addEventListener('click', e => { e.preventDefault(); navigate(a.dataset.page); }));
document.querySelectorAll('[data-nav]').forEach(el =>
    el.addEventListener('click', e => { e.preventDefault(); navigate(el.dataset.nav); }));
$('modal-backdrop').addEventListener('click', e => { if (e.target === $('modal-backdrop')) closeModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && state.modal) closeModal(); });
navigate('home');