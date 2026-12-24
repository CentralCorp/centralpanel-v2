/**
 * CentralCorp Canva-like No-Code Launcher UI Builder
 * Safe DOM rendering (zero innerHTML for user/preset values).
 * Shared 1:1 between centralpanel-v2 and centralcorp-panel-plugin.
 */
(function () {
    'use strict';

    const root = document.getElementById('cc-ui-builder-root');
    if (!root) return;

    const configEl = document.getElementById('cc-ui-builder-config');
    if (!configEl) return;

    const CONFIG = JSON.parse(configEl.textContent || '{}');
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const ALLOWED_FONTS = Array.isArray(CONFIG.allowedFonts) ? CONFIG.allowedFonts : ['Poppins'];
    const ALLOWED_ICONS = Array.isArray(CONFIG.allowedIcons) ? CONFIG.allowedIcons : ['file-text'];
    const PRESETS = Array.isArray(CONFIG.presets) ? CONFIG.presets : [];
    const URLS = CONFIG.urls || {};

    const FONT_STACKS = {
        Poppins: "'Poppins', system-ui, sans-serif",
        Inter: "'Inter', system-ui, sans-serif",
        'Roboto Mono': "'Roboto Mono', monospace",
        Outfit: "'Outfit', system-ui, sans-serif",
        'Space Grotesk': "'Space Grotesk', system-ui, sans-serif",
        'Plus Jakarta Sans': "'Plus Jakarta Sans', system-ui, sans-serif",
        Montserrat: "'Montserrat', system-ui, sans-serif",
        'System UI': 'system-ui, -apple-system, sans-serif',
    };

    const SHADOW_MAP = {
        '': '',
        none: 'none',
        soft: '0 8px 24px rgba(0, 0, 0, 0.28)',
        strong: '0 14px 38px rgba(0, 0, 0, 0.48)',
        glow: '0 0 22px rgba(0, 189, 122, 0.42)',
    };

    const TYPE_LABELS = {
        system: 'Système',
        text: 'Texte',
        image: 'Image',
        video: 'Vidéo',
        button: 'Bouton',
        card: 'Carte',
        divider: 'Séparateur',
    };

    const ICON_GLYPHS = {
        home: 'bi-house',
        info: 'bi-info-circle',
        book: 'bi-book',
        star: 'bi-star',
        gift: 'bi-gift',
        shield: 'bi-shield-check',
        globe: 'bi-globe',
        video: 'bi-play-btn',
        image: 'bi-image',
        heart: 'bi-heart',
        trophy: 'bi-trophy',
        calendar: 'bi-calendar-event',
        megaphone: 'bi-megaphone',
        users: 'bi-people',
        compass: 'bi-compass',
        sparkles: 'bi-stars',
        'file-text': 'bi-file-text',
        link: 'bi-link-45deg',
    };

    function deepClone(v) {
        return JSON.parse(JSON.stringify(v));
    }

    function safeHttpUrl(raw) {
        if (typeof raw !== 'string') return '';
        const trimmed = raw.trim();
        if (!trimmed || /[\x00-\x1F\x7F"'<>`\\]/.test(trimmed)) return '';
        try {
            const u = new URL(trimmed);
            return u.protocol === 'http:' || u.protocol === 'https:' ? trimmed : '';
        } catch {
            return '';
        }
    }

    function uid(prefix) {
        return `${prefix}_${Math.random().toString(36).slice(2, 8)}`;
    }

    function clamp(n, min, max) {
        const val = Number.isFinite(Number(n)) ? Number(n) : min;
        return Math.round(Math.max(min, Math.min(max, val)) * 100) / 100;
    }

    function snap(val, enabled, step = 1) {
        if (!enabled) return val;
        return Math.round(val / step) * step;
    }

    const state = {
        layout: deepClone(CONFIG.layout || {}),
        activePageId: 'home',
        selectedElementId: null,
        leftTab: 'pages',
        rightTab: 'element',
        showGrid: true,
        snapToGrid: true,
        viewport: 'desktop',
        history: [],
        future: [],
        dirty: false,
    };

    // DOM refs
    const presetNameInput = document.getElementById('cc-preset-name');
    const leftBody = document.getElementById('cc-left-body');
    const rightBody = document.getElementById('cc-right-body');
    const canvasFrame = document.getElementById('cc-canvas-frame');
    const canvasOverlay = document.getElementById('cc-canvas-overlay');
    const canvasSidebarGuide = document.getElementById('cc-canvas-sidebar-guide');
    const canvasSurface = document.getElementById('cc-canvas-surface');
    const statusText = document.getElementById('cc-builder-status');
    const activePageLabel = document.getElementById('cc-active-page-label');
    const undoBtn = document.getElementById('cc-undo-btn');
    const redoBtn = document.getElementById('cc-redo-btn');
    const saveBtn = document.getElementById('cc-save-btn');
    const resetBtn = document.getElementById('cc-reset-btn');
    const importInput = document.getElementById('cc-import-input');
    const gridToggle = document.getElementById('cc-grid-toggle');
    const snapToggle = document.getElementById('cc-snap-toggle');

    function setStatus(message, kind = 'muted') {
        if (!statusText) return;
        statusText.textContent = message;
        statusText.className = `cc-builder-status text-${kind === 'error' ? 'danger' : kind === 'success' ? 'success' : 'secondary'}`;
    }

    function pushHistory() {
        state.history.push(deepClone(state.layout));
        if (state.history.length > 40) state.history.shift();
        state.future = [];
        state.dirty = true;
        updateUndoRedoButtons();
    }

    function updateUndoRedoButtons() {
        if (undoBtn) undoBtn.disabled = state.history.length === 0;
        if (redoBtn) redoBtn.disabled = state.future.length === 0;
    }

    function getCurrentElements() {
        if (state.activePageId === 'home' || state.activePageId === 'login') {
            return state.layout.elements[state.activePageId] || [];
        }
        const page = (state.layout.custom_pages || []).find((p) => p.id === state.activePageId);
        return page ? page.elements : [];
    }

    function getCurrentCustomPage() {
        return (state.layout.custom_pages || []).find((p) => p.id === state.activePageId) || null;
    }

    function getSelectedElement() {
        const list = getCurrentElements();
        return list.find((el) => el.id === state.selectedElementId) || null;
    }

    function el(tag, attrs = {}, children = []) {
        const node = document.createElement(tag);
        for (const [k, v] of Object.entries(attrs)) {
            if (k === 'className') node.className = v;
            else if (k === 'textContent') node.textContent = v;
            else if (k === 'style' && typeof v === 'object') Object.assign(node.style, v);
            else if (k.startsWith('on') && typeof v === 'function') node.addEventListener(k.slice(2), v);
            else if (v !== undefined && v !== null && v !== false) node.setAttribute(k, String(v));
        }
        for (const child of children) {
            if (child) node.appendChild(child);
        }
        return node;
    }

    function renderAll() {
        if (presetNameInput) presetNameInput.value = state.layout.preset_name || '';
        updateUndoRedoButtons();
        renderLeftPanel();
        renderCanvas();
        renderRightPanel();
    }

    function renderLeftPanel() {
        leftBody.innerHTML = '';

        if (state.leftTab === 'pages') {
            leftBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Pages système (protégées)' }));

            [
                { id: 'home', title: 'Accueil (Home)', icon: 'bi-house-door' },
                { id: 'login', title: 'Connexion (Login)', icon: 'bi-box-arrow-in-right' },
            ].forEach((p) => {
                const row = el('div', {
                    className: `cc-page-item ${state.activePageId === p.id ? 'active' : ''}`,
                    onclick: () => {
                        state.activePageId = p.id;
                        state.selectedElementId = null;
                        renderAll();
                    },
                }, [
                    el('div', { className: 'cc-item-main' }, [
                        el('i', { className: `bi ${p.icon}` }),
                        el('span', { className: 'cc-item-label', textContent: p.title }),
                    ]),
                    el('span', { className: 'badge bg-secondary-subtle text-secondary', textContent: 'Base' }),
                ]);
                leftBody.appendChild(row);
            });

            leftBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Pages statiques personnalisées' }));

            const customPages = state.layout.custom_pages || [];
            customPages.forEach((page, idx) => {
                const row = el('div', {
                    className: `cc-page-item ${state.activePageId === page.id ? 'active' : ''}`,
                    onclick: () => {
                        state.activePageId = page.id;
                        state.selectedElementId = null;
                        renderAll();
                    },
                }, [
                    el('div', { className: 'cc-item-main' }, [
                        el('i', { className: `bi ${ICON_GLYPHS[page.icon] || 'bi-file-text'}` }),
                        el('span', { className: 'cc-item-label', textContent: page.title }),
                    ]),
                    el('div', { className: 'cc-item-badges' }, [
                        el('button', {
                            type: 'button',
                            className: 'btn btn-sm btn-outline-danger py-0 px-1',
                            title: 'Supprimer la page',
                            onclick: (e) => {
                                e.stopPropagation();
                                if (!window.confirm(`Supprimer la page « ${page.title} » ?`)) return;
                                pushHistory();
                                state.layout.custom_pages.splice(idx, 1);
                                if (state.activePageId === page.id) {
                                    state.activePageId = 'home';
                                    state.selectedElementId = null;
                                }
                                renderAll();
                            },
                        }, [el('i', { className: 'bi bi-trash' })]),
                    ]),
                ]);
                leftBody.appendChild(row);
            });

            const addPageBtn = el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-primary w-100 mt-1',
                disabled: customPages.length >= 10,
                onclick: () => {
                    pushHistory();
                    const id = uid('page');
                    state.layout.custom_pages = state.layout.custom_pages || [];
                    state.layout.custom_pages.push({
                        id,
                        title: `Page ${state.layout.custom_pages.length + 1}`,
                        icon: 'info',
                        order: state.layout.custom_pages.length,
                        bg_color: '',
                        bg_image: '',
                        elements: [
                            {
                                id: uid('el'),
                                type: 'card',
                                label: 'En-tête',
                                protected: false,
                                hideable: true,
                                visible: true,
                                text: 'Titre de la page',
                                layout: { mode: 'free', x: 6, y: 6, w: 88, h: 24, z: 5, order: 0, align: 'left' },
                                style: { bg: '', color: '', border_color: '', border_width: 0, radius: null, font_family: '', font_size: 22, font_weight: '700', opacity: 1, padding: 16, blur: null, shadow: 'soft' },
                                content: { subtitle: 'Sous-titre statique', body: 'Contenu texte sans script ni HTML.', url: '', alt: '', object_fit: 'cover', video_kind: 'youtube', action_type: 'url', action_target: '' },
                            },
                        ],
                    });
                    state.activePageId = id;
                    state.selectedElementId = null;
                    renderAll();
                },
            }, [
                el('i', { className: 'bi bi-plus-lg me-1' }),
                document.createTextNode(`Nouvelle page (${customPages.length}/10)`),
            ]);
            leftBody.appendChild(addPageBtn);

            // Elements list on current page
            leftBody.appendChild(el('div', { className: 'cc-builder-section-label mt-3', textContent: 'Calques de la page' }));
            getCurrentElements().forEach((item) => {
                const layer = el('div', {
                    className: `cc-layer-item ${state.selectedElementId === item.id ? 'active' : ''}`,
                    onclick: () => {
                        state.selectedElementId = item.id;
                        state.rightTab = 'element';
                        syncRightTabs();
                        renderCanvas();
                        renderLeftPanel();
                        renderRightPanel();
                    },
                }, [
                    el('div', { className: 'cc-item-main' }, [
                        el('i', { className: `bi ${item.protected ? 'bi-lock-fill text-warning' : 'bi-layers'}` }),
                        el('span', { className: 'cc-item-label', textContent: item.label || item.id }),
                    ]),
                    el('div', { className: 'cc-item-badges' }, [
                        item.hideable
                            ? el('button', {
                                type: 'button',
                                className: 'btn btn-sm btn-link p-0 text-secondary',
                                title: item.visible ? 'Masquer' : 'Afficher',
                                onclick: (e) => {
                                    e.stopPropagation();
                                    pushHistory();
                                    item.visible = !item.visible;
                                    renderAll();
                                },
                            }, [el('i', { className: `bi ${item.visible ? 'bi-eye' : 'bi-eye-slash'}` })])
                            : el('i', { className: 'bi bi-pin-angle-fill text-muted', title: 'Élément essentiel obligatoire' }),
                    ]),
                ]);
                leftBody.appendChild(layer);
            });
        } else if (state.leftTab === 'add') {
            leftBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Ajouter un élément statique' }));
            const note = el('p', {
                className: 'small text-muted mb-2',
                textContent: 'Les éléments ajoutés sont 100% statiques et sécurisés (aucun script ni HTML brut autorisé).',
            });
            leftBody.appendChild(note);

            const items = [
                { type: 'text', label: 'Texte / Titre', icon: 'bi-fonts' },
                { type: 'image', label: 'Image (URL)', icon: 'bi-image' },
                { type: 'video', label: 'Vidéo / YT', icon: 'bi-play-circle' },
                { type: 'button', label: 'Bouton', icon: 'bi-hand-index' },
                { type: 'card', label: 'Carte info', icon: 'bi-card-text' },
                { type: 'divider', label: 'Séparateur', icon: 'bi-dash-lg' },
            ];

            const grid = el('div', { className: 'cc-palette-grid' });
            items.forEach((def) => {
                grid.appendChild(el('button', {
                    type: 'button',
                    className: 'cc-palette-btn',
                    onclick: () => addCustomElement(def.type),
                }, [
                    el('i', { className: `bi ${def.icon} fs-5` }),
                    el('span', { textContent: def.label }),
                ]));
            });
            leftBody.appendChild(grid);
        } else if (state.leftTab === 'presets') {
            leftBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Presets intégrés' }));
            PRESETS.forEach((entry) => {
                const accent = entry.preset?.theme?.accent_color || '#00bd7a';
                leftBody.appendChild(el('div', { className: 'cc-preset-card' }, [
                    el('div', { className: 'cc-item-main' }, [
                        el('span', { className: 'cc-preset-swatch', style: { background: accent } }),
                        el('span', { className: 'cc-item-label fw-semibold small', textContent: entry.name }),
                    ]),
                    el('button', {
                        type: 'button',
                        className: 'btn btn-sm btn-outline-primary',
                        textContent: 'Appliquer',
                        onclick: () => {
                            if (!window.confirm(`Appliquer le preset « ${entry.name} » ?`)) return;
                            pushHistory();
                            state.layout = deepClone(entry.preset);
                            state.activePageId = 'home';
                            state.selectedElementId = null;
                            renderAll();
                            setStatus(`Preset « ${entry.name} » chargé (pensez à enregistrer).`, 'success');
                        },
                    }),
                ]));
            });
        }
    }

    function addCustomElement(type) {
        const list = getCurrentElements();
        const customCount = list.filter((i) => !i.protected).length;
        if (customCount >= 40) {
            setStatus('Limite de 40 éléments personnalisés atteinte sur cette page.', 'error');
            return;
        }
        pushHistory();
        const id = uid('el');
        const defaults = {
            text: { label: 'Bloc texte', text: 'Votre texte ici', w: 34, h: 12 },
            image: { label: 'Image', text: '', w: 32, h: 28 },
            video: { label: 'Vidéo', text: '', w: 40, h: 32 },
            button: { label: 'Bouton', text: 'Cliquez ici', w: 20, h: 9 },
            card: { label: 'Carte info', text: 'Titre de la carte', w: 38, h: 24 },
            divider: { label: 'Séparateur', text: '', w: 40, h: 4 },
        };
        const d = defaults[type] || defaults.text;
        const offset = (customCount % 6) * 3;
        list.push({
            id,
            type,
            label: d.label,
            protected: false,
            hideable: true,
            visible: true,
            text: d.text,
            layout: {
                mode: 'free',
                x: clamp(12 + offset, 0, 95),
                y: clamp(12 + offset, 0, 95),
                w: d.w,
                h: d.h,
                z: 10 + customCount,
                order: list.length,
                align: type === 'button' ? 'center' : 'left',
            },
            style: {
                bg: type === 'button' ? (state.layout.theme.accent_color || '#00bd7a') : '',
                color: '',
                border_color: '',
                border_width: 0,
                radius: null,
                font_family: '',
                font_size: null,
                font_weight: type === 'button' ? '700' : '',
                opacity: 1,
                padding: null,
                blur: null,
                shadow: '',
            },
            content: {
                subtitle: type === 'card' ? 'Sous-titre' : '',
                body: type === 'card' ? 'Description courte.' : '',
                url: '',
                alt: '',
                object_fit: 'cover',
                video_kind: 'youtube',
                action_type: type === 'button' ? 'url' : 'url',
                action_target: '',
            },
        });
        state.selectedElementId = id;
        state.rightTab = 'element';
        syncRightTabs();
        renderAll();
    }

    function renderCanvas() {
        const theme = state.layout.theme || {};
        const customPage = getCurrentCustomPage();

        canvasFrame.classList.toggle('show-grid', state.showGrid);
        canvasFrame.classList.toggle('vp-compact', state.viewport === 'compact');
        canvasFrame.classList.toggle('vp-large', state.viewport === 'large');

        const bgColor = (customPage && customPage.bg_color) || theme.bg_color || '#0e1015';
        const bgImageUrl = safeHttpUrl((customPage && customPage.bg_image) || theme.bg_image || '');
        canvasFrame.style.backgroundColor = bgColor;
        canvasFrame.style.backgroundImage = bgImageUrl ? `url("${bgImageUrl}")` : '';
        canvasFrame.style.backgroundSize = 'cover';
        canvasFrame.style.backgroundPosition = 'center';
        canvasFrame.style.fontFamily = FONT_STACKS[theme.font_family] || FONT_STACKS.Poppins;

        canvasOverlay.style.background = `rgba(0, 0, 0, ${clamp(theme.bg_overlay_opacity ?? 0.4, 0, 0.95)})`;

        if (canvasSidebarGuide) {
            const showGuide = state.activePageId !== 'login';
            canvasSidebarGuide.style.display = showGuide ? 'block' : 'none';
            canvasSidebarGuide.classList.toggle('right', theme.sidebar_position === 'right');
            canvasSidebarGuide.style.background = theme.sidebar_bg || 'rgba(14, 16, 22, 0.65)';
        }

        if (activePageLabel) {
            activePageLabel.textContent = customPage
                ? `Page : ${customPage.title}`
                : state.activePageId === 'login'
                    ? 'Écran : Connexion'
                    : 'Écran : Accueil';
        }

        canvasSurface.innerHTML = '';
        const list = getCurrentElements();

        list.forEach((item) => {
            const node = el('div', {
                className: `cc-canvas-el${state.selectedElementId === item.id ? ' selected' : ''}${item.visible === false ? ' hidden-el' : ''}`,
                'data-el-id': item.id,
            });

            const l = item.layout || { x: 10, y: 10, w: 25, h: 15, z: 5, align: 'left' };
            const s = item.style || {};
            node.style.left = `${clamp(l.x, 0, 95)}%`;
            node.style.top = `${clamp(l.y, 0, 95)}%`;
            node.style.width = `${clamp(l.w, 5, 100)}%`;
            node.style.height = `${clamp(l.h, 3, 100)}%`;
            node.style.zIndex = String(l.z || 5);
            node.style.background = s.bg || (item.type === 'divider' ? 'transparent' : (theme.card_bg || 'rgba(18, 20, 28, 0.78)'));
            node.style.color = s.color || theme.text_primary || '#f0f0f2';
            node.style.borderColor = s.border_color || theme.card_border || 'rgba(255,255,255,0.16)';
            if (s.border_width > 0) node.style.borderWidth = `${s.border_width}px`;
            node.style.borderRadius = `${s.radius !== null && s.radius !== undefined ? s.radius : (theme.border_radius ?? 12)}px`;
            node.style.opacity = String(clamp(s.opacity ?? 1, 0.1, 1));
            if (s.font_family && FONT_STACKS[s.font_family]) node.style.fontFamily = FONT_STACKS[s.font_family];
            if (s.font_weight) node.style.fontWeight = s.font_weight;
            if (s.padding !== null && s.padding !== undefined) node.style.padding = `${s.padding}px`;
            if (s.shadow && SHADOW_MAP[s.shadow]) node.style.boxShadow = SHADOW_MAP[s.shadow];
            const blur = s.blur !== null && s.blur !== undefined ? s.blur : theme.glass_blur;
            if (blur > 0 && item.type !== 'divider') node.style.backdropFilter = `blur(${blur}px)`;

            node.appendChild(el('span', {
                className: 'cc-canvas-el-badge',
                textContent: `${item.protected ? '🔒 ' : ''}${item.label || TYPE_LABELS[item.type] || item.type}`,
            }));

            const contentBox = el('div', {
                className: 'cc-canvas-el-content',
                style: { textAlign: l.align || 'left', alignItems: l.align === 'left' ? 'flex-start' : l.align === 'right' ? 'flex-end' : 'center' },
            });
            if (s.font_size) contentBox.style.fontSize = `${Math.max(9, Math.round(s.font_size * 0.72))}px`;

            if (item.type === 'image') {
                const imgUrl = safeHttpUrl(item.content?.url || '');
                if (imgUrl) {
                    const img = el('img', { src: imgUrl, alt: item.content?.alt || '' });
                    img.style.objectFit = item.content?.object_fit === 'contain' ? 'contain' : 'cover';
                    contentBox.appendChild(img);
                } else {
                    contentBox.appendChild(el('span', { textContent: '🖼 Image (ajoutez une URL)' }));
                }
            } else if (item.type === 'video') {
                contentBox.appendChild(el('span', { textContent: item.content?.url ? '▶ Vidéo configurée' : '▶ Vidéo (YouTube / MP4)' }));
            } else if (item.type === 'divider') {
                contentBox.appendChild(el('div', {
                    style: { width: '100%', height: '2px', background: s.color || theme.accent_color || '#00bd7a' },
                }));
            } else if (item.type === 'card') {
                contentBox.appendChild(el('strong', { textContent: item.text || item.label }));
                if (item.content?.subtitle) {
                    contentBox.appendChild(el('span', { style: { opacity: '0.8', fontSize: '0.85em' }, textContent: item.content.subtitle }));
                }
            } else {
                contentBox.appendChild(el('span', { textContent: item.text || item.label }));
            }

            node.appendChild(contentBox);

            const handle = el('div', { className: 'cc-resize-handle' });
            node.appendChild(handle);

            // Selection & drag
            node.addEventListener('pointerdown', (ev) => {
                if (ev.target === handle) return;
                ev.preventDefault();
                state.selectedElementId = item.id;
                state.rightTab = 'element';
                syncRightTabs();
                renderLeftPanel();
                renderRightPanel();

                const startRect = canvasSurface.getBoundingClientRect();
                const startX = ev.clientX;
                const startY = ev.clientY;
                const origX = Number(item.layout.x) || 0;
                const origY = Number(item.layout.y) || 0;
                let moved = false;

                const onMove = (moveEv) => {
                    const dx = ((moveEv.clientX - startX) / startRect.width) * 100;
                    const dy = ((moveEv.clientY - startY) / startRect.height) * 100;
                    if (!moved && Math.abs(dx) < 0.4 && Math.abs(dy) < 0.4) return;
                    if (!moved) {
                        pushHistory();
                        moved = true;
                        item.layout.mode = 'free';
                    }
                    const nextX = snap(clamp(origX + dx, 0, Math.max(0, 100 - item.layout.w)), state.snapToGrid);
                    const nextY = snap(clamp(origY + dy, 0, Math.max(0, 100 - item.layout.h)), state.snapToGrid);
                    item.layout.x = nextX;
                    item.layout.y = nextY;
                    node.style.left = `${nextX}%`;
                    node.style.top = `${nextY}%`;
                };

                const onUp = () => {
                    window.removeEventListener('pointermove', onMove);
                    window.removeEventListener('pointerup', onUp);
                    renderCanvas();
                    renderRightPanel();
                };

                window.addEventListener('pointermove', onMove);
                window.addEventListener('pointerup', onUp);
                canvasSurface.querySelectorAll('.cc-canvas-el').forEach((n) => n.classList.toggle('selected', n === node));
            });

            // Resize handle
            handle.addEventListener('pointerdown', (ev) => {
                ev.preventDefault();
                ev.stopPropagation();
                pushHistory();
                item.layout.mode = 'free';
                const startRect = canvasSurface.getBoundingClientRect();
                const startX = ev.clientX;
                const startY = ev.clientY;
                const origW = Number(item.layout.w) || 20;
                const origH = Number(item.layout.h) || 10;

                const onMove = (moveEv) => {
                    const dw = ((moveEv.clientX - startX) / startRect.width) * 100;
                    const dh = ((moveEv.clientY - startY) / startRect.height) * 100;
                    const nextW = snap(clamp(origW + dw, 5, 100 - item.layout.x), state.snapToGrid);
                    const nextH = snap(clamp(origH + dh, 3, 100 - item.layout.y), state.snapToGrid);
                    item.layout.w = nextW;
                    item.layout.h = nextH;
                    node.style.width = `${nextW}%`;
                    node.style.height = `${nextH}%`;
                };

                const onUp = () => {
                    window.removeEventListener('pointermove', onMove);
                    window.removeEventListener('pointerup', onUp);
                    renderCanvas();
                    renderRightPanel();
                };

                window.addEventListener('pointermove', onMove);
                window.addEventListener('pointerup', onUp);
            });

            canvasSurface.appendChild(node);
        });
    }

    function field(labelText, inputNode) {
        return el('div', { className: 'mb-2' }, [
            el('label', { className: 'form-label small fw-semibold mb-1', textContent: labelText }),
            inputNode,
        ]);
    }

    function colorField(labelText, value, onChange) {
        const hexMatch = /^#[0-9a-fA-F]{6}$/.test(value || '');
        const picker = el('input', {
            type: 'color',
            className: 'form-control form-control-color',
            value: hexMatch ? value : '#00bd7a',
        });
        const text = el('input', {
            type: 'text',
            className: 'form-control form-control-sm',
            value: value || '',
            placeholder: '#00bd7a ou rgba(...)',
        });
        picker.addEventListener('input', () => {
            text.value = picker.value;
            onChange(picker.value);
        });
        text.addEventListener('change', () => onChange(text.value));
        return field(labelText, el('div', { className: 'cc-color-row' }, [picker, text]));
    }

    function renderRightPanel() {
        rightBody.innerHTML = '';

        if (state.rightTab === 'theme') {
            renderThemeInspector();
            return;
        }

        const item = getSelectedElement();
        const customPage = getCurrentCustomPage();

        if (!item && customPage) {
            renderPageInspector(customPage);
            return;
        }

        if (!item) {
            rightBody.appendChild(el('div', { className: 'text-center text-muted small py-4' }, [
                el('i', { className: 'bi bi-cursor fs-3 d-block mb-2' }),
                document.createTextNode('Cliquez sur un élément sur la toile pour le déplacer, le redimensionner ou modifier son style.'),
            ]));
            return;
        }

        rightBody.appendChild(el('div', { className: 'd-flex align-items-center justify-content-between mb-1' }, [
            el('strong', { className: 'small', textContent: item.label || item.id }),
            el('span', {
                className: `badge ${item.protected ? 'bg-warning-subtle text-warning-emphasis' : 'bg-info-subtle text-info-emphasis'}`,
                textContent: item.protected ? 'Essentiel (protégé)' : (TYPE_LABELS[item.type] || item.type),
            }),
        ]));

        // Text / Label
        if (item.type !== 'divider' && item.type !== 'image' && item.type !== 'video') {
            rightBody.appendChild(field('Texte affiché', el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: item.text || '',
                placeholder: 'Texte personnalisé (vide = défaut)',
                oninput: (e) => {
                    item.text = e.target.value;
                    state.dirty = true;
                    renderCanvas();
                },
            })));
        }

        if (!item.protected) {
            rightBody.appendChild(field('Nom du calque', el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: item.label || '',
                onchange: (e) => {
                    pushHistory();
                    item.label = e.target.value;
                    renderLeftPanel();
                    renderCanvas();
                },
            })));
        }

        // Content by type
        if (item.type === 'image') {
            rightBody.appendChild(field('URL image (http/https)', el('input', {
                type: 'url',
                className: 'form-control form-control-sm',
                value: item.content.url || '',
                placeholder: 'https://...',
                onchange: (e) => {
                    pushHistory();
                    item.content.url = e.target.value;
                    renderCanvas();
                },
            })));
            rightBody.appendChild(field('Texte alternatif', el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: item.content.alt || '',
                onchange: (e) => {
                    pushHistory();
                    item.content.alt = e.target.value;
                },
            })));
            const fitSel = el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => {
                    pushHistory();
                    item.content.object_fit = e.target.value;
                    renderCanvas();
                },
            }, [
                el('option', { value: 'cover', textContent: 'Remplir (cover)', selected: item.content.object_fit !== 'contain' }),
                el('option', { value: 'contain', textContent: 'Ajuster (contain)', selected: item.content.object_fit === 'contain' }),
            ]);
            rightBody.appendChild(field('Ajustement', fitSel));
        } else if (item.type === 'video') {
            rightBody.appendChild(field('URL YouTube ou MP4/WebM (https)', el('input', {
                type: 'url',
                className: 'form-control form-control-sm',
                value: item.content.url || '',
                placeholder: 'https://www.youtube.com/watch?v=...',
                onchange: (e) => {
                    pushHistory();
                    item.content.url = e.target.value;
                    renderCanvas();
                },
            })));
        } else if (item.type === 'card') {
            rightBody.appendChild(field('Sous-titre', el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: item.content.subtitle || '',
                oninput: (e) => {
                    item.content.subtitle = e.target.value;
                    state.dirty = true;
                    renderCanvas();
                },
            })));
            rightBody.appendChild(field('Contenu texte (sans HTML)', el('textarea', {
                className: 'form-control form-control-sm',
                rows: '3',
                oninput: (e) => {
                    item.content.body = e.target.value;
                    state.dirty = true;
                },
            }, [document.createTextNode(item.content.body || '')])));
        } else if (item.type === 'button') {
            const actionSel = el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => {
                    pushHistory();
                    item.content.action_type = e.target.value;
                    renderRightPanel();
                },
            }, [
                el('option', { value: 'url', textContent: 'Ouvrir un lien externe', selected: item.content.action_type === 'url' }),
                el('option', { value: 'page', textContent: 'Ouvrir une page statique', selected: item.content.action_type === 'page' }),
                el('option', { value: 'home', textContent: 'Retour à l\'accueil', selected: item.content.action_type === 'home' }),
            ]);
            rightBody.appendChild(field('Action du bouton', actionSel));
            if (item.content.action_type === 'url') {
                rightBody.appendChild(field('URL cible (http/https)', el('input', {
                    type: 'url',
                    className: 'form-control form-control-sm',
                    value: item.content.action_target || '',
                    placeholder: 'https://...',
                    onchange: (e) => {
                        pushHistory();
                        item.content.action_target = e.target.value;
                    },
                })));
            } else if (item.content.action_type === 'page') {
                const pageSel = el('select', {
                    className: 'form-select form-select-sm',
                    onchange: (e) => {
                        pushHistory();
                        item.content.action_target = e.target.value;
                    },
                });
                (state.layout.custom_pages || []).forEach((p) => {
                    pageSel.appendChild(el('option', { value: p.id, textContent: p.title, selected: item.content.action_target === p.id }));
                });
                rightBody.appendChild(field('Page cible', pageSel));
            }
        }

        // Visibility toggle (if hideable)
        if (item.hideable) {
            const check = el('input', {
                type: 'checkbox',
                className: 'form-check-input',
                id: 'cc-el-visible',
                checked: item.visible !== false,
                onchange: (e) => {
                    pushHistory();
                    item.visible = e.target.checked;
                    renderAll();
                },
            });
            rightBody.appendChild(el('div', { className: 'form-check form-switch mb-2' }, [
                check,
                el('label', { className: 'form-check-label small', for: 'cc-el-visible', textContent: 'Visible dans le launcher' }),
            ]));
        }

        // Layout
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Disposition responsive (%)' }));
        const modeSel = el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => {
                pushHistory();
                item.layout.mode = e.target.value;
                renderCanvas();
            },
        }, [
            el('option', { value: state.activePageId === 'home' || state.activePageId === 'login' ? 'default' : 'flow', textContent: 'Automatique (grille launcher)', selected: item.layout.mode !== 'free' }),
            el('option', { value: 'free', textContent: 'Libre (% responsive)', selected: item.layout.mode === 'free' }),
        ]);
        rightBody.appendChild(field('Mode de position', modeSel));

        const numInput = (val, min, max, cb) => el('input', {
            type: 'number',
            className: 'form-control form-control-sm',
            min: String(min),
            max: String(max),
            step: '1',
            value: String(Math.round(val)),
            onchange: (e) => {
                pushHistory();
                cb(clamp(e.target.value, min, max));
                renderCanvas();
            },
        });

        rightBody.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
            field('X (%)', numInput(item.layout.x, 0, 95, (v) => { item.layout.x = v; item.layout.mode = 'free'; })),
            field('Y (%)', numInput(item.layout.y, 0, 95, (v) => { item.layout.y = v; item.layout.mode = 'free'; })),
            field('Largeur (%)', numInput(item.layout.w, 5, 100, (v) => { item.layout.w = v; item.layout.mode = 'free'; })),
            field('Hauteur (%)', numInput(item.layout.h, 3, 100, (v) => { item.layout.h = v; item.layout.mode = 'free'; })),
            field('Z-Index', numInput(item.layout.z, 1, 100, (v) => { item.layout.z = v; })),
            field('Alignement', el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => {
                    pushHistory();
                    item.layout.align = e.target.value;
                    renderCanvas();
                },
            }, [
                el('option', { value: 'left', textContent: 'Gauche', selected: item.layout.align === 'left' }),
                el('option', { value: 'center', textContent: 'Centre', selected: item.layout.align === 'center' }),
                el('option', { value: 'right', textContent: 'Droite', selected: item.layout.align === 'right' }),
            ])),
        ]));

        // Style
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Style visuel' }));
        rightBody.appendChild(colorField('Couleur de fond', item.style.bg, (v) => { pushHistory(); item.style.bg = v; renderCanvas(); }));
        rightBody.appendChild(colorField('Couleur de texte', item.style.color, (v) => { pushHistory(); item.style.color = v; renderCanvas(); }));
        rightBody.appendChild(colorField('Couleur bordure', item.style.border_color, (v) => { pushHistory(); item.style.border_color = v; renderCanvas(); }));

        const fontSel = el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => {
                pushHistory();
                item.style.font_family = e.target.value;
                renderCanvas();
            },
        }, [
            el('option', { value: '', textContent: 'Police globale', selected: !item.style.font_family }),
            ...ALLOWED_FONTS.map((f) => el('option', { value: f, textContent: f, selected: item.style.font_family === f })),
        ]);
        rightBody.appendChild(field('Police', fontSel));

        rightBody.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
            field('Taille texte (px)', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '10',
                max: '72',
                value: item.style.font_size ?? '',
                placeholder: 'auto',
                onchange: (e) => {
                    pushHistory();
                    item.style.font_size = e.target.value === '' ? null : clamp(e.target.value, 10, 72);
                    renderCanvas();
                },
            })),
            field('Arrondi (px)', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '0',
                max: '64',
                value: item.style.radius ?? '',
                placeholder: 'global',
                onchange: (e) => {
                    pushHistory();
                    item.style.radius = e.target.value === '' ? null : clamp(e.target.value, 0, 64);
                    renderCanvas();
                },
            })),
            field('Bordure (px)', numInput(item.style.border_width || 0, 0, 12, (v) => { item.style.border_width = v; })),
            field('Opacité', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '0.1',
                max: '1',
                step: '0.05',
                value: String(item.style.opacity ?? 1),
                onchange: (e) => {
                    pushHistory();
                    item.style.opacity = clamp(e.target.value, 0.1, 1);
                    renderCanvas();
                },
            })),
        ]));

        // Delete button only for non-protected elements
        if (!item.protected) {
            rightBody.appendChild(el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-danger w-100 mt-3',
                onclick: () => {
                    pushHistory();
                    const list = getCurrentElements();
                    const idx = list.findIndex((i) => i.id === item.id);
                    if (idx !== -1) list.splice(idx, 1);
                    state.selectedElementId = null;
                    renderAll();
                },
            }, [
                el('i', { className: 'bi bi-trash me-1' }),
                document.createTextNode('Supprimer cet élément'),
            ]));
        } else {
            rightBody.appendChild(el('div', {
                className: 'alert alert-warning py-2 px-2 small mt-3 mb-0',
                textContent: 'Élément essentiel : il ne peut pas être supprimé afin de ne jamais casser le launcher.',
            }));
        }
    }

    function renderPageInspector(page) {
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Propriétés de la page statique' }));
        rightBody.appendChild(field('Titre de la page', el('input', {
            type: 'text',
            className: 'form-control form-control-sm',
            value: page.title || '',
            onchange: (e) => {
                pushHistory();
                page.title = e.target.value.slice(0, 60) || 'Page';
                renderAll();
            },
        })));
        const iconSel = el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => {
                pushHistory();
                page.icon = e.target.value;
                renderLeftPanel();
            },
        }, ALLOWED_ICONS.map((ic) => el('option', { value: ic, textContent: ic, selected: page.icon === ic })));
        rightBody.appendChild(field('Icône de navigation', iconSel));
        rightBody.appendChild(colorField('Couleur de fond', page.bg_color || '', (v) => { pushHistory(); page.bg_color = v; renderCanvas(); }));
        rightBody.appendChild(field('Image de fond (URL http/https)', el('input', {
            type: 'url',
            className: 'form-control form-control-sm',
            value: page.bg_image || '',
            placeholder: 'https://...',
            onchange: (e) => {
                pushHistory();
                page.bg_image = e.target.value;
                renderCanvas();
            },
        })));
    }

    function renderThemeInspector() {
        const theme = state.layout.theme;
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Thème global du launcher' }));
        rightBody.appendChild(colorField('Couleur d\'accent', theme.accent_color, (v) => { pushHistory(); theme.accent_color = v; renderCanvas(); }));
        rightBody.appendChild(colorField('Fond principal', theme.bg_color, (v) => { pushHistory(); theme.bg_color = v; renderCanvas(); }));
        rightBody.appendChild(field('Image de fond globale (URL)', el('input', {
            type: 'url',
            className: 'form-control form-control-sm',
            value: theme.bg_image || '',
            placeholder: 'https://...',
            onchange: (e) => { pushHistory(); theme.bg_image = e.target.value; renderCanvas(); },
        })));
        rightBody.appendChild(colorField('Fond des cartes', theme.card_bg, (v) => { pushHistory(); theme.card_bg = v; renderCanvas(); }));
        rightBody.appendChild(colorField('Bordure des cartes', theme.card_border, (v) => { pushHistory(); theme.card_border = v; renderCanvas(); }));
        rightBody.appendChild(colorField('Texte principal', theme.text_primary, (v) => { pushHistory(); theme.text_primary = v; renderCanvas(); }));
        rightBody.appendChild(colorField('Texte secondaire', theme.text_secondary, (v) => { pushHistory(); theme.text_secondary = v; renderCanvas(); }));
        rightBody.appendChild(colorField('Fond barre latérale', theme.sidebar_bg, (v) => { pushHistory(); theme.sidebar_bg = v; renderCanvas(); }));

        const fontSel = el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => { pushHistory(); theme.font_family = e.target.value; renderCanvas(); },
        }, ALLOWED_FONTS.map((f) => el('option', { value: f, textContent: f, selected: theme.font_family === f })));
        rightBody.appendChild(field('Police globale', fontSel));

        const posSel = el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => { pushHistory(); theme.sidebar_position = e.target.value; renderCanvas(); },
        }, [
            el('option', { value: 'left', textContent: 'Gauche', selected: theme.sidebar_position !== 'right' }),
            el('option', { value: 'right', textContent: 'Droite', selected: theme.sidebar_position === 'right' }),
        ]);
        rightBody.appendChild(field('Position barre latérale', posSel));

        rightBody.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
            field('Arrondi global (px)', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '0',
                max: '48',
                value: String(theme.border_radius ?? 12),
                onchange: (e) => { pushHistory(); theme.border_radius = clamp(e.target.value, 0, 48); renderCanvas(); },
            })),
            field('Flou verre (px)', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '0',
                max: '32',
                value: String(theme.glass_blur ?? 14),
                onchange: (e) => { pushHistory(); theme.glass_blur = clamp(e.target.value, 0, 32); renderCanvas(); },
            })),
            field('Largeur barre (px)', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '56',
                max: '120',
                value: String(theme.sidebar_width ?? 72),
                onchange: (e) => { pushHistory(); theme.sidebar_width = clamp(e.target.value, 56, 120); renderCanvas(); },
            })),
            field('Assombrissement', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '0',
                max: '0.95',
                step: '0.05',
                value: String(theme.bg_overlay_opacity ?? 0.4),
                onchange: (e) => { pushHistory(); theme.bg_overlay_opacity = clamp(e.target.value, 0, 0.95); renderCanvas(); },
            })),
        ]));
    }

    function syncLeftTabs() {
        root.querySelectorAll('[data-left-tab]').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.leftTab === state.leftTab);
        });
    }

    function syncRightTabs() {
        root.querySelectorAll('[data-right-tab]').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.rightTab === state.rightTab);
        });
    }

    root.querySelectorAll('[data-left-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            state.leftTab = btn.dataset.leftTab;
            syncLeftTabs();
            renderLeftPanel();
        });
    });

    root.querySelectorAll('[data-right-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            state.rightTab = btn.dataset.rightTab;
            syncRightTabs();
            renderRightPanel();
        });
    });

    root.querySelectorAll('[data-viewport]').forEach((btn) => {
        btn.addEventListener('click', () => {
            state.viewport = btn.dataset.viewport;
            root.querySelectorAll('[data-viewport]').forEach((b) => b.classList.toggle('active', b === btn));
            renderCanvas();
        });
    });

    if (presetNameInput) {
        presetNameInput.addEventListener('change', () => {
            pushHistory();
            state.layout.preset_name = presetNameInput.value.trim().slice(0, 120) || 'Preset personnalisé';
        });
    }

    if (gridToggle) {
        gridToggle.addEventListener('change', () => {
            state.showGrid = gridToggle.checked;
            renderCanvas();
        });
    }

    if (snapToggle) {
        snapToggle.addEventListener('change', () => {
            state.snapToGrid = snapToggle.checked;
        });
    }

    if (undoBtn) {
        undoBtn.addEventListener('click', () => {
            if (!state.history.length) return;
            state.future.push(deepClone(state.layout));
            state.layout = state.history.pop();
            renderAll();
        });
    }

    if (redoBtn) {
        redoBtn.addEventListener('click', () => {
            if (!state.future.length) return;
            state.history.push(deepClone(state.layout));
            state.layout = state.future.pop();
            renderAll();
        });
    }

    document.addEventListener('keydown', (e) => {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) return;
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.shiftKey) {
            e.preventDefault();
            undoBtn?.click();
        } else if ((e.ctrlKey || e.metaKey) && (e.key.toLowerCase() === 'y' || (e.shiftKey && e.key.toLowerCase() === 'z'))) {
            e.preventDefault();
            redoBtn?.click();
        }
    });

    canvasSurface.addEventListener('pointerdown', (e) => {
        if (e.target === canvasSurface) {
            state.selectedElementId = null;
            renderLeftPanel();
            renderCanvas();
            renderRightPanel();
        }
    });

    if (saveBtn) {
        saveBtn.addEventListener('click', async () => {
            saveBtn.disabled = true;
            setStatus('Enregistrement...');
            try {
                const res = await fetch(URLS.save, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF,
                    },
                    body: JSON.stringify({ layout: state.layout }),
                });
                const data = await res.json();
                if (!res.ok || data.status !== 'ok') {
                    throw new Error(data.message || 'Erreur lors de la sauvegarde.');
                }
                state.layout = deepClone(data.layout);
                state.dirty = false;
                renderAll();
                setStatus(data.message || 'Interface enregistrée.', 'success');
            } catch (err) {
                setStatus(err.message || 'Erreur réseau.', 'error');
            } finally {
                saveBtn.disabled = false;
            }
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', async () => {
            if (!window.confirm('Réinitialiser l\'interface du launcher au preset par défaut ?')) return;
            resetBtn.disabled = true;
            try {
                const res = await fetch(URLS.reset, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF,
                    },
                });
                const data = await res.json();
                if (!res.ok || data.status !== 'ok') {
                    throw new Error(data.message || 'Erreur lors de la réinitialisation.');
                }
                pushHistory();
                state.layout = deepClone(data.layout);
                state.activePageId = 'home';
                state.selectedElementId = null;
                state.dirty = false;
                renderAll();
                setStatus(data.message || 'Réinitialisé au preset par défaut.', 'success');
            } catch (err) {
                setStatus(err.message || 'Erreur réseau.', 'error');
            } finally {
                resetBtn.disabled = false;
            }
        });
    }

    if (importInput) {
        importInput.addEventListener('change', async () => {
            const file = importInput.files?.[0];
            importInput.value = '';
            if (!file) return;
            const formData = new FormData();
            formData.append('preset_file', file);
            setStatus('Validation et import du preset...');
            try {
                const res = await fetch(URLS.import, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF,
                    },
                    body: formData,
                });
                const data = await res.json();
                if (!res.ok || data.status !== 'ok') {
                    throw new Error(data.message || 'Preset invalide.');
                }
                pushHistory();
                state.layout = deepClone(data.layout);
                state.activePageId = 'home';
                state.selectedElementId = null;
                state.dirty = false;
                renderAll();
                setStatus(data.message || 'Preset importé et validé avec succès.', 'success');
            } catch (err) {
                setStatus(err.message || 'Erreur d\'import.', 'error');
            }
        });
    }

    renderAll();
})();
