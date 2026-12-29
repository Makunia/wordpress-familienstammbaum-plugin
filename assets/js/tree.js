/**
 * Familienstammbaum – interaktive Ansicht (Vorfahren-Porträtansicht & Nachkommen)
 * Ohne Abhängigkeiten. Kommuniziert über die REST-API fst/v1.
 */
(function () {
	'use strict';

	var G = window.FST_GLOBAL || {};
	var CW = 236; // Kartenbreite
	var CH = 78; // Kartenhöhe
	var GAP_X = 58; // horizontaler Abstand
	var GAP_Y = 14; // vertikaler Abstand
	var PAD = 24;

	var SILHOUETTE =
		'<svg viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="24" r="12" fill="currentColor"/>' +
		'<path d="M10 58c0-13 10-20 22-20s22 7 22 20z" fill="currentColor"/></svg>';

	var ICON_ARCHIVE =
		'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h6l2 2h8v12H4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>';
	var ICON_DOC =
		'<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M12 4h17l9 9v31H12z" fill="#fff" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>' +
		'<path d="M29 4v9h9M17 22h16M17 28h16M17 34h10" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>';

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}

	function debounce(fn, ms) {
		var t;
		return function () {
			var a = arguments, self = this;
			clearTimeout(t);
			t = setTimeout(function () { fn.apply(self, a); }, ms);
		};
	}

	function sexLabel(s) {
		return s === 'M' ? 'männlich' : s === 'F' ? 'weiblich' : 'unbekannt';
	}

	function App(el, cfg) {
		this.el = el;
		this.cfg = cfg || {};
		this.editable = !!this.cfg.editable;
		this.gens = this.cfg.generations || 4;
		this.view = this.cfg.view || 'pedigree';
		this.rootId = this.cfg.rootId || 0;
		this.history = [];
		this.zoom = 1;
		this.selectedId = 0;
		this.build();
		this.start();
	}

	/* ------------------------------------------------------------------ */
	/* API                                                                  */
	/* ------------------------------------------------------------------ */

	App.prototype.url = function (path) {
		var base = G.restUrl || '/wp-json/fst/v1/';
		var parts = path.split('?');
		var url = base + parts[0];
		if (parts[1]) url += (base.indexOf('?') >= 0 ? '&' : '?') + parts[1];
		return url;
	};

	App.prototype.api = function (path, method, body) {
		var opts = {
			method: method || 'GET',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': G.nonce || '', Accept: 'application/json' }
		};
		if (body !== undefined) {
			opts.headers['Content-Type'] = 'application/json';
			opts.body = JSON.stringify(body);
		}
		return fetch(this.url(path), opts).then(function (r) {
			return r.text().then(function (txt) {
				var j = {};
				try { j = txt ? JSON.parse(txt) : {}; } catch (e) { j = {}; }
				if (!r.ok) throw new Error(j.message || 'Fehler ' + r.status);
				return j;
			});
		});
	};

	/* ------------------------------------------------------------------ */
	/* Grundgerüst                                                          */
	/* ------------------------------------------------------------------ */

	App.prototype.build = function () {
		var genOpts = '';
		for (var i = 2; i <= 7; i++) {
			genOpts += '<option value="' + i + '"' + (i === this.gens ? ' selected' : '') + '>' + i + '</option>';
		}
		this.el.classList.add('fst-app');
		this.el.innerHTML =
			'<div class="fst-toolbar">' +
				'<div class="fst-search"><input type="search" placeholder="Person suchen …" aria-label="Person suchen"><div class="fst-search-results" hidden></div></div>' +
				'<div class="fst-seg" role="group" aria-label="Ansicht">' +
					'<button type="button" data-view="pedigree">Vorfahren</button>' +
					'<button type="button" data-view="descendants">Nachkommen</button>' +
				'</div>' +
				'<label class="fst-gen">Generationen <select>' + genOpts + '</select></label>' +
				'<div class="fst-tools">' +
					'<button type="button" class="fst-btn" data-tool="back" title="Zurück zur vorherigen Person" disabled>&larr; Zurück</button>' +
					'<button type="button" class="fst-btn fst-icon" data-tool="zoomout" title="Verkleinern">&minus;</button>' +
					'<button type="button" class="fst-btn fst-icon" data-tool="zoomin" title="Vergrößern">+</button>' +
					'<button type="button" class="fst-btn fst-icon" data-tool="fit" title="Auf Hauptperson zentrieren">&#9678;</button>' +
					(this.editable ? '<button type="button" class="fst-btn fst-primary" data-tool="new">+ Neue Person</button>' : '') +
				'</div>' +
			'</div>' +
			'<div class="fst-body">' +
				'<div class="fst-canvas" tabindex="0"><div class="fst-sizer"><div class="fst-stage"></div></div></div>' +
				'<aside class="fst-panel" hidden></aside>' +
			'</div>' +
			'<div class="fst-modal" hidden><div class="fst-modal-box" role="dialog" aria-modal="true"></div></div>' +
			'<div class="fst-toast" hidden></div>' +
			'<div class="fst-lightbox" hidden role="dialog" aria-modal="true" aria-label="Archiv">' +
				'<div class="fst-lb-top"><div class="fst-lb-head"><strong class="fst-lb-person"></strong><span class="fst-lb-count"></span></div>' +
					'<div class="fst-lb-tools"></div>' +
					'<button type="button" class="fst-lb-close" data-lb="close" title="Schließen (Esc)">&times;</button></div>' +
				'<div class="fst-lb-main">' +
					'<button type="button" class="fst-lb-nav fst-lb-prev" data-lb="prev" title="Vorheriges (←)">&lsaquo;</button>' +
					'<div class="fst-lb-stage"></div>' +
					'<button type="button" class="fst-lb-nav fst-lb-next" data-lb="next" title="Nächstes (→)">&rsaquo;</button>' +
				'</div>' +
				'<div class="fst-lb-caption"></div>' +
				'<div class="fst-lb-thumbs"></div>' +
			'</div>';

		this.$canvas = this.el.querySelector('.fst-canvas');
		this.$sizer = this.el.querySelector('.fst-sizer');
		this.$stage = this.el.querySelector('.fst-stage');
		this.$panel = this.el.querySelector('.fst-panel');
		this.$modal = this.el.querySelector('.fst-modal');
		this.$box = this.el.querySelector('.fst-modal-box');
		this.$toast = this.el.querySelector('.fst-toast');
		this.$lb = this.el.querySelector('.fst-lightbox');
		this.$search = this.el.querySelector('.fst-search input');
		this.$results = this.el.querySelector('.fst-search-results');
		this.$back = this.el.querySelector('[data-tool="back"]');

		var self = this;
		this.updateViewButtons();

		// Schmale Container (z.B. Theme-Inhaltsspalte): Panel als Overlay.
		var checkWidth = function () { self.el.classList.toggle('fst-narrow', self.el.clientWidth < 980); };
		checkWidth();
		if (window.ResizeObserver) new ResizeObserver(checkWidth).observe(this.el);
		else window.addEventListener('resize', checkWidth);

		this.el.querySelector('.fst-seg').addEventListener('click', function (e) {
			var b = e.target.closest('[data-view]');
			if (!b) return;
			self.view = b.getAttribute('data-view');
			self.updateViewButtons();
			self.load();
		});
		this.el.querySelector('.fst-gen select').addEventListener('change', function (e) {
			self.gens = parseInt(e.target.value, 10);
			self.load();
		});
		this.el.querySelector('.fst-tools').addEventListener('click', function (e) {
			var b = e.target.closest('[data-tool]');
			if (!b) return;
			var t = b.getAttribute('data-tool');
			if (t === 'back') self.goBack();
			if (t === 'zoomin') self.setZoom(self.zoom + 0.15);
			if (t === 'zoomout') self.setZoom(self.zoom - 0.15);
			if (t === 'fit') { self.setZoom(1); self.centerRoot(); }
			if (t === 'new') self.openPersonForm({ mode: 'create' });
		});

		this.$stage.addEventListener('click', function (e) {
			var more = e.target.closest('[data-more]');
			if (more) { self.setRoot(parseInt(more.getAttribute('data-more'), 10)); return; }
			var add = e.target.closest('[data-add]');
			if (add) {
				self.openRelationForm(add.getAttribute('data-add'), parseInt(add.getAttribute('data-anchor'), 10));
				return;
			}
			var card = e.target.closest('.fst-card[data-id]');
			if (card) self.select(parseInt(card.getAttribute('data-id'), 10));
		});
		this.$stage.addEventListener('dblclick', function (e) {
			var card = e.target.closest('.fst-card[data-id]');
			if (card) self.setRoot(parseInt(card.getAttribute('data-id'), 10));
		});
		this.$stage.addEventListener('keydown', function (e) {
			if (e.key !== 'Enter' && e.key !== ' ') return;
			var card = e.target.closest('.fst-card[data-id]');
			if (card) { e.preventDefault(); self.select(parseInt(card.getAttribute('data-id'), 10)); }
		});

		this.$panel.addEventListener('click', function (e) { self.onPanelClick(e); });
		this.$lb.addEventListener('click', function (e) { self.onLightboxClick(e); });
		document.addEventListener('keydown', function (e) {
			if (self.$lb.hidden || !self.$modal.hidden) return;
			if (e.key === 'Escape') self.closeLightbox();
			if (e.key === 'ArrowLeft') self.showLightbox(self.lbIndex - 1);
			if (e.key === 'ArrowRight') self.showLightbox(self.lbIndex + 1);
		});
		var touchX = null;
		this.$lb.addEventListener('touchstart', function (e) { touchX = e.touches[0].clientX; }, { passive: true });
		this.$lb.addEventListener('touchend', function (e) {
			if (touchX === null) return;
			var dx = e.changedTouches[0].clientX - touchX;
			touchX = null;
			if (Math.abs(dx) > 50) self.showLightbox(self.lbIndex + (dx < 0 ? 1 : -1));
		});

		this.$search.addEventListener('input', debounce(function () { self.search(); }, 250));
		this.$search.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { self.$results.hidden = true; }
		});
		this.$results.addEventListener('click', function (e) {
			var r = e.target.closest('[data-id]');
			if (!r) return;
			self.$results.hidden = true;
			self.$search.value = '';
			var id = parseInt(r.getAttribute('data-id'), 10);
			self.setRoot(id);
			self.select(id);
		});
		document.addEventListener('click', function (e) {
			if (!self.el.querySelector('.fst-search').contains(e.target)) self.$results.hidden = true;
		});

		this.$modal.addEventListener('mousedown', function (e) {
			if (e.target === self.$modal) self.closeModal();
		});
		this.el.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && !self.$modal.hidden) self.closeModal();
		});

		// Verschieben mit gedrückter Maus (Hand-Werkzeug).
		var drag = null;
		this.$canvas.addEventListener('mousedown', function (e) {
			if (e.button !== 0 || e.target.closest('.fst-card, button, a, input, select')) return;
			drag = { x: e.clientX, y: e.clientY, l: self.$canvas.scrollLeft, t: self.$canvas.scrollTop };
			self.$canvas.classList.add('fst-dragging');
		});
		window.addEventListener('mousemove', function (e) {
			if (!drag) return;
			self.$canvas.scrollLeft = drag.l - (e.clientX - drag.x);
			self.$canvas.scrollTop = drag.t - (e.clientY - drag.y);
		});
		window.addEventListener('mouseup', function () {
			drag = null;
			self.$canvas.classList.remove('fst-dragging');
		});
		this.$canvas.addEventListener('wheel', function (e) {
			if (!e.ctrlKey) return;
			e.preventDefault();
			self.setZoom(self.zoom + (e.deltaY < 0 ? 0.1 : -0.1));
		}, { passive: false });
	};

	App.prototype.updateViewButtons = function () {
		var self = this;
		this.el.querySelectorAll('[data-view]').forEach(function (b) {
			b.classList.toggle('fst-active', b.getAttribute('data-view') === self.view);
		});
	};

	App.prototype.toast = function (msg, isError) {
		var t = this.$toast;
		t.textContent = msg;
		t.classList.toggle('fst-error', !!isError);
		t.hidden = false;
		clearTimeout(this._toastT);
		this._toastT = setTimeout(function () { t.hidden = true; }, isError ? 6000 : 2500);
	};

	App.prototype.start = function () {
		if (this.rootId) {
			this.load();
			return;
		}
		this.renderEmpty();
	};

	App.prototype.renderEmpty = function () {
		this.$sizer.style.width = '';
		this.$sizer.style.height = '';
		this.$stage.style.transform = '';
		this.$stage.innerHTML =
			'<div class="fst-empty">' +
				'<div class="fst-empty-icon">' + SILHOUETTE + '</div>' +
				'<h3>Noch keine Personen im Stammbaum</h3>' +
				(this.editable
					? '<p>Beginnen Sie mit sich selbst oder einer Person, über die Sie am meisten wissen. Danach fügen Sie Eltern, Ehepartner und Kinder direkt im Baum hinzu.</p>' +
					  '<button type="button" class="fst-btn fst-primary" data-empty-new>+ Erste Person anlegen</button>'
					: '<p>Es wurden noch keine Daten veröffentlicht.</p>') +
			'</div>';
		var self = this;
		var b = this.$stage.querySelector('[data-empty-new]');
		if (b) b.addEventListener('click', function () { self.openPersonForm({ mode: 'create' }); });
	};

	App.prototype.setRoot = function (id, noHistory) {
		if (!id) return;
		if (!noHistory && this.rootId && this.rootId !== id) this.history.push(this.rootId);
		this.rootId = id;
		this.$back.disabled = !this.history.length;
		this.load();
	};

	App.prototype.goBack = function () {
		var id = this.history.pop();
		this.$back.disabled = !this.history.length;
		if (id) { this.rootId = id; this.load(); }
	};

	App.prototype.load = function () {
		var self = this;
		if (!this.rootId) { this.renderEmpty(); return Promise.resolve(); }
		this.el.classList.add('fst-loading');
		var p = this.view === 'descendants'
			? this.api('descendants/' + this.rootId + '?generations=' + this.gens).then(function (d) { self.renderDescendants(d); })
			: this.api('tree/' + this.rootId + '?generations=' + this.gens).then(function (d) { self.renderPedigree(d); });
		return p.catch(function (err) {
			if (/nicht gefunden/i.test(err.message) && self.history.length) { self.goBack(); return; }
			self.$stage.innerHTML = '<div class="fst-empty"><p>' + esc(err.message) + '</p></div>';
		}).then(function () {
			self.el.classList.remove('fst-loading');
		});
	};

	App.prototype.reload = function () {
		var self = this;
		return this.load().then(function () {
			if (self.selectedId && !self.$panel.hidden) self.select(self.selectedId, true);
		});
	};

	/* ------------------------------------------------------------------ */
	/* Karten                                                               */
	/* ------------------------------------------------------------------ */

	App.prototype.cardHtml = function (p, x, y, extraClass) {
		var style = x == null ? '' : ' style="left:' + x + 'px;top:' + y + 'px;width:' + CW + 'px;height:' + CH + 'px"';
		var photo = p.photo
			? '<img src="' + esc(p.photo) + '" alt="" loading="lazy">'
			: '<span class="fst-sil">' + SILHOUETTE + '</span>';
		var name = p.private && p.name_hidden !== false
			? '<span class="fst-given">' + esc(p.name) + '</span>'
			: '<span class="fst-given">' + esc(p.given_name) + '</span> <span class="fst-surname">' + esc(p.surname) + '</span>';
		return '<div class="fst-card fst-sex-' + esc(p.sex || 'U') + (p.private ? ' fst-private' : '') +
			(p.id === this.selectedId ? ' fst-selected' : '') + (extraClass ? ' ' + extraClass : '') +
			'" data-id="' + p.id + '" tabindex="0" role="button"' + style + ' title="' + esc(p.name) + '">' +
			'<div class="fst-photo">' + photo + '</div>' +
			'<div class="fst-info"><div class="fst-name">' + name + '</div>' +
			'<div class="fst-life">' + esc(p.lifespan || '') + '</div>' +
			'<div class="fst-pid">ID ' + p.id + '</div></div>' +
			(p.archive_count ? '<span class="fst-badge" title="' + p.archive_count + ' Archiv-Einträge">' + ICON_ARCHIVE + p.archive_count + '</span>' : '') +
			'</div>';
	};

	App.prototype.addSlotHtml = function (role, anchorId, x, y) {
		var label = { father: 'Vater hinzufügen', mother: 'Mutter hinzufügen', child: 'Kind hinzufügen', spouse: 'Ehepartner hinzufügen' }[role];
		return '<button type="button" class="fst-card fst-add-slot fst-add-' + role + '" data-add="' + role + '" data-anchor="' + anchorId +
			'" style="left:' + x + 'px;top:' + y + 'px;width:' + CW + 'px;height:' + CH + 'px">' +
			'<span class="fst-plus">+</span><span>' + label + '</span></button>';
	};

	function elbow(x1, y1, x2, y2) {
		var mx = x1 + (x2 - x1) / 2;
		return 'M' + x1 + ' ' + y1 + ' H' + mx + ' V' + y2 + ' H' + x2;
	}

	/* ------------------------------------------------------------------ */
	/* Vorfahren (Porträt-Ahnentafel)                                       */
	/* ------------------------------------------------------------------ */

	App.prototype.renderPedigree = function (data) {
		var self = this;
		var root = data.root;
		var gens = data.generations || this.gens;
		var kids = data.children || [];
		var slotH = CH + GAP_Y;
		var lastSlots = Math.pow(2, gens - 1);
		var H = Math.max(lastSlots * slotH, (kids.length + (this.editable ? 1 : 0)) * slotH, 3 * slotH);
		var showKidsCol = kids.length > 0 || this.editable;
		var x0 = PAD + (showKidsCol ? CW + GAP_X : 0);
		var W = x0 + gens * (CW + GAP_X) + 40;
		var html = [];
		var paths = [];
		var dashed = [];

		function place(node, g, i, child, role) {
			var x = x0 + g * (CW + GAP_X);
			var y = PAD + (i + 0.5) * H / Math.pow(2, g) - CH / 2;
			if (node) {
				html.push(self.cardHtml(node, x, y, g === 0 ? 'fst-root-card' : ''));
				if (child) paths.push(elbow(child.x + CW, child.y + CH / 2, x, y + CH / 2));
				if (g < gens - 1) {
					place(node.father, g + 1, 2 * i, { x: x, y: y, node: node }, 'father');
					place(node.mother, g + 1, 2 * i + 1, { x: x, y: y, node: node }, 'mother');
				} else if (node.has_parents) {
					html.push('<button type="button" class="fst-more" data-more="' + node.id + '" title="Weitere Vorfahren anzeigen" style="left:' +
						(x + CW + 8) + 'px;top:' + (y + CH / 2 - 15) + 'px">&rsaquo;</button>');
				}
			} else if (child && self.editable && !child.node.private) {
				html.push(self.addSlotHtml(role, child.node.id, x, y));
				dashed.push(elbow(child.x + CW, child.y + CH / 2, x, y + CH / 2));
			}
		}
		place(root, 0, 0, null, null);

		// Kinder der Hauptperson links.
		if (showKidsCol) {
			var rootY = PAD + H / 2 - CH / 2;
			var n = kids.length + (this.editable ? 1 : 0);
			var startY = PAD + H / 2 - (n * slotH - GAP_Y) / 2;
			kids.forEach(function (k, j) {
				var y = startY + j * slotH;
				html.push(self.cardHtml(k, PAD, y, 'fst-child-card'));
				paths.push(elbow(x0, rootY + CH / 2, PAD + CW, y + CH / 2));
			});
			if (this.editable && !root.private) {
				var y2 = startY + kids.length * slotH;
				html.push(this.addSlotHtml('child', root.id, PAD, y2));
				dashed.push(elbow(x0, rootY + CH / 2, PAD + CW, y2 + CH / 2));
			}
			html.push('<div class="fst-col-label" style="left:' + PAD + 'px;top:4px">Kinder</div>');
		}
		var labels = ['Hauptperson', 'Eltern', 'Großeltern', 'Urgroßeltern', 'Ururgroßeltern', '3. Urgroßeltern', '4. Urgroßeltern'];
		for (var g = 0; g < gens; g++) {
			html.push('<div class="fst-col-label" style="left:' + (x0 + g * (CW + GAP_X)) + 'px;top:4px">' + esc(labels[g] || g + '. Generation') + '</div>');
		}

		var totalH = H + PAD * 2;
		var svg = '<svg class="fst-lines" width="' + W + '" height="' + totalH + '">' +
			paths.map(function (d) { return '<path d="' + d + '"/>'; }).join('') +
			dashed.map(function (d) { return '<path class="fst-dashed" d="' + d + '"/>'; }).join('') +
			'</svg>';

		this.stageW = W;
		this.stageH = totalH;
		this.$stage.className = 'fst-stage fst-pedigree';
		this.$stage.innerHTML = svg + html.join('');
		this.rootPos = { x: x0, y: PAD + H / 2 - CH / 2 };
		this.applyZoom();
		this.centerRoot();
	};

	/* ------------------------------------------------------------------ */
	/* Nachkommen                                                           */
	/* ------------------------------------------------------------------ */

	App.prototype.renderDescendants = function (data) {
		var self = this;
		function node(n, depth) {
			var h = '<li><div class="fst-drow">' + self.cardHtml(n, null, null, depth === 0 ? 'fst-root-card' : '');
			(n.families || []).forEach(function (f) {
				if (f.spouse) {
					h += '<span class="fst-amp" title="Partnerschaft">&#9901;</span>' + self.cardHtml(f.spouse, null, null, 'fst-spouse-card');
				}
			});
			h += '</div>';
			var groups = (n.families || []).filter(function (f) { return f.child_count > 0; });
			if (groups.length) {
				h += '<ul>';
				groups.forEach(function (f) {
					if ((n.families || []).length > 1) {
						h += '<li class="fst-dgroup"><span>' + (f.spouse ? 'mit ' + esc(f.spouse.name) : 'anderer Elternteil unbekannt') + '</span></li>';
					}
					if (f.children.length) {
						f.children.forEach(function (c) { h += node(c, depth + 1); });
					} else {
						h += '<li class="fst-dmore"><button type="button" class="fst-btn" data-more="' + n.id + '">' + f.child_count + ' Kind(er) – weiter anzeigen &rsaquo;</button></li>';
					}
				});
				h += '</ul>';
			}
			return h + '</li>';
		}
		this.$stage.className = 'fst-stage fst-descendants';
		this.$stage.innerHTML = '<ul class="fst-dtree">' + node(data.root, 0) + '</ul>';
		this.stageW = this.$stage.scrollWidth;
		this.stageH = this.$stage.scrollHeight;
		this.applyZoom();
		this.$canvas.scrollTop = 0;
		this.$canvas.scrollLeft = 0;
	};

	/* ------------------------------------------------------------------ */
	/* Zoom / Scroll                                                        */
	/* ------------------------------------------------------------------ */

	App.prototype.setZoom = function (z) {
		var old = this.zoom;
		this.zoom = Math.max(0.4, Math.min(1.8, Math.round(z * 100) / 100));
		var c = this.$canvas;
		var cx = (c.scrollLeft + c.clientWidth / 2) / old;
		var cy = (c.scrollTop + c.clientHeight / 2) / old;
		this.applyZoom();
		c.scrollLeft = cx * this.zoom - c.clientWidth / 2;
		c.scrollTop = cy * this.zoom - c.clientHeight / 2;
	};

	App.prototype.applyZoom = function () {
		if (this.view === 'descendants') {
			this.$stage.style.transform = 'scale(' + this.zoom + ')';
			this.$stage.style.width = '';
			this.$stage.style.height = '';
			this.stageW = this.$stage.scrollWidth;
			this.stageH = this.$stage.scrollHeight;
		} else {
			this.$stage.style.transform = 'scale(' + this.zoom + ')';
			this.$stage.style.width = this.stageW + 'px';
			this.$stage.style.height = this.stageH + 'px';
		}
		this.$sizer.style.width = Math.ceil((this.stageW || 0) * this.zoom) + 'px';
		this.$sizer.style.height = Math.ceil((this.stageH || 0) * this.zoom) + 'px';
	};

	App.prototype.centerRoot = function () {
		if (this.view !== 'pedigree' || !this.rootPos) {
			this.$canvas.scrollTop = 0;
			return;
		}
		var c = this.$canvas;
		c.scrollTop = (this.rootPos.y + CH / 2) * this.zoom - c.clientHeight / 2;
		c.scrollLeft = Math.max(0, (this.rootPos.x - CW - GAP_X) * this.zoom - 10);
	};

	/* ------------------------------------------------------------------ */
	/* Suche                                                                */
	/* ------------------------------------------------------------------ */

	App.prototype.search = function () {
		var q = this.$search.value.trim();
		var self = this;
		if (q.length < 2) { this.$results.hidden = true; return; }
		this.api('persons?per_page=12&search=' + encodeURIComponent(q)).then(function (d) {
			if (!d.items.length) {
				self.$results.innerHTML = '<div class="fst-noresult">Keine Treffer</div>';
			} else {
				self.$results.innerHTML = d.items.map(function (p) {
					return '<button type="button" data-id="' + p.id + '"><strong>' + esc(p.name) + '</strong><small>' +
						esc([p.lifespan, p.birth_place].filter(Boolean).join(' · ')) + ' · ID ' + p.id + '</small></button>';
				}).join('') + (d.total > d.items.length ? '<div class="fst-noresult">… ' + (d.total - d.items.length) + ' weitere – Suche verfeinern</div>' : '');
			}
			self.$results.hidden = false;
		}).catch(function (e) { self.toast(e.message, true); });
	};

	/* ------------------------------------------------------------------ */
	/* Detail-Panel                                                         */
	/* ------------------------------------------------------------------ */

	App.prototype.select = function (id, keepScroll) {
		var self = this;
		this.selectedId = id;
		this.$stage.querySelectorAll('.fst-card.fst-selected').forEach(function (c) { c.classList.remove('fst-selected'); });
		this.$stage.querySelectorAll('.fst-card[data-id="' + id + '"]').forEach(function (c) { c.classList.add('fst-selected'); });
		this.$panel.hidden = false;
		this.el.classList.add('fst-has-panel');
		if (!keepScroll) this.$panel.innerHTML = '<div class="fst-panel-loading">Lade …</div>';
		return this.api('persons/' + id).then(function (d) {
			self.person = d;
			self.renderPanel(d);
		}).catch(function (e) {
			self.$panel.innerHTML = '<button type="button" class="fst-close" data-act="close">&times;</button><p>' + esc(e.message) + '</p>';
		});
	};

	App.prototype.closePanel = function () {
		this.$panel.hidden = true;
		this.el.classList.remove('fst-has-panel');
		this.selectedId = 0;
		this.$stage.querySelectorAll('.fst-card.fst-selected').forEach(function (c) { c.classList.remove('fst-selected'); });
	};

	App.prototype.personLink = function (p, unlink) {
		if (!p) return '';
		var x = '';
		if (unlink && this.editable) {
			x = '<button type="button" class="fst-x" title="Verbindung lösen" data-act="unlink" data-type="' + unlink.type + '" data-other="' + (unlink.other || 0) + '">&times;</button>';
		}
		return '<li class="fst-rel fst-sex-' + esc(p.sex) + '"><a href="#" data-person="' + p.id + '">' +
			'<span class="fst-mini">' + (p.photo ? '<img src="' + esc(p.photo) + '" alt="">' : SILHOUETTE) + '</span>' +
			'<span><strong>' + esc(p.name) + '</strong><small>' + esc(p.lifespan || '') + '</small></span></a>' + x + '</li>';
	};

	App.prototype.renderPanel = function (d) {
		var ed = this.editable && !d.private;
		var self = this;
		var h = '<button type="button" class="fst-close" data-act="close" title="Schließen">&times;</button>';
		h += '<div class="fst-phead fst-sex-' + esc(d.sex) + '">' +
			'<div class="fst-pphoto">' + (d.photo_large || d.photo ? '<img src="' + esc(d.photo_large || d.photo) + '" alt="">' : SILHOUETTE) + '</div>' +
			'<div><h2>' + esc(d.name || '(ohne Namen)') + '</h2>' +
			'<div class="fst-plife">' + esc(d.lifespan || '') + '</div>' +
			'<div class="fst-pid">ID ' + d.id + (d.private ? '' : ' · ' + sexLabel(d.sex)) + '</div></div></div>';

		h += '<div class="fst-pactions">';
		if (d.id !== this.rootId) h += '<button type="button" class="fst-btn" data-act="root">Stammbaum dieser Person</button>';
		if (ed) {
			h += '<button type="button" class="fst-btn fst-primary" data-act="edit">Bearbeiten</button>';
			h += '<button type="button" class="fst-btn fst-danger" data-act="delete">Löschen</button>';
		}
		h += '</div>';

		if (d.private && (d.birth_date || d.birth_name)) {
			var pf = [];
			if (d.birth_name) pf.push(['Geburtsname', d.birth_name]);
			if (d.birth_date) pf.push(['Geburt', d.birth_date]);
			h += '<section><h3>Lebensdaten</h3><dl class="fst-facts">' + pf.map(function (f) { return '<dt>' + esc(f[0]) + '</dt><dd>' + esc(f[1]) + '</dd>'; }).join('') +
				'</dl><p class="fst-muted">Weitere Angaben zu lebenden Personen sind nur für angemeldete Mitglieder sichtbar.</p></section>';
		}
		if (!d.private) {
			var facts = [];
			if (d.birth_name) facts.push(['Geburtsname', d.birth_name]);
			if (d.birth_date || d.birth_place) facts.push(['Geburt', [d.birth_date, d.birth_place].filter(Boolean).join(', ')]);
			if (d.death_date || d.death_place) facts.push(['Tod', [d.death_date, d.death_place].filter(Boolean).join(', ')]);
			if (d.occupation) facts.push(['Beruf', d.occupation]);
			if (d.living) facts.push(['Status', 'lebt']);
			h += '<section><h3>Lebensdaten</h3>' + (facts.length
				? '<dl class="fst-facts">' + facts.map(function (f) { return '<dt>' + esc(f[0]) + '</dt><dd>' + esc(f[1]) + '</dd>'; }).join('') + '</dl>'
				: '<p class="fst-muted">Keine Angaben.</p>') + '</section>';
		}

		if (!d.private) h += this.archiveSection(d, ed);

		// Eltern
		h += '<section><h3>Eltern</h3><ul class="fst-rels">';
		h += d.father ? this.personLink(d.father, { type: 'parent', other: d.father.id }) : (ed ? '<li><button type="button" class="fst-link-add" data-act="add" data-role="father">+ Vater hinzufügen</button></li>' : '');
		h += d.mother ? this.personLink(d.mother, { type: 'parent', other: d.mother.id }) : (ed ? '<li><button type="button" class="fst-link-add" data-act="add" data-role="mother">+ Mutter hinzufügen</button></li>' : '');
		if (!d.father && !d.mother && !ed) h += '<li class="fst-muted">Keine Eltern erfasst.</li>';
		h += '</ul></section>';

		// Ehepartner & Kinder
		h += '<section><h3>Ehepartner und Kinder</h3>';
		if (!d.families.length) h += '<p class="fst-muted">Keine erfasst.</p>';
		d.families.forEach(function (f) {
			h += '<div class="fst-family">';
			h += '<ul class="fst-rels">' + (f.spouse
				? self.personLink(f.spouse, { type: 'spouse', other: f.spouse.id })
				: '<li class="fst-muted">Anderer Elternteil unbekannt</li>') + '</ul>';
			if (f.spouse && (f.marriage_date || f.marriage_place || ed)) {
				h += '<div class="fst-marr">&#9901; ' + (f.marriage_date || f.marriage_place
					? 'Heirat: ' + esc([f.marriage_date, f.marriage_place].filter(Boolean).join(', '))
					: '<span class="fst-muted">Heiratsdaten unbekannt</span>') +
					(ed ? ' <button type="button" class="fst-link" data-act="family" data-family="' + f.id + '">bearbeiten</button>' : '') + '</div>';
			}
			h += '<ul class="fst-rels fst-children">';
			f.children.forEach(function (c) { h += self.personLink(c, { type: 'child', other: c.id }); });
			if (ed) h += '<li><button type="button" class="fst-link-add" data-act="add" data-role="child" data-family="' + f.id + '">+ Kind hinzufügen</button></li>';
			h += '</ul></div>';
		});
		if (ed) {
			h += '<div class="fst-padd"><button type="button" class="fst-link-add" data-act="add" data-role="spouse">+ Ehepartner hinzufügen</button>';
			if (!d.families.length) h += '<button type="button" class="fst-link-add" data-act="add" data-role="child">+ Kind hinzufügen</button>';
			h += '</div>';
		}
		h += '</section>';

		if (d.siblings && d.siblings.length) {
			h += '<section><h3>Geschwister</h3><ul class="fst-rels">' + d.siblings.map(function (s) { return self.personLink(s); }).join('') + '</ul></section>';
		}
		if (d.notes) {
			h += '<section><h3>Notizen</h3><div class="fst-notes">' + esc(d.notes).replace(/\n/g, '<br>') + '</div></section>';
		}
		this.$panel.innerHTML = h;
	};

	App.prototype.onPanelClick = function (e) {
		var self = this;
		var link = e.target.closest('[data-person]');
		if (link) {
			e.preventDefault();
			this.select(parseInt(link.getAttribute('data-person'), 10));
			return;
		}
		var b = e.target.closest('[data-act]');
		if (!b) return;
		var act = b.getAttribute('data-act');
		var d = this.person;
		if (act === 'close') return this.closePanel();
		if (!d) return;
		if (act === 'root') return this.setRoot(d.id);
		if (act === 'edit') return this.openPersonForm({ mode: 'edit', person: d });
		if (act === 'add') {
			return this.openRelationForm(b.getAttribute('data-role'), d.id, parseInt(b.getAttribute('data-family') || '0', 10));
		}
		if (act === 'family') return this.openFamilyForm(parseInt(b.getAttribute('data-family'), 10));
		if (act === 'archive-open') return this.openLightbox(parseInt(b.getAttribute('data-idx'), 10));
		if (act === 'archive-add') return this.pickArchiveFiles();
		if (act === 'delete') {
			if (!window.confirm('„' + d.name + '“ wirklich löschen? Alle Verbindungen zu dieser Person werden entfernt. Dies kann nicht rückgängig gemacht werden.')) return;
			this.api('persons/' + d.id, 'DELETE').then(function () {
				self.toast('Person gelöscht.');
				self.closePanel();
				if (d.id === self.rootId) {
					var next = (d.father && d.father.id) || (d.mother && d.mother.id) || (d.families[0] && d.families[0].spouse && d.families[0].spouse.id) || 0;
					self.history = self.history.filter(function (x) { return x !== d.id; });
					self.rootId = next || self.history.pop() || 0;
					self.$back.disabled = !self.history.length;
					if (!self.rootId) {
						return self.api('persons?per_page=1').then(function (r) {
							self.rootId = r.items[0] ? r.items[0].id : 0;
							self.load();
						});
					}
				}
				return self.load();
			}).catch(function (err) { self.toast(err.message, true); });
			return;
		}
		if (act === 'unlink') {
			var type = b.getAttribute('data-type');
			var other = parseInt(b.getAttribute('data-other'), 10);
			var q = {
				parent: 'Verbindung zu diesem Elternteil lösen? Die Personen selbst bleiben erhalten.',
				spouse: 'Partnerschaft lösen? Gemeinsame Kinder bleiben dem anderen Elternteil zugeordnet.',
				child: 'Verbindung zu diesem Kind lösen? Die Personen selbst bleiben erhalten.'
			}[type];
			if (!window.confirm(q)) return;
			this.api('persons/' + d.id + '/unlink', 'POST', { type: type, other_id: other }).then(function () {
				self.toast('Verbindung gelöst.');
				self.reload();
			}).catch(function (err) { self.toast(err.message, true); });
		}
	};

	/* ------------------------------------------------------------------ */
	/* Formulare                                                            */
	/* ------------------------------------------------------------------ */

	App.prototype.openModal = function (html) {
		this.$box.innerHTML = html;
		this.$modal.hidden = false;
		var f = this.$box.querySelector('input:not([type=hidden]), select, textarea');
		if (f) f.focus();
	};

	App.prototype.closeModal = function () {
		this.$modal.hidden = true;
		this.$box.innerHTML = '';
	};

	App.prototype.personFields = function (p, defaults) {
		p = p || {};
		defaults = defaults || {};
		function v(k) { return esc(p[k] != null ? p[k] : (defaults[k] || '')); }
		var sex = p.sex || defaults.sex || 'U';
		var photo = p.photo || '';
		return '<div class="fst-grid">' +
			'<label>Vorname(n)<input name="given_name" value="' + v('given_name') + '" autocomplete="off"></label>' +
			'<label>Nachname<input name="surname" value="' + v('surname') + '" autocomplete="off"></label>' +
			'<label>Geburtsname<input name="birth_name" value="' + v('birth_name') + '" placeholder="falls abweichend"></label>' +
			'<label>Geschlecht<select name="sex">' +
				['M', 'F', 'U'].map(function (s) { return '<option value="' + s + '"' + (s === sex ? ' selected' : '') + '>' + sexLabel(s) + '</option>'; }).join('') +
			'</select></label>' +
			'<label>Geburtsdatum<input name="birth_date" value="' + v('birth_date') + '" placeholder="z.B. 12.03.1850, um 1850"></label>' +
			'<label>Geburtsort<input name="birth_place" value="' + v('birth_place') + '"></label>' +
			'<label>Sterbedatum<input name="death_date" value="' + v('death_date') + '" placeholder="z.B. 04.1920, vor 1930"></label>' +
			'<label>Sterbeort<input name="death_place" value="' + v('death_place') + '"></label>' +
			'<label>Beruf<input name="occupation" value="' + v('occupation') + '"></label>' +
			'<label class="fst-check"><input type="checkbox" name="living" value="1"' + (p.living ? ' checked' : '') + '> Person lebt noch</label>' +
			'<div class="fst-full fst-photo-field">' +
				'<span class="fst-photo-prev">' + (photo ? '<img src="' + esc(photo) + '" alt="">' : SILHOUETTE) + '</span>' +
				'<input type="hidden" name="photo_id" value="' + (p.photo_id || 0) + '">' +
				(window.wp && window.wp.media && G.canMedia
					? '<button type="button" class="fst-btn" data-photo="pick">Foto wählen</button> <button type="button" class="fst-btn" data-photo="remove"' + (photo ? '' : ' hidden') + '>Foto entfernen</button>'
					: '<span class="fst-muted">Fotos können nur mit Berechtigung zum Hochladen gewählt werden.</span>') +
			'</div>' +
			'<label class="fst-full">Notizen / Quellen<textarea name="notes" rows="4">' + v('notes') + '</textarea></label>' +
			'</div>';
	};

	App.prototype.readPerson = function (form) {
		var fd = new FormData(form);
		var out = {};
		['given_name', 'surname', 'birth_name', 'sex', 'birth_date', 'birth_place', 'death_date', 'death_place', 'occupation', 'notes', 'photo_id'].forEach(function (k) {
			out[k] = (fd.get(k) || '').toString().trim();
		});
		out.living = fd.get('living') ? 1 : 0;
		return out;
	};

	App.prototype.bindPhoto = function (scope) {
		var pick = scope.querySelector('[data-photo="pick"]');
		var rem = scope.querySelector('[data-photo="remove"]');
		var input = scope.querySelector('input[name="photo_id"]');
		var prev = scope.querySelector('.fst-photo-prev');
		if (pick) {
			pick.addEventListener('click', function () {
				var frame = window.wp.media({ title: 'Foto auswählen', library: { type: 'image' }, multiple: false, button: { text: 'Foto übernehmen' } });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					input.value = a.id;
					var url = (a.sizes && (a.sizes.thumbnail || a.sizes.medium) || a).url;
					prev.innerHTML = '<img src="' + esc(url) + '" alt="">';
					if (rem) rem.hidden = false;
				});
				frame.open();
			});
		}
		if (rem) {
			rem.addEventListener('click', function () {
				input.value = 0;
				prev.innerHTML = SILHOUETTE;
				rem.hidden = true;
			});
		}
	};

	/** Neue Person anlegen oder bestehende bearbeiten. */
	App.prototype.openPersonForm = function (opt) {
		var self = this;
		var isEdit = opt.mode === 'edit';
		this.openModal(
			'<form class="fst-form">' +
				'<h2>' + (isEdit ? 'Person bearbeiten' : 'Neue Person anlegen') + '</h2>' +
				this.personFields(isEdit ? opt.person : null) +
				'<div class="fst-form-actions"><button type="button" class="fst-btn" data-cancel>Abbrechen</button>' +
				'<button type="submit" class="fst-btn fst-primary">Speichern</button></div>' +
			'</form>'
		);
		var form = this.$box.querySelector('form');
		this.bindPhoto(form);
		form.querySelector('[data-cancel]').addEventListener('click', function () { self.closeModal(); });
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var data = self.readPerson(form);
			var btn = form.querySelector('[type=submit]');
			btn.disabled = true;
			var req = isEdit ? self.api('persons/' + opt.person.id, 'POST', data) : self.api('persons', 'POST', data);
			req.then(function (p) {
				self.closeModal();
				self.toast(isEdit ? 'Gespeichert.' : 'Person angelegt.');
				if (!isEdit && (!self.rootId || opt.makeRoot !== false)) {
					self.setRoot(p.id);
					self.select(p.id);
				} else {
					self.reload();
				}
			}).catch(function (err) {
				btn.disabled = false;
				self.toast(err.message, true);
			});
		});
	};

	/** Vater/Mutter/Ehepartner/Kind hinzufügen – neue oder vorhandene Person. */
	App.prototype.openRelationForm = function (role, anchorId, familyId) {
		var self = this;
		var titles = { father: 'Vater hinzufügen', mother: 'Mutter hinzufügen', spouse: 'Ehepartner hinzufügen', child: 'Kind hinzufügen' };

		var getAnchor = (this.person && this.person.id === anchorId)
			? Promise.resolve(this.person)
			: this.api('persons/' + anchorId);

		getAnchor.then(function (a) {
			var defaults = {};
			if (role === 'father') { defaults.sex = 'M'; defaults.surname = a.birth_name || a.surname; }
			if (role === 'mother') { defaults.sex = 'F'; }
			if (role === 'spouse') { defaults.sex = a.sex === 'M' ? 'F' : a.sex === 'F' ? 'M' : 'U'; }
			if (role === 'child') {
				var fam = null;
				(a.families || []).forEach(function (f) { if (f.id === familyId) fam = f; });
				if (!fam && a.families && a.families.length) fam = a.families[0];
				var father = a.sex === 'M' ? a : (fam && fam.spouse && fam.spouse.sex === 'M' ? fam.spouse : null);
				defaults.surname = father ? father.surname : a.surname;
			}

			var famSelect = '';
			if (role === 'child') {
				var opts = (a.families || []).map(function (f) {
					var sel = (familyId ? f.id === familyId : f === a.families[0]) ? ' selected' : '';
					return '<option value="' + f.id + '"' + sel + '>' + (f.spouse ? 'mit ' + esc(f.spouse.name) : 'anderer Elternteil unbekannt') + '</option>';
				});
				var hasSingle = (a.families || []).some(function (f) { return !f.spouse; });
				if (!hasSingle) opts.push('<option value="0"' + (!a.families || !a.families.length ? ' selected' : '') + '>anderer Elternteil unbekannt</option>');
				famSelect = '<label class="fst-full fst-famsel">Zweiter Elternteil<select name="family_id">' + opts.join('') + '</select></label>';
			}
			var marr = role === 'spouse'
				? '<div class="fst-grid fst-marr-fields"><label>Heiratsdatum<input name="marriage_date" placeholder="z.B. 05.06.1875"></label><label>Heiratsort<input name="marriage_place"></label></div>'
				: '';

			self.openModal(
				'<form class="fst-form">' +
					'<h2>' + titles[role] + '</h2>' +
					'<p class="fst-sub">für <strong>' + esc(a.name) + '</strong> ' + esc(a.lifespan ? '(' + a.lifespan + ')' : '') + '</p>' +
					'<div class="fst-tabs" role="tablist"><button type="button" class="fst-active" data-tab="new">Neue Person</button><button type="button" data-tab="existing">Vorhandene Person wählen</button></div>' +
					famSelect +
					'<div class="fst-tab" data-pane="new">' + self.personFields(null, defaults) + '</div>' +
					'<div class="fst-tab" data-pane="existing" hidden>' +
						'<input type="search" class="fst-pick-search" placeholder="Name eingeben …">' +
						'<div class="fst-pick-list"></div><input type="hidden" name="person_id" value="">' +
					'</div>' +
					marr +
					'<div class="fst-form-actions"><button type="button" class="fst-btn" data-cancel>Abbrechen</button>' +
					'<button type="submit" class="fst-btn fst-primary">Hinzufügen</button></div>' +
				'</form>'
			);

			var form = self.$box.querySelector('form');
			var mode = 'new';
			self.bindPhoto(form);
			form.querySelector('[data-cancel]').addEventListener('click', function () { self.closeModal(); });
			form.querySelector('.fst-tabs').addEventListener('click', function (e) {
				var b = e.target.closest('[data-tab]');
				if (!b) return;
				mode = b.getAttribute('data-tab');
				form.querySelectorAll('[data-tab]').forEach(function (x) { x.classList.toggle('fst-active', x === b); });
				form.querySelectorAll('[data-pane]').forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== mode; });
				if (mode === 'existing') form.querySelector('.fst-pick-search').focus();
			});

			var pickInput = form.querySelector('.fst-pick-search');
			var pickList = form.querySelector('.fst-pick-list');
			var pickId = form.querySelector('[name="person_id"]');
			pickInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
			pickInput.addEventListener('input', debounce(function () {
				var q = pickInput.value.trim();
				if (q.length < 2) { pickList.innerHTML = ''; return; }
				self.api('persons?per_page=15&search=' + encodeURIComponent(q)).then(function (d) {
					pickList.innerHTML = d.items.filter(function (p) { return p.id !== anchorId; }).map(function (p) {
						return '<button type="button" data-id="' + p.id + '" class="fst-sex-' + esc(p.sex) + '"><strong>' + esc(p.name) + '</strong><small>' +
							esc([p.lifespan, p.birth_place].filter(Boolean).join(' · ')) + ' · ID ' + p.id + '</small></button>';
					}).join('') || '<div class="fst-noresult">Keine Treffer</div>';
				});
			}, 250));
			pickList.addEventListener('click', function (e) {
				var b = e.target.closest('[data-id]');
				if (!b) return;
				pickList.querySelectorAll('.fst-picked').forEach(function (x) { x.classList.remove('fst-picked'); });
				b.classList.add('fst-picked');
				pickId.value = b.getAttribute('data-id');
			});

			form.addEventListener('submit', function (e) {
				e.preventDefault();
				var body = { type: role };
				if (mode === 'existing') {
					if (!pickId.value) { self.toast('Bitte eine Person aus der Liste wählen.', true); return; }
					body.person_id = parseInt(pickId.value, 10);
				} else {
					body.person = self.readPerson(form);
				}
				var fs = form.querySelector('[name="family_id"]');
				if (fs) body.family_id = parseInt(fs.value, 10) || 0;
				if (role === 'spouse') {
					body.marriage_date = form.querySelector('[name="marriage_date"]').value.trim();
					body.marriage_place = form.querySelector('[name="marriage_place"]').value.trim();
				}
				var btn = form.querySelector('[type=submit]');
				btn.disabled = true;
				self.api('persons/' + anchorId + '/relations', 'POST', body).then(function () {
					self.closeModal();
					self.toast(titles[role].replace('hinzufügen', 'hinzugefügt') + '.');
					self.selectedId = anchorId;
					self.$panel.hidden = false;
					self.el.classList.add('fst-has-panel');
					self.reload();
				}).catch(function (err) {
					btn.disabled = false;
					self.toast(err.message, true);
				});
			});
		}).catch(function (err) { self.toast(err.message, true); });
	};

	/* ------------------------------------------------------------------ */
	/* Archiv (Bilder & Dokumente)                                          */
	/* ------------------------------------------------------------------ */

	function fileExt(url) {
		var m = /\.([a-z0-9]{2,5})(?:\?|#|$)/i.exec(url || '');
		return m ? m[1].toUpperCase() : 'DATEI';
	}

	App.prototype.archiveSection = function (d, ed) {
		var all = d.archive || [];
		var photos = all.filter(function (m) { return m.doc_type === 'photo'; });
		var docs = all.filter(function (m) { return m.doc_type !== 'photo'; });
		this.archiveView = photos.concat(docs);
		var idx = 0;
		function grid(list) {
			return '<div class="fst-agrid">' + list.map(function (m) {
				var i = idx++;
				var inner = m.thumb
					? '<img src="' + esc(m.thumb) + '" alt="' + esc(m.title) + '" loading="lazy">'
					: '<span class="fst-adoc">' + ICON_DOC + '<b>' + esc(fileExt(m.url)) + '</b></span>';
				return '<button type="button" class="fst-athumb" data-act="archive-open" data-idx="' + i + '" title="' + esc(m.title) + '">' + inner +
					(m.doc_type !== 'photo' ? '<span class="fst-alabel">' + esc(m.type_label) + '</span>' : '') + '</button>';
			}).join('') + '</div>';
		}
		var h = '<section class="fst-archive"><h3>Archiv' + (all.length ? ' <span class="fst-acount">' + all.length + '</span>' : '') + '</h3>';
		if (!all.length) h += '<p class="fst-muted">Noch keine Bilder oder Dokumente.</p>';
		if (photos.length) h += (docs.length ? '<h4>Fotos</h4>' : '') + grid(photos);
		if (docs.length) h += '<h4>Dokumente</h4>' + grid(docs);
		if (ed) {
			h += (window.wp && window.wp.media && G.canMedia)
				? '<button type="button" class="fst-link-add" data-act="archive-add">+ Bilder / Dokumente hinzufügen</button>'
				: '<p class="fst-muted">Zum Hinzufügen wird die Berechtigung zum Hochladen von Dateien benötigt.</p>';
		}
		return h + '</section>';
	};

	App.prototype.pickArchiveFiles = function () {
		var self = this;
		var frame = window.wp.media({
			title: 'Bilder und Dokumente zum Archiv hinzufügen',
			library: { type: ['image', 'application/pdf'] },
			multiple: 'add',
			button: { text: 'Zum Archiv hinzufügen' }
		});
		frame.on('select', function () {
			var files = frame.state().get('selection').toJSON().map(function (a) {
				var isImg = a.type === 'image';
				return {
					attachment_id: a.id,
					doc_type: isImg ? 'photo' : 'other',
					title: '',
					doc_date: '',
					description: '',
					placeholder: a.title || a.filename || '',
					thumb: isImg ? ((a.sizes && (a.sizes.medium || a.sizes.thumbnail)) || a).url : (a.sizes && a.sizes.medium ? a.sizes.medium.url : ''),
					url: a.url
				};
			});
			if (files.length) self.openArchiveForm(files, null);
		});
		frame.open();
	};

	/** Formular für neue Einträge (items) oder einen vorhandenen Eintrag (existing). */
	App.prototype.openArchiveForm = function (items, existing) {
		var self = this;
		var types = G.docTypes || { photo: 'Foto', other: 'Sonstiges Dokument' };
		var person = this.person;
		function row(m, i) {
			var opts = Object.keys(types).map(function (k) {
				return '<option value="' + esc(k) + '"' + (k === m.doc_type ? ' selected' : '') + '>' + esc(types[k]) + '</option>';
			}).join('');
			return '<div class="fst-arow" data-i="' + i + '">' +
				'<div class="fst-arow-prev">' + (m.thumb ? '<img src="' + esc(m.thumb) + '" alt="">' : '<span class="fst-adoc">' + ICON_DOC + '<b>' + esc(fileExt(m.url)) + '</b></span>') + '</div>' +
				'<div class="fst-grid">' +
					'<label>Art<select name="doc_type">' + opts + '</select></label>' +
					'<label>Datum<input name="doc_date" value="' + esc(m.doc_date) + '" placeholder="z.B. 1923, 04.06.1990"></label>' +
					'<label class="fst-full">Titel<input name="title" value="' + esc(m.own_title != null ? m.own_title : m.title) + '" placeholder="' + esc(m.placeholder || m.title || '') + '"></label>' +
					'<label class="fst-full">Beschreibung / Quelle<textarea name="description" rows="2" placeholder="z.B. Standesamt Görlitz, Nr. 123/1990">' + esc(m.description) + '</textarea></label>' +
				'</div></div>';
		}
		this.openModal(
			'<form class="fst-form fst-aform">' +
				'<h2>' + (existing ? 'Archiv-Eintrag bearbeiten' : 'Zum Archiv hinzufügen') + '</h2>' +
				'<p class="fst-sub">für <strong>' + esc(person.name) + '</strong>' + (existing ? '' : ' – ' + items.length + ' Datei(en)') + '</p>' +
				items.map(row).join('') +
				'<div class="fst-form-actions"><button type="button" class="fst-btn" data-cancel>Abbrechen</button>' +
				'<button type="submit" class="fst-btn fst-primary">Speichern</button></div>' +
			'</form>'
		);
		var form = this.$box.querySelector('form');
		form.querySelector('[data-cancel]').addEventListener('click', function () { self.closeModal(); });
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var data = Array.prototype.map.call(form.querySelectorAll('.fst-arow'), function (r) {
				var m = items[parseInt(r.getAttribute('data-i'), 10)];
				return {
					attachment_id: m.attachment_id,
					doc_type: r.querySelector('[name=doc_type]').value,
					doc_date: r.querySelector('[name=doc_date]').value.trim(),
					title: r.querySelector('[name=title]').value.trim(),
					description: r.querySelector('[name=description]').value.trim()
				};
			});
			var btn = form.querySelector('[type=submit]');
			btn.disabled = true;
			var req = existing
				? self.api('archive/' + existing.id, 'POST', data[0])
				: self.api('persons/' + person.id + '/archive', 'POST', { items: data });
			req.then(function (r) {
				self.closeModal();
				self.toast(existing ? 'Gespeichert.' : 'Zum Archiv hinzugefügt.');
				self.afterArchiveChange(r.archive, existing ? existing.id : 0);
			}).catch(function (err) {
				btn.disabled = false;
				self.toast(err.message, true);
			});
		});
	};

	/** Panel, Baum (Zähler) und ggf. Galerie nach einer Änderung aktualisieren. */
	App.prototype.afterArchiveChange = function (archive, focusId) {
		var self = this;
		this.person.archive = archive;
		this.renderPanel(this.person);
		if (!this.$lb.hidden) {
			if (!this.archiveView.length) {
				this.closeLightbox();
			} else {
				var i = 0;
				this.archiveView.forEach(function (m, k) { if (m.id === focusId) i = k; });
				this.showLightbox(focusId ? i : Math.min(this.lbIndex, this.archiveView.length - 1));
			}
		}
		this.load().then(function () {
			self.$stage.querySelectorAll('.fst-card[data-id="' + self.person.id + '"]').forEach(function (c) { c.classList.add('fst-selected'); });
		});
	};

	App.prototype.openLightbox = function (i) {
		if (!this.archiveView || !this.archiveView.length) return;
		this.$lb.hidden = false;
		document.documentElement.classList.add('fst-noscroll');
		this.$lb.querySelector('.fst-lb-person').textContent = this.person.name;
		this.showLightbox(i);
		this.$lb.querySelector('.fst-lb-close').focus();
	};

	App.prototype.closeLightbox = function () {
		this.$lb.hidden = true;
		this.$lb.querySelector('.fst-lb-stage').innerHTML = '';
		document.documentElement.classList.remove('fst-noscroll');
	};

	App.prototype.showLightbox = function (i) {
		var list = this.archiveView || [];
		if (!list.length || this.$lb.hidden) return;
		i = (i + list.length) % list.length;
		this.lbIndex = i;
		var m = list[i];
		var ed = this.editable && !this.person.private;
		var isPdf = /pdf/i.test(m.mime) || /\.pdf($|\?)/i.test(m.url);
		var stage;
		if (m.is_image) {
			stage = '<img src="' + esc(m.large || m.url) + '" alt="' + esc(m.title) + '">';
		} else if (isPdf) {
			stage = '<iframe src="' + esc(m.url) + '" title="' + esc(m.title) + '"></iframe>';
		} else {
			stage = '<a class="fst-lb-file" href="' + esc(m.url) + '" target="_blank" rel="noopener">' + ICON_DOC + '<span>Datei öffnen</span></a>';
		}
		this.$lb.querySelector('.fst-lb-stage').innerHTML = stage;
		this.$lb.querySelector('.fst-lb-count').textContent = (i + 1) + ' / ' + list.length;
		this.$lb.querySelectorAll('.fst-lb-nav').forEach(function (b) { b.hidden = list.length < 2; });
		this.$lb.querySelector('.fst-lb-caption').innerHTML =
			'<div class="fst-lb-title">' + esc(m.title) + '</div>' +
			'<div class="fst-lb-meta"><span class="fst-lb-type">' + esc(m.type_label) + '</span>' + (m.doc_date ? ' · ' + esc(m.doc_date) : '') + '</div>' +
			(m.description ? '<div class="fst-lb-desc">' + esc(m.description).replace(/\n/g, '<br>') + '</div>' : '');
		var tools = '<a class="fst-btn" href="' + esc(m.url) + '" target="_blank" rel="noopener">Original öffnen</a>';
		if (ed) {
			tools += '<button type="button" class="fst-btn" data-lb="edit">Bearbeiten</button>';
			if (m.is_image && this.person.photo_id !== m.attachment) tools += '<button type="button" class="fst-btn" data-lb="profile">Als Profilbild</button>';
			var same = list.filter(function (x) { return (x.doc_type === 'photo') === (m.doc_type === 'photo'); });
			if (same.length > 1) {
				tools += '<button type="button" class="fst-btn fst-icon" data-lb="left" title="Nach vorne verschieben">&larr;</button>' +
					'<button type="button" class="fst-btn fst-icon" data-lb="right" title="Nach hinten verschieben">&rarr;</button>';
			}
			tools += '<button type="button" class="fst-btn fst-danger" data-lb="remove">Entfernen</button>';
		}
		this.$lb.querySelector('.fst-lb-tools').innerHTML = tools;
		this.$lb.querySelector('.fst-lb-thumbs').innerHTML = list.length < 2 ? '' : list.map(function (x, k) {
			return '<button type="button" data-lb="go" data-idx="' + k + '" class="' + (k === i ? 'fst-active' : '') + '" title="' + esc(x.title) + '">' +
				(x.thumb ? '<img src="' + esc(x.thumb) + '" alt="">' : '<span class="fst-adoc">' + ICON_DOC + '</span>') + '</button>';
		}).join('');
		var act = this.$lb.querySelector('.fst-lb-thumbs .fst-active');
		if (act && act.scrollIntoView) act.scrollIntoView({ block: 'nearest', inline: 'center' });
	};

	App.prototype.onLightboxClick = function (e) {
		var self = this;
		if (e.target === this.$lb || e.target.classList.contains('fst-lb-main') || e.target.classList.contains('fst-lb-stage')) return this.closeLightbox();
		var b = e.target.closest('[data-lb]');
		if (!b) return;
		var a = b.getAttribute('data-lb');
		var m = this.archiveView[this.lbIndex];
		if (a === 'close') return this.closeLightbox();
		if (a === 'prev') return this.showLightbox(this.lbIndex - 1);
		if (a === 'next') return this.showLightbox(this.lbIndex + 1);
		if (a === 'go') return this.showLightbox(parseInt(b.getAttribute('data-idx'), 10));
		if (a === 'edit') return this.openArchiveForm([m], m);
		if (a === 'left' || a === 'right') {
			return this.api('archive/' + m.id, 'POST', { move: a === 'left' ? -1 : 1 }).then(function (r) {
				self.afterArchiveChange(r.archive, m.id);
			}).catch(function (err) { self.toast(err.message, true); });
		}
		if (a === 'remove') {
			if (!window.confirm('„' + m.title + '“ aus dem Archiv dieser Person entfernen? Die Datei selbst bleibt in der Mediathek erhalten.')) return;
			return this.api('archive/' + m.id, 'DELETE').then(function (r) {
				self.toast('Aus dem Archiv entfernt.');
				self.afterArchiveChange(r.archive, 0);
			}).catch(function (err) { self.toast(err.message, true); });
		}
		if (a === 'profile') {
			return this.api('persons/' + this.person.id, 'POST', { photo_id: m.attachment }).then(function (p) {
				self.toast('Profilbild geändert.');
				var arch = self.person.archive;
				self.person = p;
				self.afterArchiveChange(arch, m.id);
			}).catch(function (err) { self.toast(err.message, true); });
		}
	};

	App.prototype.openFamilyForm = function (familyId) {
		var self = this;
		var fam = null;
		(this.person.families || []).forEach(function (f) { if (f.id === familyId) fam = f; });
		if (!fam) return;
		this.openModal(
			'<form class="fst-form"><h2>Heiratsdaten</h2>' +
				'<p class="fst-sub">' + esc(this.person.name) + ' &#9901; ' + esc(fam.spouse ? fam.spouse.name : '') + '</p>' +
				'<div class="fst-grid"><label>Heiratsdatum<input name="marriage_date" value="' + esc(fam.marriage_date) + '"></label>' +
				'<label>Heiratsort<input name="marriage_place" value="' + esc(fam.marriage_place) + '"></label></div>' +
				'<div class="fst-form-actions"><button type="button" class="fst-btn" data-cancel>Abbrechen</button>' +
				'<button type="submit" class="fst-btn fst-primary">Speichern</button></div></form>'
		);
		var form = this.$box.querySelector('form');
		form.querySelector('[data-cancel]').addEventListener('click', function () { self.closeModal(); });
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			self.api('families/' + familyId, 'POST', {
				marriage_date: form.marriage_date.value.trim(),
				marriage_place: form.marriage_place.value.trim()
			}).then(function () {
				self.closeModal();
				self.toast('Gespeichert.');
				self.select(self.person.id, true);
			}).catch(function (err) { self.toast(err.message, true); });
		});
	};

	/* ------------------------------------------------------------------ */
	/* Start                                                                */
	/* ------------------------------------------------------------------ */

	function init() {
		document.querySelectorAll('.fst-root:not(.fst-app)').forEach(function (el) {
			var cfg = {};
			try { cfg = JSON.parse(el.getAttribute('data-config') || '{}'); } catch (e) { cfg = {}; }
			el._fst = new App(el, cfg);
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
