/* Yamaha Audio theme — no dependencies, ~2 KB gzipped. */
(function () {
	'use strict';

	var doc = document;
	var $ = function (sel, ctx) { return (ctx || doc).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); };

	/* ---------- Off-canvas mobile menu ---------- */
	var mnav = $('#hx-mnav');
	var scrim = $('.hx-scrim');
	var burger = $('.hx-burger');

	function openPanel(panel) {
		if (!panel) { return; }
		panel.hidden = false;
		scrim.hidden = false;
		requestAnimationFrame(function () {
			panel.classList.add('is-open');
			scrim.classList.add('is-open');
		});
		doc.body.classList.add('hx-locked');
		if (burger && panel === mnav) { burger.setAttribute('aria-expanded', 'true'); }
		var first = panel.querySelector('a, button, input');
		if (first) { first.focus({ preventScroll: true }); }
	}

	function closePanels() {
		$$('.hx-mnav.is-open, .hx-rail.is-open').forEach(function (p) {
			p.classList.remove('is-open');
			setTimeout(function () { if (!p.classList.contains('is-open')) { p.hidden = p.classList.contains('hx-mnav') ? true : p.hidden; } }, 250);
		});
		if (scrim) {
			scrim.classList.remove('is-open');
			setTimeout(function () { if (!scrim.classList.contains('is-open')) { scrim.hidden = true; } }, 250);
		}
		doc.body.classList.remove('hx-locked');
		if (burger) { burger.setAttribute('aria-expanded', 'false'); }
	}

	if (burger && mnav) {
		burger.addEventListener('click', function () { mnav.hidden ? openPanel(mnav) : closePanels(); });
	}
	$$('[data-hx-close], [data-hx-rail-close]').forEach(function (el) { el.addEventListener('click', closePanels); });
	doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closePanels(); } });

	// Accordion for nested items in the mobile menu.
	if (mnav) {
		$$('.menu-item-has-children > a', mnav).forEach(function (link) {
			var li = link.parentNode;
			var btn = doc.createElement('button');
			btn.type = 'button';
			btn.className = 'hx-mnav__toggle';
			btn.setAttribute('aria-expanded', 'false');
			btn.setAttribute('aria-label', 'Deschide ' + link.textContent.trim());
			btn.innerHTML = '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>';
			btn.addEventListener('click', function () {
				var open = li.classList.toggle('is-open');
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
			link.insertAdjacentElement('afterend', btn);
		});
	}

	/* ---------- Facets: "show all" + in-facet search ---------- */
	$$('[data-hx-facet-more]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var box = btn.closest('.hx-filter');
			var open = btn.getAttribute('aria-expanded') === 'true';
			$$('.hx-filter__extra', box).forEach(function (li) { li.hidden = open; });
			btn.setAttribute('aria-expanded', open ? 'false' : 'true');
			btn.textContent = open ? btn.getAttribute('data-label-more') || btn.textContent : 'Mai puține −';
			if (!open && !btn.getAttribute('data-label-more')) { btn.setAttribute('data-label-more', 'Toate +'); }
		});
	});
	$$('[data-hx-facet-search]').forEach(function (input) {
		var box = input.closest('.hx-filter');
		input.addEventListener('input', function () {
			var q = input.value.trim().toLowerCase();
			$$('.hx-filter__list > li', box).forEach(function (li) {
				var name = (li.querySelector('.hx-filter__name') || li).textContent.toLowerCase();
				if (q) { li.hidden = name.indexOf(q) === -1; }
				else { li.hidden = li.classList.contains('hx-filter__extra'); }
			});
		});
	});

	/* ---------- Filter rail on mobile ---------- */
	var rail = $('#hx-rail');
	$$('[data-hx-rail-open]').forEach(function (btn) {
		btn.addEventListener('click', function () { if (rail) { rail.hidden = false; openPanel(rail); } });
	});

	/* ---------- Header nav: when the bar is tight, squeeze the link padding/size one step ---------- */
	var navEl = $('.hx-nav');
	if (navEl) {
		var navNeed = function () {
			// width the two groups need (scrollWidth would count the hidden mega panels)
			var n = 0, kids = navEl.children;
			for (var i = 0; i < kids.length; i++) { n += kids[i].offsetWidth; }
			return n + 12 * Math.max(0, kids.length - 1);
		};
		var navHidden = window.matchMedia ? window.matchMedia('(max-width: 1180px)') : null;
		var fitNav = function () {
			if (navHidden && navHidden.matches) { return; } // phones and tablets use the menu button: the bar is not shown, nothing to measure
			var optional = navEl.querySelector('.hx-nav__extra a[href$="/configurator/"]');
			optional = optional && optional.closest ? optional.closest('li') : null;
			navEl.classList.remove('is-tight', 'is-tighter', 'is-tightest');
			if (optional) { optional.hidden = false; }
			if (navNeed() <= navEl.clientWidth) { return; }
			navEl.classList.add('is-tight');
			if (navNeed() <= navEl.clientWidth) { return; }
			navEl.classList.add('is-tighter');
			if (navNeed() <= navEl.clientWidth) { return; }
			navEl.classList.add('is-tightest');
			// Still too wide: the configurator link leaves the bar (it stays in the menu panel, the footer and on the pages).
			if (optional && navNeed() > navEl.clientWidth) { optional.hidden = true; }
		};
		// measured with the first frame, not in the middle of start-up (reading widths there made the browser lay the whole page out early)
		if (window.requestAnimationFrame) { window.requestAnimationFrame(fitNav); } else { fitNav(); }
		var navTimer;
		window.addEventListener('resize', function () { clearTimeout(navTimer); navTimer = setTimeout(fitNav, 120); });
		if (doc.fonts && doc.fonts.ready) { doc.fonts.ready.then(fitNav); }
	}

	/* ---------- Mega menu: open on hover/focus, keyboard friendly ---------- */
	var items = $$('.hx-nav__item.has-mega');
	var closeTimer;
	function closeAll(except) {
		items.forEach(function (li) {
			if (li !== except) {
				li.classList.remove('is-open');
				var a = li.querySelector('.hx-nav__link');
				var mega = li.querySelector('.hx-mega');
				if (a) { a.setAttribute('aria-expanded', 'false'); }
				if (mega) { mega.setAttribute('aria-hidden', 'true'); }
			}
		});
	}
	items.forEach(function (li) {
		var link = li.querySelector('.hx-nav__link');
		var mega = li.querySelector('.hx-mega');
		function open() {
			clearTimeout(closeTimer);
			closeAll(li);
			li.classList.add('is-open');
			link.setAttribute('aria-expanded', 'true');
			mega.setAttribute('aria-hidden', 'false');
		}
		function scheduleClose() { closeTimer = setTimeout(function () { closeAll(); }, 120); }
		li.addEventListener('mouseenter', open);
		li.addEventListener('mouseleave', scheduleClose);
		li.addEventListener('focusin', open);
		li.addEventListener('focusout', function (e) { if (!li.contains(e.relatedTarget)) { closeAll(); } });
		// On touch, first tap opens the panel; second tap follows the link.
		link.addEventListener('click', function (e) {
			if (window.matchMedia('(hover: none)').matches && !li.classList.contains('is-open')) {
				e.preventDefault();
				open();
			}
		});
	});
	doc.addEventListener('click', function (e) { if (!e.target.closest('.hx-nav')) { closeAll(); } });

	/* ---------- Open / closed status (Europe/Bucharest), kept fresh on cached pages ---------- */
	$$('.hx-open[data-hx-hours]').forEach(function (openEl) {
		var hoursTable = null;
		try { hoursTable = JSON.parse(openEl.getAttribute('data-hx-hours')); } catch (e) { hoursTable = null; }
		var fmtMin = function (m) { return ('0' + Math.floor(m / 60)).slice(-2) + ':' + ('0' + (m % 60)).slice(-2); };
		var dayNames = { 1: 'luni', 2: 'marți', 3: 'miercuri', 4: 'joi', 5: 'vineri', 6: 'sâmbătă', 7: 'duminică' };
		// Days closed although the weekly programme says open (public holidays, typed dates): { 'YYYY-MM-DD': name }.
		var closedDays = {};
		try { closedDays = JSON.parse(openEl.getAttribute('data-hx-closed') || '{}') || {}; } catch (e) { closedDays = {}; }
		var pad2 = function (n) { return ('0' + n).slice(-2); };
		var updateOpen = function () {
			if (!hoursTable) { return; }
			var parts;
			try {
				parts = new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Bucharest', weekday: 'short', year: 'numeric', month: 'numeric', day: 'numeric', hour: 'numeric', minute: 'numeric', hour12: false }).formatToParts(new Date());
			} catch (e) { return; }
			var get = function (t) { var p = parts.filter(function (x) { return x.type === t; })[0]; return p ? p.value : ''; };
			var dow = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 }[get('weekday')];
			var mins = (parseInt(get('hour'), 10) % 24) * 60 + parseInt(get('minute'), 10);
			// The Bucharest calendar date, and the dates after it (UTC arithmetic on the date alone: no DST surprises).
			var base = Date.UTC(parseInt(get('year'), 10), parseInt(get('month'), 10) - 1, parseInt(get('day'), 10));
			var dateAt = function (i) { var d = new Date(base + i * 86400000); return d.getUTCFullYear() + '-' + pad2(d.getUTCMonth() + 1) + '-' + pad2(d.getUTCDate()); };
			var isClosed = function (i) { return Object.prototype.hasOwnProperty.call(closedDays, dateAt(i)); };
			var holiday = isClosed(0);
			var today = holiday ? null : hoursTable[dow];
			var open = false, label = '';
			if (today && mins >= today[0] && mins < today[1]) { open = true; label = 'Deschis acum · până la ' + fmtMin(today[1]); }
			else if (today && mins < today[0]) { label = 'Deschidem azi la ' + fmtMin(today[0]); }
			else {
				var prefix = holiday && hoursTable[dow] ? (closedDays[dateAt(0)] ? 'Închis azi (' + closedDays[dateAt(0)] + ') · ' : 'Închis azi · ') : '';
				for (var i = 1; i <= 21; i++) {
					var d = (dow + i - 1) % 7 + 1;
					if (hoursTable[d] && !isClosed(i)) {
						var nd = new Date(base + i * 86400000);
						var when = i === 1 ? 'mâine' : (i <= 6 ? dayNames[d] : dayNames[d] + ', ' + nd.getUTCDate() + '.' + pad2(nd.getUTCMonth() + 1));
						label = (prefix ? prefix + 'ne vedem ' : 'Ne vedem ') + when + ' de la ' + fmtMin(hoursTable[d][0]);
						break;
					}
				}
			}
			if (!label) { return; }
			var lbl = openEl.querySelector('.hx-open__label');
			if (lbl.textContent !== label) {
				lbl.textContent = label;
				openEl.classList.remove('is-sweep'); void openEl.offsetWidth; openEl.classList.add('is-sweep');
			}
			openEl.classList.toggle('is-open', open);
			openEl.classList.toggle('is-closed', !open);
		};
		updateOpen();
		setInterval(updateOpen, 60000);
		requestAnimationFrame(function () { openEl.classList.add('is-sweep'); });
	});

	/* ---------- Top bar ticker on phones: one item at a time, rotating ---------- */
	var ticker = $('[data-hx-ticker]');
	if (ticker) {
		var tickerItems = $$('.hx-topbar__item', ticker);
		var mq = window.matchMedia('(max-width: 900px)');
		var tickTimer = null, tickIdx = 0, paused = false;
		var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		var show = function (i) {
			tickerItems.forEach(function (el, n) { el.classList.toggle('is-shown', n === i); });
		};
		var start = function () {
			if (tickTimer || tickerItems.length < 2) { return; }
			ticker.classList.add('is-ticker');
			tickIdx = 0; show(0);
			if (reduce) { return; }
			tickTimer = setInterval(function () {
				if (paused) { return; }
				tickIdx = (tickIdx + 1) % tickerItems.length;
				show(tickIdx);
			}, 3500);
		};
		var stop = function () {
			ticker.classList.remove('is-ticker');
			tickerItems.forEach(function (el) { el.classList.remove('is-shown'); });
			if (tickTimer) { clearInterval(tickTimer); tickTimer = null; }
		};
		var apply = function () { mq.matches ? start() : stop(); };
		apply();
		(mq.addEventListener ? mq.addEventListener('change', apply) : mq.addListener(apply));
		ticker.addEventListener('touchstart', function () { paused = true; }, { passive: true });
		ticker.addEventListener('touchend', function () { paused = false; }, { passive: true });
		ticker.addEventListener('click', function (e) {
			// tapping the bar advances to the next message (unless a link was tapped)
			if (!e.target.closest('a') && tickTimer) { tickIdx = (tickIdx + 1) % tickerItems.length; show(tickIdx); }
		});
	}

	/* ---------- Scroll reveal (fade only) ---------- */
	if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		var revealTargets = $$('.hx-section__head, .hx-cat, .hx-card, .hx-bundle, .hx-trust__item, .hx-band__grid, .hx-postcard, .hx-ribbon, .hx-why__item');
		var ro = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				var el = en.target;
				if (!el.hxSeen) {
					// First report: only elements entirely below the first screen animate; anything on screen, even
					// partly, stays as painted. The observer supplies the positions, so nothing is measured (and no
					// layout is forced) at start-up. rootBounds is the viewport less the 8% bottom margin set below.
					el.hxSeen = true;
					var fold = en.rootBounds ? en.rootBounds.height / 0.92 : window.innerHeight;
					if (!en.isIntersecting && en.boundingClientRect.top >= fold - 1) { el.classList.add('hx-reveal'); } else { ro.unobserve(el); }
					return;
				}
				if (en.isIntersecting) {
					// stagger siblings slightly
					var sib = Array.prototype.indexOf.call(el.parentNode.children, el);
					el.style.transitionDelay = Math.min(sib, 7) * 60 + 'ms';
					el.classList.add('is-in');
					ro.unobserve(el);
				}
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
		revealTargets.forEach(function (el) { ro.observe(el); });
		// Belt and braces: anything in view after a scroll is shown even if the observer is late,
		// and nothing stays hidden for more than a few seconds.
		var revealAll = function () { $$('.hx-reveal:not(.is-in)').forEach(function (el) { el.classList.add('is-in'); ro.unobserve(el); }); };
		var revealVisible = function () {
			$$('.hx-reveal:not(.is-in)').forEach(function (el) {
				var r = el.getBoundingClientRect();
				if (r.top < window.innerHeight && r.bottom > 0) { el.classList.add('is-in'); ro.unobserve(el); }
			});
		};
		var revTimer;
		window.addEventListener('scroll', function () { clearTimeout(revTimer); revTimer = setTimeout(revealVisible, 150); }, { passive: true });
		setTimeout(revealAll, 4000);
	}

	/* ---------- Classic checkout: an order box taller than the screen sticks by its bottom edge ----------
	   The total, the payment choice and the order button stay in view while the form beside it is filled in;
	   a box that fits keeps sticking under the menu. Only where the box is sticky (the two-column layout). */
	var review = doc.getElementById('order_review');
	if (review && 'ResizeObserver' in window) {
		var fitReview = function () {
			if (getComputedStyle(review).position !== 'sticky') { review.style.top = ''; return; }
			var under = (parseFloat(getComputedStyle(doc.documentElement).getPropertyValue('--hx-header-h')) || 88) + 16;
			var room = window.innerHeight - 16 - review.offsetHeight; // where its top must be for the bottom edge to show
			review.style.top = Math.round(Math.min(under, room)) + 'px';
		};
		new ResizeObserver(fitReview).observe(review);
		window.addEventListener('resize', fitReview);
	}

	/* ---------- Header shadow after scroll ---------- */
	var header = $('#hx-header');
	if (header) {
		var ticking = false;
		window.addEventListener('scroll', function () {
			if (!ticking) {
				requestAnimationFrame(function () {
					header.classList.toggle('is-scrolled', window.scrollY > 8);
					ticking = false;
				});
				ticking = true;
			}
		}, { passive: true });
	}

	/* ---------- Sticky buy bar on product pages ---------- */
	var buybar = $('#hx-buybar');
	var summary = $('#hx-summary');
	if (buybar && summary && 'IntersectionObserver' in window) {
		var target = summary.querySelector('.single_add_to_cart_button') || summary;
		var io = new IntersectionObserver(function (entries) {
			// Side by side (desktop) the button is in view from the start, so the bar waits until it has scrolled away.
			// Stacked (phones, tablets) the photo fills the first screen and the button is far below: there the bar
			// is up whenever the real button is not on screen, so price and "Adaugă în coș" are always at hand.
			var stacked = window.matchMedia('(max-width: 900px)').matches;
			var visible = entries[0].isIntersecting || (!stacked && entries[0].boundingClientRect.top > 0);
			buybar.hidden = visible;
			buybar.classList.toggle('is-visible', !visible);
		}, { rootMargin: '-130px 0px 0px 0px' });
		io.observe(target);

		var buyBtn = buybar.querySelector('[data-hx-buy]');
		if (buyBtn) {
			buyBtn.addEventListener('click', function () {
				var real = summary.querySelector('.single_add_to_cart_button');
				var form = summary.querySelector('form.cart');
				if (real && !real.disabled && form && !form.classList.contains('variations_form')) {
					real.click();
				} else {
					(form || summary).scrollIntoView({ behavior: 'smooth', block: 'center' });
				}
			});
		}
	}

	/* ---------- Gallery: show at most 5 thumbnails, the last one badged "+N" ---------- */
	var limitThumbs = function () {
		var thumbs = $('.woocommerce-product-gallery .flex-control-thumbs');
		if (!thumbs || thumbs.getAttribute('data-hx-limited')) { return; }
		var items = $$('li', thumbs);
		if (items.length <= 5) { thumbs.setAttribute('data-hx-limited', '1'); return; }
		items.forEach(function (li, i) { if (i >= 5) { li.hidden = true; } });
		var last = items[4];
		var badge = doc.createElement('span');
		badge.className = 'hx-thumb-more';
		badge.textContent = '+' + (items.length - 5);
		last.classList.add('has-more');
		last.appendChild(badge);
		// Jump to the 6th image when the badged thumb is clicked a second time (first click selects it).
		var armed = false;
		last.addEventListener('click', function () {
			if (armed) { items[5].querySelector('img') && items[5].querySelector('img').click(); }
			armed = true;
			setTimeout(function () { armed = false; }, 1500);
		});
		thumbs.setAttribute('data-hx-limited', '1');
	};
	/* Tiny gallery images (feature badges from supplier feeds, e.g. 90×90 logos) must not be
	   stretched to fill the slide: show them at natural size on the white stage instead. */
	var tagSmallImages = function () {
		$$('.woocommerce-product-gallery__image img').forEach(function (img) {
			var mark = function () {
				if (img.naturalWidth && img.naturalWidth < 300 && img.naturalHeight < 300) {
					img.classList.add('is-small');
				}
			};
			if (img.complete) { mark(); } else { img.addEventListener('load', mark, { once: true }); }
		});
	};
	var galleryRefresh = function () { limitThumbs(); tagSmallImages(); };
	galleryRefresh();
	if (window.jQuery) {
		window.jQuery('.woocommerce-product-gallery').on('wc-product-gallery-after-init', function () { setTimeout(galleryRefresh, 50); });
		// After a variation swaps the main image, WooCommerce re-inits the slider: re-apply.
		window.jQuery('form.variations_form').on('found_variation reset_data', function () {
			$$('.woocommerce-product-gallery .flex-control-thumbs').forEach(function (t) { t.removeAttribute('data-hx-limited'); $$('.hx-thumb-more', t).forEach(function (b) { b.remove(); }); $$('li', t).forEach(function (li) { li.hidden = false; li.classList.remove('has-more'); }); });
			setTimeout(galleryRefresh, 300);
			setTimeout(galleryRefresh, 1200);
		});
	}
	setTimeout(galleryRefresh, 800);
	setTimeout(galleryRefresh, 2500);

	/* ---------- Price box follows the chosen variation (no second price on the page) ---------- */
	var priceBox = $('.hx-single__pricing');
	if (priceBox && window.jQuery) {
		var lei = function (n) { n = Number(n) || 0; var cents = Math.abs(n - Math.round(n)) > 0.004; return n.toLocaleString('ro-RO', { minimumFractionDigits: cents ? 2 : 0, maximumFractionDigits: cents ? 2 : 0 }) + ' lei'; };
		var initialPrice = priceBox.innerHTML;
		var bar = $('.hx-buybar__price'); var initialBar = bar ? bar.innerHTML : '';
		var rates = window.hxData && hxData.rates ? hxData.rates : null;
		window.jQuery('form.variations_form').on('found_variation', function (e, v) {
			if (!v || !(v.display_price > 0)) { return; }
			var now = priceBox.querySelector('.hx-price__now'); if (!now) { return; }
			now.innerHTML = lei(v.display_price);
			var was = priceBox.querySelector('.hx-price__was'), save = priceBox.querySelector('.hx-price__save');
			var onSale = v.display_regular_price > v.display_price;
			if (was) { was.hidden = !onSale; if (onSale) { was.textContent = lei(v.display_regular_price); } }
			if (save) { save.hidden = !onSale; if (onSale) { save.textContent = save.textContent.replace(/[\d.,]+\s*lei/, lei(v.display_regular_price - v.display_price)); } }
			var camp = priceBox.querySelector('.hx-price__camp b');
			if (camp) { camp.textContent = onSale ? '−' + Math.round(100 - v.display_price / v.display_regular_price * 100) + '%' : ''; }
			var rate = priceBox.querySelector('.hx-single__rate strong');
			if (rate && rates && v.display_price >= rates.min) { rate.textContent = rates.count + ' × ' + lei(Math.ceil(v.display_price / rates.count)); }
			if (bar) { var sp = bar.querySelector('span'); if (sp) { sp.textContent = lei(v.display_price); } var sm = bar.querySelector('small'); if (sm && rates && v.display_price >= rates.min) { sm.textContent = rates.count + ' × ' + lei(Math.ceil(v.display_price / rates.count)); } }
		}).on('reset_data', function () {
			priceBox.innerHTML = initialPrice; if (bar) { bar.innerHTML = initialBar; }
		});
		// Extra Product Options keeps a (hidden) "final total"; mirror it into the one visible price.
		var parseLei = function (t) { t = String(t || '').replace(/[^\d.,]/g, ''); if (!t) { return 0; } t = t.replace(/\./g, '').replace(',', '.'); return parseFloat(t) || 0; };
		var setPrice = function (n) {
			var now = priceBox.querySelector('.hx-price__now'); if (!now || !(n > 0)) { return; }
			now.innerHTML = lei(n);
			var rate = priceBox.querySelector('.hx-single__rate strong');
			if (rate && rates && n >= rates.min) { rate.textContent = rates.count + ' × ' + lei(Math.ceil(n / rates.count)); }
			if (bar) { var sp = bar.querySelector('span'); if (sp) { sp.textContent = lei(n); } }
		};
		var totalsNode = function () { return $('form.cart .tm-final-totals .amount, form.cart .tc-final-totals .amount, form.cart [class*="final-totals"] .amount, form.cart .tm-final-totals'); };
		var syncTotals = function () { var n = totalsNode(); if (!n) { return; } var v = parseLei(n.textContent); if (v > 0) { setPrice(v); } };
		var form = $('form.cart');
		if (form && window.MutationObserver) {
			new MutationObserver(function () { clearTimeout(form._hxT); form._hxT = setTimeout(syncTotals, 80); }).observe(form, { childList: true, subtree: true, characterData: true });
		}
		if (window.jQuery) { window.jQuery(doc.body).on('tm-epo-after-update tc-epo-after-update tm-epo-update tc-epo-update tm-epo-totals-updated', function () { setTimeout(syncTotals, 50); }); }
		setTimeout(syncTotals, 1200);
	}

	/* ---------- Availability box follows the chosen variation ---------- */
	var promise = $('[data-hx-promise]');
	if (promise && window.jQuery) {
		var initial = { kind: promise.getAttribute('data-kind'), html: promise.innerHTML };
		var setAvail = function (a) {
			if (!a) { return; }
			var stock = promise.querySelector('.hx-stock');
			stock.className = 'hx-stock hx-stock--' + a['class'] + ' hx-promise__stock';
			promise.querySelector('[data-hx-stock-label]').textContent = a.label;
			promise.querySelector('[data-hx-stock-qty]').textContent = a.qty_text || '';
			var show = a.kind === 'low' ? 'instock' : a.kind;
			$$('[data-hx-line]', promise).forEach(function (l) { l.hidden = l.getAttribute('data-hx-line') !== show; });
			promise.setAttribute('data-kind', a.kind);
		};
		window.jQuery('form.variations_form').on('found_variation', function (e, variation) {
			if (variation && variation.hx_availability) { setAvail(variation.hx_availability); }
		}).on('reset_data', function () {
			promise.innerHTML = initial.html; promise.setAttribute('data-kind', initial.kind);
		});
	}

	/* ---------- Long descriptions: clamp + "Citește tot" ---------- */
	var prose = $('.hx-single__desc .hx-prose');
	if (prose && prose.scrollHeight > 620) {
		prose.classList.add('is-clamped');
		var more = doc.createElement('button');
		more.type = 'button';
		more.className = 'hx-btn hx-btn--ghost hx-btn--sm hx-readmore';
		more.setAttribute('aria-expanded', 'false');
		more.textContent = 'Citește tot';
		more.addEventListener('click', function () {
			var open = prose.classList.toggle('is-open');
			more.setAttribute('aria-expanded', open ? 'true' : 'false');
			more.textContent = open ? 'Arată mai puțin' : 'Citește tot';
			if (!open) { prose.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		});
		prose.insertAdjacentElement('afterend', more);
	}

	/* ---------- Finish picker for products without styled swatches ----------
	   Extra Product Options draws image tiles only where a product has them configured; everything
	   else falls back to a bare dropdown. Build the same tiles from the variation data instead. */
	$$('form.variations_form').forEach(function (form) {
		var jq = window.jQuery;
		var variations = [];
		try { variations = JSON.parse(form.getAttribute('data-product_variations') || '[]') || []; } catch (e) { variations = []; }
		var epoLists = $$('.tm-extra-product-options ul.tm-extra-product-options-variations', form.parentNode || doc);
		var built = 0;
		$$('table.variations select', form).forEach(function (native) {
			var attr = native.getAttribute('data-attribute_name') || native.name;
			var values = $$('option', native).map(function (o) { return o.value; }).filter(Boolean);
			if (!values.length) { return; }
			// Is the plugin already drawing this attribute? Tiles: leave it. Its own dropdown: replace it.
			var driver = native, epoHide = null, skip = false;
			epoLists.forEach(function (ul) {
				var sel = ul.querySelector('select.tm-epo-variation-element');
				var radios = $$('input.tm-epo-variation-element', ul).map(function (i) { return i.value; });
				if (sel) {
					var v = $$('option', sel).map(function (o) { return o.value; }).filter(Boolean);
					if (v.length && v.every(function (x) { return values.indexOf(x) > -1; })) { driver = sel; epoHide = ul.closest('.tc-element-container') || ul; }
				} else if (radios.length && radios.every(function (x) { return values.indexOf(x) > -1; })) { skip = true; }
			});
			if (skip) { return; }
			if (driver === native && getComputedStyle(native.closest('table')).display === 'none') { return; }

			var imageFor = function (value) {
				for (var i = 0; i < variations.length; i++) {
					var v = variations[i];
					if (v.attributes && v.attributes[attr] === value && v.image && (v.image.gallery_thumbnail_src || v.image.thumb_src)) {
						return v.image.thumb_src || v.image.gallery_thumbnail_src;
					}
				}
				return '';
			};
			var isColour = /culoare|color|finisaj/.test(attr);
			var withImages = isColour && values.every(function (v) { return !!imageFor(v); });
			var labelEl = native.closest('tr') ? native.closest('tr').querySelector('label') : null;
			var wrap = doc.createElement('div');
			wrap.className = 'hx-finish';
			var title = doc.createElement('div');
			title.className = 'hx-finish__title';
			title.textContent = isColour ? 'Culori disponibile' : (labelEl ? labelEl.textContent.trim() : '');
			var value = doc.createElement('span');
			value.className = 'hx-finish__value';
			title.appendChild(value);
			var list = doc.createElement('div');
			list.className = 'hx-finish__list' + (withImages ? '' : ' hx-finish__list--pills');
			list.setAttribute('role', 'radiogroup');
			list.setAttribute('aria-label', title.firstChild.textContent);
			var buttons = values.map(function (val) {
				var opt = native.querySelector('option[value="' + val.replace(/"/g, '\\"') + '"]');
				var b = doc.createElement('button');
				b.type = 'button';
				b.className = withImages ? 'hx-swatch' : 'hx-pill';
				b.setAttribute('role', 'radio');
				b.dataset.value = val;
				var text = opt ? opt.textContent.trim() : val;
				if (withImages) {
					var frame = doc.createElement('span');
					frame.className = 'hx-swatch__frame';
					var img = doc.createElement('img');
					img.src = imageFor(val); img.alt = ''; img.loading = 'lazy'; img.width = 104; img.height = 104;
					frame.appendChild(img);
					b.appendChild(frame);
				}
				var name = doc.createElement('span');
				name.className = withImages ? 'hx-swatch__name' : 'hx-pill__name';
				name.textContent = text;
				b.appendChild(name);
				b.addEventListener('click', function () {
					if (b.disabled || driver.value === val) { return; }
					driver.value = val;
					if (jq) { jq(driver).trigger('change'); } else { driver.dispatchEvent(new Event('change', { bubbles: true })); }
					sync();
				});
				list.appendChild(b);
				return b;
			});
			function sync() {
				var cur = native.value || driver.value;
				var curText = '';
				buttons.forEach(function (b) {
					var opt = native.querySelector('option[value="' + b.dataset.value.replace(/"/g, '\\"') + '"]');
					var on = cur === b.dataset.value;
					b.classList.toggle('is-on', on);
					b.setAttribute('aria-checked', on ? 'true' : 'false');
					b.disabled = !opt || opt.disabled;
					if (on) { curText = b.lastChild.textContent; }
				});
				value.textContent = curText;
				value.hidden = !curText;
			}
			wrap.appendChild(title);
			wrap.appendChild(list);
			if (epoHide) {
				epoHide.classList.add('hx-finish-replaced');
				var host = epoHide.closest('.cpf-element');
				var epoLabel = host ? host.querySelector('.tm-epo-element-label') : null;
				if (epoLabel) { epoLabel.classList.add('hx-finish-replaced'); }
				epoHide.insertAdjacentElement('beforebegin', wrap);
			} else {
				native.closest('table').insertAdjacentElement('beforebegin', wrap);
				native.closest('tr').classList.add('hx-finish-replaced');
				built++;
			}
			sync();
			if (jq) { jq(form).on('woocommerce_update_variation_values found_variation reset_data change', function () { setTimeout(sync, 30); }); }
			else { form.addEventListener('change', function () { setTimeout(sync, 30); }); }
		});
		if (built) { form.classList.add('hx-has-finish'); }
	});

	/* ---------- Finish picker: show the chosen finish beside the section title ---------- */
	$$('.tm-extra-product-options ul.tm-extra-product-options-variations').forEach(function (list) {
		var section = list.closest('.tc-section-inner-wrap, .cpf-section, .tc-styled-variations') || list.closest('.tm-extra-product-options');
		if (!section) { return; }
		var title = section.querySelector('.tm-section-description, .tc-element-title, .tm-section-label, .tm-epo-section-label');
		if (!title) { return; }
		var value = doc.createElement('span');
		value.className = 'hx-finish__value';
		title.appendChild(value);
		var update = function () {
			var active = section.querySelector('.tmhexcolorimage-li.tc-active .tc-label-text, .tmcp-field-wrap.tc-active .tc-label-text');
			var checked = section.querySelector('.tm-epo-variation-element:checked');
			var text = active ? active.textContent.trim() : '';
			if (!text && checked) { var lab = checked.closest('label'); text = lab ? lab.textContent.trim() : ''; }
			value.textContent = text;
		};
		update();
		section.addEventListener('change', function () { setTimeout(update, 30); });
		section.addEventListener('click', function () { setTimeout(update, 60); });
		if (window.jQuery) { window.jQuery(doc.body).on('found_variation reset_data tc-variation-changed', function () { setTimeout(update, 60); }); }
	});

	/* ---------- Notifications: close buttons, auto-dismiss, and a toast for AJAX add-to-cart ---------- */
	var noticeBox = $('.hx-notices');
	function dressNotice(el) {
		if (el.dataset.hxDressed) { return; }
		el.dataset.hxDressed = '1';
		var close = doc.createElement('button');
		close.type = 'button';
		close.className = 'hx-notice__close';
		close.setAttribute('aria-label', 'Închide');
		close.innerHTML = '&times;';
		close.addEventListener('click', function () { dismissNotice(el); });
		el.appendChild(close);
		if (!el.classList.contains('woocommerce-error')) {
			var t = setTimeout(function () { dismissNotice(el); }, 7000);
			el.addEventListener('mouseenter', function () { clearTimeout(t); });
		}
	}
	function dismissNotice(el) {
		if (!el || el.classList.contains('is-leaving')) { return; }
		el.classList.add('is-leaving');
		setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 320);
	}
	function toast(title, text, actionLabel, actionUrl, kind) {
		if (!noticeBox) {
			noticeBox = doc.createElement('div');
			noticeBox.className = 'hx-notices';
			doc.body.appendChild(noticeBox);
		}
		var el = doc.createElement('div');
		el.className = 'hx-toast ' + (kind === 'error' ? 'woocommerce-error' : kind === 'info' ? 'woocommerce-info' : 'woocommerce-message');
		el.setAttribute('role', 'status');
		el.innerHTML = '<span><span class="hx-toast__title"></span><span class="hx-toast__text"></span></span>';
		el.querySelector('.hx-toast__title').textContent = title;
		el.querySelector('.hx-toast__text').textContent = text || '';
		if (actionLabel && actionUrl) {
			var a = doc.createElement('a');
			a.className = 'hx-btn hx-btn--sm';
			a.href = actionUrl;
			a.textContent = actionLabel;
			el.appendChild(a);
		}
		noticeBox.appendChild(el);
		dressNotice(el);
		return el;
	}
	if (noticeBox) { $$(':scope > *', noticeBox).forEach(dressNotice); }
	window.hxToast = toast;

	/* ---------- Light / dark switch ---------- */
	$$('[data-hx-theme]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var next = doc.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
			doc.documentElement.setAttribute('data-theme', next);
			try { localStorage.setItem('hx-theme', next); } catch (e) {}
			var meta = $('meta[name="theme-color"]');
			if (meta) { meta.setAttribute('content', meta.getAttribute(next === 'light' ? 'data-hx-light' : 'data-hx-dark') || ''); }
		});
	});

	/* ---------- Campaign countdown (Black Edition, Winter Sales…) ---------- */
	var timers = $$('[data-hx-countdown]');
	if (timers.length) {
		var pad = function (n) { return (n < 10 ? '0' : '') + n; };
		var tick = function () {
			var now = Math.floor(Date.now() / 1000);
			timers.forEach(function (el) {
				var left = parseInt(el.getAttribute('data-hx-countdown'), 10) - now;
				if (isNaN(left)) { return; }
				if (left <= 0) {
					el.innerHTML = '<span class="hx-cd__label">s‑a încheiat</span>';
					return;
				}
				var d = Math.floor(left / 86400), h = Math.floor(left % 86400 / 3600), m = Math.floor(left % 3600 / 60), s = left % 60;
				var html = '<span class="hx-cd__label">se încheie în</span>';
				if (d > 0) { html += '<b class="hx-cd__seg">' + d + '<i>' + (d === 1 ? 'zi' : 'zile') + '</i></b>'; }
				html += '<b class="hx-cd__seg">' + pad(h) + '<i>h</i></b><b class="hx-cd__seg">' + pad(m) + '<i>m</i></b>';
				if (d === 0) { html += '<b class="hx-cd__seg">' + pad(s) + '<i>s</i></b>'; }
				el.innerHTML = html;
				el.classList.toggle('is-urgent', d === 0);
			});
		};
		tick();
		setInterval(tick, 1000);
	}

	/* ---------- Added-to-cart feedback on the header icon ---------- */
	if (window.jQuery) {
		window.jQuery(doc.body).on('added_to_cart', function (e, fragments, hash, button) {
			var cart = $('.hx-cart');
			if (cart) {
				cart.classList.add('is-bump');
				setTimeout(function () { cart.classList.remove('is-bump'); }, 600);
			}
			// a toast naming the product, with a way into the cart
			var btn = button && button[0] ? button[0] : null;
			var card = btn ? btn.closest('.hx-card') : null;
			var name = card ? (card.querySelector('.hx-card__title') || {}).textContent : '';
			toast('Adăugat în coș', (name || '').trim(), 'Vezi coșul', (window.hxData && hxData.cartUrl) || '/cart/', 'success');
			if (btn && btn.classList.contains('hx-btn')) {
				if (!btn.dataset.hxLabel) { btn.dataset.hxLabel = btn.textContent; }
				btn.textContent = 'Adăugat ✓';
				btn.classList.add('is-added');
				setTimeout(function () {
					btn.textContent = 'Vezi coșul';
					btn.classList.remove('add_to_cart_button', 'ajax_add_to_cart');
					if (window.hxData && hxData.cartUrl) { btn.setAttribute('href', hxData.cartUrl); }
				}, 1600);
			}
		});
	}
})();

