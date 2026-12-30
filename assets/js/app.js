(() => {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const toastEl = document.getElementById('toast');

  function toast(message) {
    if (!toastEl) return;
    toastEl.textContent = message;
    toastEl.classList.add('show');
    setTimeout(() => toastEl.classList.remove('show'), 2600);
  }

  async function api(url, options = {}) {
    const res = await fetch(url, {
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        Accept: 'application/json',
        ...(options.headers || {}),
      },
      ...options,
    });
    const data = await res.json().catch(() => ({ success: false, message: 'Unexpected response' }));
    if (!res.ok && !data.message) data.message = 'Request failed';
    return data;
  }

  function updateCartCount(count) {
    document.querySelectorAll('[data-cart-count]').forEach((el) => {
      el.textContent = String(count || 0);
      el.style.display = count > 0 ? 'grid' : 'none';
    });
  }

  document.querySelectorAll('[data-add-to-cart]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const productId = Number(btn.dataset.productId);
      const variantId = btn.dataset.variantId ? Number(btn.dataset.variantId) : null;
      const qty = Number(btn.dataset.qty || document.querySelector('[data-qty-input]')?.value || 1);
      btn.disabled = true;
      const data = await api(window.JSFIT.baseUrl + '/api/cart.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'add', product_id: productId, variant_id: variantId, quantity: qty }),
      });
      btn.disabled = false;
      toast(data.message || (data.success ? 'Added' : 'Failed'));
      if (data.success) {
        updateCartCount(data.count ?? data.summary?.count);
        gsap?.fromTo(btn, { scale: 1 }, { scale: 1.08, yoyo: true, repeat: 1, duration: 0.12 });
      }
    });
  });

  const buyNowBtn = document.getElementById('buyNowBtn');
  buyNowBtn?.addEventListener('click', async () => {
    const productId = Number(buyNowBtn.dataset.productId);
    const variantId = buyNowBtn.dataset.variantId ? Number(buyNowBtn.dataset.variantId) : null;
    const qty = Number(document.querySelector('[data-qty-input]')?.value || 1);
    buyNowBtn.disabled = true;
    const data = await api(window.JSFIT.baseUrl + '/api/cart.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'add', product_id: productId, variant_id: variantId, quantity: qty }),
    });
    if (data.success) {
      window.location.href = window.JSFIT.baseUrl + '/checkout.php';
      return;
    }
    buyNowBtn.disabled = false;
    toast(data.message || 'Could not start checkout');
  });


  document.querySelectorAll('[data-wishlist]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      if (!window.JSFIT.isLoggedIn) {
        window.location.href = window.JSFIT.baseUrl + '/login.php';
        return;
      }
      const data = await api(window.JSFIT.baseUrl + '/api/wishlist.php', {
        method: 'POST',
        body: JSON.stringify({ product_id: Number(btn.dataset.productId) }),
      });
      toast(data.message || '');
      if (data.success) btn.classList.toggle('active', !!data.active);
    });
  });

  const newsletter = document.getElementById('newsletter-form');
  if (newsletter) {
    newsletter.addEventListener('submit', async (e) => {
      e.preventDefault();
      const email = newsletter.querySelector('input[name="email"]').value;
      const data = await api(window.JSFIT.baseUrl + '/api/newsletter.php', {
        method: 'POST',
        body: JSON.stringify({ email }),
      });
      toast(data.message || '');
      if (data.success) newsletter.reset();
    });
  }

  const mobileToggle = document.querySelector('[data-mobile-nav]');
  const mobileNav = document.getElementById('mobile-nav');
  mobileToggle?.addEventListener('click', () => mobileNav?.classList.add('open'));
  mobileNav?.addEventListener('click', (e) => {
    if (e.target === mobileNav || e.target.matches('[data-close-nav]')) mobileNav.classList.remove('open');
  });

  // Desktop categories mega menu
  const megaItem = document.querySelector('[data-mega]');
  const megaToggle = document.querySelector('[data-mega-toggle]');
  const closeMega = () => {
    if (!megaItem || !megaToggle) return;
    megaItem.classList.remove('is-open');
    megaToggle.setAttribute('aria-expanded', 'false');
  };
  const openMega = () => {
    if (!megaItem || !megaToggle) return;
    megaItem.classList.add('is-open');
    megaToggle.setAttribute('aria-expanded', 'true');
  };
  megaToggle?.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopPropagation();
    if (megaItem.classList.contains('is-open')) closeMega();
    else openMega();
  });
  megaItem?.addEventListener('mouseenter', openMega);
  megaItem?.addEventListener('mouseleave', closeMega);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeMega();
  });
  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-mega]')) closeMega();
  });

  // Mobile category accordion
  document.querySelectorAll('[data-mobile-cat-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const wrap = btn.closest('[data-mobile-cat]');
      const panel = wrap?.querySelector('.mobile-cat-panel');
      if (!wrap || !panel) return;
      const open = wrap.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      panel.hidden = !open;
    });
  });

  // Search suggestions
  const searchInput = document.querySelector('[data-search-input]');
  const searchBox = document.querySelector('[data-search-results]');
  let searchTimer;
  const hideSuggest = () => {
    if (!searchBox) return;
    searchBox.hidden = true;
    searchBox.innerHTML = '';
  };
  searchInput?.addEventListener('input', () => {
    clearTimeout(searchTimer);
    const q = searchInput.value.trim();
    if (q.length < 2) {
      hideSuggest();
      return;
    }
    searchTimer = setTimeout(async () => {
      const data = await api(window.JSFIT.baseUrl + '/api/search.php?q=' + encodeURIComponent(q));
      if (!searchBox) return;
      const html = (data.items || [])
        .map(
          (p) =>
            `<a href="${window.JSFIT.baseUrl}/product.php?slug=${encodeURIComponent(p.slug)}">${p.name}</a>`
        )
        .join('') || '<span style="color:#888;padding:.4rem">No results</span>';
      searchBox.innerHTML = html;
      searchBox.hidden = false;
    }, 250);
  });
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.header-search')) hideSuggest();
  });

  // Product gallery
  document.querySelectorAll('[data-thumb]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const src = btn.dataset.thumb;
      const main = document.querySelector('[data-gallery-main]');
      if (main && src) main.src = src;
    });
  });

  // Variants
  document.querySelectorAll('[data-variant]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-variant]').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      const price = btn.dataset.price;
      const compare = btn.dataset.compare;
      const stock = btn.dataset.stock;
      const priceEl = document.querySelector('[data-active-price]');
      const compareEl = document.querySelector('[data-compare-price]');
      const stockEl = document.querySelector('[data-stock-label]');
      const addBtn = document.querySelector('[data-add-to-cart][data-product-page]');
      const buyBtn = document.getElementById('buyNowBtn');
      if (priceEl) priceEl.textContent = price;
      if (compareEl) {
        compareEl.textContent = compare || '';
        compareEl.style.display = compare ? 'inline' : 'none';
      }
      if (stockEl) stockEl.textContent = Number(stock) > 0 ? 'In Stock' : 'Out of Stock';
      if (addBtn) {
        addBtn.dataset.variantId = btn.dataset.variant;
        addBtn.disabled = Number(stock) <= 0;
      }
      if (buyBtn) {
        buyBtn.dataset.variantId = btn.dataset.variant;
        buyBtn.disabled = Number(stock) <= 0;
      }
    });
  });

  document.querySelectorAll('[data-qty-minus]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.querySelector('[data-qty-input]');
      if (!input) return;
      input.value = Math.max(1, Number(input.value || 1) - 1);
    });
  });
  document.querySelectorAll('[data-qty-plus]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.querySelector('[data-qty-input]');
      if (!input) return;
      input.value = Number(input.value || 1) + 1;
    });
  });

  document.querySelectorAll('[data-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.tab;
      document.querySelectorAll('[data-tab]').forEach((b) => b.classList.remove('active'));
      document.querySelectorAll('[data-tab-panel]').forEach((p) => p.classList.remove('active'));
      btn.classList.add('active');
      document.querySelector(`[data-tab-panel="${id}"]`)?.classList.add('active');
    });
  });

  // Cart page AJAX
  document.querySelectorAll('[data-cart-update]').forEach((input) => {
    input.addEventListener('change', async () => {
      const data = await api(window.JSFIT.baseUrl + '/api/cart.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'update', item_id: Number(input.dataset.itemId), quantity: Number(input.value) }),
      });
      toast(data.message || '');
      if (data.success) location.reload();
    });
  });
  document.querySelectorAll('[data-cart-remove]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const data = await api(window.JSFIT.baseUrl + '/api/cart.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'remove', item_id: Number(btn.dataset.itemId) }),
      });
      toast(data.message || '');
      if (data.success) location.reload();
    });
  });

  const couponForm = document.getElementById('coupon-form');
  couponForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const code = couponForm.querySelector('input[name="code"]').value;
    const data = await api(window.JSFIT.baseUrl + '/api/cart.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'coupon', code }),
    });
    toast(data.message || '');
    if (data.success) location.reload();
  });

  // Shop filters + mobile drawer
  const filterForm = document.getElementById('shop-filters');
  const filterPanel = document.querySelector('[data-filter-panel]');
  const filterBackdrop = document.querySelector('[data-filter-close]');
  const openFilterBtn = document.querySelector('[data-filter-open]');
  const closeFilters = () => {
    document.body.classList.remove('shop-filters-open');
    filterPanel?.classList.remove('is-open');
    document.querySelectorAll('[data-filter-close]').forEach((el) => {
      if (el.classList.contains('shop-filter-backdrop')) el.hidden = true;
    });
  };
  const openFilters = () => {
    document.body.classList.add('shop-filters-open');
    filterPanel?.classList.add('is-open');
    if (filterBackdrop) filterBackdrop.hidden = false;
  };
  openFilterBtn?.addEventListener('click', openFilters);
  document.querySelectorAll('[data-filter-close]').forEach((el) => {
    el.addEventListener('click', closeFilters);
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeFilters();
  });
  if (filterForm && /shop\.php/i.test(window.location.pathname + window.location.href)) {
    filterForm.addEventListener('change', (e) => {
      const t = e.target;
      if (!t || t.matches('input[type="search"], input[type="number"]')) return;
      const params = new URLSearchParams(new FormData(filterForm));
      const sort = document.querySelector('#shop-sort')?.value;
      if (sort) params.set('sort', sort);
      // Drop empty category radio
      if (params.get('category') === '') params.delete('category');
      window.location.search = params.toString();
    });
  }

  // Countdown
  const countdown = document.querySelector('[data-countdown]');
  if (countdown) {
    const ends = new Date(countdown.dataset.countdown).getTime();
    const tick = () => {
      const diff = Math.max(0, ends - Date.now());
      const d = Math.floor(diff / 86400000);
      const h = Math.floor((diff % 86400000) / 3600000);
      const m = Math.floor((diff % 3600000) / 60000);
      const s = Math.floor((diff % 60000) / 1000);
      countdown.querySelector('[data-d]').textContent = String(d).padStart(2, '0');
      countdown.querySelector('[data-h]').textContent = String(h).padStart(2, '0');
      countdown.querySelector('[data-m]').textContent = String(m).padStart(2, '0');
      countdown.querySelector('[data-s]').textContent = String(s).padStart(2, '0');
    };
    tick();
    setInterval(tick, 1000);
  }

  // Hero background video (mobile + desktop)
  const heroVideo = document.querySelector('[data-hero-video]');
  const heroSection = document.querySelector('.hero-has-video');
  if (heroVideo && heroSection) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const markReady = () => heroSection.classList.add('is-video-ready');

    if (reduceMotion) {
      heroVideo.removeAttribute('autoplay');
      heroVideo.pause();
      heroVideo.classList.add('is-paused');
    } else {
      const tryPlay = () => {
        const p = heroVideo.play();
        if (p && typeof p.then === 'function') {
          p.then(markReady).catch(() => {
            // Autoplay blocked — keep poster image visible
            heroVideo.classList.add('is-paused');
          });
        } else {
          markReady();
        }
      };
      if (heroVideo.readyState >= 2) tryPlay();
      else heroVideo.addEventListener('loadeddata', tryPlay, { once: true });
      heroVideo.addEventListener('playing', markReady, { once: true });
    }
  }

  // Customer reviews slider
  const reviewsSlider = document.querySelector('[data-reviews-slider]');
  if (reviewsSlider) {
    const track = reviewsSlider.querySelector('[data-reviews-track]');
    const viewport = reviewsSlider.querySelector('.reviews-viewport');
    const prevBtn = document.querySelector('[data-reviews-prev]');
    const nextBtn = document.querySelector('[data-reviews-next]');
    const dotsWrap = reviewsSlider.querySelector('[data-reviews-dots]');
    const cards = [...track.children];
    let index = 0;
    let perView = 3;
    let autoTimer = null;
    let drag = { active: false, startX: 0, currentX: 0, moved: false };

    const pages = () => Math.max(1, cards.length - perView + 1);

    const computePerView = () => {
      const w = window.innerWidth;
      if (w <= 700) return 1;
      if (w <= 1020) return 2;
      return 3;
    };

    const renderDots = () => {
      if (!dotsWrap) return;
      dotsWrap.innerHTML = '';
      const total = pages();
      for (let i = 0; i < total; i++) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'reviews-dot' + (i === index ? ' is-active' : '');
        btn.setAttribute('aria-label', `Go to review group ${i + 1}`);
        btn.addEventListener('click', () => goTo(i));
        dotsWrap.appendChild(btn);
      }
    };

    const apply = (animate = true) => {
      track.style.transition = animate ? '' : 'none';
      const gap = 16;
      const cardW = cards[0]?.getBoundingClientRect().width || 0;
      const offset = index * (cardW + gap);
      track.style.transform = `translate3d(${-offset}px,0,0)`;
      if (dotsWrap) {
        [...dotsWrap.children].forEach((dot, i) => {
          dot.classList.toggle('is-active', i === index);
        });
      }
    };

    const goTo = (i, animate = true) => {
      const max = pages() - 1;
      index = ((i % (max + 1)) + (max + 1)) % (max + 1);
      apply(animate);
      restartAuto();
    };

    const next = () => goTo(index + 1);
    const prev = () => goTo(index - 1);

    const restartAuto = () => {
      clearInterval(autoTimer);
      if (pages() <= 1 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      autoTimer = setInterval(next, 4200);
    };

    const refresh = () => {
      perView = computePerView();
      if (index > pages() - 1) index = pages() - 1;
      renderDots();
      apply(false);
      restartAuto();
    };

    prevBtn?.addEventListener('click', prev);
    nextBtn?.addEventListener('click', next);

    const onPointerDown = (e) => {
      drag.active = true;
      drag.moved = false;
      drag.startX = e.clientX ?? e.touches?.[0]?.clientX ?? 0;
      drag.currentX = drag.startX;
      viewport.classList.add('is-dragging');
      track.style.transition = 'none';
      clearInterval(autoTimer);
    };

    const onPointerMove = (e) => {
      if (!drag.active) return;
      const x = e.clientX ?? e.touches?.[0]?.clientX ?? 0;
      drag.currentX = x;
      const dx = x - drag.startX;
      if (Math.abs(dx) > 6) drag.moved = true;
      const gap = 16;
      const cardW = cards[0]?.getBoundingClientRect().width || 0;
      const base = -(index * (cardW + gap));
      track.style.transform = `translate3d(${base + dx}px,0,0)`;
    };

    const onPointerUp = () => {
      if (!drag.active) return;
      drag.active = false;
      viewport.classList.remove('is-dragging');
      const dx = drag.currentX - drag.startX;
      if (dx < -50) next();
      else if (dx > 50) prev();
      else apply(true);
      restartAuto();
    };

    viewport.addEventListener('mousedown', onPointerDown);
    window.addEventListener('mousemove', onPointerMove);
    window.addEventListener('mouseup', onPointerUp);
    viewport.addEventListener('touchstart', onPointerDown, { passive: true });
    viewport.addEventListener('touchmove', onPointerMove, { passive: true });
    viewport.addEventListener('touchend', onPointerUp);

    reviewsSlider.addEventListener('mouseenter', () => clearInterval(autoTimer));
    reviewsSlider.addEventListener('mouseleave', restartAuto);
    window.addEventListener('resize', () => {
      clearTimeout(reviewsSlider._resizeTimer);
      reviewsSlider._resizeTimer = setTimeout(refresh, 120);
    });

    refresh();
  }

  window.JSFIT_APP = { api, toast, updateCartCount };
})();
