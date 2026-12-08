/* ═══════════════════════════════════════════════
   AfriAsante Agency — Main JS
   ═══════════════════════════════════════════════ */

(function () {
  const meta = n => { const m = document.querySelector('meta[name="' + n + '"]'); return m ? m.content : ''; };
  window.AF = { csrf: meta('csrf-token'), base: meta('site-url').replace(/\/$/, '') };
  AF.placeholder = AF.base + '/assets/img/placeholder.svg';

  // Every jQuery AJAX request carries the CSRF token.
  if (window.jQuery) jQuery.ajaxSetup({ headers: { 'X-CSRF-Token': AF.csrf } });

  // Broken images fall back to a local placeholder (capture phase catches all <img> errors).
  document.addEventListener('error', function (e) {
    const el = e.target;
    if (el && el.tagName === 'IMG' && !el.dataset.fallbackApplied) {
      el.dataset.fallbackApplied = '1';
      el.src = AF.placeholder;
    }
  }, true);

  // POST helper that returns parsed JSON. Always sends the CSRF token.
  AF.post = function (url, data) {
    return fetch(url, {
      method: 'POST',
      headers: { 'X-CSRF-Token': AF.csrf, 'X-Requested-With': 'fetch', 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams(data || {}),
      credentials: 'same-origin'
    }).then(r => r.json());
  };
})();

$(function () {

  /* ── Preloader ─────────────────────────────── */
  setTimeout(() => $('#preloader').addClass('hidden'), 600);

  /* ── Navbar scroll effect ──────────────────── */
  $(window).on('scroll', function () {
    $('#mainNav').toggleClass('scrolled', $(this).scrollTop() > 60);
  });

  /* ── Scroll animations ─────────────────────── */
  function checkVisible () {
    $('.fade-up, .fade-in').each(function () {
      const top = $(this)[0].getBoundingClientRect().top;
      if (top < window.innerHeight - 60) $(this).addClass('visible');
    });
  }
  $(window).on('scroll', checkVisible);
  checkVisible();
  window.afRevealNew = checkVisible;

  /* ── Admin sidebar toggle ──────────────────── */
  $('#sidebarToggle').on('click', function () {
    $('.admin-sidebar').toggleClass('open');
    $('.sidebar-overlay').toggleClass('active');
  });
  $('.sidebar-overlay').on('click', function () {
    $('.admin-sidebar').removeClass('open');
    $(this).removeClass('active');
  });

  /* ── Toast helper (text only, never HTML) ──── */
  window.showToast = function (msg, type = 'success') {
    const icon = type === 'success' ? '✓' : '✕';
    const el   = $('<div class="toast-msg"></div>').addClass(type).text(icon + ' ' + msg);
    $('#toast-container').append(el);
    setTimeout(() => el.fadeOut(400, () => el.remove()), 3500);
  };

  /* ── Talent filter chips ───────────────────── */
  $(document).on('click', '.filter-chip', function () {
    const $chip  = $(this);
    const filter = $chip.data('filter');
    const group  = $chip.data('group') || 'default';
    if (filter === undefined) return;

    $(`[data-group="${group}"]`).removeClass('active');
    $chip.addClass('active');

    if (filter === 'all') {
      $('[data-filter-item]').fadeIn(250);
    } else {
      $('[data-filter-item]').each(function () {
        const cats = ($(this).data('filter-item') || '').toLowerCase().split(',');
        if (cats.includes(String(filter).toLowerCase())) $(this).parent().fadeIn(250);
        else $(this).parent().fadeOut(200);
      });
    }
  });

  /* ── Live search ───────────────────────────── */
  $('#talentSearch').on('keyup', function () {
    const q = $(this).val().toLowerCase().trim();
    $('[data-filter-item]').each(function () {
      const text = String($(this).closest('[data-search]').data('search') || '').toLowerCase();
      $(this).closest('.col').toggle(text.includes(q) || q === '');
    });
  });

  /* ── Application form: file preview ───────── */
  $(document).on('change', '#photo_upload', function (e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = ev => $('#photo-preview').attr('src', ev.target.result).show();
    reader.readAsDataURL(file);
  });

  /* ── Generic image preview: <input type=file data-preview="#imgId"> ── */
  $(document).on('change', 'input[type=file][data-preview]', function (e) {
    const file = e.target.files[0];
    const $img = $($(this).data('preview'));
    if (!file || !$img.length) return;
    const reader = new FileReader();
    reader.onload = ev => $img.attr('src', ev.target.result).removeClass('d-none').show();
    reader.readAsDataURL(file);
  });

  /* ── Admin: confirm delete / destructive buttons ── */
  $(document).on('click', '[data-confirm]', function (e) {
    if (!confirm($(this).data('confirm'))) e.preventDefault();
  });

  /* ── Print / password reveal (no inline handlers: strict CSP) ── */
  $(document).on('click', '[data-print]', () => window.print());
  $(document).on('click', '[data-toggle-password]', function () {
    const i = document.querySelector($(this).data('togglePassword'));
    if (i) i.type = i.type === 'password' ? 'text' : 'password';
  });

  /* ── Admin: status select colour ───────────── */
  $('select[name="status"]').on('change', function () {
    const val  = $(this).val();
    const cols = { pending:'warning', approved:'success', rejected:'danger', active:'success', inactive:'secondary', new:'primary', viewed:'info', closed:'secondary', published:'success', draft:'secondary' };
    $(this).attr('class', `form-select border-${cols[val] || 'secondary'}`);
  }).trigger('change');

  /* ── Counter animation (stats strip); keeps suffix such as "+" ── */
  function animateCounter($el) {
    const raw = $el.text().trim();
    const target = parseInt(raw.replace(/[^\d]/g, ''), 10);
    if (isNaN(target)) return;
    const suffix = raw.replace(/^[\d,\s]+/, '');
    let count = 0;
    const step = Math.max(1, Math.ceil(target / 60));
    const timer = setInterval(() => {
      count = Math.min(count + step, target);
      $el.text(count + suffix);
      if (count >= target) clearInterval(timer);
    }, 20);
  }
  if ('IntersectionObserver' in window) {
    const statObserver = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) { animateCounter($(e.target)); statObserver.unobserve(e.target); }
      });
    }, { threshold: .5 });
    document.querySelectorAll('.stat-number[data-target]').forEach(el => statObserver.observe(el));
  }

  /* ═══════════ Campaign likes ═══════════ */
  $(document).on('click', '[data-campaign-like]', function (e) {
    e.preventDefault(); e.stopPropagation();
    const $b = $(this), id = $b.data('campaignLike');
    if ($b.prop('disabled')) return;
    $b.prop('disabled', true);
    AF.post(AF.base + '/campaign-like.php', { id: id })
      .then(res => {
        if (!res.ok) { showToast(res.error || 'Could not save your like.', 'error'); return; }
        $(`[data-campaign-like="${id}"]`).each(function () {
          $(this).toggleClass('is-liked', res.liked).attr('aria-pressed', res.liked ? 'true' : 'false')
            .find('i').attr('class', 'bi ' + (res.liked ? 'bi-heart-fill' : 'bi-heart'));
          $(this).find('.cp-like-count').text(res.count);
        });
      })
      .catch(() => showToast('Could not save your like. Please try again.', 'error'))
      .finally(() => $b.prop('disabled', false));
  });

  /* ═══════════ Campaigns: live search, filters, load more ═══════════ */
  const $cpForm = $('#campaignFilters');
  if ($cpForm.length) {
    const $grid = $('#campaignGrid'), $count = $('#campaignCount'), $more = $('#loadMoreCampaigns'), $empty = $('#campaignEmpty'), $clear = $('#campaignClear');
    let page = parseInt($more.data('page') || '1', 10) || 1, timer = null, reqId = 0;

    const params = (p) => {
      const q = new URLSearchParams(new FormData($cpForm[0]));
      [...q.keys()].forEach(k => { if (!q.get(k)) q.delete(k); });
      if (p > 1) q.set('page', p);
      return q;
    };
    const fetchPage = (p, append) => {
      const id = ++reqId;
      $grid.attr('aria-busy', 'true'); $more.prop('disabled', true).addClass('is-loading');
      const q = params(p); q.set('ajax', '1');
      return fetch($cpForm.attr('action') + '?' + q.toString(), { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
        .then(r => r.json())
        .then(res => {
          if (id !== reqId) return;
          if (append) $grid.append(res.html); else $grid.html(res.html);
          $count.text(res.count_label);
          $empty.toggleClass('d-none', res.count > 0);
          $more.toggleClass('d-none', !res.has_more);
          page = p;
          const shown = params(1);
          const s = shown.toString();
          history.replaceState(null, '', s ? '?' + s : location.pathname);
          const active = [...shown.keys()].some(k => k !== 'sort');
          $clear.toggleClass('d-none', !active);
          window.afRevealNew && window.afRevealNew();
        })
        .catch(() => showToast('Could not load campaigns. Please try again.', 'error'))
        .finally(() => { if (id === reqId) { $grid.attr('aria-busy', 'false'); $more.prop('disabled', false).removeClass('is-loading'); } });
    };

    $cpForm.on('submit', e => { e.preventDefault(); fetchPage(1, false); });
    $cpForm.on('change', 'select', () => fetchPage(1, false));
    $cpForm.on('input', 'input[name="q"]', () => { clearTimeout(timer); timer = setTimeout(() => fetchPage(1, false), 320); });
    $more.on('click', e => { e.preventDefault(); fetchPage(page + 1, true); });
    $clear.on('click', e => {
      e.preventDefault();
      $cpForm.find('input[name="q"]').val('');
      $cpForm.find('select').each(function () { this.selectedIndex = 0; });
      fetchPage(1, false);
    });
  }

  /* ═══════════ Testimonials: load more ═══════════ */
  $(document).on('click', '#loadMoreTestimonials', function (e) {
    e.preventDefault();
    const $b = $(this), next = parseInt($b.attr('data-page'), 10) + 1;
    $b.prop('disabled', true).addClass('is-loading');
    fetch($b.data('url') + '?page=' + next + '&ajax=1', { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
      .then(r => r.json())
      .then(res => {
        $('#testimonialGrid').append(res.html);
        $b.attr('data-page', next);
        if (!res.has_more) $b.remove();
        window.afRevealNew && window.afRevealNew();
      })
      .catch(() => showToast('Could not load more testimonials.', 'error'))
      .finally(() => $b.prop('disabled', false).removeClass('is-loading'));
  });

  /* ── Star rating input ─────────────────────── */
  $(document).on('change', '.star-input input', function () {
    const v = parseInt(this.value, 10);
    $(this).closest('.star-input').find('label i').each(function (i) {
      $(this).attr('class', 'bi ' + (i < v ? 'bi-star-fill' : 'bi-star'));
    });
  });

  /* ── Copy link button ──────────────────────── */
  $(document).on('click', '[data-copy-link]', function () {
    const url = $(this).data('copyLink') || location.href;
    (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject())
      .then(() => showToast('Link copied'))
      .catch(() => window.prompt('Copy this link:', url));
  });

  /* ═══════════ Gallery lightbox (keyboard accessible) ═══════════ */
  const $items = $('[data-lightbox]');
  if ($items.length) {
    let idx = 0, lastFocus = null;
    const $lb = $('<div class="af-lightbox" role="dialog" aria-modal="true" aria-label="Image viewer" hidden>' +
      '<button type="button" class="lb-close" aria-label="Close">&times;</button>' +
      '<button type="button" class="lb-prev" aria-label="Previous image"><i class="bi bi-chevron-left"></i></button>' +
      '<figure><img alt=""><figcaption></figcaption></figure>' +
      '<button type="button" class="lb-next" aria-label="Next image"><i class="bi bi-chevron-right"></i></button></div>').appendTo('body');
    const show = i => {
      idx = (i + $items.length) % $items.length;
      const $it = $items.eq(idx);
      $lb.find('img').attr({ src: $it.attr('href'), alt: $it.data('caption') || '' });
      $lb.find('figcaption').text($it.data('caption') || '');
    };
    const open = i => { lastFocus = document.activeElement; show(i); $lb.prop('hidden', false); $('body').addClass('lb-open'); $lb.find('.lb-close').trigger('focus'); };
    const close = () => { $lb.prop('hidden', true); $('body').removeClass('lb-open'); if (lastFocus) lastFocus.focus(); };
    $items.on('click', function (e) { e.preventDefault(); open($items.index(this)); });
    $lb.on('click', '.lb-close', close).on('click', '.lb-prev', () => show(idx - 1)).on('click', '.lb-next', () => show(idx + 1))
       .on('click', e => { if (e.target === $lb[0]) close(); });
    $(document).on('keydown', e => {
      if ($lb.prop('hidden')) return;
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowLeft') show(idx - 1);
      if (e.key === 'ArrowRight') show(idx + 1);
    });
  }

  /* ── Input rules: data-only="letters" (names) / data-only="digits" (phone numbers) ── */
  $(document).on('input', 'input[data-only]', function () {
    const mode = $(this).data('only');
    const re = mode === 'digits' ? /\D+/g : /[^\p{L} '\u2019.\-]+/gu;
    const v = this.value, c = v.replace(re, '');
    if (c !== v) this.value = c;
  });

  /* ── Admin: live character counter ─────────── */
  $('[data-maxlen]').each(function () {
    const $f = $(this), max = parseInt($f.data('maxlen'), 10);
    const $c = $('<div class="form-text text-end"></div>').insertAfter($f);
    const upd = () => $c.text($f.val().length + ' / ' + max);
    $f.attr('maxlength', max).on('input', upd); upd();
  });

});