/* ---------- Checkout address: locality from the courier's own list ----------
   FAN Courier refuses an AWB whose locality is not spelled exactly as in its nomenclature
   (assets/data/fan/<county>.json, one file per county). The locality field suggests those names in its own menu,
   tidies what was typed to the courier's spelling and says so when there is no match.
   București has a single locality, so it is filled in. Classic and block checkout. */
(function () {
	'use strict';
	var script = document.currentScript || document.querySelector('script[src*="/assets/js/main.js"]');
	var BASE = script && script.src ? script.src.replace(/js\/main\.js.*$/, 'data/fan/') : '';
	var PAIRS = [['billing_state', 'billing_city', 'billing_country'], ['shipping_state', 'shipping_city', 'shipping_country'], ['billing-state', 'billing-city', 'billing-country'], ['shipping-state', 'shipping-city', 'shipping-country']];
	var HINT = 'Alege localitatea din listă – curierul o acceptă doar scrisă exact așa.';
	var lists = {};   // county code → { names: [], index: { key: name } } | 'loading'

	function norm(s) {
		return String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '');
	}
	function setValue(input, value) {
		if (input.value === value) { return; }
		var setter = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value').set;
		setter.call(input, value);
		input.dispatchEvent(new Event('input', { bubbles: true }));
		input.dispatchEvent(new Event('change', { bubbles: true }));
		if (window.jQuery) { window.jQuery(input).trigger('change'); }
	}
	function load(code, done) {
		if (lists[code] && lists[code] !== 'loading') { done(lists[code]); return; }
		if (lists[code] === 'loading' || !BASE || !/^[A-Z]{1,2}$/.test(code)) { return; }
		lists[code] = 'loading';
		fetch(BASE + code + '.json').then(function (r) { return r.ok ? r.json() : []; }).then(function (names) {
			var index = {};
			names.forEach(function (n) { index[norm(n)] = n; });
			lists[code] = { names: names, index: index };
			queue();
		}).catch(function () { delete lists[code]; });
	}
	function hint(holder, cityId, show) {
		var el = document.getElementById('hx-loc-hint-' + cityId);
		if (!show) { if (el) { el.remove(); } return; }
		if (!el) {
			el = document.createElement('div');
			el.id = 'hx-loc-hint-' + cityId;
			el.className = 'hx-loc-hint';
			el.setAttribute('role', 'alert');
			el.textContent = HINT;
			holder.insertAdjacentElement('afterend', el);
		}
	}
	function ensure(stateId, cityId, countryId) {
		var state = document.getElementById(stateId);
		var city = document.getElementById(cityId);
		if (!city || city.tagName !== 'INPUT' || !state) { return; }
		var country = document.getElementById(countryId);
		var holder = city.closest('.wc-block-components-text-input') || city;
		var code = (!country || !country.value || country.value === 'RO') ? state.value : '';
		if (!code) {
			hint(holder, cityId, false);
			return;
		}
		if (code === 'B') {
			hint(holder, cityId, false);
			if (city.value !== 'Bucuresti') { setValue(city, 'Bucuresti'); }
			return;
		}
		// Coming from București: do not carry its name into another county.
		if (city.dataset.hxCounty === 'B' && city.value === 'Bucuresti') { setValue(city, ''); }
		city.dataset.hxCounty = code;
		load(code, function (data) {
			city.setAttribute('autocomplete', 'off');
			city.setAttribute('role', 'combobox');
			city.setAttribute('aria-autocomplete', 'list');
			city.setAttribute('aria-controls', 'hx-loc-menu');
			if (!city.dataset.hxLocMenu) {
				city.dataset.hxLocMenu = '1';
				city.addEventListener('focus', function () { openMenu(city); });
				city.addEventListener('input', function () { openMenu(city); });
				city.addEventListener('keydown', function (e) { menuKey(e, city); });
				city.addEventListener('blur', function () { setTimeout(function () { if (menuFor === city) { closeMenu(); } queue(); }, 150); });
			}
			var typed = city.value.trim();
			var exact = data.index[norm(typed)];
			if (exact && exact !== city.value && document.activeElement !== city) { setValue(city, exact); }
			hint(holder, cityId, !!typed && !exact && document.activeElement !== city);
		});
	}

	/* The suggestions menu: one floating list shared by the locality fields. */
	var menu = null, menuFor = null, active = -1, shown = [];
	function escapeHtml(s) { return s.replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
	function closeMenu() {
		if (menu) { menu.hidden = true; }
		if (menuFor) { menuFor.setAttribute('aria-expanded', 'false'); menuFor.removeAttribute('aria-activedescendant'); }
		menuFor = null; active = -1; shown = [];
	}
	function place() {
		if (!menu || !menuFor) { return; }
		var r = (menuFor.closest('.wc-block-components-text-input') || menuFor).getBoundingClientRect();
		menu.style.left = (r.left + window.pageXOffset) + 'px';
		menu.style.top = (r.bottom + window.pageYOffset + 6) + 'px';
		menu.style.width = r.width + 'px';
	}
	function setActive(i) {
		active = i;
		Array.prototype.forEach.call(menu.children, function (el, n) {
			el.classList.toggle('is-active', n === i);
			if (n === i) { el.scrollIntoView({ block: 'nearest' }); menuFor.setAttribute('aria-activedescendant', el.id); }
		});
	}
	function pick(name) {
		var input = menuFor;
		closeMenu();
		if (input) { setValue(input, name); queue(); }
	}
	function openMenu(input) {
		var data = lists[input.dataset.hxCounty];
		if (!data || data === 'loading') { return; }
		if (!menu) {
			menu = document.createElement('div');
			menu.id = 'hx-loc-menu';
			menu.className = 'hx-loc-menu';
			menu.setAttribute('role', 'listbox');
			menu.setAttribute('aria-label', 'Localități');
			// mousedown, not click: the field must keep focus while choosing.
			menu.addEventListener('mousedown', function (e) {
				e.preventDefault();
				var opt = e.target.closest('.hx-loc-opt');
				if (opt) { pick(opt.dataset.name); }
			});
			document.body.appendChild(menu);
			window.addEventListener('resize', place);
			window.addEventListener('scroll', place, true);
		}
		var q = norm(input.value);
		var starts = [], contains = [];
		for (var i = 0; i < data.names.length && starts.length < 60; i++) {
			var key = norm(data.names[i]);
			if (!q || key.indexOf(q) === 0) { starts.push(data.names[i]); }
			else if (contains.length < 20 && key.indexOf(q) > 0) { contains.push(data.names[i]); }
		}
		shown = starts.concat(contains).slice(0, 60);
		menuFor = input;
		if (shown.length === 1 && shown[0] === input.value) { closeMenu(); return; }
		var raw = input.value.trim();
		menu.innerHTML = shown.length ? shown.map(function (name, n) {
			// Bold the typed part when it is a plain prefix (same letters, any case).
			var label = escapeHtml(name);
			if (raw && name.toLowerCase().indexOf(raw.toLowerCase()) === 0) { label = '<b>' + escapeHtml(name.slice(0, raw.length)) + '</b>' + escapeHtml(name.slice(raw.length)); }
			return '<div class="hx-loc-opt" role="option" id="hx-loc-opt-' + n + '" data-name="' + escapeHtml(name) + '">' + label + '</div>';
		}).join('') : '<div class="hx-loc-empty">Nicio localitate cu acest nume în județul ales.</div>';
		menu.hidden = false;
		menu.scrollTop = 0;
		active = -1;
		input.setAttribute('aria-expanded', 'true');
		place();
	}
	function menuKey(e, input) {
		if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
			if (menuFor !== input) { openMenu(input); }
			if (!shown.length) { return; }
			e.preventDefault();
			setActive((active + (e.key === 'ArrowDown' ? 1 : -1) + shown.length) % shown.length);
		} else if (e.key === 'Enter' && menuFor === input && active > -1) {
			e.preventDefault();
			pick(shown[active]);
		} else if (e.key === 'Escape' && menuFor === input) {
			closeMenu();
		} else if (e.key === 'Tab' && menuFor === input && shown.length === 1) {
			pick(shown[0]);
		}
	}

	var queued = false;
	function run() {
		queued = false;
		PAIRS.forEach(function (p) {
			var st = document.getElementById(p[0]);
			var c = document.getElementById(p[1]);
			ensure(p[0], p[1], p[2]);
			if (st && c) { c.dataset.hxCounty = st.value; }
		});
	}
	function queue() {
		if (!queued) { queued = true; setTimeout(run, 80); }
	}
	function start() {
		var root = document.querySelector('.wp-block-woocommerce-checkout, .wc-block-checkout, form.checkout, .woocommerce-address-fields');
		if (!root) { return; }
		run();
		document.addEventListener('change', queue, true);
		if (window.jQuery) { window.jQuery(document.body).on('country_to_state_changed updated_checkout', queue); }
		if (window.MutationObserver) { new MutationObserver(queue).observe(root, { childList: true, subtree: true }); }
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();

/* Marks a visitor who touched the page: the gate in front of filtered lists asks for it (inc/filter-guard.php).
   Crawlers run scripts too, but they don't move a mouse, touch the screen or press a key, so the mark is
   written on the first such event that the browser itself reports as real. It carries the time, and is
   renewed once a day. The gate page writes the same mark: keep the two recipes identical.
   Not counted: scroll and wheel (crawlers scroll to load images), and a mousemove that stays on one spot
   (Chrome makes one up after a scroll or a layout change, at the last known position). */
(function () {
	var doc = document, names = ['pointerdown', 'touchstart', 'mousemove', 'keydown', 'click'], done = false, mx = null, my = null;
	function hash(s) { // FNV-1a, 32 bit: PHP's hash('fnv1a32')
		var x = 0x811c9dc5, i;
		for (i = 0; i < s.length; i++) { x ^= s.charCodeAt(i); x = Math.imul(x, 0x01000193) >>> 0; }
		return ('0000000' + x.toString(16)).slice(-8);
	}
	function recent() {
		var m = doc.cookie.match(/(?:^|; )hx_h=([0-9a-z]{5,8})\.[0-9a-f]{8}(?:;|$)/);
		return !!m && Math.abs(Date.now() / 1000 - parseInt(m[1], 36)) < 86400;
	}
	function mark(e) {
		if (done || !e || e.isTrusted !== true) { return; }
		if (e.type === 'mousemove') {
			if (mx === null) { mx = e.clientX; my = e.clientY; return; }
			if (e.clientX === mx && e.clientY === my) { return; }
		}
		done = true;
		names.forEach(function (n) { doc.removeEventListener(n, mark, true); });
		try {
			var t = Math.floor(Date.now() / 1000).toString(36);
			doc.cookie = 'hx_h=' + t + '.' + hash(t + '|hx-filter') + '; path=/; max-age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
		} catch (err) { /* cookies off: the gate page explains */ }
	}
	try {
		if (recent()) { return; }
		names.forEach(function (n) { doc.addEventListener(n, mark, { capture: true, passive: true }); });
	} catch (e) { /* nothing to do */ }
})();

/* ---------- Classic cart on phones: total + order button always within reach (see .hx-cartbar) ---------- */
(function () {
	'use strict';
	if (!document.querySelector('.woocommerce-cart-form') || !('IntersectionObserver' in window)) { return; }
	var bar = document.createElement('div');
	bar.className = 'hx-cartbar';
	bar.innerHTML = '<span class="hx-cartbar__total">Total<strong></strong></span><a class="hx-btn hx-btn--primary hx-btn--sm" href="#">Finalizează comanda</a>';
	document.body.appendChild(bar);
	var io = null;
	function refresh() {
		var btn = document.querySelector('.wc-proceed-to-checkout .checkout-button');
		var total = document.querySelector('.cart_totals .order-total .amount');
		if (io) { io.disconnect(); io = null; }
		if (!btn || !total) { bar.classList.remove('is-on'); return; }
		bar.querySelector('strong').textContent = total.textContent.trim();
		bar.querySelector('a').href = btn.href;
		io = new IntersectionObserver(function (entries) { bar.classList.toggle('is-on', !entries[0].isIntersecting); }, { threshold: 0 });
		io.observe(btn);
	}
	refresh();
	if (window.jQuery) { window.jQuery(document.body).on('updated_cart_totals updated_wc_div', refresh); }
})();

/* ---------- Cookie consent: the notice, the settings panel and what follows a choice (see inc/consent.php) ---------- */
(function () {
	'use strict';
	var api = window.hxConsent, cfg = window.hxConsentCfg, doc = document;
	if (!api || !cfg || !cfg.text) { return; }
	var T = cfg.text, box = null, lastFocus = null;

	function el(tag, cls, text) {
		var n = doc.createElement(tag);
		if (cls) { n.className = cls; }
		if (text) { n.textContent = text; }
		return n;
	}

	// Consent refused or withdrawn: remove what Google's tags already stored (they stop writing, but don't clean up).
	function purge(analytics, marketing) {
		var host = location.hostname.replace(/^www\./, ''), domains = ['', host, '.' + host];
		doc.cookie.split('; ').forEach(function (c) {
			var n = c.split('=')[0];
			if ((analytics && /^_ga($|_)|^_gid$|^_gat/.test(n)) || (marketing && /^_gcl_|^_gac_/.test(n))) {
				domains.forEach(function (dm) { doc.cookie = n + '=; path=/; max-age=0' + (dm ? '; domain=' + dm : ''); });
			}
		});
	}

	// Everything outside Google's own tags that has to follow the choice.
	function apply(s) {
		var a = !!(s && s.a), m = !!(s && s.m);
		try {
			window.wp_consent_type = 'optin';
			doc.dispatchEvent(new CustomEvent('wp_consent_type_defined'));
			if (typeof window.wp_set_consent === 'function' && typeof window.wp_has_consent === 'function') {
				[['functional', true], ['preferences', true], ['statistics-anonymous', true], ['statistics', a], ['marketing', m]].forEach(function (c) {
					if (!!window.wp_has_consent(c[0]) !== c[1]) { window.wp_set_consent(c[0], c[1] ? 'allow' : 'deny'); }
				});
			}
		} catch (e) { /* plugin not there */ }
		try {
			if (window.wc_order_attribution && typeof window.wc_order_attribution.setOrderTracking === 'function') {
				window.wc_order_attribution.setOrderTracking(m);
			}
		} catch (e) { /* not on this page */ }
	}

	function announce(s) {
		(window.dataLayer = window.dataLayer || []).push({ event: 'cookie_consent_update', hx_consent_analytics: !!s.a, hx_consent_marketing: !!s.m });
	}

	function choose(a, m) {
		var s = { a: !!a, m: !!m, t: Math.floor(Date.now() / 1000) };
		try {
			doc.cookie = 'hx_consent=' + [api.v, s.a ? 1 : 0, s.m ? 1 : 0, s.t].join('.') + '; path=/; max-age=' + (cfg.days || 180) * 86400 + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
		} catch (e) { /* cookies off: the choice lasts for this page */ }
		api.state = s;
		api.signal(s);
		apply(s);
		// Refused or withdrawn: also remove what was stored earlier, under this notice or the one before it.
		if (!s.a || !s.m) { purge(!s.a, !s.m); }
		announce(s);
		close();
	}

	function close() {
		if (!box) { return; }
		var b = box;
		box = null;
		b.classList.remove('is-open');
		setTimeout(function () { if (b.parentNode) { b.parentNode.removeChild(b); } }, 280);
		if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) { /* gone */ } }
		lastFocus = null;
	}

	function open(settings) {
		if (box) {
			if (settings) { box.classList.add('is-settings'); }
			return;
		}
		var s = api.state;
		box = el('div', 'hx-consent cc-window' + (settings ? ' is-settings' : ''));
		box.setAttribute('role', 'dialog');
		box.setAttribute('aria-modal', 'false');
		box.setAttribute('aria-labelledby', 'hx-consent-title');

		var title = el('p', 'hx-consent__title', T.title);
		title.id = 'hx-consent-title';
		title.tabIndex = -1;
		var text = el('p', 'hx-consent__text', T.text + ' ');
		if (cfg.policy) {
			var link = el('a', '', T.policy);
			link.href = cfg.policy;
			text.appendChild(link);
		}

		var opts = el('div', 'hx-consent__opts');
		function opt(id, label, desc, checked, locked) {
			var row = el('label', 'hx-consent__opt' + (locked ? ' is-locked' : ''));
			var input = el('input');
			input.type = 'checkbox';
			input.id = 'hx-consent-' + id;
			input.checked = !!checked;
			input.disabled = !!locked;
			row.appendChild(input);
			row.appendChild(el('b', '', label));
			row.appendChild(el('small', '', desc));
			opts.appendChild(row);
			return input;
		}
		opt('need', T.need, T.need_d, true, true);
		var inA = opt('stats', T.stats, T.stats_d, s && s.a, false);
		var inM = opt('mkt', T.mkt, T.mkt_d, s && s.m, false);

		var btns = el('div', 'hx-consent__btns');
		function btn(label, cls, fn) {
			var b = el('button', cls, label);
			b.type = 'button';
			b.addEventListener('click', fn);
			btns.appendChild(b);
			return b;
		}
		btn(T.save, 'hx-btn hx-btn--primary hx-btn--sm hx-consent__save', function () { choose(inA.checked, inM.checked); });
		// "Accept" and "only necessary" always look the same: neither choice is pushed.
		btn(T.all, 'hx-btn hx-btn--sm hx-consent__pick', function () { choose(true, true); });
		btn(T.none, 'hx-btn hx-btn--sm hx-consent__pick', function () { choose(false, false); });
		btn(T.more, 'hx-consent__more', function () { box.classList.add('is-settings'); inA.focus(); });

		box.appendChild(title);
		box.appendChild(text);
		box.appendChild(opts);
		box.appendChild(btns);
		if (s) {
			// A choice already exists: the panel can simply be closed again.
			var x = el('button', 'hx-consent__x', '×');
			x.type = 'button';
			x.setAttribute('aria-label', T.close);
			x.addEventListener('click', close);
			box.appendChild(x);
			box.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });
		}
		doc.body.insertBefore(box, doc.body.firstChild);
		// Painted once at opacity 0, then shown: it fades in and never counts as the page's largest paint.
		requestAnimationFrame(function () { requestAnimationFrame(function () { if (box) { box.classList.add('is-open'); } }); });
		if (settings) { setTimeout(function () { if (box) { title.focus(); } }, 60); }
	}

	doc.addEventListener('click', function (e) {
		var t = e.target && e.target.closest ? e.target.closest('[data-hx-consent-open], a[href$="#setari-cookie"]') : null;
		if (!t) { return; }
		e.preventDefault();
		lastFocus = t;
		open(true);
	});

	function start() {
		// Left behind by the notice this one replaced.
		try { if (doc.cookie.indexOf('cookieyes-consent=') > -1) { ['', location.hostname, '.' + location.hostname.replace(/^www\./, '')].forEach(function (dm) { doc.cookie = 'cookieyes-consent=; path=/; max-age=0' + (dm ? '; domain=' + dm : ''); }); } } catch (e) { /* cookies off */ }
		apply(api.state);
		if (api.state) {
			announce(api.state);
		} else {
			setTimeout(function () { open(false); }, 900);
		}
	}
	if (doc.readyState === 'loading') { doc.addEventListener('DOMContentLoaded', start); } else { start(); }
})();

