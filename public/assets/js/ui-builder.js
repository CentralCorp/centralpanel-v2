/**
 * CentralCorp Canva-like No-Code Launcher UI Builder (v2 - True 1:1 WYSIWYG)
 * Safe DOM rendering (zero innerHTML for user/preset data or SVGs).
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
    const ALLOWED_ICONS = Array.isArray(CONFIG.allowedIcons) ? CONFIG.allowedIcons : ['none', 'file-text'];
    const PRESETS = Array.isArray(CONFIG.presets) ? CONFIG.presets : [];
    const URLS = CONFIG.urls || {};

    const VIEWPORTS = {
        compact: { w: 980, h: 552 },
        desktop: { w: 1280, h: 720 },
        large: { w: 1920, h: 1080 },
    };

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
        dropdown: 'Menu déroulant',
        card: 'Carte',
        divider: 'Séparateur',
    };

    const ICON_LABELS = {
        none: 'Aucune',
        play: 'Play',
        settings: 'Paramètres',
        layers: 'Instances',
        user: 'Profil',
        login: 'Connexion',
        microsoft: 'Microsoft',
        home: 'Accueil',
        info: 'Info',
        book: 'Livre',
        star: 'Étoile',
        gift: 'Cadeau',
        shield: 'Bouclier',
        globe: 'Globe',
        video: 'Vidéo',
        image: 'Image',
        heart: 'Cœur',
        trophy: 'Trophée',
        calendar: 'Calendrier',
        megaphone: 'Annonce',
        users: 'Joueurs',
        compass: 'Boussole',
        sparkles: 'Étoiles',
        'file-text': 'Page',
        link: 'Lien',
        menu: 'Menu',
        'chevron-down': 'Flèche bas',
        discord: 'Discord',
        'shopping-cart': 'Boutique',
        wallet: 'Portefeuille',
        map: 'Carte',
        'help-circle': 'Aide',
        download: 'Télécharger',
        'external-link': 'Lien externe',
        sword: 'Épée',
        pickaxe: 'Pioche',
        crown: 'Couronne',
        bell: 'Cloche',
        lock: 'Cadenas',
        mail: 'Mail',
        terminal: 'Console',
        folder: 'Dossier',
        refresh: 'Actualiser',
    };

    const DEFAULT_SYSTEM_ICONS = {
        instance_selector: 'layers',
        play_button: 'play',
        settings_button: 'settings',
        login_header: 'user',
        login_button: 'login',
        login_microsoft_section: 'microsoft',
    };

    const DEFAULT_SYSTEM_TEXT = {
        play_button: 'Jouer',
        settings_button: 'Paramètres',
        instance_selector: 'Instances',
        login_header: 'Connexion',
        login_button: 'Se connecter',
        login_microsoft_section: 'Compte Microsoft',
    };

    const SYSTEM_BUTTON_IDS = new Set([
        'instance_selector',
        'play_button',
        'settings_button',
        'login_header',
        'login_button',
        'login_microsoft_section',
    ]);

    // Safe vector icon specs (built via createElementNS, zero innerHTML)
    const SVG_ICONS = {
        play: { fill: true, els: [['polygon', { points: '6 4 20 12 6 20 6 4' }]] },
        settings: { els: [['circle', { cx: 12, cy: 12, r: 3 }], ['path', { d: 'M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z' }]] },
        layers: { els: [['polygon', { points: '12 2 2 7 12 12 22 7 12 2' }], ['polyline', { points: '2 17 12 22 22 17' }], ['polyline', { points: '2 12 12 17 22 12' }]] },
        user: { els: [['circle', { cx: 12, cy: 8, r: 4 }], ['path', { d: 'M4 20c0-4 3.6-7 8-7s8 3 8 7' }]] },
        login: { els: [['path', { d: 'M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4' }], ['polyline', { points: '10 17 15 12 10 7' }], ['line', { x1: 15, y1: 12, x2: 3, y2: 12 }]] },
        microsoft: { rawColor: true, els: [['rect', { x: 2, y: 2, width: 9.5, height: 9.5, fill: '#f25022' }], ['rect', { x: 12.5, y: 2, width: 9.5, height: 9.5, fill: '#7fba00' }], ['rect', { x: 2, y: 12.5, width: 9.5, height: 9.5, fill: '#00a4ef' }], ['rect', { x: 12.5, y: 12.5, width: 9.5, height: 9.5, fill: '#ffb900' }]] },
        home: { els: [['path', { d: 'M3 10.5 12 3l9 7.5' }], ['path', { d: 'M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5' }]] },
        info: { els: [['circle', { cx: 12, cy: 12, r: 10 }], ['line', { x1: 12, y1: 16, x2: 12, y2: 12 }], ['circle', { cx: 12, cy: 8, r: 0.8, fill: 'currentColor' }]] },
        book: { els: [['path', { d: 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20' }], ['path', { d: 'M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z' }]] },
        star: { els: [['polygon', { points: '12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2' }]] },
        gift: { els: [['rect', { x: 3, y: 8, width: 18, height: 4, rx: 1 }], ['path', { d: 'M12 8v13' }], ['path', { d: 'M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7' }], ['path', { d: 'M7.5 8a2.5 2.5 0 1 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5' }]] },
        shield: { els: [['path', { d: 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z' }]] },
        globe: { els: [['circle', { cx: 12, cy: 12, r: 10 }], ['line', { x1: 2, y1: 12, x2: 22, y2: 12 }], ['path', { d: 'M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z' }]] },
        video: { els: [['rect', { x: 2, y: 6, width: 15, height: 12, rx: 2 }], ['polygon', { points: '23 7 17 12 23 17 23 7' }]] },
        image: { els: [['rect', { x: 3, y: 3, width: 18, height: 18, rx: 2 }], ['circle', { cx: 8.5, cy: 8.5, r: 1.5 }], ['polyline', { points: '21 15 16 10 5 21' }]] },
        heart: { els: [['path', { d: 'M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z' }]] },
        trophy: { els: [['path', { d: 'M6 9H4a2 2 0 0 1-2-2V5h4' }], ['path', { d: 'M18 9h2a2 2 0 0 0 2-2V5h-4' }], ['path', { d: 'M12 17v4' }], ['path', { d: 'M8 21h8' }], ['path', { d: 'M6 4h12v6a6 6 0 0 1-12 0V4z' }]] },
        calendar: { els: [['rect', { x: 3, y: 4, width: 18, height: 18, rx: 2 }], ['line', { x1: 16, y1: 2, x2: 16, y2: 6 }], ['line', { x1: 8, y1: 2, x2: 8, y2: 6 }], ['line', { x1: 3, y1: 10, x2: 21, y2: 10 }]] },
        megaphone: { els: [['path', { d: 'm3 11 18-5v12L3 14v-3z' }], ['path', { d: 'M11.6 16.8a3 3 0 1 1-5.8-1.6' }]] },
        users: { els: [['path', { d: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2' }], ['circle', { cx: 9, cy: 7, r: 4 }], ['path', { d: 'M22 21v-2a4 4 0 0 0-3-3.87' }], ['path', { d: 'M16 3.13a4 4 0 0 1 0 7.75' }]] },
        compass: { els: [['circle', { cx: 12, cy: 12, r: 10 }], ['polygon', { points: '16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76' }]] },
        sparkles: { els: [['path', { d: 'm12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3L12 3z' }]] },
        'file-text': { els: [['path', { d: 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z' }], ['polyline', { points: '14 2 14 8 20 8' }], ['line', { x1: 8, y1: 13, x2: 16, y2: 13 }], ['line', { x1: 8, y1: 17, x2: 14, y2: 17 }]] },
        link: { els: [['path', { d: 'M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71' }], ['path', { d: 'M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71' }]] },
        menu: { els: [['line', { x1: 3, y1: 6, x2: 21, y2: 6 }], ['line', { x1: 3, y1: 12, x2: 21, y2: 12 }], ['line', { x1: 3, y1: 18, x2: 21, y2: 18 }]] },
        'chevron-down': { els: [['polyline', { points: '6 9 12 15 18 9' }]] },
        discord: { fill: true, els: [['path', { d: 'M20.317 4.37a19.79 19.79 0 0 0-4.885-1.515.074.074 0 0 0-.079.037c-.21.375-.444.865-.608 1.25a18.27 18.27 0 0 0-5.487 0 12.64 12.64 0 0 0-.617-1.25.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057 19.9 19.9 0 0 0 5.993 3.03.078.078 0 0 0 .084-.028c.462-.63.874-1.295 1.226-1.994a.076.076 0 0 0-.041-.106 13.107 13.107 0 0 1-1.872-.892.077.077 0 0 1-.008-.128 10.2 10.2 0 0 0 .372-.292.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127 12.299 12.299 0 0 1-1.873.892.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028 19.839 19.839 0 0 0 6.002-3.03.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.028zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.956 2.418-2.157 2.418zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.946 2.418-2.157 2.418z' }]] },
        'shopping-cart': { els: [['circle', { cx: 9, cy: 21, r: 1 }], ['circle', { cx: 20, cy: 21, r: 1 }], ['path', { d: 'M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6' }]] },
        wallet: { els: [['path', { d: 'M20 7H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z' }], ['path', { d: 'M16 14h2' }], ['path', { d: 'M2 10h20' }]] },
        map: { els: [['polygon', { points: '1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6' }], ['line', { x1: 8, y1: 2, x2: 8, y2: 18 }], ['line', { x1: 16, y1: 6, x2: 16, y2: 22 }]] },
        'help-circle': { els: [['circle', { cx: 12, cy: 12, r: 10 }], ['path', { d: 'M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3' }], ['circle', { cx: 12, cy: 17, r: 0.8, fill: 'currentColor' }]] },
        download: { els: [['path', { d: 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4' }], ['polyline', { points: '7 10 12 15 17 10' }], ['line', { x1: 12, y1: 15, x2: 12, y2: 3 }]] },
        'external-link': { els: [['path', { d: 'M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6' }], ['polyline', { points: '15 3 21 3 21 9' }], ['line', { x1: 10, y1: 14, x2: 21, y2: 3 }]] },
        sword: { els: [['polyline', { points: '14.5 17.5 3 6 3 3 6 3 17.5 14.5' }], ['line', { x1: 13, y1: 19, x2: 19, y2: 13 }], ['line', { x1: 16, y1: 16, x2: 20, y2: 20 }], ['line', { x1: 19, y1: 21, x2: 21, y2: 19 }]] },
        pickaxe: { els: [['path', { d: 'M14 4l6 6' }], ['path', { d: 'M3 21l9-9' }], ['path', { d: 'M12.5 5.5C15 3 19 3 21 5c-2 2-2 6-4.5 8.5' }], ['path', { d: 'M15 3l6 6' }]] },
        crown: { els: [['polygon', { points: '2 18 4 7 9 12 12 5 15 12 20 7 22 18 2 18' }]] },
        bell: { els: [['path', { d: 'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9' }], ['path', { d: 'M13.73 21a2 2 0 0 1-3.46 0' }]] },
        lock: { els: [['rect', { x: 3, y: 11, width: 18, height: 11, rx: 2 }], ['path', { d: 'M7 11V7a5 5 0 0 1 10 0v4' }]] },
        mail: { els: [['rect', { x: 2, y: 4, width: 20, height: 16, rx: 2 }], ['polyline', { points: '22 6 12 13 2 6' }]] },
        terminal: { els: [['polyline', { points: '4 17 10 11 4 5' }], ['line', { x1: 12, y1: 19, x2: 20, y2: 19 }]] },
        folder: { els: [['path', { d: 'M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z' }]] },
        refresh: { els: [['polyline', { points: '23 4 23 10 17 10' }], ['polyline', { points: '1 20 1 14 7 14' }], ['path', { d: 'M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15' }]] },
    };

    function createSvgIcon(iconName, sizePx) {
        const spec = SVG_ICONS[iconName];
        if (!spec) return null;
        const NS = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        if (spec.rawColor) {
            svg.setAttribute('fill', 'none');
        } else if (spec.fill) {
            svg.setAttribute('fill', 'currentColor');
            svg.setAttribute('stroke', 'none');
        } else {
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', '2');
            svg.setAttribute('stroke-linecap', 'round');
            svg.setAttribute('stroke-linejoin', 'round');
        }
        for (const [tag, attrs] of spec.els) {
            const child = document.createElementNS(NS, tag);
            for (const [k, v] of Object.entries(attrs)) {
                child.setAttribute(k, String(v));
            }
            svg.appendChild(child);
        }
        const wrap = document.createElement('span');
        wrap.className = 'cc-svg-ico';
        if (sizePx) {
            wrap.style.width = `${sizePx}px`;
            wrap.style.height = `${sizePx}px`;
        }
        wrap.appendChild(svg);
        return wrap;
    }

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

    function snap(val, enabled, step = 0.5) {
        if (!enabled) return val;
        return Math.round(val / step) * step;
    }

    function ensureContent(item) {
        if (!item.content || typeof item.content !== 'object') {
            item.content = {};
        }
        if (item.content.icon === undefined) item.content.icon = DEFAULT_SYSTEM_ICONS[item.id] || '';
        if (item.content.icon_url === undefined) item.content.icon_url = '';
        if (item.content.icon_mode === undefined) item.content.icon_mode = 'default';
        if (item.content.menu_dir === undefined) item.content.menu_dir = 'auto';
        if (!Array.isArray(item.content.menu_items)) item.content.menu_items = [];
        return item.content;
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
        previewDropdownId: null,
        history: [],
        future: [],
        dirty: false,
    };
    state.layout.explicit_nav = true;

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

    // Create simulated dragbar, login card backdrop, and live coord readout inside canvas stage
    const canvasDragbar = document.createElement('div');
    canvasDragbar.className = 'cc-canvas-dragbar';
    ['─', '□', '✕'].forEach((sym) => {
        const b = document.createElement('span');
        b.className = 'cc-canvas-win-btn';
        b.textContent = sym;
        canvasDragbar.appendChild(b);
    });
    canvasFrame.appendChild(canvasDragbar);

    const canvasLoginCard = document.createElement('div');
    canvasLoginCard.className = 'cc-canvas-login-card';
    canvasFrame.insertBefore(canvasLoginCard, canvasSurface);

    const coordReadout = document.createElement('div');
    coordReadout.className = 'cc-canvas-coords';
    canvasFrame.parentNode.appendChild(coordReadout);

    function currentVp() {
        return VIEWPORTS[state.viewport] || VIEWPORTS.desktop;
    }

    function currentScale() {
        const vp = currentVp();
        const w = canvasFrame.getBoundingClientRect().width || 960;
        return Math.max(0.35, Math.min(1.5, w / vp.w));
    }

    function updateCanvasScale() {
        const vp = currentVp();
        const s = currentScale();
        canvasFrame.style.setProperty('--cc-s', String(s.toFixed(4)));
        canvasFrame.style.setProperty('--cc-accent', state.layout.theme?.accent_color || '#00bd7a');
        canvasDragbar.style.height = `${Math.round(26 * s)}px`;
        canvasDragbar.querySelectorAll('.cc-canvas-win-btn').forEach((btn) => {
            btn.style.width = `${Math.round(30 * s)}px`;
            btn.style.height = `${Math.round(26 * s)}px`;
        });
        const cardW = Math.min(420, vp.w - 40);
        const cardH = Math.min(540, vp.h - 56);
        canvasLoginCard.style.width = `${(cardW / vp.w) * 100}%`;
        canvasLoginCard.style.height = `${(cardH / vp.h) * 100}%`;
        canvasLoginCard.style.borderRadius = `${Math.round(24 * s)}px`;
    }

    if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => {
            updateCanvasScale();
        });
        ro.observe(canvasFrame);
    }

    /**
     * Exact mathematical mirror of launcher home.css & login.css layout!
     * Returns { x, y, w, h } in percentage of the full launcher window (0..100).
     */
    function computeDefaultRect(itemId, theme = state.layout.theme || {}) {
        const vp = currentVp();
        const dragbar = 26;
        const pos = theme.sidebar_position || 'left';
        const sbThick = pos === 'none'
            ? 0
            : clamp(theme.sidebar_width ?? 72, 48, pos === 'top' || pos === 'bottom' ? 92 : 140);

        const pct = (pxX, pxY, pxW, pxH) => ({
            x: clamp((pxX / vp.w) * 100, 0, 97.5),
            y: clamp((pxY / vp.h) * 100, 0, 97.0),
            w: clamp((pxW / vp.w) * 100, 2.5, 100),
            h: clamp((pxH / vp.h) * 100, 3.0, 100),
        });

        // Login screen centered card
        if (state.activePageId === 'login') {
            const cardW = Math.min(420, vp.w - 40);
            const cardH = Math.min(540, vp.h - 56);
            const cx = (vp.w - cardW) / 2;
            const cy = dragbar + (vp.h - dragbar - cardH) / 2;
            const innerW = cardW - 80;
            const ix = cx + 40;
            if (itemId === 'login_header') return pct(ix, cy + 32, innerW, 96);
            if (itemId === 'login_azuriom_form') return pct(ix, cy + 146, innerW, 180);
            if (itemId === 'login_button') return pct(ix, cy + 336, innerW, 50);
            if (itemId === 'login_microsoft_section') return pct(ix, cy + 406, innerW, 84);
        }

        // Compute main content area depending on sidebar_position
        let mX = 0;
        let mY = dragbar;
        let mW = vp.w;
        let mH = vp.h - dragbar;
        if (pos === 'left') {
            mX = sbThick;
            mW = vp.w - sbThick;
        } else if (pos === 'right') {
            mX = 0;
            mW = vp.w - sbThick;
        } else if (pos === 'top') {
            mY = dragbar + sbThick;
            mH = vp.h - dragbar - sbThick;
        } else if (pos === 'bottom') {
            mY = dragbar;
            mH = vp.h - dragbar - sbThick;
        }

        // Main content widgets (exact CSS grid match: padding 12, gap 12, 70%/30%)
        const pad = 12;
        const gap = 12;
        const bannerH = 44;
        const innerW = mW - pad * 2;
        const colGap = gap;
        const newsW = (innerW - colGap) * 0.7;
        const infoW = (innerW - colGap) * 0.3;
        const infoX = mX + pad + newsW + colGap;
        const topRowH = mH - pad * 2 - bannerH - gap;

        if (itemId === 'news_section') return pct(mX + pad, mY + pad, newsW, topRowH);
        if (itemId === 'maintenance_notice') return pct(infoX, mY + pad, infoW, 52);
        if (itemId === 'server_status') return pct(infoX, mY + pad + 64, infoW, 60);
        if (itemId === 'video_widget') return pct(infoX, mY + pad + 136, infoW, Math.max(120, Math.min(260, topRowH - 140)));
        if (itemId === 'advert_banner') return pct(mX + pad, mY + pad + topRowH + gap, innerW, bannerH);

        // Sidebar / Topbar / Bottombar system items
        if (pos === 'top' || pos === 'bottom') {
            const barY = pos === 'top' ? dragbar : vp.h - sbThick;
            const cy = barY + (sbThick - 44) / 2;
            if (itemId === 'player_avatar') return pct(16, cy, 44, 44);
            if (itemId === 'player_role') return pct(68, cy + 4, 62, 17);
            if (itemId === 'player_money') return pct(68, cy + 24, 62, 17);
            if (itemId === 'instance_selector') return pct(vp.w / 2 - 58, cy, 44, 44);
            if (itemId === 'play_button') return pct(vp.w / 2 - 4, barY + (sbThick - 48) / 2, 48, 48);
            if (itemId === 'settings_button') return pct(vp.w - 60, cy, 44, 44);
        }

        // Left / Right / None fallback vertical rail
        const sbX = pos === 'right' ? vp.w - sbThick : 0;
        const railW = pos === 'none' ? 72 : sbThick;
        const centerX = sbX + railW / 2;
        const avSize = 44;
        const playSize = 48;
        const setSize = 44;
        const midY = dragbar + (vp.h - dragbar) / 2;

        if (itemId === 'player_avatar') return pct(centerX - avSize / 2, dragbar + 20, avSize, avSize);
        if (itemId === 'player_role') return pct(centerX - 31, dragbar + 70, 62, 19);
        if (itemId === 'player_money') return pct(centerX - 31, dragbar + 95, 62, 19);
        if (itemId === 'instance_selector') return pct(centerX - 22, midY - 56, 44, 44);
        if (itemId === 'play_button') return pct(centerX - playSize / 2, midY + 2, playSize, playSize);
        if (itemId === 'settings_button') return pct(centerX - setSize / 2, vp.h - 20 - setSize, setSize, setSize);

        return { x: 10, y: 10, w: 20, h: 10 };
    }

    function getVisualRect(item) {
        if (item.layout && item.layout.mode === 'free') {
            return {
                x: clamp(item.layout.x, 0, 97.5),
                y: clamp(item.layout.y, 0, 97.0),
                w: clamp(item.layout.w, 2.5, 100),
                h: clamp(item.layout.h, 3.0, 100),
            };
        }
        if (item.type === 'system') {
            return computeDefaultRect(item.id, state.layout.theme || {});
        }
        return {
            x: clamp(item.layout?.x ?? 10, 0, 97.5),
            y: clamp(item.layout?.y ?? 10, 0, 97.0),
            w: clamp(item.layout?.w ?? 30, 2.5, 100),
            h: clamp(item.layout?.h ?? 15, 3.0, 100),
        };
    }

    function formatCoords(rect) {
        const vp = currentVp();
        const pxX = Math.round((rect.x / 100) * vp.w);
        const pxY = Math.round((rect.y / 100) * vp.h);
        const pxW = Math.round((rect.w / 100) * vp.w);
        const pxH = Math.round((rect.h / 100) * vp.h);
        return `X ${rect.x.toFixed(1)}% (${pxX}px)  •  Y ${rect.y.toFixed(1)}% (${pxY}px)  •  L ${rect.w.toFixed(1)}% (${pxW}px)  •  H ${rect.h.toFixed(1)}% (${pxH}px)`;
    }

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
        return getCurrentElements().find((item) => item.id === state.selectedElementId) || null;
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

    function findButtonsForPage(pageId) {
        const home = state.layout.elements?.home || [];
        const matches = [];
        home.forEach((item) => {
            const c = item.content || {};
            if (item.type === 'button' && c.action_type === 'page' && c.action_target === pageId) {
                matches.push({ element: item, via: 'button' });
            } else if (item.type === 'dropdown' && Array.isArray(c.menu_items)) {
                if (c.menu_items.some((mi) => mi.action_type === 'page' && mi.action_target === pageId)) {
                    matches.push({ element: item, via: 'dropdown' });
                }
            }
        });
        return matches;
    }

    function createPageNavButtonOnHome(page) {
        const theme = state.layout.theme || {};
        const pos = theme.sidebar_position || 'left';
        const home = state.layout.elements.home;
        const existingPageBtns = home.filter((i) => i.type === 'button' && i.content?.action_type === 'page').length;
        const vp = currentVp();
        const sbThick = clamp(theme.sidebar_width ?? 72, 48, 140);

        let x = 1.1;
        let y = 62 + existingPageBtns * 7.5;
        let w = clamp((44 / vp.w) * 100, 3.2, 8);
        let h = clamp((44 / vp.h) * 100, 5.5, 10);

        if (pos === 'right') {
            x = clamp(((vp.w - sbThick / 2 - 22) / vp.w) * 100, 0, 96);
        } else if (pos === 'top') {
            x = clamp(60 + existingPageBtns * 4.5, 10, 90);
            y = clamp(((26 + (sbThick - 44) / 2) / vp.h) * 100, 0, 90);
        } else if (pos === 'bottom') {
            x = clamp(60 + existingPageBtns * 4.5, 10, 90);
            y = clamp(((vp.h - sbThick + (sbThick - 44) / 2) / vp.h) * 100, 0, 93);
        } else if (pos === 'none') {
            x = clamp(12 + existingPageBtns * 14, 2, 84);
            y = 10;
            w = 12;
            h = 6.5;
        } else {
            x = clamp(((sbThick / 2 - 22) / vp.w) * 100, 0, 90);
        }

        const btn = {
            id: uid('btn_page'),
            type: 'button',
            label: `Page : ${page.title}`,
            protected: false,
            hideable: true,
            visible: true,
            text: page.title,
            layout: {
                mode: 'free',
                x: clamp(x, 0, 96),
                y: clamp(y, 0, 93),
                w,
                h,
                z: 18 + existingPageBtns,
                order: home.length,
                align: 'center',
            },
            style: {
                bg: 'rgba(255, 255, 255, 0.08)',
                color: '',
                border_color: 'rgba(255, 255, 255, 0.14)',
                border_width: 1,
                radius: 10,
                font_family: '',
                font_size: null,
                font_weight: '600',
                opacity: 1,
                padding: 0,
                blur: null,
                shadow: '',
            },
            content: {
                subtitle: '',
                body: '',
                url: '',
                alt: '',
                object_fit: 'cover',
                video_kind: 'youtube',
                action_type: 'page',
                action_target: page.id,
                icon: page.icon || 'file-text',
                icon_url: '',
                icon_mode: pos === 'none' ? 'both' : 'icon',
                menu_dir: 'auto',
                menu_items: [],
            },
        };
        home.push(btn);
        return btn;
    }

    function renderButtonContent(item, scaleFactor) {
        const c = ensureContent(item);
        const s = item.style || {};
        const defaultIcon = DEFAULT_SYSTEM_ICONS[item.id] || '';
        const defaultText = DEFAULT_SYSTEM_TEXT[item.id] || item.label || 'Bouton';
        const effectiveIconUrl = safeHttpUrl(c.icon_url || '');
        const effectiveIcon = c.icon === 'none' ? '' : (c.icon || defaultIcon);
        const mode = c.icon_mode && c.icon_mode !== 'default'
            ? c.icon_mode
            : (item.id === 'login_button' ? 'text'
                : (item.id === 'login_microsoft_section' ? 'both'
                    : (SYSTEM_BUTTON_IDS.has(item.id) && !item.text ? 'icon'
                        : (effectiveIconUrl || effectiveIcon ? (item.text && item.layout?.w >= 7 ? 'both' : 'icon') : 'text'))));

        const showIcon = (mode === 'icon' || mode === 'both') && (effectiveIconUrl || effectiveIcon);
        const showText = mode === 'text' || mode === 'both' || !showIcon;
        const textValue = item.text || (item.type === 'system' ? defaultText : (item.label || 'Bouton'));

        const iconSize = Math.max(11, Math.round((s.font_size ? s.font_size * 1.15 : 19) * scaleFactor));
        const wrap = el('div', { className: 'cc-preview-btn' });
        if (s.font_size) {
            wrap.style.fontSize = `${Math.max(8, Math.round(s.font_size * scaleFactor))}px`;
        } else {
            wrap.style.fontSize = `${Math.max(9, Math.round(13 * scaleFactor))}px`;
        }

        if (showIcon) {
            if (effectiveIconUrl) {
                const img = el('img', { src: effectiveIconUrl, alt: '', className: 'cc-preview-btn-img' });
                img.style.width = `${iconSize}px`;
                img.style.height = `${iconSize}px`;
                wrap.appendChild(img);
            } else {
                const svg = createSvgIcon(effectiveIcon, iconSize);
                if (svg) wrap.appendChild(svg);
            }
        }
        if (showText && textValue) {
            wrap.appendChild(el('span', { textContent: textValue }));
        }
        if (item.type === 'dropdown') {
            const chev = createSvgIcon('chevron-down', Math.max(9, Math.round(13 * scaleFactor)));
            if (chev) {
                chev.style.opacity = '0.8';
                wrap.appendChild(chev);
            }
        }
        return wrap;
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
                { id: 'home', title: 'Accueil (Home)', icon: 'home' },
                { id: 'login', title: 'Connexion (Login)', icon: 'login' },
            ].forEach((p) => {
                const row = el('div', {
                    className: `cc-page-item ${state.activePageId === p.id ? 'active' : ''}`,
                    onclick: () => {
                        state.activePageId = p.id;
                        state.selectedElementId = null;
                        state.previewDropdownId = null;
                        renderAll();
                    },
                }, [
                    el('div', { className: 'cc-item-main' }, [
                        createSvgIcon(p.icon, 15),
                        el('span', { className: 'cc-item-label', textContent: p.title }),
                    ]),
                    el('span', { className: 'badge bg-secondary-subtle text-secondary', textContent: 'Base' }),
                ]);
                leftBody.appendChild(row);
            });

            leftBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Pages statiques personnalisées' }));

            const customPages = state.layout.custom_pages || [];
            customPages.forEach((page, idx) => {
                const linkedCount = findButtonsForPage(page.id).length;
                const row = el('div', {
                    className: `cc-page-item ${state.activePageId === page.id ? 'active' : ''}`,
                    onclick: () => {
                        state.activePageId = page.id;
                        state.selectedElementId = null;
                        state.previewDropdownId = null;
                        renderAll();
                    },
                }, [
                    el('div', { className: 'cc-item-main' }, [
                        createSvgIcon(page.icon || 'file-text', 15),
                        el('span', { className: 'cc-item-label', textContent: page.title }),
                    ]),
                    el('div', { className: 'cc-item-badges' }, [
                        el('span', {
                            className: `badge ${linkedCount > 0 ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis'}`,
                            title: linkedCount > 0 ? `${linkedCount} bouton(s) lié(s) sur l'accueil` : 'Aucun bouton sur l\'accueil',
                            textContent: `${linkedCount} btn`,
                        }),
                        el('button', {
                            type: 'button',
                            className: 'btn btn-sm btn-outline-danger py-0 px-1',
                            title: 'Supprimer la page',
                            onclick: (e) => {
                                e.stopPropagation();
                                if (!window.confirm(`Supprimer la page « ${page.title} » ainsi que ses boutons liés ?`)) return;
                                pushHistory();
                                const removedId = page.id;
                                state.layout.custom_pages.splice(idx, 1);
                                // Clean up buttons/dropdown items targeting the deleted page
                                state.layout.elements.home = (state.layout.elements.home || []).filter((item) => {
                                    if (item.type === 'button' && item.content?.action_type === 'page' && item.content?.action_target === removedId) {
                                        return false;
                                    }
                                    return true;
                                });
                                ['home', 'login'].forEach((screen) => {
                                    (state.layout.elements[screen] || []).forEach((item) => {
                                        if (Array.isArray(item.content?.menu_items)) {
                                            item.content.menu_items = item.content.menu_items.filter((mi) => !(mi.action_type === 'page' && mi.action_target === removedId));
                                        }
                                    });
                                });
                                if (state.activePageId === removedId) {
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
                    const newPage = {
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
                                layout: { mode: 'free', x: 6, y: 10, w: 88, h: 24, z: 5, order: 0, align: 'left' },
                                style: { bg: '', color: '', border_color: '', border_width: 0, radius: null, font_family: '', font_size: 22, font_weight: '700', opacity: 1, padding: 16, blur: null, shadow: 'soft' },
                                content: { subtitle: 'Sous-titre statique', body: 'Contenu texte sans script ni HTML.', url: '', alt: '', object_fit: 'cover', video_kind: 'youtube', action_type: 'url', action_target: '', icon: '', icon_url: '', icon_mode: 'default', menu_dir: 'auto', menu_items: [] },
                            },
                        ],
                    };
                    state.layout.custom_pages.push(newPage);
                    const navBtn = createPageNavButtonOnHome(newPage);
                    // Switch to Home with the newly created page button selected so the user sees & can customize it immediately!
                    state.activePageId = 'home';
                    state.selectedElementId = navBtn.id;
                    state.rightTab = 'element';
                    syncRightTabs();
                    renderAll();
                    setStatus(`Page « ${newPage.title} » créée avec son bouton éditable sur l'accueil.`, 'success');
                },
            }, [
                el('i', { className: 'bi bi-plus-lg me-1' }),
                document.createTextNode(`Nouvelle page (${customPages.length}/10)`),
            ]);
            leftBody.appendChild(addPageBtn);

            // Elements list on current page
            leftBody.appendChild(el('div', { className: 'cc-builder-section-label mt-2', textContent: 'Calques de la page' }));
            getCurrentElements().forEach((item) => {
                const ic = item.protected
                    ? el('i', { className: 'bi bi-lock-fill text-warning' })
                    : (createSvgIcon(item.content?.icon && item.content.icon !== 'none' ? item.content.icon : (item.type === 'dropdown' ? 'menu' : 'layers'), 14) || el('i', { className: 'bi bi-layers' }));
                const layer = el('div', {
                    className: `cc-layer-item ${state.selectedElementId === item.id ? 'active' : ''}`,
                    onclick: () => {
                        state.selectedElementId = item.id;
                        state.rightTab = 'element';
                        if (item.type === 'dropdown') state.previewDropdownId = item.id;
                        syncRightTabs();
                        renderCanvas();
                        renderLeftPanel();
                        renderRightPanel();
                    },
                }, [
                    el('div', { className: 'cc-item-main' }, [
                        ic,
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
            leftBody.appendChild(el('p', {
                className: 'small text-muted mb-2',
                textContent: '100% statique et sécurisé : aucun script ni HTML brut autorisé.',
            }));

            const items = [
                { type: 'text', label: 'Texte / Titre', icon: 'file-text' },
                { type: 'image', label: 'Image (URL)', icon: 'image' },
                { type: 'video', label: 'Vidéo / YT', icon: 'video' },
                { type: 'button', label: 'Bouton', icon: 'external-link' },
                { type: 'dropdown', label: 'Menu déroulant', icon: 'menu' },
                { type: 'card', label: 'Carte info', icon: 'layers' },
                { type: 'divider', label: 'Séparateur', icon: 'link' },
            ];

            const grid = el('div', { className: 'cc-palette-grid' });
            items.forEach((def) => {
                grid.appendChild(el('button', {
                    type: 'button',
                    className: 'cc-palette-btn',
                    onclick: () => addCustomElement(def.type),
                }, [
                    createSvgIcon(def.icon, 20),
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
                            state.layout.explicit_nav = true;
                            state.activePageId = 'home';
                            state.selectedElementId = null;
                            state.previewDropdownId = null;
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
            text: { label: 'Bloc texte', text: 'Votre texte ici', w: 28, h: 10 },
            image: { label: 'Image', text: '', w: 28, h: 24 },
            video: { label: 'Vidéo', text: '', w: 34, h: 28 },
            button: { label: 'Bouton', text: 'Mon bouton', w: 12, h: 7 },
            dropdown: { label: 'Menu déroulant', text: 'Menu', w: 12, h: 7 },
            card: { label: 'Carte info', text: 'Titre de la carte', w: 32, h: 22 },
            divider: { label: 'Séparateur', text: '', w: 36, h: 3 },
        };
        const d = defaults[type] || defaults.text;
        const offset = (customCount % 6) * 2.5;
        const isBtn = type === 'button' || type === 'dropdown';
        const customPages = state.layout.custom_pages || [];

        const newItem = {
            id,
            type,
            label: d.label,
            protected: false,
            hideable: true,
            visible: true,
            text: d.text,
            layout: {
                mode: 'free',
                x: clamp(14 + offset, 0, 97.5 - d.w),
                y: clamp(14 + offset, 0, 97 - d.h),
                w: d.w,
                h: d.h,
                z: 20 + customCount,
                order: list.length,
                align: isBtn ? 'center' : 'left',
            },
            style: {
                bg: isBtn ? (state.layout.theme.accent_color || '#00bd7a') : '',
                color: isBtn ? '#ffffff' : '',
                border_color: '',
                border_width: 0,
                radius: 10,
                font_family: '',
                font_size: null,
                font_weight: isBtn ? '700' : '',
                opacity: 1,
                padding: isBtn ? 0 : null,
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
                action_type: 'url',
                action_target: '',
                icon: type === 'dropdown' ? 'menu' : (type === 'button' ? 'external-link' : ''),
                icon_url: '',
                icon_mode: isBtn ? 'both' : 'default',
                menu_dir: 'auto',
                menu_items: type === 'dropdown' ? [
                    {
                        id: uid('mi'),
                        label: 'Site web',
                        icon: 'globe',
                        icon_url: '',
                        action_type: 'url',
                        action_target: 'https://example.com',
                    },
                    ...(customPages[0] ? [{
                        id: uid('mi'),
                        label: customPages[0].title,
                        icon: customPages[0].icon || 'file-text',
                        icon_url: '',
                        action_type: 'page',
                        action_target: customPages[0].id,
                    }] : []),
                ] : [],
            },
        };
        list.push(newItem);
        state.selectedElementId = id;
        state.previewDropdownId = type === 'dropdown' ? id : null;
        state.rightTab = 'element';
        syncRightTabs();
        renderAll();
    }

    function renderSystemMockup(item, s, theme) {
        const scale = currentScale();
        const box = el('div', { className: 'cc-canvas-el-inner' });

        if (item.id === 'player_avatar') {
            const av = el('div', { className: 'cc-mock-avatar' });
            av.style.borderColor = theme.accent_color || '#00bd7a';
            const face = createSvgIcon('user', Math.round(24 * scale));
            if (face) {
                face.style.color = '#fff';
                av.appendChild(face);
            }
            box.appendChild(av);
            return box;
        }
        if (item.id === 'player_role') {
            const pill = el('div', { className: 'cc-mock-pill', textContent: item.text || 'Admin' });
            pill.style.background = s.bg || 'rgba(0, 189, 122, 0.16)';
            pill.style.border = `1px solid ${s.border_color || theme.accent_color || '#00bd7a'}`;
            pill.style.color = s.color || theme.accent_color || '#00bd7a';
            box.appendChild(pill);
            return box;
        }
        if (item.id === 'player_money') {
            const pill = el('div', { className: 'cc-mock-pill', textContent: item.text || '1 250 pts' });
            pill.style.background = s.bg || 'rgba(255, 255, 255, 0.08)';
            pill.style.border = `1px solid ${s.border_color || 'rgba(255,255,255,0.12)'}`;
            pill.style.color = s.color || theme.text_primary || '#f0f0f2';
            box.appendChild(pill);
            return box;
        }
        if (item.id === 'instance_selector') {
            box.style.position = 'relative';
            box.style.background = s.bg || 'rgba(255, 255, 255, 0.08)';
            box.style.border = `${Math.max(1, s.border_width || 1)}px solid ${s.border_color || theme.accent_color || '#00bd7a'}`;
            box.style.color = s.color || theme.accent_color || '#00bd7a';
            box.appendChild(renderButtonContent(item, scale));
            box.appendChild(el('span', { className: 'cc-mock-dot corner' }));
            return box;
        }
        if (item.id === 'play_button') {
            box.style.background = s.bg || theme.accent_color || '#00bd7a';
            box.style.color = s.color || '#ffffff';
            box.style.boxShadow = s.shadow ? (SHADOW_MAP[s.shadow] || '') : `0 4px 18px ${theme.accent_color || '#00bd7a'}66`;
            box.style.border = `${Math.max(1, s.border_width || 2)}px solid ${s.border_color || 'rgba(255,255,255,0.22)'}`;
            box.appendChild(renderButtonContent(item, scale));
            return box;
        }
        if (item.id === 'settings_button') {
            box.style.background = s.bg || 'rgba(255, 255, 255, 0.08)';
            box.style.color = s.color || theme.text_secondary || '#a0a6b5';
            box.appendChild(renderButtonContent(item, scale));
            return box;
        }
        if (item.id === 'news_section') {
            const news = el('div', { className: 'cc-mock-news' }, [
                el('div', { className: 'cc-mock-news-card' }, [
                    el('div', { className: 'cc-mock-news-head' }, [
                        el('span', { textContent: item.text || 'Actualités du serveur' }),
                        el('span', { style: { color: theme.accent_color || '#00bd7a', fontSize: `${Math.round(12 * scale)}px`, fontWeight: '700' }, textContent: '24 DÉC' }),
                    ]),
                    el('div', { className: 'cc-mock-news-body', textContent: 'Aperçu des actualités affichées dynamiquement dans le launcher.' }),
                ]),
            ]);
            box.style.justifyContent = 'flex-start';
            box.appendChild(news);
            return box;
        }
        if (item.id === 'maintenance_notice') {
            box.style.background = s.bg || 'rgba(230, 57, 70, 0.18)';
            box.style.border = `1px solid ${s.border_color || 'rgba(230, 57, 70, 0.4)'}`;
            box.style.color = s.color || '#ffd6da';
            box.style.flexDirection = 'row';
            box.style.justifyContent = 'flex-start';
            box.style.gap = `${Math.round(8 * scale)}px`;
            box.style.padding = `${Math.round(6 * scale)}px ${Math.round(10 * scale)}px`;
            box.style.fontSize = `${Math.max(8, Math.round(11 * scale))}px`;
            box.appendChild(createSvgIcon('shield', Math.round(15 * scale)));
            box.appendChild(el('span', { textContent: item.text || 'Avis de maintenance (si actif)' }));
            return box;
        }
        if (item.id === 'server_status') {
            box.style.background = s.bg || theme.card_bg || 'rgba(18, 20, 28, 0.78)';
            box.style.border = `1px solid ${s.border_color || theme.card_border || 'rgba(255,255,255,0.1)'}`;
            box.appendChild(el('div', { className: 'cc-mock-server' }, [
                el('div', { style: { display: 'flex', flexDirection: 'column', minWidth: '0', textAlign: 'left' } }, [
                    el('strong', { style: { fontSize: `${Math.max(9, Math.round(13 * scale))}px`, color: s.color || theme.text_primary || '#f0f0f2' }, textContent: item.text || 'Serveur Principal' }),
                    el('span', { style: { fontSize: `${Math.max(8, Math.round(10 * scale))}px`, color: theme.text_secondary || '#a0a6b5' }, textContent: 'En ligne' }),
                ]),
                el('div', { style: { display: 'flex', alignItems: 'center', gap: `${Math.round(5 * scale)}px`, background: 'rgba(0,0,0,0.35)', padding: `${Math.round(3 * scale)}px ${Math.round(7 * scale)}px`, borderRadius: `${Math.round(6 * scale)}px`, fontSize: `${Math.max(8, Math.round(11 * scale))}px` } }, [
                    el('span', { textContent: '12' }),
                    el('span', { className: 'cc-mock-dot' }),
                ]),
            ]));
            return box;
        }
        if (item.id === 'video_widget') {
            box.style.background = s.bg || theme.card_bg || 'rgba(18, 20, 28, 0.78)';
            box.style.border = `1px solid ${s.border_color || theme.card_border || 'rgba(255,255,255,0.1)'}`;
            box.style.justifyContent = 'space-between';
            box.appendChild(el('div', {
                style: {
                    width: '100%',
                    padding: `${Math.round(6 * scale)}px ${Math.round(10 * scale)}px`,
                    fontSize: `${Math.max(8, Math.round(12 * scale))}px`,
                    fontWeight: '600',
                    background: 'rgba(255,255,255,0.05)',
                    textAlign: 'left',
                },
                textContent: item.text || 'Dernière vidéo',
            }));
            const thumb = el('div', {
                style: {
                    flex: '1',
                    width: '100%',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    background: 'radial-gradient(circle, rgba(255,255,255,0.08), rgba(0,0,0,0.45))',
                },
            });
            thumb.appendChild(createSvgIcon('video', Math.round(28 * scale)));
            box.appendChild(thumb);
            return box;
        }
        if (item.id === 'advert_banner') {
            box.style.background = s.bg || 'linear-gradient(90deg, rgba(180,40,40,0.92), rgba(140,25,25,0.95))';
            box.style.border = `1px solid ${s.border_color || 'rgba(255,100,100,0.2)'}`;
            box.style.color = s.color || '#ffffff';
            box.style.fontWeight = '600';
            box.style.fontSize = `${Math.max(9, Math.round(14 * scale))}px`;
            box.appendChild(el('span', { textContent: item.text || 'Bannière d\'annonce' }));
            return box;
        }
        if (item.id === 'login_header') {
            box.style.gap = `${Math.round(6 * scale)}px`;
            box.appendChild(renderButtonContent(item, scale * 1.15));
            return box;
        }
        if (item.id === 'login_azuriom_form') {
            box.style.gap = `${Math.round(8 * scale)}px`;
            box.style.padding = `${Math.round(6 * scale)}px`;
            const mkInput = (label) => el('div', {
                style: {
                    width: '100%',
                    padding: `${Math.round(9 * scale)}px ${Math.round(12 * scale)}px`,
                    borderRadius: `${Math.round(10 * scale)}px`,
                    background: 'rgba(0,0,0,0.35)',
                    border: '1px solid rgba(255,255,255,0.12)',
                    fontSize: `${Math.max(8, Math.round(11 * scale))}px`,
                    color: 'rgba(255,255,255,0.55)',
                    textAlign: 'left',
                },
                textContent: label,
            });
            box.appendChild(mkInput('Identifiant / E-mail'));
            box.appendChild(mkInput('••••••••'));
            return box;
        }
        if (item.id === 'login_button') {
            box.style.background = s.bg || theme.accent_color || '#00bd7a';
            box.style.color = s.color || '#ffffff';
            box.appendChild(renderButtonContent(item, scale));
            return box;
        }
        if (item.id === 'login_microsoft_section') {
            box.style.background = s.bg || 'rgba(255, 255, 255, 0.08)';
            box.style.border = `1px solid ${s.border_color || 'rgba(255,255,255,0.16)'}`;
            box.style.color = s.color || '#ffffff';
            box.appendChild(renderButtonContent(item, scale));
            return box;
        }
        box.appendChild(el('span', { textContent: item.text || item.label }));
        return box;
    }

    function renderCanvas() {
        const theme = state.layout.theme || {};
        const customPage = getCurrentCustomPage();
        const vp = currentVp();

        canvasFrame.classList.toggle('show-grid', state.showGrid);
        canvasFrame.classList.toggle('vp-compact', state.viewport === 'compact');
        canvasFrame.classList.toggle('vp-large', state.viewport === 'large');
        updateCanvasScale();
        const scale = currentScale();

        const bgColor = (customPage && customPage.bg_color) || theme.bg_color || '#0e1015';
        const bgImageUrl = safeHttpUrl((customPage && customPage.bg_image) || theme.bg_image || '');
        canvasFrame.style.backgroundColor = bgColor;
        canvasFrame.style.backgroundImage = bgImageUrl
            ? `url("${bgImageUrl}")`
            : 'radial-gradient(circle at 20% 20%, rgba(40, 56, 82, 0.45), transparent 55%), radial-gradient(circle at 80% 80%, rgba(0, 189, 122, 0.14), transparent 50%)';
        canvasFrame.style.backgroundSize = 'cover';
        canvasFrame.style.backgroundPosition = 'center';
        canvasFrame.style.fontFamily = FONT_STACKS[theme.font_family] || FONT_STACKS.Poppins;

        canvasOverlay.style.background = `rgba(0, 0, 0, ${clamp(theme.bg_overlay_opacity ?? 0.4, 0, 0.95)})`;

        // Simulated navigation bar guide — exact thickness & placement!
        const sbPos = theme.sidebar_position || 'left';
        const showGuide = state.activePageId !== 'login' && sbPos !== 'none';
        if (canvasSidebarGuide) {
            canvasSidebarGuide.className = `cc-canvas-sidebar-guide pos-${sbPos}`;
            canvasSidebarGuide.style.display = showGuide ? 'block' : 'none';
            canvasSidebarGuide.style.background = theme.sidebar_bg || 'rgba(10, 10, 12, 0.72)';
            canvasSidebarGuide.style.top = '';
            canvasSidebarGuide.style.bottom = '';
            canvasSidebarGuide.style.left = '';
            canvasSidebarGuide.style.right = '';
            canvasSidebarGuide.style.width = '';
            canvasSidebarGuide.style.height = '';
            const thickPx = clamp(theme.sidebar_width ?? 72, 48, sbPos === 'top' || sbPos === 'bottom' ? 92 : 140);
            if (sbPos === 'left' || sbPos === 'right') {
                canvasSidebarGuide.style.top = `${(26 / vp.h) * 100}%`;
                canvasSidebarGuide.style.width = `${(thickPx / vp.w) * 100}%`;
                canvasSidebarGuide.style.bottom = '0';
                if (sbPos === 'left') canvasSidebarGuide.style.left = '0';
                else canvasSidebarGuide.style.right = '0';
            } else if (sbPos === 'top') {
                canvasSidebarGuide.style.top = `${(26 / vp.h) * 100}%`;
                canvasSidebarGuide.style.height = `${(thickPx / vp.h) * 100}%`;
                canvasSidebarGuide.style.left = '0';
                canvasSidebarGuide.style.right = '0';
            } else if (sbPos === 'bottom') {
                canvasSidebarGuide.style.bottom = '0';
                canvasSidebarGuide.style.height = `${(thickPx / vp.h) * 100}%`;
                canvasSidebarGuide.style.left = '0';
                canvasSidebarGuide.style.right = '0';
            }
        }

        canvasLoginCard.style.display = state.activePageId === 'login' ? 'block' : 'none';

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
            ensureContent(item);
            const rect = getVisualRect(item);
            const s = item.style || {};
            const isSelected = state.selectedElementId === item.id;

            const node = el('div', {
                className: `cc-canvas-el${isSelected ? ' selected' : ''}${item.visible === false ? ' hidden-el' : ''}`,
                'data-el-id': item.id,
            });
            node.style.left = `${rect.x}%`;
            node.style.top = `${rect.y}%`;
            node.style.width = `${rect.w}%`;
            node.style.height = `${rect.h}%`;
            node.style.zIndex = String(item.layout?.z || 5);
            const radiusPx = s.radius !== null && s.radius !== undefined ? s.radius : (theme.border_radius ?? 12);
            node.style.borderRadius = `${Math.round(radiusPx * scale)}px`;
            node.style.opacity = String(clamp(s.opacity ?? 1, 0.1, 1));
            if (s.font_family && FONT_STACKS[s.font_family]) node.style.fontFamily = FONT_STACKS[s.font_family];
            if (s.font_weight) node.style.fontWeight = s.font_weight;

            node.appendChild(el('span', {
                className: 'cc-canvas-el-badge',
                textContent: `${item.protected ? '🔒 ' : ''}${item.label || TYPE_LABELS[item.type] || item.type}${item.layout?.mode === 'default' ? ' (auto)' : ''}`,
            }));

            if (item.type === 'system') {
                node.appendChild(renderSystemMockup(item, s, theme));
            } else if (item.type === 'button' || item.type === 'dropdown') {
                const inner = el('div', { className: 'cc-canvas-el-inner' });
                inner.style.background = s.bg || theme.accent_color || '#00bd7a';
                inner.style.color = s.color || '#ffffff';
                if (s.border_color || s.border_width > 0) {
                    inner.style.border = `${s.border_width || 1}px solid ${s.border_color || 'rgba(255,255,255,0.2)'}`;
                }
                if (s.shadow && SHADOW_MAP[s.shadow]) inner.style.boxShadow = SHADOW_MAP[s.shadow];
                inner.appendChild(renderButtonContent(item, scale));
                node.appendChild(inner);

                // Interactive dropdown preview on canvas when selected or toggled
                if (item.type === 'dropdown' && (state.previewDropdownId === item.id || isSelected)) {
                    const dir = resolveDropdownDir(item, rect);
                    const menu = el('div', { className: `cc-preview-dropdown-menu dir-${dir}` });
                    const mItems = item.content.menu_items || [];
                    if (mItems.length === 0) {
                        menu.appendChild(el('div', { className: 'cc-preview-dropdown-item text-muted', textContent: '(Liste vide — ajoutez des liens)' }));
                    } else {
                        mItems.forEach((mi) => {
                            const row = el('div', { className: 'cc-preview-dropdown-item' });
                            if (mi.icon_url && safeHttpUrl(mi.icon_url)) {
                                row.appendChild(el('img', { src: safeHttpUrl(mi.icon_url), alt: '', className: 'cc-preview-btn-img' }));
                            } else if (mi.icon && mi.icon !== 'none') {
                                const ico = createSvgIcon(mi.icon, Math.max(10, Math.round(13 * scale)));
                                if (ico) row.appendChild(ico);
                            }
                            row.appendChild(el('span', { textContent: mi.label || 'Lien' }));
                            menu.appendChild(row);
                        });
                    }
                    node.appendChild(menu);
                }
            } else {
                const inner = el('div', { className: 'cc-canvas-el-inner' });
                inner.style.background = s.bg || (item.type === 'divider' ? 'transparent' : (theme.card_bg || 'rgba(18, 20, 28, 0.78)'));
                inner.style.color = s.color || theme.text_primary || '#f0f0f2';
                if (item.type !== 'divider') {
                    inner.style.border = `${s.border_width > 0 ? s.border_width : 1}px solid ${s.border_color || theme.card_border || 'rgba(255,255,255,0.16)'}`;
                }
                if (s.padding !== null && s.padding !== undefined && item.type !== 'image' && item.type !== 'video' && item.type !== 'divider') {
                    inner.style.padding = `${Math.round(s.padding * scale)}px`;
                } else if (item.type !== 'image' && item.type !== 'video' && item.type !== 'divider') {
                    inner.style.padding = `${Math.round(8 * scale)}px ${Math.round(12 * scale)}px`;
                }
                if (s.shadow && SHADOW_MAP[s.shadow]) inner.style.boxShadow = SHADOW_MAP[s.shadow];
                const blur = s.blur !== null && s.blur !== undefined ? s.blur : theme.glass_blur;
                if (blur > 0 && item.type !== 'divider') inner.style.backdropFilter = `blur(${Math.round(blur * scale)}px)`;

                const align = item.layout?.align || 'left';
                inner.style.textAlign = align;
                inner.style.alignItems = align === 'left' ? 'flex-start' : align === 'right' ? 'flex-end' : 'center';
                if (s.font_size) inner.style.fontSize = `${Math.max(8, Math.round(s.font_size * scale))}px`;

                if (item.type === 'image') {
                    const imgUrl = safeHttpUrl(item.content?.url || '');
                    if (imgUrl) {
                        const img = el('img', { src: imgUrl, alt: item.content?.alt || '', className: 'cc-preview-img' });
                        img.style.objectFit = item.content?.object_fit === 'contain' ? 'contain' : 'cover';
                        inner.appendChild(img);
                    } else {
                        inner.appendChild(createSvgIcon('image', Math.round(24 * scale)));
                        inner.appendChild(el('span', { style: { fontSize: `${Math.round(11 * scale)}px`, opacity: '0.7' }, textContent: 'Ajoutez une URL d\'image' }));
                    }
                } else if (item.type === 'video') {
                    inner.appendChild(createSvgIcon('video', Math.round(26 * scale)));
                    inner.appendChild(el('span', { style: { fontSize: `${Math.round(11 * scale)}px`, opacity: '0.75' }, textContent: item.content?.url ? 'Vidéo configurée' : 'YouTube ou MP4/WebM' }));
                } else if (item.type === 'divider') {
                    inner.appendChild(el('div', { style: { width: '100%', height: '2px', borderRadius: '2px', background: s.color || theme.accent_color || '#00bd7a' } }));
                } else if (item.type === 'card') {
                    inner.appendChild(el('strong', { textContent: item.text || item.label }));
                    if (item.content?.subtitle) {
                        inner.appendChild(el('span', { style: { opacity: '0.8', fontSize: '0.86em' }, textContent: item.content.subtitle }));
                    }
                } else {
                    inner.appendChild(el('span', { textContent: item.text || item.label }));
                }
                node.appendChild(inner);
            }

            const handle = el('div', { className: 'cc-resize-handle' });
            node.appendChild(handle);

            // Selection & Drag
            node.addEventListener('pointerdown', (ev) => {
                if (ev.target === handle) return;
                ev.preventDefault();
                state.selectedElementId = item.id;
                state.previewDropdownId = item.type === 'dropdown' ? item.id : null;
                state.rightTab = 'element';
                syncRightTabs();

                const startRect = canvasSurface.getBoundingClientRect();
                const startX = ev.clientX;
                const startY = ev.clientY;
                const origRect = getVisualRect(item);
                let moved = false;

                coordReadout.textContent = formatCoords(origRect);

                const onMove = (moveEv) => {
                    const dx = ((moveEv.clientX - startX) / startRect.width) * 100;
                    const dy = ((moveEv.clientY - startY) / startRect.height) * 100;
                    if (!moved && Math.abs(dx) < 0.35 && Math.abs(dy) < 0.35) return;
                    if (!moved) {
                        pushHistory();
                        moved = true;
                        item.layout.mode = 'free';
                        item.layout.x = origRect.x;
                        item.layout.y = origRect.y;
                        item.layout.w = origRect.w;
                        item.layout.h = origRect.h;
                    }
                    const nextX = snap(clamp(origRect.x + dx, 0, Math.max(0, 100 - item.layout.w)), state.snapToGrid);
                    const nextY = snap(clamp(origRect.y + dy, 0, Math.max(0, 100 - item.layout.h)), state.snapToGrid);
                    item.layout.x = nextX;
                    item.layout.y = nextY;
                    node.style.left = `${nextX}%`;
                    node.style.top = `${nextY}%`;
                    coordReadout.textContent = formatCoords(item.layout);
                };

                const onUp = () => {
                    window.removeEventListener('pointermove', onMove);
                    window.removeEventListener('pointerup', onUp);
                    renderLeftPanel();
                    renderCanvas();
                    renderRightPanel();
                };

                window.addEventListener('pointermove', onMove);
                window.addEventListener('pointerup', onUp);
                canvasSurface.querySelectorAll('.cc-canvas-el').forEach((n) => n.classList.toggle('selected', n === node));
                renderLeftPanel();
                renderRightPanel();
            });

            // Resize handle
            handle.addEventListener('pointerdown', (ev) => {
                ev.preventDefault();
                ev.stopPropagation();
                pushHistory();
                const origRect = getVisualRect(item);
                item.layout.mode = 'free';
                item.layout.x = origRect.x;
                item.layout.y = origRect.y;
                item.layout.w = origRect.w;
                item.layout.h = origRect.h;

                const startRect = canvasSurface.getBoundingClientRect();
                const startX = ev.clientX;
                const startY = ev.clientY;

                const onMove = (moveEv) => {
                    const dw = ((moveEv.clientX - startX) / startRect.width) * 100;
                    const dh = ((moveEv.clientY - startY) / startRect.height) * 100;
                    const nextW = snap(clamp(origRect.w + dw, 2.5, 100 - item.layout.x), state.snapToGrid);
                    const nextH = snap(clamp(origRect.h + dh, 3.0, 100 - item.layout.y), state.snapToGrid);
                    item.layout.w = nextW;
                    item.layout.h = nextH;
                    node.style.width = `${nextW}%`;
                    node.style.height = `${nextH}%`;
                    coordReadout.textContent = formatCoords(item.layout);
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

        const sel = getSelectedElement();
        coordReadout.textContent = sel
            ? `${sel.label || sel.id} — ${formatCoords(getVisualRect(sel))}`
            : `Aperçu fidèle ${vp.w}×${vp.h} — Barre : ${sbPos === 'none' ? 'Aucune (libre)' : sbPos}`;
    }

    function resolveDropdownDir(item, rect) {
        const dir = item.content?.menu_dir || 'auto';
        if (dir !== 'auto') return dir;
        if (rect.x > 65) return 'left';
        if (rect.y > 68) return 'up';
        return 'down';
    }

    function field(labelText, inputNode) {
        return el('div', { className: 'mb-1' }, [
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
            placeholder: 'défaut / #hex / rgba()',
        });
        const clearBtn = el('button', {
            type: 'button',
            className: 'btn btn-sm btn-outline-secondary px-2',
            title: 'Réinitialiser',
            textContent: '×',
            onclick: () => {
                text.value = '';
                onChange('');
            },
        });
        picker.addEventListener('input', () => {
            text.value = picker.value;
            onChange(picker.value);
        });
        text.addEventListener('change', () => onChange(text.value));
        return field(labelText, el('div', { className: 'cc-color-row' }, [picker, text, clearBtn]));
    }

    function iconPicker(currentIcon, onSelect) {
        const grid = el('div', { className: 'cc-icon-picker-grid' });
        ALLOWED_ICONS.forEach((ic) => {
            const btn = el('button', {
                type: 'button',
                className: `cc-icon-swatch${currentIcon === ic ? ' active' : ''}`,
                title: ICON_LABELS[ic] || ic,
                onclick: () => onSelect(ic),
            }, [
                ic === 'none'
                    ? el('span', { style: { fontSize: '11px', fontWeight: '700' }, textContent: '∅' })
                    : (createSvgIcon(ic, 16) || el('span', { textContent: '?' })),
            ]);
            grid.appendChild(btn);
        });
        return grid;
    }

    function renderIconControls(item, container) {
        const c = ensureContent(item);
        const supportsIcon = item.type === 'button' || item.type === 'dropdown' || SYSTEM_BUTTON_IDS.has(item.id);
        if (!supportsIcon) return;

        container.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Icône & affichage' }));

        const modeSel = el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => {
                pushHistory();
                c.icon_mode = e.target.value;
                renderCanvas();
            },
        }, [
            el('option', { value: 'default', textContent: 'Automatique (défaut)', selected: c.icon_mode === 'default' }),
            el('option', { value: 'icon', textContent: 'Icône uniquement', selected: c.icon_mode === 'icon' }),
            el('option', { value: 'text', textContent: 'Texte uniquement', selected: c.icon_mode === 'text' }),
            el('option', { value: 'both', textContent: 'Icône + Texte', selected: c.icon_mode === 'both' }),
        ]);
        container.appendChild(field('Mode d\'affichage', modeSel));

        const defaultIc = DEFAULT_SYSTEM_ICONS[item.id] || '';
        const selectedIc = c.icon || defaultIc || 'none';
        container.appendChild(field(`Icône intégrée (${ICON_LABELS[selectedIc] || selectedIc})`, iconPicker(selectedIc, (chosen) => {
            pushHistory();
            c.icon = chosen;
            if (chosen === 'none' && c.icon_mode === 'icon') {
                c.icon_mode = 'text';
            }
            renderLeftPanel();
            renderCanvas();
            renderRightPanel();
        })));

        container.appendChild(field('Ou URL d\'icône personnalisée (http/https)', el('input', {
            type: 'url',
            className: 'form-control form-control-sm',
            value: c.icon_url || '',
            placeholder: 'https://.../icone.png',
            onchange: (e) => {
                pushHistory();
                c.icon_url = e.target.value;
                renderCanvas();
            },
        })));
    }

    function renderDropdownEditor(item, container) {
        const c = ensureContent(item);
        container.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Liste déroulante (menu)' }));

        const dirSel = el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => {
                pushHistory();
                c.menu_dir = e.target.value;
                renderCanvas();
            },
        }, [
            el('option', { value: 'auto', textContent: 'Automatique (intelligent)', selected: c.menu_dir === 'auto' }),
            el('option', { value: 'down', textContent: 'Vers le bas', selected: c.menu_dir === 'down' }),
            el('option', { value: 'up', textContent: 'Vers le haut', selected: c.menu_dir === 'up' }),
            el('option', { value: 'left', textContent: 'Vers la gauche', selected: c.menu_dir === 'left' }),
            el('option', { value: 'right', textContent: 'Vers la droite', selected: c.menu_dir === 'right' }),
        ]);
        container.appendChild(field('Sens d\'ouverture', dirSel));

        const items = c.menu_items;
        items.forEach((mi, idx) => {
            const card = el('div', { className: 'cc-menu-item-card' });
            const topRow = el('div', { className: 'd-flex gap-1 align-items-center' }, [
                el('input', {
                    type: 'text',
                    className: 'form-control form-control-sm',
                    value: mi.label || '',
                    placeholder: 'Libellé',
                    oninput: (e) => {
                        mi.label = e.target.value;
                        state.dirty = true;
                        renderCanvas();
                    },
                }),
                el('button', {
                    type: 'button',
                    className: 'btn btn-sm btn-outline-danger px-2',
                    title: 'Retirer',
                    onclick: () => {
                        pushHistory();
                        items.splice(idx, 1);
                        renderCanvas();
                        renderRightPanel();
                    },
                }, [el('i', { className: 'bi bi-trash' })]),
            ]);
            card.appendChild(topRow);

            const actionRow = el('div', { className: 'cc-builder-inspector-grid' });
            actionRow.appendChild(el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => {
                    pushHistory();
                    mi.icon = e.target.value;
                    renderCanvas();
                },
            }, ALLOWED_ICONS.map((ic) => el('option', { value: ic, textContent: ICON_LABELS[ic] || ic, selected: (mi.icon || 'none') === ic }))));

            actionRow.appendChild(el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => {
                    pushHistory();
                    mi.action_type = e.target.value;
                    renderRightPanel();
                },
            }, [
                el('option', { value: 'url', textContent: 'Lien URL', selected: mi.action_type === 'url' }),
                el('option', { value: 'page', textContent: 'Page statique', selected: mi.action_type === 'page' }),
                el('option', { value: 'home', textContent: 'Accueil', selected: mi.action_type === 'home' }),
            ]));
            card.appendChild(actionRow);

            if (mi.action_type === 'url') {
                card.appendChild(el('input', {
                    type: 'url',
                    className: 'form-control form-control-sm',
                    value: mi.action_target || '',
                    placeholder: 'https://...',
                    onchange: (e) => {
                        pushHistory();
                        mi.action_target = e.target.value;
                    },
                }));
            } else if (mi.action_type === 'page') {
                const pSel = el('select', {
                    className: 'form-select form-select-sm',
                    onchange: (e) => {
                        pushHistory();
                        mi.action_target = e.target.value;
                    },
                });
                (state.layout.custom_pages || []).forEach((p) => {
                    pSel.appendChild(el('option', { value: p.id, textContent: p.title, selected: mi.action_target === p.id }));
                });
                card.appendChild(pSel);
            }
            container.appendChild(card);
        });

        container.appendChild(el('button', {
            type: 'button',
            className: 'btn btn-sm btn-outline-primary w-100',
            disabled: items.length >= 15,
            onclick: () => {
                pushHistory();
                items.push({
                    id: uid('mi'),
                    label: `Lien ${items.length + 1}`,
                    icon: 'link',
                    icon_url: '',
                    action_type: 'url',
                    action_target: 'https://',
                });
                state.previewDropdownId = item.id;
                renderCanvas();
                renderRightPanel();
            },
        }, [
            el('i', { className: 'bi bi-plus-lg me-1' }),
            document.createTextNode(`Ajouter un lien (${items.length}/15)`),
        ]));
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
                document.createTextNode('Cliquez sur un élément sur le plan pour le déplacer, redimensionner ou modifier son icône, son texte et son style.'),
            ]));
            return;
        }

        ensureContent(item);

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
                placeholder: DEFAULT_SYSTEM_TEXT[item.id] ? `Défaut : ${DEFAULT_SYSTEM_TEXT[item.id]}` : 'Texte personnalisé',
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

        // Icon picker & display mode for all buttons + system buttons
        renderIconControls(item, rightBody);

        // Content by type
        if (item.type === 'image') {
            rightBody.appendChild(field('URL image (http/https)', el('input', {
                type: 'url',
                className: 'form-control form-control-sm',
                value: item.content.url || '',
                placeholder: 'https://...',
                onchange: (e) => { pushHistory(); item.content.url = e.target.value; renderCanvas(); },
            })));
            rightBody.appendChild(field('Texte alternatif', el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: item.content.alt || '',
                onchange: (e) => { pushHistory(); item.content.alt = e.target.value; },
            })));
            rightBody.appendChild(field('Ajustement', el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => { pushHistory(); item.content.object_fit = e.target.value; renderCanvas(); },
            }, [
                el('option', { value: 'cover', textContent: 'Remplir (cover)', selected: item.content.object_fit !== 'contain' }),
                el('option', { value: 'contain', textContent: 'Ajuster (contain)', selected: item.content.object_fit === 'contain' }),
            ])));
        } else if (item.type === 'video') {
            rightBody.appendChild(field('URL YouTube ou MP4/WebM (https)', el('input', {
                type: 'url',
                className: 'form-control form-control-sm',
                value: item.content.url || '',
                placeholder: 'https://www.youtube.com/watch?v=...',
                onchange: (e) => { pushHistory(); item.content.url = e.target.value; renderCanvas(); },
            })));
        } else if (item.type === 'card') {
            rightBody.appendChild(field('Sous-titre', el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: item.content.subtitle || '',
                oninput: (e) => { item.content.subtitle = e.target.value; state.dirty = true; renderCanvas(); },
            })));
            rightBody.appendChild(field('Contenu texte (sans HTML)', el('textarea', {
                className: 'form-control form-control-sm',
                rows: '3',
                oninput: (e) => { item.content.body = e.target.value; state.dirty = true; },
            }, [document.createTextNode(item.content.body || '')])));
        } else if (item.type === 'button') {
            rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Action au clic' }));
            rightBody.appendChild(field('Action', el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => { pushHistory(); item.content.action_type = e.target.value; renderRightPanel(); },
            }, [
                el('option', { value: 'url', textContent: 'Ouvrir un lien externe', selected: item.content.action_type === 'url' }),
                el('option', { value: 'page', textContent: 'Ouvrir une page statique', selected: item.content.action_type === 'page' }),
                el('option', { value: 'home', textContent: 'Retour à l\'accueil', selected: item.content.action_type === 'home' }),
            ])));
            if (item.content.action_type === 'url') {
                rightBody.appendChild(field('URL cible (http/https)', el('input', {
                    type: 'url',
                    className: 'form-control form-control-sm',
                    value: item.content.action_target || '',
                    placeholder: 'https://...',
                    onchange: (e) => { pushHistory(); item.content.action_target = e.target.value; },
                })));
            } else if (item.content.action_type === 'page') {
                const pageSel = el('select', {
                    className: 'form-select form-select-sm',
                    onchange: (e) => { pushHistory(); item.content.action_target = e.target.value; renderLeftPanel(); },
                });
                (state.layout.custom_pages || []).forEach((p) => {
                    pageSel.appendChild(el('option', { value: p.id, textContent: p.title, selected: item.content.action_target === p.id }));
                });
                rightBody.appendChild(field('Page cible', pageSel));
            }
        } else if (item.type === 'dropdown') {
            renderDropdownEditor(item, rightBody);
        }

        // Visibility toggle
        if (item.hideable) {
            const check = el('input', {
                type: 'checkbox',
                className: 'form-check-input',
                id: 'cc-el-visible',
                checked: item.visible !== false,
                onchange: (e) => { pushHistory(); item.visible = e.target.checked; renderAll(); },
            });
            rightBody.appendChild(el('div', { className: 'form-check form-switch mt-1' }, [
                check,
                el('label', { className: 'form-check-label small', for: 'cc-el-visible', textContent: 'Visible dans le launcher' }),
            ]));
        }

        // Layout
        const vr = getVisualRect(item);
        const vp = currentVp();
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Disposition & précision' }));
        rightBody.appendChild(field('Mode de position', el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => {
                pushHistory();
                const nextMode = e.target.value;
                if (nextMode === 'free' && item.layout.mode !== 'free') {
                    item.layout.x = vr.x;
                    item.layout.y = vr.y;
                    item.layout.w = vr.w;
                    item.layout.h = vr.h;
                }
                item.layout.mode = nextMode;
                renderCanvas();
                renderRightPanel();
            },
        }, [
            el('option', { value: state.activePageId === 'home' || state.activePageId === 'login' ? 'default' : 'flow', textContent: 'Automatique (barre / grille)', selected: item.layout.mode !== 'free' }),
            el('option', { value: 'free', textContent: 'Libre (% responsive)', selected: item.layout.mode === 'free' }),
        ])));

        // Quick alignment buttons
        const switchToFree = () => {
            if (item.layout.mode !== 'free') {
                item.layout.x = vr.x;
                item.layout.y = vr.y;
                item.layout.w = vr.w;
                item.layout.h = vr.h;
                item.layout.mode = 'free';
            }
        };
        rightBody.appendChild(el('div', { className: 'cc-align-bar mb-1' }, [
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: 'Coller à gauche', onclick: () => { pushHistory(); switchToFree(); item.layout.x = 0; renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-start' })]),
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: 'Centrer horizontalement', onclick: () => { pushHistory(); switchToFree(); item.layout.x = clamp((100 - item.layout.w) / 2, 0, 97.5); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-center' })]),
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: 'Coller à droite', onclick: () => { pushHistory(); switchToFree(); item.layout.x = clamp(100 - item.layout.w, 0, 97.5); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-end' })]),
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: 'Coller en haut (sous barre)', onclick: () => { pushHistory(); switchToFree(); item.layout.y = clamp((26 / vp.h) * 100, 0, 97); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-top' })]),
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: 'Centrer verticalement', onclick: () => { pushHistory(); switchToFree(); item.layout.y = clamp((100 - item.layout.h) / 2, 0, 97); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-middle' })]),
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: 'Coller en bas', onclick: () => { pushHistory(); switchToFree(); item.layout.y = clamp(100 - item.layout.h, 0, 97); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-bottom' })]),
        ]));

        const numInput = (val, min, max, step, cb) => el('input', {
            type: 'number',
            className: 'form-control form-control-sm',
            min: String(min),
            max: String(max),
            step: String(step),
            value: String(Number(val).toFixed(step < 1 ? 1 : 0)),
            onchange: (e) => {
                pushHistory();
                cb(clamp(e.target.value, min, max));
                renderCanvas();
                renderRightPanel();
            },
        });

        rightBody.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
            field(`X (%) · ${Math.round((vr.x / 100) * vp.w)}px`, numInput(vr.x, 0, 97.5, 0.5, (v) => { switchToFree(); item.layout.x = v; })),
            field(`Y (%) · ${Math.round((vr.y / 100) * vp.h)}px`, numInput(vr.y, 0, 97, 0.5, (v) => { switchToFree(); item.layout.y = v; })),
            field(`Largeur (%) · ${Math.round((vr.w / 100) * vp.w)}px`, numInput(vr.w, 2.5, 100, 0.5, (v) => { switchToFree(); item.layout.w = v; })),
            field(`Hauteur (%) · ${Math.round((vr.h / 100) * vp.h)}px`, numInput(vr.h, 3, 100, 0.5, (v) => { switchToFree(); item.layout.h = v; })),
            field('Z-Index', numInput(item.layout.z || 5, 1, 100, 1, (v) => { item.layout.z = Math.round(v); })),
            field('Alignement', el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => { pushHistory(); item.layout.align = e.target.value; renderCanvas(); },
            }, [
                el('option', { value: 'left', textContent: 'Gauche', selected: item.layout.align === 'left' }),
                el('option', { value: 'center', textContent: 'Centre', selected: item.layout.align === 'center' }),
                el('option', { value: 'right', textContent: 'Droite', selected: item.layout.align === 'right' }),
            ])),
        ]));

        // Style
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Style visuel' }));
        rightBody.appendChild(colorField('Couleur de fond', item.style.bg, (v) => { pushHistory(); item.style.bg = v; renderCanvas(); }));
        rightBody.appendChild(colorField('Couleur de texte / icône', item.style.color, (v) => { pushHistory(); item.style.color = v; renderCanvas(); }));
        rightBody.appendChild(colorField('Couleur bordure', item.style.border_color, (v) => { pushHistory(); item.style.border_color = v; renderCanvas(); }));

        rightBody.appendChild(field('Police', el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => { pushHistory(); item.style.font_family = e.target.value; renderCanvas(); },
        }, [
            el('option', { value: '', textContent: 'Police globale', selected: !item.style.font_family }),
            ...ALLOWED_FONTS.map((f) => el('option', { value: f, textContent: f, selected: item.style.font_family === f })),
        ])));

        rightBody.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
            field('Taille texte (px)', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '10',
                max: '72',
                value: item.style.font_size ?? '',
                placeholder: 'auto',
                onchange: (e) => { pushHistory(); item.style.font_size = e.target.value === '' ? null : clamp(e.target.value, 10, 72); renderCanvas(); },
            })),
            field('Graisse', el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => { pushHistory(); item.style.font_weight = e.target.value; renderCanvas(); },
            }, [
                ['', 'Auto'],
                ['400', 'Normal (400)'],
                ['500', 'Médium (500)'],
                ['600', 'Semi-gras (600)'],
                ['700', 'Gras (700)'],
                ['800', 'Extra-gras (800)'],
            ].map(([val, lbl]) => el('option', { value: val, textContent: lbl, selected: (item.style.font_weight || '') === val })))),
            field('Arrondi (px)', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '0',
                max: '64',
                value: item.style.radius ?? '',
                placeholder: 'global',
                onchange: (e) => { pushHistory(); item.style.radius = e.target.value === '' ? null : clamp(e.target.value, 0, 64); renderCanvas(); },
            })),
            field('Bordure (px)', numInput(item.style.border_width || 0, 0, 12, 1, (v) => { item.style.border_width = Math.round(v); })),
            field('Marge int. (px)', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '0',
                max: '64',
                value: item.style.padding ?? '',
                placeholder: 'auto',
                onchange: (e) => { pushHistory(); item.style.padding = e.target.value === '' ? null : clamp(e.target.value, 0, 64); renderCanvas(); },
            })),
            field('Flou verre (px)', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '0',
                max: '32',
                value: item.style.blur ?? '',
                placeholder: 'global',
                onchange: (e) => { pushHistory(); item.style.blur = e.target.value === '' ? null : clamp(e.target.value, 0, 32); renderCanvas(); },
            })),
            field('Ombre', el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => { pushHistory(); item.style.shadow = e.target.value; renderCanvas(); },
            }, [
                ['', 'Auto'],
                ['none', 'Aucune'],
                ['soft', 'Douce'],
                ['strong', 'Forte'],
                ['glow', 'Halo accent'],
            ].map(([val, lbl]) => el('option', { value: val, textContent: lbl, selected: (item.style.shadow || '') === val })))),
            field('Opacité', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '0.1',
                max: '1',
                step: '0.05',
                value: String(item.style.opacity ?? 1),
                onchange: (e) => { pushHistory(); item.style.opacity = clamp(e.target.value, 0.1, 1); renderCanvas(); },
            })),
        ]));

        // Footer actions
        if (!item.protected) {
            rightBody.appendChild(el('div', { className: 'd-flex gap-2 mt-2' }, [
                el('button', {
                    type: 'button',
                    className: 'btn btn-sm btn-outline-secondary flex-fill',
                    onclick: () => {
                        pushHistory();
                        const clone = deepClone(item);
                        clone.id = uid('el');
                        clone.label = `${clone.label} (copie)`;
                        clone.layout.x = clamp(clone.layout.x + 2, 0, 95);
                        clone.layout.y = clamp(clone.layout.y + 2, 0, 95);
                        clone.layout.z = (clone.layout.z || 10) + 1;
                        getCurrentElements().push(clone);
                        state.selectedElementId = clone.id;
                        renderAll();
                    },
                }, [el('i', { className: 'bi bi-copy me-1' }), document.createTextNode('Dupliquer')]),
                el('button', {
                    type: 'button',
                    className: 'btn btn-sm btn-outline-danger flex-fill',
                    onclick: () => {
                        pushHistory();
                        const list = getCurrentElements();
                        const idx = list.findIndex((i) => i.id === item.id);
                        if (idx !== -1) list.splice(idx, 1);
                        state.selectedElementId = null;
                        state.previewDropdownId = null;
                        renderAll();
                    },
                }, [el('i', { className: 'bi bi-trash me-1' }), document.createTextNode('Supprimer')]),
            ]));
        } else {
            rightBody.appendChild(el('div', {
                className: 'alert alert-warning py-2 px-2 small mt-2 mb-0',
                textContent: 'Élément essentiel : vous pouvez modifier son texte, son icône, sa couleur et sa position, mais pas le supprimer.',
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
        rightBody.appendChild(field(`Icône par défaut (${ICON_LABELS[page.icon] || page.icon})`, iconPicker(page.icon || 'file-text', (chosen) => {
            pushHistory();
            page.icon = chosen === 'none' ? 'file-text' : chosen;
            renderLeftPanel();
            renderRightPanel();
        })));
        rightBody.appendChild(colorField('Couleur de fond', page.bg_color || '', (v) => { pushHistory(); page.bg_color = v; renderCanvas(); }));
        rightBody.appendChild(field('Image de fond (URL http/https)', el('input', {
            type: 'url',
            className: 'form-control form-control-sm',
            value: page.bg_image || '',
            placeholder: 'https://...',
            onchange: (e) => { pushHistory(); page.bg_image = e.target.value; renderCanvas(); },
        })));

        // Show buttons on Home that link to this page
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label mt-2', textContent: 'Boutons liés sur l\'accueil' }));
        const linked = findButtonsForPage(page.id);
        if (linked.length === 0) {
            rightBody.appendChild(el('p', { className: 'small text-muted mb-1', textContent: 'Aucun bouton ne pointe vers cette page pour le moment.' }));
        } else {
            linked.forEach(({ element: btn, via }) => {
                rightBody.appendChild(el('button', {
                    type: 'button',
                    className: 'btn btn-sm btn-outline-primary w-100 d-flex align-items-center justify-content-between',
                    onclick: () => {
                        state.activePageId = 'home';
                        state.selectedElementId = btn.id;
                        state.previewDropdownId = via === 'dropdown' ? btn.id : null;
                        state.rightTab = 'element';
                        syncRightTabs();
                        renderAll();
                    },
                }, [
                    el('span', { className: 'text-truncate', textContent: `${via === 'dropdown' ? 'Menu : ' : ''}${btn.label || btn.text || btn.id}` }),
                    el('i', { className: 'bi bi-pencil-square ms-1' }),
                ]));
            });
        }
        rightBody.appendChild(el('button', {
            type: 'button',
            className: 'btn btn-sm btn-outline-success w-100 mt-1',
            onclick: () => {
                pushHistory();
                const btn = createPageNavButtonOnHome(page);
                state.activePageId = 'home';
                state.selectedElementId = btn.id;
                state.rightTab = 'element';
                syncRightTabs();
                renderAll();
            },
        }, [
            el('i', { className: 'bi bi-plus-lg me-1' }),
            document.createTextNode('Créer un bouton vers cette page'),
        ]));
    }

    function renderThemeInspector() {
        const theme = state.layout.theme;
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Barre de navigation' }));
        rightBody.appendChild(field('Disposition de la barre', el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => {
                pushHistory();
                const nextPos = e.target.value;
                const prevPos = theme.sidebar_position || 'left';
                if (nextPos === 'none' && prevPos !== 'none') {
                    // Snapshot exact current visual positions of all home default elements before removing the bar
                    (state.layout.elements.home || []).forEach((item) => {
                        if (item.type === 'system' && item.layout.mode !== 'free') {
                            const r = computeDefaultRect(item.id, theme);
                            item.layout.x = r.x;
                            item.layout.y = r.y;
                            item.layout.w = r.w;
                            item.layout.h = r.h;
                            item.layout.mode = 'free';
                        }
                    });
                }
                theme.sidebar_position = nextPos;
                renderAll();
            },
        }, [
            el('option', { value: 'left', textContent: 'Barre à gauche', selected: (theme.sidebar_position || 'left') === 'left' }),
            el('option', { value: 'right', textContent: 'Barre à droite', selected: theme.sidebar_position === 'right' }),
            el('option', { value: 'top', textContent: 'Barre en haut', selected: theme.sidebar_position === 'top' }),
            el('option', { value: 'bottom', textContent: 'Barre en bas', selected: theme.sidebar_position === 'bottom' }),
            el('option', { value: 'none', textContent: 'Aucune (100% libre)', selected: theme.sidebar_position === 'none' }),
        ])));

        rightBody.appendChild(el('div', { className: 'd-flex gap-1 mb-2' }, [
            el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-primary flex-fill',
                title: 'Supprime la barre et rend chaque élément libre à sa position actuelle',
                onclick: () => {
                    pushHistory();
                    (state.layout.elements.home || []).forEach((item) => {
                        if (item.type === 'system' && item.layout.mode !== 'free') {
                            const r = computeDefaultRect(item.id, theme);
                            item.layout.x = r.x;
                            item.layout.y = r.y;
                            item.layout.w = r.w;
                            item.layout.h = r.h;
                            item.layout.mode = 'free';
                        }
                    });
                    theme.sidebar_position = 'none';
                    renderAll();
                    setStatus('Mode 100% libre activé : placez chaque élément où vous voulez.', 'success');
                },
            }, [document.createTextNode('Tout libérer')]),
            el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-secondary flex-fill',
                title: 'Réaligne les éléments système sur la barre',
                onclick: () => {
                    pushHistory();
                    if (theme.sidebar_position === 'none') theme.sidebar_position = 'left';
                    (state.layout.elements.home || []).forEach((item) => {
                        if (item.type === 'system') item.layout.mode = 'default';
                    });
                    renderAll();
                },
            }, [document.createTextNode('Réaligner')]),
        ]));

        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: 'Thème global du launcher' }));
        rightBody.appendChild(colorField('Couleur d\'accent', theme.accent_color, (v) => { pushHistory(); theme.accent_color = v || '#00bd7a'; renderCanvas(); }));
        rightBody.appendChild(colorField('Fond principal', theme.bg_color, (v) => { pushHistory(); theme.bg_color = v || '#0e1015'; renderCanvas(); }));
        rightBody.appendChild(field('Image de fond globale (URL)', el('input', {
            type: 'url',
            className: 'form-control form-control-sm',
            value: theme.bg_image || '',
            placeholder: 'https://...',
            onchange: (e) => { pushHistory(); theme.bg_image = e.target.value; renderCanvas(); },
        })));
        rightBody.appendChild(colorField('Fond des cartes', theme.card_bg, (v) => { pushHistory(); theme.card_bg = v || 'rgba(18, 20, 28, 0.78)'; renderCanvas(); }));
        rightBody.appendChild(colorField('Bordure des cartes', theme.card_border, (v) => { pushHistory(); theme.card_border = v || 'rgba(255, 255, 255, 0.1)'; renderCanvas(); }));
        rightBody.appendChild(colorField('Texte principal', theme.text_primary, (v) => { pushHistory(); theme.text_primary = v || '#f0f0f2'; renderCanvas(); }));
        rightBody.appendChild(colorField('Texte secondaire', theme.text_secondary, (v) => { pushHistory(); theme.text_secondary = v || '#a0a6b5'; renderCanvas(); }));
        rightBody.appendChild(colorField('Fond barre de navigation', theme.sidebar_bg, (v) => { pushHistory(); theme.sidebar_bg = v || 'rgba(14, 16, 22, 0.82)'; renderCanvas(); }));

        rightBody.appendChild(field('Police globale', el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => { pushHistory(); theme.font_family = e.target.value; renderCanvas(); },
        }, ALLOWED_FONTS.map((f) => el('option', { value: f, textContent: f, selected: theme.font_family === f })))));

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
            field('Épaisseur barre (px)', el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '48',
                max: '140',
                value: String(theme.sidebar_width ?? 72),
                onchange: (e) => { pushHistory(); theme.sidebar_width = clamp(e.target.value, 48, 140); renderCanvas(); },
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
            renderRightPanel();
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
            state.previewDropdownId = null;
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
                state.layout.explicit_nav = true;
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
                state.previewDropdownId = null;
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
                state.previewDropdownId = null;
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
