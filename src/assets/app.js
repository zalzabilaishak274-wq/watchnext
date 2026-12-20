/* WatchNext v2.0 — Interactive UI Controller */
(() => {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const toastStack = document.getElementById('toastStack');

  const STATUS_LABELS = {
    planned: 'Ingin Ditonton',
    watching: 'Sedang Ditonton',
    finished: 'Selesai',
    dropped: 'Dihentikan',
  };

  function showToast(message, type = 'ok') {
    if (!toastStack || !message) return;
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.textContent = message;
    toastStack.appendChild(el);
    setTimeout(() => {
      el.classList.add('hide');
      setTimeout(() => el.remove(), 260);
    }, 3200);
  }

  // Auto-fade PHP flash banner
  document.querySelectorAll('[data-toast-flash]').forEach((el) => {
    setTimeout(() => {
      el.style.transition = 'opacity .3s ease, transform .3s ease';
      el.style.opacity = '0';
      el.style.transform = 'translateY(-6px)';
      setTimeout(() => el.remove(), 320);
    }, 4200);
  });

  async function apiCall(payload) {
    const res = await fetch('api.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-Token': csrf,
      },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok || !data.ok) {
      throw new Error(data.error || 'Terjadi kesalahan pada server.');
    }
    return data;
  }

  function getCard(id) {
    return document.querySelector(`.card[data-card-id="${id}"]`);
  }

  function getItemData(id) {
    const card = getCard(id);
    if (!card) return null;
    try {
      return JSON.parse(card.dataset.item || '{}');
    } catch {
      return null;
    }
  }

  function setItemData(id, patch) {
    const card = getCard(id);
    if (!card) return;
    const data = getItemData(id) || {};
    card.dataset.item = JSON.stringify({ ...data, ...patch });
  }

  function applyStatusBadge(el, status, label) {
    if (!el) return;
    el.classList.remove('st-planned', 'st-watching', 'st-finished', 'st-dropped');
    el.classList.add(`st-${status}`);
    el.textContent = label || STATUS_LABELS[status] || status;
  }

  // ---------------- Favorite Toggle ----------------
  document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-fav-btn]');
    if (!btn || btn.classList.contains('static')) return;
    ev.stopPropagation();

    const id = Number(btn.dataset.id);
    if (!id) return;

    try {
      const res = await apiCall({ action: 'toggle_favorite', id });
      const active = Boolean(res.is_favorite);
      btn.classList.toggle('active', active);
      btn.classList.remove('pop');
      void btn.offsetWidth;
      btn.classList.add('pop');
      btn.title = active ? 'Hapus dari favorit' : 'Tambah ke favorit';
      const card = getCard(id);
      if (card) card.classList.toggle('is-fav', active);
      setItemData(id, { is_favorite: active ? 1 : 0 });
      showToast(res.message, 'ok');
    } catch (err) {
      showToast(err.message, 'err');
    }
  });

  // ---------------- Episode Stepper (+1 / -1) ----------------
  async function handleStepEpisode(id, delta) {
    try {
      const res = await apiCall({ action: 'step_episode', id, delta });
      const pct = res.percent ?? 0;

      // Update card
      const card = getCard(id);
      if (card) {
        const bar = card.querySelector('[data-ep-bar]');
        if (bar) bar.style.width = `${pct}%`;
        const lbl = card.querySelector('[data-ep-label]');
        if (lbl) {
          lbl.innerHTML = `Ep <strong>${res.watched_episodes}</strong>/${res.total_episodes ?? '—'}`;
        }
        applyStatusBadge(card.querySelector('[data-status-badge]'), res.status, res.status_label);
        const sel = card.querySelector('[data-status-select]');
        if (sel) sel.value = res.status;
      }

      // Update hero spotlight if matching
      const hero = document.querySelector(`.hero[data-id="${id}"]`);
      if (hero) {
        const hBar = hero.querySelector('[data-hero-bar]');
        if (hBar) hBar.style.width = `${pct}%`;
        const hEp = hero.querySelector('[data-hero-ep]');
        if (hEp && res.total_episodes) {
          hEp.innerHTML = `Episode <strong>${res.watched_episodes}</strong> / ${res.total_episodes} (${pct}%)`;
        }
      }

      setItemData(id, {
        watched_episodes: res.watched_episodes,
        status: res.status,
        status_label: res.status_label,
      });

      // Update detail modal if open for same item
      if (activeDetailId === id) {
        syncDetailEpisodes(getItemData(id));
        applyStatusBadge(document.getElementById('detailStatusBadge'), res.status, res.status_label);
      }

      showToast(res.message, 'ok');
    } catch (err) {
      showToast(err.message, 'err');
    }
  }

  document.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-ep-btn]');
    if (!btn) return;
    ev.stopPropagation();
    const id = Number(btn.dataset.id);
    const delta = Number(btn.dataset.delta || 1);
    if (id) handleStepEpisode(id, delta);
  });

  // ---------------- Quick Status Selector ----------------
  document.addEventListener('change', async (ev) => {
    const sel = ev.target.closest('[data-status-select]');
    if (!sel) return;
    const id = Number(sel.dataset.id);
    const status = sel.value;

    try {
      const res = await apiCall({ action: 'set_status', id, status });
      const card = getCard(id);
      if (card) {
        applyStatusBadge(card.querySelector('[data-status-badge]'), res.status, res.status_label);
        if (res.total_episodes) {
          const pct = Math.min(100, Math.round(res.watched_episodes / Math.max(1, res.total_episodes) * 100));
          const bar = card.querySelector('[data-ep-bar]');
          if (bar) bar.style.width = `${pct}%`;
          const lbl = card.querySelector('[data-ep-label]');
          if (lbl) lbl.innerHTML = `Ep <strong>${res.watched_episodes}</strong>/${res.total_episodes}`;
        }
      }
      setItemData(id, {
        status: res.status,
        status_label: res.status_label,
        watched_episodes: res.watched_episodes,
      });
      showToast(res.message, 'ok');
    } catch (err) {
      showToast(err.message, 'err');
    }
  });

  // ---------------- Grid / List View Switcher ----------------
  const catalogGrid = document.getElementById('catalogGrid');
  const viewButtons = document.querySelectorAll('[data-view-btn]');
  if (catalogGrid && viewButtons.length) {
    const applyView = (mode) => {
      catalogGrid.classList.toggle('list-view', mode === 'list');
      viewButtons.forEach((b) => b.classList.toggle('active', b.dataset.viewBtn === mode));
      try { localStorage.setItem('watchnext_view', mode); } catch {}
    };
    const saved = (() => {
      try { return localStorage.getItem('watchnext_view') || 'grid'; } catch { return 'grid'; }
    })();
    applyView(saved);
    viewButtons.forEach((btn) => {
      btn.addEventListener('click', () => applyView(btn.dataset.viewBtn));
    });
  }

  // ---------------- Detail Modal ----------------
  const detailModal = document.getElementById('detailModal');
  const deleteModal = document.getElementById('deleteModal');
  let activeDetailId = null;

  function openModal(modal) {
    if (!modal) return;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }
  function closeAllModals() {
    document.querySelectorAll('.modal.open').forEach((m) => {
      m.classList.remove('open');
      m.setAttribute('aria-hidden', 'true');
    });
    document.body.style.overflow = '';
    activeDetailId = null;
  }

  function syncDetailStars(rating) {
    document.querySelectorAll('#detailStars [data-star]').forEach((b) => {
      b.classList.toggle('on', Number(b.dataset.star) <= Number(rating || 0));
    });
  }

  function syncDetailEpisodes(item) {
    const block = document.getElementById('detailEpBlock');
    if (!block || !item) return;
    if (item.type === 'series' && item.total_episodes) {
      block.hidden = false;
      const pct = Math.min(100, Math.round((item.watched_episodes || 0) / Math.max(1, item.total_episodes) * 100));
      document.getElementById('detailEpBar').style.width = `${pct}%`;
      document.getElementById('detailEpText').innerHTML =
        `Episode <strong>${item.watched_episodes || 0}</strong> / ${item.total_episodes} (${pct}%)`;
    } else {
      block.hidden = true;
    }
  }

  function openDetail(id) {
    const item = getItemData(id);
    if (!item || !detailModal) return;
    activeDetailId = id;

    const poster = document.getElementById('detailPoster');
    poster.setAttribute('style', item.style || '');
    const img = document.getElementById('detailPosterImg');
    if (item.poster_url) {
      img.src = item.poster_url;
      img.hidden = false;
      img.onerror = () => { img.hidden = true; };
    } else {
      img.hidden = true;
      img.removeAttribute('src');
    }

    document.getElementById('detailInitials').textContent = item.initials || 'WN';
    document.getElementById('detailTypeSub').textContent = item.type_label || item.type;
    document.getElementById('detailType').textContent = item.type_label || item.type;
    applyStatusBadge(document.getElementById('detailStatusBadge'), item.status, item.status_label);
    document.getElementById('detailTitle').textContent = item.title;

    const parts = [];
    if (item.release_year) parts.push(item.release_year);
    if (item.duration_text) parts.push(item.duration_text);
    if (item.current_season) parts.push(`Season ${item.current_season}`);
    if (item.genre) parts.push(item.genre);
    if (item.platform) parts.push(item.platform);
    document.getElementById('detailMeta').textContent = parts.join(' · ') || 'Belum ada detail tambahan';

    document.getElementById('detailNotes').textContent = item.notes || 'Belum ada catatan untuk judul ini.';
    document.getElementById('detailEditLink').href = `form.php?id=${item.id}`;
    syncDetailStars(item.rating);
    syncDetailEpisodes(item);

    const delBtn = document.getElementById('detailDeleteBtn');
    delBtn.onclick = () => {
      closeAllModals();
      openDeleteConfirm(item.id, item.title);
    };

    openModal(detailModal);
  }

  function openDeleteConfirm(id, title) {
    if (!deleteModal) return;
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteTitle').textContent = `"${title}"`;
    openModal(deleteModal);
  }

  document.addEventListener('click', (ev) => {
    const openDetailEl = ev.target.closest('[data-open-detail]');
    if (openDetailEl && !ev.target.closest('[data-fav-btn]') && !ev.target.closest('[data-ep-btn]')) {
      openDetail(Number(openDetailEl.dataset.openDetail));
      return;
    }

    const delTrigger = ev.target.closest('[data-delete-btn]');
    if (delTrigger) {
      openDeleteConfirm(Number(delTrigger.dataset.id), delTrigger.dataset.title || '');
      return;
    }

    if (ev.target.closest('[data-close-modal]')) {
      closeAllModals();
    }
  });

  // Detail modal episode buttons
  document.getElementById('detailEpMinus')?.addEventListener('click', () => {
    if (activeDetailId) handleStepEpisode(activeDetailId, -1);
  });
  document.getElementById('detailEpPlus')?.addEventListener('click', () => {
    if (activeDetailId) handleStepEpisode(activeDetailId, 1);
  });

  // Detail modal interactive stars
  document.querySelectorAll('#detailStars [data-star]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!activeDetailId) return;
      const rating = Number(btn.dataset.star);
      try {
        const res = await apiCall({ action: 'set_rating', id: activeDetailId, rating });
        syncDetailStars(res.rating);
        setItemData(activeDetailId, { rating: res.rating || 0 });
        const card = getCard(activeDetailId);
        if (card) {
          const pill = card.querySelector('[data-rating-pill]');
          if (pill) {
            pill.hidden = false;
            pill.classList.remove('empty');
            pill.querySelector('span').textContent = res.rating;
          }
        }
        showToast(res.message, 'ok');
      } catch (err) {
        showToast(err.message, 'err');
      }
    });
  });

  // ---------------- Keyboard Shortcuts ----------------
  document.addEventListener('keydown', (ev) => {
    const tag = (ev.target.tagName || '').toLowerCase();
    const typing = tag === 'input' || tag === 'textarea' || tag === 'select';

    if (ev.key === 'Escape') {
      closeAllModals();
      return;
    }
    if (typing || ev.ctrlKey || ev.metaKey || ev.altKey) return;

    if (ev.key === '/') {
      const search = document.getElementById('searchInput');
      if (search) {
        ev.preventDefault();
        search.focus();
        search.select();
      }
    } else if (ev.key.toLowerCase() === 'n' && !document.getElementById('titleForm')) {
      window.location.href = 'form.php';
    }
  });

  // ---------------- Add / Edit Form Live Preview ----------------
  const form = document.getElementById('titleForm');
  if (form) {
    const fTitle = document.getElementById('f_title');
    const fType = document.getElementById('f_type');
    const fStatus = document.getElementById('f_status');
    const fYear = document.getElementById('f_year');
    const fGenre = document.getElementById('f_genre');
    const fPlatform = document.getElementById('f_platform');
    const fRating = document.getElementById('f_rating');
    const fFav = document.getElementById('f_fav');
    const fPoster = document.getElementById('f_poster');
    const fNotes = document.getElementById('f_notes');
    const filmFields = document.getElementById('filmFields');
    const seriesFields = document.getElementById('seriesFields');

    const PALETTES = {
      scifi:   ['#0b1936', '#1b3a73', '#22d3ee', '#7c5cff'],
      horror:  ['#1b0a14', '#4d1022', '#ff3d68', '#ff7a59'],
      fantasy: ['#1a1036', '#46227a', '#a855f7', '#38bdf8'],
      crime:   ['#171923', '#3b242c', '#f59e0b', '#ef4444'],
      comedy:  ['#1a2117', '#3f4f1c', '#facc15', '#34d399'],
      romance: ['#2b1022', '#6a1f43', '#fb7185', '#f472b6'],
      anime:   ['#0d1838', '#42276a', '#f43f5e', '#38bdf8'],
      action:  ['#231214', '#63201b', '#f97316', '#f43f5e'],
      drama:   ['#13182b', '#2d325a', '#60a5fa', '#c084fc'],
    };

    function pickPalette(title, genre) {
      const g = (genre || '').toLowerCase();
      const map = [
        ['sci-fi', 'scifi'], ['scifi', 'scifi'], ['horror', 'horror'],
        ['anime', 'anime'], ['animation', 'fantasy'], ['fantasy', 'fantasy'],
        ['crime', 'crime'], ['thriller', 'crime'], ['mystery', 'crime'],
        ['comedy', 'comedy'], ['romance', 'romance'], ['action', 'action'],
        ['adventure', 'action'], ['drama', 'drama'], ['biography', 'drama'],
      ];
      for (const [kw, key] of map) {
        if (g.includes(kw)) return PALETTES[key];
      }
      const keys = Object.keys(PALETTES);
      let hash = 0;
      const s = (title || 'watchnext').toLowerCase();
      for (let i = 0; i < s.length; i++) hash = (hash * 31 + s.charCodeAt(i)) >>> 0;
      return PALETTES[keys[hash % keys.length]];
    }

    function initials(title) {
      const parts = (title || 'WN').replace(/[^a-zA-Z0-9\s]/g, ' ').trim().split(/\s+/).filter(Boolean);
      if (!parts.length) return 'WN';
      if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
      return (parts[0][0] + parts[1][0]).toUpperCase();
    }

    function toggleTypeFields() {
      const isSeries = fType.value === 'series';
      filmFields.style.display = isSeries ? 'none' : '';
      seriesFields.style.display = isSeries ? '' : 'none';
    }

    function updatePreview() {
      const title = fTitle.value.trim() || 'Judul Film / Series';
      const [c1, c2, c3, c4] = pickPalette(title, fGenre.value);
      const poster = document.getElementById('prevPoster');
      poster.style.setProperty('--p1', c1);
      poster.style.setProperty('--p2', c2);
      poster.style.setProperty('--p3', c3);
      poster.style.setProperty('--p4', c4);

      const url = fPoster.value.trim();
      const img = document.getElementById('prevPosterImg');
      if (/^https?:\/\//i.test(url)) {
        img.src = url;
        img.hidden = false;
        img.onerror = () => { img.hidden = true; };
      } else {
        img.hidden = true;
      }

      document.getElementById('prevTitle').textContent = title;
      document.getElementById('prevInitials').textContent = initials(title);
      document.getElementById('prevType').textContent = fType.value === 'series' ? 'Series' : 'Film';
      applyStatusBadge(document.getElementById('prevStatus'), fStatus.value, STATUS_LABELS[fStatus.value]);
      document.getElementById('prevFav').classList.toggle('active', fFav.checked);

      const ratingVal = Number(fRating.value || 0);
      const prevRating = document.getElementById('prevRating');
      prevRating.hidden = !ratingVal;
      if (ratingVal) document.getElementById('prevRatingVal').textContent = ratingVal;

      const metaParts = [];
      if (fYear.value.trim()) metaParts.push(fYear.value.trim());
      if (fPlatform.value.trim()) metaParts.push(fPlatform.value.trim());
      document.getElementById('prevMeta').textContent = metaParts.join(' · ') || 'Tahun · Platform';

      const genreBox = document.getElementById('prevGenres');
      genreBox.innerHTML = '';
      fGenre.value.split(',').map((s) => s.trim()).filter(Boolean).slice(0, 2).forEach((g) => {
        const chip = document.createElement('span');
        chip.textContent = g;
        genreBox.appendChild(chip);
      });

      document.getElementById('prevNotes').textContent =
        fNotes.value.trim() || 'Catatan atau review singkatmu akan tampil rapi di sini.';
    }

    // Star rating picker on form
    const formStarBtns = document.querySelectorAll('#formStars [data-star]');
    const syncFormStars = (val) => {
      formStarBtns.forEach((b) => b.classList.toggle('on', Number(b.dataset.star) <= Number(val || 0)));
    };
    formStarBtns.forEach((b) => {
      b.addEventListener('click', () => {
        fRating.value = b.dataset.star;
        syncFormStars(fRating.value);
        updatePreview();
      });
    });
    document.getElementById('clearStarBtn')?.addEventListener('click', () => {
      fRating.value = '';
      syncFormStars(0);
      updatePreview();
    });

    // Quick-pick chips
    document.querySelectorAll('.quick-chips').forEach((group) => {
      const target = document.getElementById(group.dataset.target);
      const mode = group.dataset.mode;
      group.querySelectorAll('.mini-chip').forEach((chip) => {
        chip.addEventListener('click', () => {
          const val = chip.dataset.value;
          if (!target) return;
          if (mode === 'replace') {
            target.value = val;
          } else {
            const parts = target.value.split(',').map((s) => s.trim()).filter(Boolean);
            if (!parts.some((p) => p.toLowerCase() === val.toLowerCase())) {
              parts.push(val);
              target.value = parts.join(', ');
            }
          }
          updatePreview();
        });
      });
    });

    [fTitle, fType, fStatus, fYear, fGenre, fPlatform, fFav, fPoster, fNotes].forEach((el) => {
      el?.addEventListener('input', () => { toggleTypeFields(); updatePreview(); });
      el?.addEventListener('change', () => { toggleTypeFields(); updatePreview(); });
    });

    toggleTypeFields();
    updatePreview();
  }
})();