/*
 * A tap on the phone number or on a WhatsApp link is reported to Tag Manager as a lead
 * (event "hx_contact", once per method per page view). Tag Manager sends it on to Google Ads as the
 * secondary action "Contact - telefon / WhatsApp" and to Analytics. It is a lead, not a sale: nothing
 * here knows whether the call took place.
 */
(function () {
	'use strict';
	var sent = {};
	document.addEventListener('click', function (e) {
		if (!e || e.isTrusted !== true || !e.target || !e.target.closest) { return; }
		var a = e.target.closest('a[href]');
		if (!a) { return; }
		var href = a.getAttribute('href') || '';
		var method = /^tel:/i.test(href) ? 'phone' : (/^https?:\/\/(wa\.me|api\.whatsapp\.com|web\.whatsapp\.com)\//i.test(href) || /^whatsapp:/i.test(href) ? 'whatsapp' : '');
		if (!method || sent[method]) { return; }
		sent[method] = true;
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push({ event: 'hx_contact', contact_method: method });
	}, true);
})();

/* ---------- Winter campaign: a light snowfall behind the page content (off for reduced motion, paused in a hidden tab) ---------- */
(function () {
	if (!document.body.classList.contains('hx-fx-snow') || !window.requestAnimationFrame) { return; }
	if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
	var c = document.createElement('canvas');
	c.className = 'hx-snow';
	c.setAttribute('aria-hidden', 'true');
	document.body.appendChild(c);
	var ctx = c.getContext('2d'), w = 0, h = 0, dpr = Math.min(window.devicePixelRatio || 1, 2), flakes = [], raf = 0, last = 0;
	var light = function () {
		var t = document.documentElement.getAttribute('data-theme');
		return t ? t === 'light' : window.matchMedia('(prefers-color-scheme: light)').matches;
	};
	var size = function () {
		w = window.innerWidth; h = window.innerHeight;
		c.width = w * dpr; c.height = h * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
		var n = Math.round(Math.min(70, Math.max(26, w / 18)));
		while (flakes.length < n) { flakes.push({ x: Math.random() * w, y: Math.random() * h, r: 1 + Math.random() * 2.2, v: 14 + Math.random() * 26, s: Math.random() * 6.28, a: .35 + Math.random() * .5 }); }
		flakes.length = n;
	};
	var draw = function (now) {
		raf = requestAnimationFrame(draw);
		var dt = Math.min(.05, (now - last) / 1000 || 0); last = now;
		ctx.clearRect(0, 0, w, h);
		var rgb = light() ? '120,150,205' : '255,255,255';
		for (var i = 0; i < flakes.length; i++) {
			var f = flakes[i];
			f.y += f.v * dt; f.s += dt; f.x += Math.sin(f.s) * 12 * dt;
			if (f.y > h + 4) { f.y = -4; f.x = Math.random() * w; }
			ctx.beginPath(); ctx.arc(f.x, f.y, f.r, 0, 6.2832); ctx.fillStyle = 'rgba(' + rgb + ',' + f.a + ')'; ctx.fill();
		}
	};
	var run = function () { if (!raf && !document.hidden) { last = performance.now(); raf = requestAnimationFrame(draw); } };
	var halt = function () { if (raf) { cancelAnimationFrame(raf); raf = 0; } };
	size(); run();
	window.addEventListener('resize', size, { passive: true });
	document.addEventListener('visibilitychange', function () { document.hidden ? halt() : run(); });
})();

/* ---------- Winter campaign: the campaign bar is frozen at the top of the page and thaws on scroll or when pointed at ---------- */
(function () {
	var b = document.body, bar = document.querySelector('.hx-campbar');
	if (!bar || !b.classList.contains('hx-fx-snow')) { return; }
	var t = 0, over = false;
	var set = function () {
		clearTimeout(t);
		if (over || (window.pageYOffset || 0) > 6) { b.classList.add('hx-thaw'); return; }
		t = setTimeout(function () { b.classList.remove('hx-thaw'); }, 1400);
	};
	window.addEventListener('scroll', set, { passive: true });
	bar.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') { over = true; set(); } });
	bar.addEventListener('pointerleave', function () { over = false; set(); });
	if ((window.pageYOffset || 0) > 6) { b.classList.add('hx-thaw'); }
})();

/* ---------- Search overlay (FiboSearch): a click on the empty area around the field closes it ---------- */
document.addEventListener('click', function (e) {
	var t = e.target;
	if (!t || !t.classList) { return; }
	if (t.classList.contains('dgwt-wcas-overlay-mobile') || t.classList.contains('dgwt-wcas-om-bar')) {
		var r = document.querySelector('.js-dgwt-wcas-om-return');
		if (r) { r.click(); }
	}
});
