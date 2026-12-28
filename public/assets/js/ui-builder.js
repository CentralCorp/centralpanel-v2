/**
 * CentralCorp Canva-like No-Code Launcher UI Builder (v3)
 * - 100% localized via CONFIG.i18n (panel & Azuriom plugin lang files)
 * - True 1:1 WYSIWYG preview for Home, Login, Settings, and custom static pages
 * - Canva-style smart alignment guides, SVG icon picker, dropdown menus,
 *   optional advert banner & video blocks, splash settings, and Instances popover styling.
 * Zero innerHTML for user/preset data or SVGs.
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
    const I18N = CONFIG.i18n && typeof CONFIG.i18n === 'object' ? CONFIG.i18n : {};

    function tr(path, vars = {}) {
        const parts = String(path).split('.');
        let cur = I18N;
        for (const p of parts) {
            if (cur && typeof cur === 'object' && Object.prototype.hasOwnProperty.call(cur, p)) {
                cur = cur[p];
            } else {
                cur = null;
                break;
            }
        }
        let out = typeof cur === 'string' ? cur : parts[parts.length - 1];
        for (const [k, v] of Object.entries(vars)) {
            out = out.replaceAll(`:${k}`, String(v));
        }
        return out;
    }

    const VIEWPORTS = {
        compact: { w: 980, h: 552 },
        desktop: { w: 1280, h: 720 },
        large: { w: 1920, h: 1080 },
    };

    const FONT_STACKS = {
        Poppins: "'Poppins', system-ui, sans-serif",
        Inter: "'Inter', system-ui, sans-serif",
        Roboto: "'Roboto', system-ui, sans-serif",
        'Roboto Mono': "'Roboto Mono', monospace",
        Outfit: "'Outfit', system-ui, sans-serif",
        'Space Grotesk': "'Space Grotesk', system-ui, sans-serif",
        'Plus Jakarta Sans': "'Plus Jakarta Sans', system-ui, sans-serif",
        Montserrat: "'Montserrat', system-ui, sans-serif",
        'Open Sans': "'Open Sans', system-ui, sans-serif",
        Lato: "'Lato', system-ui, sans-serif",
        Nunito: "'Nunito', system-ui, sans-serif",
        Raleway: "'Raleway', system-ui, sans-serif",
        Sora: "'Sora', system-ui, sans-serif",
        Syne: "'Syne', system-ui, sans-serif",
        'DM Sans': "'DM Sans', system-ui, sans-serif",
        Urbanist: "'Urbanist', system-ui, sans-serif",
        Manrope: "'Manrope', system-ui, sans-serif",
        Lexend: "'Lexend', system-ui, sans-serif",
        Rubik: "'Rubik', system-ui, sans-serif",
        'Work Sans': "'Work Sans', system-ui, sans-serif",
        Ubuntu: "'Ubuntu', system-ui, sans-serif",
        'Fira Code': "'Fira Code', monospace",
        'JetBrains Mono': "'JetBrains Mono', monospace",
        Orbitron: "'Orbitron', system-ui, sans-serif",
        Oxanium: "'Oxanium', system-ui, sans-serif",
        Rajdhani: "'Rajdhani', system-ui, sans-serif",
        'Playfair Display': "'Playfair Display', Georgia, serif",
        Merriweather: "'Merriweather', Georgia, serif",
        'Bebas Neue': "'Bebas Neue', system-ui, sans-serif",
        'System UI': 'system-ui, -apple-system, sans-serif',
    };

    const CUSTOM_FONT_RE = /^[A-Za-z0-9 ]{2,48}$/;

    function sanitizeFontName(raw) {
        if (typeof raw !== 'string') return '';
        const clean = raw.trim().replace(/\s+/g, ' ');
        return CUSTOM_FONT_RE.test(clean) ? clean : '';
    }

    function googleFontUrl(fontName) {
        const familyParam = encodeURIComponent(fontName).replace(/%20/g, '+');
        return `https://fonts.googleapis.com/css2?family=${familyParam}:wght@400;500;600;700;800&display=swap`;
    }

    function loadGoogleFont(fontName) {
        const clean = sanitizeFontName(fontName);
        if (!clean || clean === 'System UI' || clean === 'Poppins') return;
        const key = clean.toLowerCase();
        if (!document.head.querySelector(`link[data-cc-gfont="${CSS.escape(key)}"]`)) {
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.dataset.ccGfont = key;
            link.href = googleFontUrl(clean);
            document.head.appendChild(link);
        }
    }

    function resolveFontStack(obj) {
        if (!obj || typeof obj !== 'object') return '';
        const custom = sanitizeFontName(obj.custom_font || '');
        if (custom) {
            loadGoogleFont(custom);
            const escaped = custom.replace(/["\\]/g, '');
            return `"${escaped}", "Poppins", sans-serif`;
        }
        if (obj.font_family && FONT_STACKS[obj.font_family]) {
            loadGoogleFont(obj.font_family);
            return FONT_STACKS[obj.font_family];
        }
        return '';
    }

    async function verifyGoogleFont(rawName) {
        const clean = sanitizeFontName(rawName);
        if (!clean) return { ok: false, reason: 'invalid', name: '' };
        if (clean === 'System UI' || clean === 'Poppins') return { ok: true, name: clean };
        const url = googleFontUrl(clean);
        try {
            const res = await fetch(url, { method: 'GET', mode: 'cors' });
            if (!res.ok) return { ok: false, reason: 'missing', name: clean };
            const css = await res.text();
            if (!css || !css.includes('@font-face')) return { ok: false, reason: 'missing', name: clean };
            loadGoogleFont(clean);
            if (document.fonts && typeof document.fonts.load === 'function') {
                try { await document.fonts.load(`16px "${clean}"`); } catch (_) { /* ignore */ }
            }
            return { ok: true, name: clean };
        } catch (_) {
            // Fallback: inject <link> directly if CORS fetch is blocked by proxy/browser
            loadGoogleFont(clean);
            return { ok: true, name: clean };
        }
    }

    const SHADOW_MAP = {
        '': '',
        none: 'none',
        soft: '0 8px 24px rgba(0, 0, 0, 0.28)',
        strong: '0 14px 38px rgba(0, 0, 0, 0.48)',
        glow: '0 0 22px rgba(0, 189, 122, 0.42)',
    };

    const DEFAULT_SYSTEM_ICONS = {
        instance_selector: 'layers',
        play_button: 'play',
        settings_button: 'settings',
        login_header: 'user',
        login_button: 'login',
        login_microsoft_section: 'microsoft',
        settings_accounts_tab: 'user',
        settings_ram_tab: 'terminal',
        settings_launch_tab: 'play',
        settings_mods_tab: 'layers',
        settings_skin_tab: 'tshirt',
        settings_lang_tab: 'globe',
        settings_save_tab: 'save',
        settings_add_account_btn: 'user',
        settings_launch_close: 'minus',
        settings_launch_close_all: 'x-circle',
        settings_launch_open: 'restore',
        settings_skin_dropzone: 'cloud-upload',
        settings_lang_selector: 'globe',
        settings_logs_tab: 'file-text',
        settings_logs_refresh_btn: 'refresh',
        settings_logs_send_btn: 'send',
    };

    const SYSTEM_BUTTON_IDS = new Set([
        'instance_selector',
        'play_button',
        'settings_button',
        'login_header',
        'login_button',
        'login_microsoft_section',
        'login_forgot_link',
        'login_register_link',
        'login_cancel_btn',
        'settings_accounts_tab',
        'settings_ram_tab',
        'settings_launch_tab',
        'settings_mods_tab',
        'settings_skin_tab',
        'settings_lang_tab',
        'settings_save_tab',
        'settings_add_account_btn',
        'settings_launch_close',
        'settings_launch_close_all',
        'settings_launch_open',
        'settings_skin_dropzone',
        'settings_lang_selector',
        'settings_logs_tab',
        'settings_logs_refresh_btn',
        'settings_logs_send_btn',
    ]);

    // System elements where a custom "Display text" input makes no sense (dynamic data or pure container)
    const NO_TEXT_INPUT_IDS = new Set([
        'player_avatar',
        'player_role',
        'player_money',
        'login_card',
        'login_azuriom_form',
        'settings_sidebar',
        'settings_accounts_panel',
        'settings_ram_slider',
        'settings_ram_stats',
        'settings_ram_panel',
        'settings_launch_options',
        'settings_launch_panel',
        'settings_mods_list',
        'settings_mods_panel',
        'settings_skin_viewer',
        'settings_capes_section',
        'settings_skin_panel',
        'settings_lang_panel',
    ]);

    const SYSTEM_PAGES = new Set(['home', 'login', 'settings']);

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
        save: { els: [['path', { d: 'M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z' }], ['polyline', { points: '17 21 17 13 7 13 7 21' }], ['polyline', { points: '7 3 7 8 15 8' }]] },
        tshirt: { els: [['path', { d: 'M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z' }]] },
        minus: { els: [['rect', { x: 4, y: 15, width: 16, height: 3, rx: 1.5, fill: 'currentColor', stroke: 'none' }]] },
        'x-circle': { els: [['circle', { cx: 12, cy: 12, r: 9.5 }], ['line', { x1: 15, y1: 9, x2: 9, y2: 15 }], ['line', { x1: 9, y1: 9, x2: 15, y2: 15 }]] },
        restore: { els: [['rect', { x: 4, y: 8, width: 12, height: 12, rx: 2 }], ['path', { d: 'M8 8V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2' }]] },
        upload: { els: [['path', { d: 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4' }], ['polyline', { points: '17 8 12 3 7 8' }], ['line', { x1: 12, y1: 3, x2: 12, y2: 15 }]] },
        'cloud-upload': { els: [['polyline', { points: '16 16 12 12 8 16' }], ['line', { x1: 12, y1: 12, x2: 12, y2: 21 }], ['path', { d: 'M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3' }]] },
        trash: { els: [['polyline', { points: '3 6 5 6 21 6' }], ['path', { d: 'M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6' }], ['path', { d: 'M10 11v6' }], ['path', { d: 'M14 11v6' }], ['path', { d: 'M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2' }]] },
        edit: { els: [['path', { d: 'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7' }], ['path', { d: 'M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z' }]] },
        plus: { els: [['line', { x1: 12, y1: 5, x2: 12, y2: 19 }], ['line', { x1: 5, y1: 12, x2: 19, y2: 12 }]] },
        'plus-circle': { els: [['circle', { cx: 12, cy: 12, r: 10 }], ['line', { x1: 12, y1: 8, x2: 12, y2: 16 }], ['line', { x1: 8, y1: 12, x2: 16, y2: 12 }]] },
        check: { els: [['polyline', { points: '20 6 9 17 4 12' }]] },
        'check-circle': { els: [['path', { d: 'M22 11.08V12a10 10 0 1 1-5.93-9.14' }], ['polyline', { points: '22 4 12 14.01 9 11.01' }]] },
        x: { els: [['line', { x1: 18, y1: 6, x2: 6, y2: 18 }], ['line', { x1: 6, y1: 6, x2: 18, y2: 18 }]] },
        'alert-triangle': { els: [['path', { d: 'M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z' }], ['line', { x1: 12, y1: 9, x2: 12, y2: 13 }], ['circle', { cx: 12, cy: 17, r: 0.7, fill: 'currentColor' }]] },
        'alert-circle': { els: [['circle', { cx: 12, cy: 12, r: 10 }], ['line', { x1: 12, y1: 8, x2: 12, y2: 12 }], ['circle', { cx: 12, cy: 16, r: 0.7, fill: 'currentColor' }]] },
        ban: { els: [['circle', { cx: 12, cy: 12, r: 10 }], ['line', { x1: 4.93, y1: 4.93, x2: 19.07, y2: 19.07 }]] },
        eye: { els: [['path', { d: 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z' }], ['circle', { cx: 12, cy: 12, r: 3 }]] },
        'eye-off': { els: [['path', { d: 'M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94' }], ['path', { d: 'M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19' }], ['line', { x1: 1, y1: 1, x2: 23, y2: 23 }]] },
        key: { els: [['path', { d: 'm21 2-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0 3 3L22 7l-3-3m-3.5 3.5L19 4' }]] },
        unlock: { els: [['rect', { x: 3, y: 11, width: 18, height: 11, rx: 2 }], ['path', { d: 'M7 11V7a5 5 0 0 1 9.9-1' }]] },
        'log-out': { els: [['path', { d: 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4' }], ['polyline', { points: '16 17 21 12 16 7' }], ['line', { x1: 21, y1: 12, x2: 9, y2: 12 }]] },
        search: { els: [['circle', { cx: 11, cy: 11, r: 8 }], ['line', { x1: 21, y1: 21, x2: 16.65, y2: 16.65 }]] },
        sliders: { els: [['line', { x1: 4, y1: 21, x2: 4, y2: 14 }], ['line', { x1: 4, y1: 10, x2: 4, y2: 3 }], ['line', { x1: 12, y1: 21, x2: 12, y2: 12 }], ['line', { x1: 12, y1: 8, x2: 12, y2: 3 }], ['line', { x1: 20, y1: 21, x2: 20, y2: 16 }], ['line', { x1: 20, y1: 12, x2: 20, y2: 3 }], ['line', { x1: 1, y1: 14, x2: 7, y2: 14 }], ['line', { x1: 9, y1: 8, x2: 15, y2: 8 }], ['line', { x1: 17, y1: 16, x2: 23, y2: 16 }]] },
        palette: { els: [['circle', { cx: 13.5, cy: 6.5, r: 0.7, fill: 'currentColor' }], ['circle', { cx: 17.5, cy: 10.5, r: 0.7, fill: 'currentColor' }], ['circle', { cx: 8.5, cy: 7.5, r: 0.7, fill: 'currentColor' }], ['circle', { cx: 6.5, cy: 12.5, r: 0.7, fill: 'currentColor' }], ['path', { d: 'M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z' }]] },
        brush: { els: [['path', { d: 'm9.06 11.9 8.07-8.06a2.85 2.85 0 1 1 4.03 4.03l-8.06 8.08' }], ['path', { d: 'M7.07 14.94c-1.66 0-3 1.35-3 3.02 0 1.33-2.5 1.52-2 2.02 1.08 1.1 2.49 2.02 4 2.02 2.2 0 4-1.8 4-4.04a3.01 3.01 0 0 0-3-3.02z' }]] },
        wand: { els: [['path', { d: 'm15 4-1 1 4 4 1-1a2.83 2.83 0 0 0-4-4z' }], ['path', { d: 'm13 6-9.5 9.5a2.12 2.12 0 0 0 3 3L16 9' }], ['path', { d: 'M5 3v4M3 5h4M19 15v4M17 17h4' }]] },
        zap: { els: [['polygon', { points: '13 2 3 14 12 14 11 22 21 10 12 10 13 2' }]] },
        flame: { els: [['path', { d: 'M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z' }]] },
        snowflake: { els: [['line', { x1: 2, y1: 12, x2: 22, y2: 12 }], ['line', { x1: 12, y1: 2, x2: 12, y2: 22 }], ['path', { d: 'm20 16-4-4 4-4' }], ['path', { d: 'm4 8 4 4-4 4' }], ['path', { d: 'm16 4-4 4-4-4' }], ['path', { d: 'm8 20 4-4 4 4' }]] },
        sun: { els: [['circle', { cx: 12, cy: 12, r: 5 }], ['line', { x1: 12, y1: 1, x2: 12, y2: 3 }], ['line', { x1: 12, y1: 21, x2: 12, y2: 23 }], ['line', { x1: 4.22, y1: 4.22, x2: 5.64, y2: 5.64 }], ['line', { x1: 18.36, y1: 18.36, x2: 19.78, y2: 19.78 }], ['line', { x1: 1, y1: 12, x2: 3, y2: 12 }], ['line', { x1: 21, y1: 12, x2: 23, y2: 12 }], ['line', { x1: 4.22, y1: 19.78, x2: 5.64, y2: 18.36 }], ['line', { x1: 18.36, y1: 5.64, x2: 19.78, y2: 4.22 }]] },
        moon: { els: [['path', { d: 'M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z' }]] },
        music: { els: [['path', { d: 'M9 18V5l12-2v13' }], ['circle', { cx: 6, cy: 18, r: 3 }], ['circle', { cx: 18, cy: 16, r: 3 }]] },
        headphones: { els: [['path', { d: 'M3 18v-6a9 9 0 0 1 18 0v6' }], ['path', { d: 'M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z' }]] },
        mic: { els: [['path', { d: 'M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z' }], ['path', { d: 'M19 10v2a7 7 0 0 1-14 0v-2' }], ['line', { x1: 12, y1: 19, x2: 12, y2: 23 }], ['line', { x1: 8, y1: 23, x2: 16, y2: 23 }]] },
        volume: { els: [['polygon', { points: '11 5 6 9 2 9 2 15 6 15 11 19 11 5' }], ['path', { d: 'M15.54 8.46a5 5 0 0 1 0 7.07' }], ['path', { d: 'M19.07 4.93a10 10 0 0 1 0 14.14' }]] },
        camera: { els: [['path', { d: 'M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z' }], ['circle', { cx: 12, cy: 13, r: 4 }]] },
        monitor: { els: [['rect', { x: 2, y: 3, width: 20, height: 14, rx: 2 }], ['line', { x1: 8, y1: 21, x2: 16, y2: 21 }], ['line', { x1: 12, y1: 17, x2: 12, y2: 21 }]] },
        smartphone: { els: [['rect', { x: 5, y: 2, width: 14, height: 20, rx: 2 }], ['line', { x1: 12, y1: 18, x2: 12.01, y2: 18 }]] },
        laptop: { els: [['path', { d: 'M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9' }], ['path', { d: 'M2 16h20l-1.5 3h-17z' }]] },
        cpu: { els: [['rect', { x: 4, y: 4, width: 16, height: 16, rx: 2 }], ['rect', { x: 9, y: 9, width: 6, height: 6 }], ['path', { d: 'M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3' }]] },
        'hard-drive': { els: [['line', { x1: 22, y1: 12, x2: 2, y2: 12 }], ['path', { d: 'M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z' }], ['circle', { cx: 6, cy: 16, r: 0.7, fill: 'currentColor' }], ['circle', { cx: 10, cy: 16, r: 0.7, fill: 'currentColor' }]] },
        database: { els: [['ellipse', { cx: 12, cy: 5, rx: 9, ry: 3 }], ['path', { d: 'M21 12c0 1.66-4 3-9 3s-9-1.34-9-3' }], ['path', { d: 'M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5' }]] },
        wifi: { els: [['path', { d: 'M5 12.55a11 11 0 0 1 14.08 0' }], ['path', { d: 'M1.42 9a16 16 0 0 1 21.16 0' }], ['path', { d: 'M8.53 16.11a6 6 0 0 1 6.95 0' }], ['circle', { cx: 12, cy: 20, r: 0.8, fill: 'currentColor' }]] },
        server: { els: [['rect', { x: 2, y: 2, width: 20, height: 8, rx: 2 }], ['rect', { x: 2, y: 14, width: 20, height: 8, rx: 2 }], ['circle', { cx: 6, cy: 6, r: 0.7, fill: 'currentColor' }], ['circle', { cx: 6, cy: 18, r: 0.7, fill: 'currentColor' }]] },
        package: { els: [['path', { d: 'm7.5 4.27 9 5.15' }], ['path', { d: 'M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z' }], ['path', { d: 'm3.3 7 8.7 5 8.7-5' }], ['path', { d: 'M12 22V12' }]] },
        box: { els: [['path', { d: 'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z' }], ['polyline', { points: '3.27 6.96 12 12.01 20.73 6.96' }], ['line', { x1: 12, y1: 22.08, x2: 12, y2: 12 }]] },
        archive: { els: [['polyline', { points: '21 8 21 21 3 21 3 8' }], ['rect', { x: 1, y: 3, width: 22, height: 5 }], ['line', { x1: 10, y1: 12, x2: 14, y2: 12 }]] },
        bookmark: { els: [['path', { d: 'm19 21-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z' }]] },
        flag: { els: [['path', { d: 'M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z' }], ['line', { x1: 4, y1: 22, x2: 4, y2: 15 }]] },
        tag: { els: [['path', { d: 'M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z' }], ['circle', { cx: 7, cy: 7, r: 0.8, fill: 'currentColor' }]] },
        award: { els: [['circle', { cx: 12, cy: 8, r: 6 }], ['path', { d: 'M15.477 12.89 17 22l-5-3-5 3 1.523-9.11' }]] },
        gem: { els: [['polygon', { points: '6 3 18 3 22 9 12 22 2 9 6 3' }], ['polyline', { points: '2 9 22 9' }], ['polyline', { points: '12 22 8 9 12 3 16 9 12 22' }]] },
        coins: { els: [['circle', { cx: 8, cy: 8, r: 6 }], ['path', { d: 'M18.09 10.37A6 6 0 1 1 10.34 18' }], ['path', { d: 'M7 6h1v4' }]] },
        rocket: { els: [['path', { d: 'M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z' }], ['path', { d: 'm12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z' }], ['path', { d: 'M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0' }], ['path', { d: 'M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5' }]] },
        gamepad: { els: [['rect', { x: 2, y: 6, width: 20, height: 12, rx: 2 }], ['path', { d: 'M6 12h4M8 10v4' }], ['circle', { cx: 15, cy: 13, r: 0.8, fill: 'currentColor' }], ['circle', { cx: 18, cy: 11, r: 0.8, fill: 'currentColor' }]] },
        dice: { els: [['rect', { x: 3, y: 3, width: 18, height: 18, rx: 2 }], ['circle', { cx: 8.5, cy: 8.5, r: 0.9, fill: 'currentColor' }], ['circle', { cx: 15.5, cy: 8.5, r: 0.9, fill: 'currentColor' }], ['circle', { cx: 12, cy: 12, r: 0.9, fill: 'currentColor' }], ['circle', { cx: 8.5, cy: 15.5, r: 0.9, fill: 'currentColor' }], ['circle', { cx: 15.5, cy: 15.5, r: 0.9, fill: 'currentColor' }]] },
        target: { els: [['circle', { cx: 12, cy: 12, r: 10 }], ['circle', { cx: 12, cy: 12, r: 6 }], ['circle', { cx: 12, cy: 12, r: 2 }]] },
        smile: { els: [['circle', { cx: 12, cy: 12, r: 10 }], ['path', { d: 'M8 14s1.5 2 4 2 4-2 4-2' }], ['circle', { cx: 9, cy: 9, r: 0.8, fill: 'currentColor' }], ['circle', { cx: 15, cy: 9, r: 0.8, fill: 'currentColor' }]] },
        'message-circle': { els: [['path', { d: 'M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z' }]] },
        share: { els: [['circle', { cx: 18, cy: 5, r: 3 }], ['circle', { cx: 6, cy: 12, r: 3 }], ['circle', { cx: 18, cy: 19, r: 3 }], ['line', { x1: 8.59, y1: 13.51, x2: 15.42, y2: 17.49 }], ['line', { x1: 15.41, y1: 6.51, x2: 8.59, y2: 10.49 }]] },
        copy: { els: [['rect', { x: 9, y: 9, width: 13, height: 13, rx: 2 }], ['path', { d: 'M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1' }]] },
        clock: { els: [['circle', { cx: 12, cy: 12, r: 10 }], ['polyline', { points: '12 6 12 12 16 14' }]] },
        hourglass: { els: [['path', { d: 'M5 22h14M5 2h14' }], ['path', { d: 'M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22' }], ['path', { d: 'M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2' }]] },
        power: { els: [['path', { d: 'M18.36 6.64a9 9 0 1 1-12.73 0' }], ['line', { x1: 12, y1: 2, x2: 12, y2: 12 }]] },
        pause: { els: [['rect', { x: 6, y: 4, width: 4, height: 16 }], ['rect', { x: 14, y: 4, width: 4, height: 16 }]] },
        'chevron-up': { els: [['polyline', { points: '18 15 12 9 6 15' }]] },
        'chevron-left': { els: [['polyline', { points: '15 18 9 12 15 6' }]] },
        'chevron-right': { els: [['polyline', { points: '9 18 15 12 9 6' }]] },
        'arrow-left': { els: [['line', { x1: 19, y1: 12, x2: 5, y2: 12 }], ['polyline', { points: '12 19 5 12 12 5' }]] },
        'arrow-right': { els: [['line', { x1: 5, y1: 12, x2: 19, y2: 12 }], ['polyline', { points: '12 5 19 12 12 19' }]] },
        'arrow-up': { els: [['line', { x1: 12, y1: 19, x2: 12, y2: 5 }], ['polyline', { points: '5 12 12 5 19 12' }]] },
        'arrow-down': { els: [['line', { x1: 12, y1: 5, x2: 12, y2: 19 }], ['polyline', { points: '19 12 12 19 5 12' }]] },
        list: { els: [['line', { x1: 8, y1: 6, x2: 21, y2: 6 }], ['line', { x1: 8, y1: 12, x2: 21, y2: 12 }], ['line', { x1: 8, y1: 18, x2: 21, y2: 18 }], ['circle', { cx: 3.5, cy: 6, r: 0.7, fill: 'currentColor' }], ['circle', { cx: 3.5, cy: 12, r: 0.7, fill: 'currentColor' }], ['circle', { cx: 3.5, cy: 18, r: 0.7, fill: 'currentColor' }]] },
        grid: { els: [['rect', { x: 3, y: 3, width: 7, height: 7 }], ['rect', { x: 14, y: 3, width: 7, height: 7 }], ['rect', { x: 14, y: 14, width: 7, height: 7 }], ['rect', { x: 3, y: 14, width: 7, height: 7 }]] },
        layout: { els: [['rect', { x: 3, y: 3, width: 18, height: 18, rx: 2 }], ['line', { x1: 3, y1: 9, x2: 21, y2: 9 }], ['line', { x1: 9, y1: 21, x2: 9, y2: 9 }]] },
        youtube: { fill: true, els: [['path', { d: 'M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z' }]] },
        twitch: { els: [['path', { d: 'M21 2H3v16h5v4l4-4h5l4-4V2z' }], ['line', { x1: 11, y1: 7, x2: 11, y2: 11 }], ['line', { x1: 16, y1: 7, x2: 16, y2: 11 }]] },
        github: { fill: true, els: [['path', { d: 'M12 .5C5.73.5.5 5.73.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.55 0-.27-.01-1.17-.02-2.12-3.2.7-3.87-1.36-3.87-1.36-.52-1.33-1.28-1.69-1.28-1.69-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.68 0-1.25.45-2.28 1.19-3.08-.12-.29-.52-1.46.11-3.04 0 0 .97-.31 3.17 1.18a11.1 11.1 0 0 1 5.77 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.58.23 2.75.11 3.04.74.8 1.19 1.83 1.19 3.08 0 4.41-2.69 5.39-5.25 5.67.41.36.78 1.06.78 2.13 0 1.54-.01 2.78-.01 3.16 0 .31.21.67.8.55C20.21 21.39 23.5 17.08 23.5 12 23.5 5.73 18.27.5 12 .5z' }]] },
    };

    const CORE_ICON_SET = new Set(Object.keys(SVG_ICONS));
    let LUCIDE_CATEGORIES = [['core', Object.keys(SVG_ICONS)]];
    let LUCIDE_LOADED = false;
    const ICON_CATEGORY_MAP = new Map();
    Object.keys(SVG_ICONS).forEach((k) => ICON_CATEGORY_MAP.set(k, ['core']));

    if (CONFIG.lucideIconsUrl) {
        import(CONFIG.lucideIconsUrl)
            .then((mod) => {
                if (mod && mod.LUCIDE_ICONS && typeof mod.LUCIDE_ICONS === 'object') {
                    // Preserve exact core geometry/fills while adding every Lucide icon
                    const merged = { ...mod.LUCIDE_ICONS };
                    CORE_ICON_SET.forEach((k) => { merged[k] = SVG_ICONS[k]; });
                    Object.assign(SVG_ICONS, merged);
                }
                if (mod && Array.isArray(mod.LUCIDE_CATEGORIES)) {
                    LUCIDE_CATEGORIES = mod.LUCIDE_CATEGORIES;
                    ICON_CATEGORY_MAP.clear();
                    LUCIDE_CATEGORIES.forEach(([catId, names]) => {
                        (names || []).forEach((n) => {
                            if (!ICON_CATEGORY_MAP.has(n)) ICON_CATEGORY_MAP.set(n, []);
                            ICON_CATEGORY_MAP.get(n).push(catId);
                        });
                    });
                }
                LUCIDE_LOADED = true;
                document.dispatchEvent(new CustomEvent('cc-lucide-loaded'));
            })
            .catch(() => {
                // Keep core offline icons silently if module cannot be fetched
            });
    }

    function systemLabel(item) {
        if (item.id === '__page_header__' || item.id === '__page_back__') {
            return tr(`elements.${item.id}`) !== item.id ? tr(`elements.${item.id}`) : (item.label || item.id);
        }
        if (item.id === 'home_navbar' && (!item.label || item.label === 'Barre de navigation' || item.label === 'Navigation bar')) {
            return tr('elements.home_navbar') !== 'home_navbar' ? tr('elements.home_navbar') : item.label;
        }
        if (item.type === 'system') {
            return tr(`elements.${item.id}`) !== item.id ? tr(`elements.${item.id}`) : (item.label || item.id);
        }
        return item.label || tr(`types.${item.type}`) || item.type;
    }

    function iconCatLabel(catId) {
        if (catId === 'all') return tr('labels.icon_all');
        const translated = tr(`icon_cats.${catId}`);
        if (translated !== catId) return translated;
        return String(catId || '').replace(/-/g, ' ').replace(/\b\w/g, (ch) => ch.toUpperCase());
    }

    function iconLabel(ic) {
        const key = `icons.${ic}`;
        const translated = tr(key);
        if (translated !== ic && translated !== key) return translated;
        return String(ic || '').replace(/-/g, ' ').replace(/\b\w/g, (ch) => ch.toUpperCase());
    }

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

    function ensurePopover(item) {
        const c = item.content || {};
        if (!c.popover || typeof c.popover !== 'object') {
            c.popover = {
                header_text: '',
                width: 290,
                bg: '',
                border_color: '',
                radius: null,
                card_bg: '',
                card_border: '',
                active_bg: '',
                active_border: '',
                icon_bg: '',
                pill_bg: '',
                pill_color: '',
                dot_color: '',
                title_color: '',
                show_header: true,
                show_icon: true,
                show_desc: true,
                show_version: true,
                show_loader: true,
                show_dot: true,
            };
        }
        return c.popover;
    }

    function ensureContent(item) {
        if (!item.content || typeof item.content !== 'object') {
            item.content = {};
        }
        if (item.content.icon === undefined) item.content.icon = DEFAULT_SYSTEM_ICONS[item.id] || '';
        if (item.content.icon_url === undefined) item.content.icon_url = '';
        if (item.content.icon_mode === undefined) item.content.icon_mode = 'default';
        if (item.content.tooltip === undefined) item.content.tooltip = '';
        if (item.content.scroll === undefined) item.content.scroll = true;
        if (item.content.scroll_speed === undefined) item.content.scroll_speed = 18;
        if (item.content.menu_dir === undefined) item.content.menu_dir = 'auto';
        if (!Array.isArray(item.content.menu_items)) item.content.menu_items = [];
        if (item.id === 'instance_selector') ensurePopover(item);
        return item.content;
    }

    const LAUNCHER_STRING_DEFAULTS = {
        fr: {
            connect: 'Connectez vous',
            username: 'Pseudo',
            password: 'Mot de passe',
            login_btn: 'Se connecter',
            or_divider: 'OU',
            microsoft_login: 'Se connecter avec Microsoft',
            continue_with_microsoft: 'Continuer avec Microsoft',
            microsoft_auth_subtitle: 'Connectez-vous avec votre compte officiel Minecraft / Xbox Game Pass.',
            forgot_password: 'Mot de passe oublié ?',
            no_account: 'Pas de compte ?',
            cancel: 'Annuler',
            play: 'Jouer',
            settings: 'Paramètres',
            instances: 'Instances',
            select_instance: 'Sélectionner une instance',
            accounts: 'Comptes',
            add_account: 'Ajouter un compte',
            ram_settings: 'RAM',
            ram_detailed_info: 'Définition de la RAM allouée à votre jeu, une quantité plus importante augmentera les performances de votre jeu.\n A noter qu\'il faut éviter de mettre une trop grande quantité sinon cela peut provoquer des pertes de performances sur vos autres applications.\n\n**- RAM Maximale :** Indique la quantité totale de RAM allouée à votre jeu. Il est recommandé de ne pas dépasser 50% de la quantité totale de RAM présente sur votre PC afin qu\'il puisse fonctionner correctement. Si votre ordinateur a plus de 8Go de RAM, nous vous recommandons d\'allouer 3Go. Si votre ordinateur a 4Go ou moins, n\'allouez pas plus de 2Go.\n\n**- RAM Minimale :** Indique la quantité minimale de RAM allouée au démarrage de votre jeu. Il est recommandé de ne pas mettre plus de 3Go pour cette valeur. La valeur typique est de 1Go.',
            total_ram: 'RAM Totale',
            free_ram: 'RAM Disponible',
            ram_unit: 'Go',
            launcher_loading: 'Lancement',
            close_launcher: 'Fermer le launcher après le démarrage du jeu.',
            close_all: 'Fermer le jeu si le launcher est fermé.',
            open_launcher: 'Garder le launcher ouvert après le démarrage du jeu.',
            optional_mods: 'Mods',
            mods_detailed_info: 'Explications : Les mods présents dans cette fenêtre sont dits "optionnels", ce qui veut dire qu\'ils ne sont pas obligatoires pour vous connecter au serveur et que vous pouvez choisir de lancer votre jeu avec ou non. Lorsque la case est cochée, cela signifie que le mod sera bien lancé avec le jeu. Sinon, cela veut dire qu\'il est désactivé et que ce mod ne sera pas lancé avec le reste de votre jeu.\n\nSi un mod est marqué comme "recommandé", cela signifie que les développeurs pensent qu\'il est mieux pour votre expérience de jeu que vous le possédiez. Faites défiler la liste pour voir tous les mods optionnels disponibles.',
            no_optional_mods: 'Aucun mod optionnel configuré pour cette instance.',
            recommended: 'Recommandé',
            skin: 'Skin',
            skin_of: 'Skin de',
            skin_drag_rotate: 'Glissez pour pivoter l\'aperçu 3D',
            skin_model_classic: 'Classique (4px)',
            skin_model_slim: 'Fin / Alex (3px)',
            dropzone_drag: 'Glissez votre skin ici',
            dropzone_click: 'ou cliquez pour choisir',
            dropzone_requirements: 'PNG • 64x64 pixels',
            official_capes: 'Capes officielles',
            language: 'Langue',
            language_desc: 'Choisissez la langue du launcher (automatique selon votre PC par défaut).',
            save: 'Sauvegarder',
            welcome_message: 'Bienvenue dans le launcher CentralCorp',
            developed_by: 'Développé par CentralCorp',
            checking_updates: 'Recherche de mise à jour',
            maintenance_active: 'Maintenance en cours.',
        },
        en: {
            connect: 'Connect',
            username: 'Username',
            password: 'Password',
            login_btn: 'Sign in',
            or_divider: 'OR',
            microsoft_login: 'Sign in with Microsoft',
            continue_with_microsoft: 'Continue with Microsoft',
            microsoft_auth_subtitle: 'Sign in with your official Minecraft / Xbox Game Pass account.',
            forgot_password: 'Forgot password?',
            no_account: 'No account?',
            cancel: 'Cancel',
            play: 'Play',
            settings: 'Settings',
            instances: 'Instances',
            select_instance: 'Select an instance',
            accounts: 'Accounts',
            add_account: 'Add an account',
            ram_settings: 'RAM',
            ram_detailed_info: 'Definition of the RAM allocated to your game. Allocating more RAM can improve your game\'s performance.\n Note that allocating too much RAM can cause performance issues for your other applications.\n\n**- Maximum RAM:** Indicates the total amount of RAM allocated to your game. It is recommended not to exceed 50% of the total RAM available on your PC to ensure proper functioning. If your computer has more than 8GB of RAM, we recommend allocating 3GB. If your computer has 4GB or less, do not allocate more than 2GB.\n\n**- Minimum RAM:** Indicates the minimum amount of RAM allocated when starting your game. It is recommended not to allocate more than 3GB for this value. The typical value is 1GB.',
            total_ram: 'Total RAM',
            free_ram: 'Free RAM',
            ram_unit: 'GB',
            launcher_loading: 'Launch',
            close_launcher: 'Close the launcher after the game starts.',
            close_all: 'Close the game if the launcher is closed.',
            open_launcher: 'Keep the launcher open after the game starts.',
            optional_mods: 'Optional Mods',
            mods_detailed_info: 'Explanation: The mods listed in this window are considered "optional," meaning they are not required to connect to the server, and you can choose to launch your game with or without them. When the box is checked, it means the mod will be launched with the game. Otherwise, it means the mod is disabled and will not be launched with the rest of your game.\n\nIf a mod is marked as "recommended," it means the developers believe it is better for your gaming experience to have it. Scroll through the list to see all the optional mods available.',
            no_optional_mods: 'No optional mods configured for this instance.',
            recommended: 'Recommended',
            skin: 'Skin',
            skin_of: 'Skin of',
            skin_drag_rotate: 'Drag to rotate 3D preview',
            skin_model_classic: 'Classic (4px)',
            skin_model_slim: 'Slim / Alex (3px)',
            dropzone_drag: 'Drop your skin here',
            dropzone_click: 'or click to choose',
            dropzone_requirements: 'PNG • 64x64 pixels',
            official_capes: 'Official Capes',
            language: 'Language',
            language_desc: 'Choose the launcher language (automatic from your PC by default).',
            save: 'Save',
            welcome_message: 'Welcome to the CentralCorp Launcher',
            developed_by: 'Developed by CentralCorp',
            checking_updates: 'Checking for updates',
            maintenance_active: 'Maintenance in progress.',
        },
    };

    const MULTILINE_RICH_KEYS = new Set([
        'ram_detailed_info',
        'mods_detailed_info',
        'ram_info',
        'mods_info',
        'language_desc',
        'microsoft_auth_subtitle',
        'no_optional_mods',
    ]);

    function appendSafeRichText(container, raw) {
        if (!container) return;
        container.textContent = '';
        const src = String(raw ?? '')
            .replace(/<br\s*\/?>/gi, '\n')
            .replace(/<\/?(?:b|strong)>/gi, '**')
            .replace(/<\/?(?:i|em)>/gi, '*')
            .replace(/<\/?u>/gi, '__')
            .replace(/<\/?(?:s|del|strike)>/gi, '~~')
            .replace(/<[^>]*>/g, '');

        const lines = src.split('\n');
        const tokenRe = /(\*\*[^*\n]+\*\*|__[^_\n]+__|~~[^~\n]+~~|\*[^*\n]+\*)/g;

        lines.forEach((line, lineIdx) => {
            if (lineIdx > 0) container.appendChild(document.createElement('br'));
            let last = 0;
            let match;
            tokenRe.lastIndex = 0;
            while ((match = tokenRe.exec(line)) !== null) {
                if (match.index > last) {
                    container.appendChild(document.createTextNode(line.slice(last, match.index)));
                }
                const tok = match[0];
                let node;
                if (tok.startsWith('**') && tok.endsWith('**')) {
                    node = document.createElement('strong');
                    node.textContent = tok.slice(2, -2);
                } else if (tok.startsWith('__') && tok.endsWith('__')) {
                    node = document.createElement('u');
                    node.textContent = tok.slice(2, -2);
                } else if (tok.startsWith('~~') && tok.endsWith('~~')) {
                    node = document.createElement('s');
                    node.textContent = tok.slice(2, -2);
                } else {
                    node = document.createElement('em');
                    node.textContent = tok.slice(1, -1);
                }
                container.appendChild(node);
                last = match.index + tok.length;
            }
            if (last < line.length) {
                container.appendChild(document.createTextNode(line.slice(last)));
            }
        });
    }

    function createUserDeleteSvg(sizePx) {
        const NS = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', String(sizePx));
        svg.setAttribute('height', String(sizePx));
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        const add = (tag, attrs) => {
            const n = document.createElementNS(NS, tag);
            Object.entries(attrs).forEach(([k, v]) => n.setAttribute(k, String(v)));
            svg.appendChild(n);
        };
        add('path', { d: 'M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2' });
        add('circle', { cx: 8.5, cy: 7, r: 4 });
        add('line', { x1: 18, y1: 8, x2: 23, y2: 13 });
        add('line', { x1: 23, y1: 8, x2: 18, y2: 13 });
        return svg;
    }

    function createRichTextareaField(value, placeholder, rows, onInput) {
        const ta = el('textarea', {
            className: 'form-control form-control-sm',
            rows: String(rows || 5),
            placeholder: placeholder || '',
            style: { resize: 'vertical', fontFamily: 'inherit', fontSize: '0.8rem', lineHeight: '1.45' },
            oninput: (e) => onInput(e.target.value),
        }, [document.createTextNode(value || '')]);

        const wrapSelection = (before, after, insertIfEmpty) => {
            const start = ta.selectionStart ?? ta.value.length;
            const end = ta.selectionEnd ?? ta.value.length;
            const selected = ta.value.slice(start, end) || insertIfEmpty || '';
            const next = ta.value.slice(0, start) + before + selected + after + ta.value.slice(end);
            ta.value = next;
            ta.focus();
            ta.setSelectionRange(start + before.length, start + before.length + selected.length);
            onInput(ta.value);
        };

        const mkBtn = (label, title, styleObj, onclick) => el('button', {
            type: 'button',
            className: 'btn btn-sm btn-outline-secondary py-0 px-2',
            title,
            style: { fontSize: '0.72rem', lineHeight: '1.5', ...styleObj },
            textContent: label,
            onclick,
        });

        const toolbar = el('div', { className: 'd-flex flex-wrap gap-1 mb-1' }, [
            mkBtn('B', tr('rich.bold'), { fontWeight: '800' }, () => wrapSelection('**', '**', 'text')),
            mkBtn('I', tr('rich.italic'), { fontStyle: 'italic' }, () => wrapSelection('*', '*', 'text')),
            mkBtn('U', tr('rich.underline'), { textDecoration: 'underline' }, () => wrapSelection('__', '__', 'text')),
            mkBtn('S', tr('rich.strike'), { textDecoration: 'line-through' }, () => wrapSelection('~~', '~~', 'text')),
            mkBtn('•', tr('rich.bullet'), {}, () => wrapSelection('\n- ', '', 'item')),
            mkBtn('↵', tr('rich.newline'), {}, () => wrapSelection('\n', '', '')),
        ]);

        return el('div', {}, [toolbar, ta]);
    }

    const LAUNCHER_STRING_GROUPS = [
        { get title() { return tr('string_groups.login'); }, keys: ['connect', 'username', 'password', 'login_btn', 'or_divider', 'microsoft_login', 'continue_with_microsoft', 'microsoft_auth_subtitle', 'forgot_password', 'no_account', 'cancel'] },
        { get title() { return tr('string_groups.home_splash'); }, keys: ['play', 'settings', 'instances', 'select_instance', 'maintenance_active', 'welcome_message', 'developed_by', 'checking_updates'] },
        { get title() { return tr('string_groups.settings_tabs'); }, keys: ['accounts', 'ram_settings', 'launcher_loading', 'optional_mods', 'skin', 'language', 'save'] },
        { get title() { return tr('string_groups.settings_accounts'); }, keys: ['add_account'] },
        { get title() { return tr('string_groups.settings_ram'); }, keys: ['ram_detailed_info', 'total_ram', 'free_ram', 'ram_unit'] },
        { get title() { return tr('string_groups.settings_launch'); }, keys: ['close_launcher', 'close_all', 'open_launcher'] },
        { get title() { return tr('string_groups.settings_mods'); }, keys: ['mods_detailed_info', 'no_optional_mods', 'recommended'] },
        { get title() { return tr('string_groups.settings_skin'); }, keys: ['skin_of', 'skin_drag_rotate', 'skin_model_classic', 'skin_model_slim', 'dropzone_drag', 'dropzone_click', 'dropzone_requirements', 'official_capes'] },
        { get title() { return tr('string_groups.settings_language'); }, keys: ['language_desc'] },
    ];

    function activePreviewLang() {
        const raw = String(state.editLang || (state.layout?.default_language !== 'auto' ? state.layout?.default_language : '') || CONFIG.locale || 'en').toLowerCase();
        return raw || 'en';
    }

    function lStr(key) {
        const lang = activePreviewLang();
        const short = lang.split('-')[0];
        const map = state.layout?.launcher_strings;
        if (map && typeof map === 'object') {
            if (map[lang] && typeof map[lang][key] === 'string' && map[lang][key].trim()) return map[lang][key];
            if (map[short] && typeof map[short][key] === 'string' && map[short][key].trim()) return map[short][key];
        }
        const dict = LAUNCHER_STRING_DEFAULTS[short] || LAUNCHER_STRING_DEFAULTS.en;
        return dict[key] || LAUNCHER_STRING_DEFAULTS.en[key] || key;
    }

    function createPixelAvatarSvg(sizePx) {
        const NS = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('viewBox', '0 0 8 8');
        svg.setAttribute('width', String(sizePx));
        svg.setAttribute('height', String(sizePx));
        svg.style.borderRadius = `${Math.max(4, Math.round(sizePx * 0.2))}px`;
        svg.style.flexShrink = '0';
        const addRect = (x, y, w, h, fill) => {
            const r = document.createElementNS(NS, 'rect');
            r.setAttribute('x', String(x)); r.setAttribute('y', String(y));
            r.setAttribute('width', String(w)); r.setAttribute('height', String(h));
            r.setAttribute('fill', fill);
            svg.appendChild(r);
        };
        addRect(0, 0, 8, 8, '#c69c6d');
        addRect(0, 0, 8, 2, '#4a321f');
        addRect(0, 2, 1, 1, '#4a321f');
        addRect(7, 2, 1, 1, '#4a321f');
        addRect(1, 3, 6, 1, '#111111');
        addRect(0, 3, 1, 1, '#333333');
        addRect(7, 3, 1, 1, '#333333');
        addRect(2, 5, 4, 3, '#6b492c');
        addRect(3, 5, 2, 1, '#d9b38c');
        return svg;
    }

    function createSteveBodySvg(heightPx) {
        const NS = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('viewBox', '0 0 16 32');
        svg.setAttribute('height', String(heightPx));
        svg.style.filter = 'drop-shadow(0 8px 16px rgba(0,0,0,0.45))';
        const addRect = (x, y, w, h, fill) => {
            const r = document.createElementNS(NS, 'rect');
            r.setAttribute('x', String(x)); r.setAttribute('y', String(y));
            r.setAttribute('width', String(w)); r.setAttribute('height', String(h));
            r.setAttribute('fill', fill);
            svg.appendChild(r);
        };
        // Head
        addRect(4, 0, 8, 8, '#c69c6d');
        addRect(4, 0, 8, 2, '#4a321f');
        addRect(5, 3, 6, 1.5, '#111111');
        addRect(6, 5, 4, 3, '#6b492c');
        addRect(7, 5, 2, 1, '#d9b38c');
        // Torso & jacket
        addRect(4, 8, 8, 12, '#e5e7eb');
        addRect(4, 8, 3, 12, '#2d2d30');
        addRect(9, 8, 3, 12, '#2d2d30');
        // Arms
        addRect(0, 8, 4, 12, '#35353a');
        addRect(0, 18, 4, 2, '#c69c6d');
        addRect(12, 8, 4, 12, '#35353a');
        addRect(12, 18, 4, 2, '#c69c6d');
        // Legs
        addRect(4, 20, 4, 10, '#2563eb');
        addRect(8, 20, 4, 10, '#1d4ed8');
        addRect(4, 30, 4, 2, '#52525b');
        addRect(8, 30, 4, 2, '#52525b');
        return svg;
    }

    const DEFAULT_SYSTEM_MOCK_TEXT = {
        play_button: () => lStr('play'),
        settings_button: () => lStr('settings'),
        instance_selector: () => lStr('instances'),
        login_header: () => lStr('connect'),
        login_button: () => lStr('login_btn'),
        login_microsoft_desc: () => lStr('microsoft_auth_subtitle'),
        login_microsoft_section: () => (state.previewAuthMode === 'microsoft' ? lStr('microsoft_login') : lStr('continue_with_microsoft')),
        settings_accounts_tab: () => lStr('accounts'),
        settings_ram_tab: () => lStr('ram_settings'),
        settings_launch_tab: () => lStr('launcher_loading'),
        settings_mods_tab: () => lStr('optional_mods'),
        settings_skin_tab: () => lStr('skin'),
        settings_lang_tab: () => lStr('language'),
        settings_logs_tab: () => lStr('logs'),
        settings_save_tab: () => lStr('save'),
        settings_add_account_btn: () => lStr('add_account'),
        login_forgot_link: () => lStr('forgot_password'),
        login_register_link: () => lStr('no_account'),
        login_cancel_btn: () => lStr('cancel'),
        settings_ram_title: () => lStr('ram_settings'),
        settings_ram_info: () => lStr('ram_detailed_info'),
        settings_launch_title: () => lStr('launcher_loading'),
        settings_mods_title: () => lStr('optional_mods'),
        settings_mods_info: () => lStr('mods_detailed_info'),
        settings_skin_title: () => `${lStr('skin_of')} Riptiaz`,
        settings_skin_dropzone: () => lStr('dropzone_drag'),
        settings_lang_title: () => lStr('language'),
        settings_lang_selector: () => lStr('language_desc'),
        settings_logs_title: () => lStr('logs_title'),
        settings_logs_info: () => lStr('logs_info'),
        settings_logs_refresh_btn: () => lStr('logs_refresh'),
        settings_logs_send_btn: () => lStr('logs_send'),
        login_username_field: () => lStr('username'),
        login_password_field: () => lStr('password'),
        login_auth_divider: () => lStr('or_divider'),
        settings_launch_close: () => lStr('close_launcher'),
        settings_launch_close_all: () => lStr('close_all'),
        settings_launch_open: () => lStr('open_launcher'),
    };

    const SETTINGS_CATEGORIES = ['accounts', 'ram', 'launch', 'mods', 'skin', 'lang', 'logs'];
    const SETTINGS_CAT_MAP = {
        settings_add_account_btn: 'accounts',
        settings_accounts_panel: 'accounts',
        settings_ram_title: 'ram',
        settings_ram_info: 'ram',
        settings_ram_slider: 'ram',
        settings_ram_stats: 'ram',
        settings_ram_panel: 'ram',
        settings_launch_title: 'launch',
        settings_launch_options: 'launch',
        settings_launch_close: 'launch',
        settings_launch_close_all: 'launch',
        settings_launch_open: 'launch',
        settings_launch_panel: 'launch',
        settings_mods_title: 'mods',
        settings_mods_info: 'mods',
        settings_mods_list: 'mods',
        settings_mods_panel: 'mods',
        settings_skin_title: 'skin',
        settings_skin_viewer: 'skin',
        settings_skin_dropzone: 'skin',
        settings_capes_section: 'skin',
        settings_skin_panel: 'skin',
        settings_lang_title: 'lang',
        settings_lang_selector: 'lang',
        settings_lang_panel: 'lang',
        settings_logs_title: 'logs',
        settings_logs_info: 'logs',
        settings_logs_viewer: 'logs',
        settings_logs_refresh_btn: 'logs',
        settings_logs_send_btn: 'logs',
        settings_logs_report_id: 'logs',
        settings_logs_panel: 'logs',
    };

    const state = {
        layout: deepClone(CONFIG.layout || {}),
        activePageId: 'home',
        selectedElementId: null,
        leftTab: 'pages',
        rightTab: 'element',
        showGrid: true,
        snapToGrid: true,
        showGuides: true,
        viewport: 'desktop',
        previewDropdownId: null,
        previewPopover: false,
        previewAuthMode: ['azuriom', 'microsoft', 'both'].includes(CONFIG.authMode) ? CONFIG.authMode : 'azuriom',
        settingsCategory: 'accounts',
        editLang: '',
        history: [],
        future: [],
        dirty: false,
    };
    state.layout.explicit_nav = true;
    if (!Array.isArray(state.layout.languages) || !state.layout.languages.length) {
        state.layout.languages = [
            { code: 'fr', name: 'Français' },
            { code: 'en', name: 'English' },
            { code: 'es', name: 'Español' },
            { code: 'de', name: 'Deutsch' },
            { code: 'ru', name: 'Русский' },
        ];
    }
    if (!state.layout.default_language) state.layout.default_language = 'auto';
    if (!state.layout.launcher_strings || typeof state.layout.launcher_strings !== 'object') state.layout.launcher_strings = {};
    if (!state.layout.elements) state.layout.elements = {};
    if (!Array.isArray(state.layout.elements.home)) state.layout.elements.home = [];
    if (!Array.isArray(state.layout.elements.login)) state.layout.elements.login = [];
    if (!Array.isArray(state.layout.elements.settings)) state.layout.elements.settings = [];

    function getLocText(obj, field, i18nField) {
        if (!obj || typeof obj !== 'object') return '';
        if (state.editLang && obj[i18nField] && typeof obj[i18nField] === 'object') {
            if (typeof obj[i18nField][state.editLang] === 'string' && obj[i18nField][state.editLang] !== '') {
                return obj[i18nField][state.editLang];
            }
        }
        return obj[field] || '';
    }

    function setLocText(obj, field, i18nField, val) {
        if (!obj || typeof obj !== 'object') return;
        if (state.editLang) {
            if (!obj[i18nField] || typeof obj[i18nField] !== 'object' || Array.isArray(obj[i18nField])) {
                obj[i18nField] = {};
            }
            if (val) obj[i18nField][state.editLang] = val;
            else delete obj[i18nField][state.editLang];
        } else {
            obj[field] = val;
        }
        state.dirty = true;
    }

    function isElementShownInActivePreview(item) {
        if (!item) return false;
        if (state.activePageId === 'login' && item.type === 'system') {
            const m = state.previewAuthMode || 'azuriom';
            if ((item.id === 'login_azuriom_form' || item.id === 'login_username_field' || item.id === 'login_password_field' || item.id === 'login_button') && m === 'microsoft') return false;
            if (item.id === 'login_auth_divider' && m !== 'both') return false;
            if (item.id === 'login_microsoft_desc' && m !== 'microsoft') return false;
            if (item.id === 'login_microsoft_section' && m === 'azuriom') return false;
            // login_forgot_link and login_register_link ALWAYS visible in ALL auth modes!
        }
        if (state.activePageId === 'settings' && item.type === 'system') {
            const cat = SETTINGS_CAT_MAP[item.id];
            if (cat && cat !== state.settingsCategory) return false;
        }
        return true;
    }

    // DOM refs
    const presetNameInput = document.getElementById('cc-preset-name');
    const leftBody = document.getElementById('cc-left-body');
    const rightBody = document.getElementById('cc-right-body');
    const canvasFrame = document.getElementById('cc-canvas-frame');
    const canvasOverlay = document.getElementById('cc-canvas-overlay');
    const canvasSidebarGuide = document.getElementById('cc-canvas-sidebar-guide');
    const canvasSurface = document.getElementById('cc-canvas-surface');
    const previewIframe = document.getElementById('cc-preview-iframe');
    const parityBadge = document.getElementById('cc-parity-badge');
    const statusText = document.getElementById('cc-builder-status');
    const activePageLabel = document.getElementById('cc-active-page-label');
    const undoBtn = document.getElementById('cc-undo-btn');
    const redoBtn = document.getElementById('cc-redo-btn');
    const saveBtn = document.getElementById('cc-save-btn');
    const resetBtn = document.getElementById('cc-reset-btn');
    const importInput = document.getElementById('cc-import-input');
    const gridToggle = document.getElementById('cc-grid-toggle');
    const snapToggle = document.getElementById('cc-snap-toggle');
    const guidesToggle = document.getElementById('cc-guides-toggle');

    const useLiveIframe = Boolean(CONFIG.previewUrl && previewIframe);
    let previewReady = false;
    let liveRects = {};
    let liveIssues = [];
    let draggingItemId = null;
    let lastOverlapClick = { x: -999, y: -999, key: '', idx: 0 };

    function updateParityBadge() {
        if (!parityBadge) return;
        if (!useLiveIframe || !previewReady) {
            parityBadge.style.display = 'none';
            return;
        }
        parityBadge.style.display = 'inline-flex';
        if (!liveIssues.length) {
            parityBadge.className = 'cc-parity-badge ok';
            parityBadge.textContent = tr('labels.parity_live');
            parityBadge.title = tr('labels.parity_live_title');
        } else {
            parityBadge.className = 'cc-parity-badge warn';
            parityBadge.textContent = `⚠ ${liveIssues.length}`;
            parityBadge.title = liveIssues.map((it) => `${it.id}: ${it.type} (${it.detail})`).join('\n');
        }
    }

    function postPreviewRender() {
        if (!useLiveIframe || !previewReady || !previewIframe.contentWindow) return;
        previewIframe.contentWindow.postMessage({
            type: 'cc-preview:render',
            payload: {
                layout: state.layout,
                pageId: state.activePageId,
                authMode: state.previewAuthMode,
                settingsCategory: state.settingsCategory,
                previewPopover: Boolean(state.previewPopover && state.selectedElementId === 'instance_selector'),
                editLang: state.editLang,
                showMaintenance: true,
                showLoginCancel: true,
                previewDropdownId: state.previewDropdownId,
            },
        }, window.location.origin);
    }

    function postPreviewPatch(id, layoutRect) {
        if (!useLiveIframe || !previewReady || !previewIframe.contentWindow || !id || !layoutRect) return;
        previewIframe.contentWindow.postMessage({
            type: 'cc-preview:patch',
            payload: {
                id,
                layout: { x: layoutRect.x, y: layoutRect.y, w: layoutRect.w, h: layoutRect.h },
            },
        }, window.location.origin);
    }

    if (useLiveIframe) {
        canvasFrame.classList.add('is-live-iframe');
        window.addEventListener('message', (ev) => {
            if (ev.origin !== window.location.origin) return;
            if (!previewIframe || ev.source !== previewIframe.contentWindow) return;
            const msg = ev.data;
            if (!msg || typeof msg !== 'object') return;
            if (msg.type === 'cc-preview:ready') {
                previewReady = true;
                postPreviewRender();
                updateParityBadge();
            } else if (msg.type === 'cc-preview:rects' && msg.payload) {
                if (msg.payload.pageId && msg.payload.pageId !== state.activePageId) return;
                liveRects = msg.payload.rects || {};
                liveIssues = Array.isArray(msg.payload.issues) ? msg.payload.issues : [];
                updateParityBadge();
                if (!draggingItemId) {
                    renderCanvas(true);
                }
            }
        });
        previewIframe.src = CONFIG.previewUrl;
    }

    // Simulated dragbar, login card, alignment guides layer, coord readout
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

    const guidesLayer = document.createElement('div');
    guidesLayer.className = 'cc-align-guides-layer';
    canvasFrame.appendChild(guidesLayer);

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
        if (useLiveIframe && previewIframe) {
            previewIframe.style.width = `${vp.w}px`;
            previewIframe.style.height = `${vp.h}px`;
            previewIframe.style.transform = `scale(${s.toFixed(5)})`;
        }
        canvasDragbar.style.height = `${Math.round(26 * s)}px`;
        canvasDragbar.querySelectorAll('.cc-canvas-win-btn').forEach((btn) => {
            btn.style.width = `${Math.round(30 * s)}px`;
            btn.style.height = `${Math.round(26 * s)}px`;
        });
        const dragbarPx = 26;
        const cardW = Math.min(420, vp.w - 40);
        const cardH = Math.min(580, vp.h - 56);
        const cardCy = dragbarPx + (vp.h - dragbarPx - cardH) / 2;
        canvasLoginCard.style.width = `${(cardW / vp.w) * 100}%`;
        canvasLoginCard.style.height = `${(cardH / vp.h) * 100}%`;
        canvasLoginCard.style.top = `${((cardCy + cardH / 2) / vp.h) * 100}%`;
        canvasLoginCard.style.borderRadius = `${Math.round(24 * s)}px`;
    }

    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(() => updateCanvasScale()).observe(canvasFrame);
    }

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

        if (state.activePageId === 'login') {
            const cardW = Math.min(420, vp.w - 40);
            const cardH = Math.min(580, vp.h - 56);
            const sY = cardH / 580;
            const cx = (vp.w - cardW) / 2;
            const cy = dragbar + (vp.h - dragbar - cardH) / 2;
            const innerW = cardW - 72;
            const ix = cx + 36;
            if (itemId === 'login_card') return pct(cx, cy, cardW, cardH);
            if (itemId === 'login_header') return pct(ix, cy + 24 * sY, innerW, 104 * sY);
            if (itemId === 'login_info') return pct(ix, cy + 124 * sY, innerW, 22 * sY);
            if (itemId === 'login_azuriom_form') return pct(ix, cy + 136 * sY, innerW, 160 * sY);
            if (itemId === 'login_username_field') return pct(ix, cy + 148 * sY, innerW, 66 * sY);
            if (itemId === 'login_password_field') return pct(ix, cy + 224 * sY, innerW, 66 * sY);
            if (itemId === 'login_button') return pct(ix, cy + 304 * sY, innerW, 48 * sY);
            if (itemId === 'login_auth_divider') return pct(ix, cy + 358 * sY, innerW, 18 * sY);
            if (itemId === 'login_microsoft_desc') return pct(ix, cy + 160 * sY, innerW, 56 * sY);
            if (itemId === 'login_microsoft_section') return pct(ix, cy + 382 * sY, innerW, 48 * sY);
            if (itemId === 'login_forgot_link') return pct(ix, cy + 446 * sY, innerW, 24 * sY);
            if (itemId === 'login_register_link') return pct(ix, cy + 474 * sY, innerW, 24 * sY);
            if (itemId === 'login_cancel_btn') return pct(cx + (cardW - 160) / 2, cy + 510 * sY, 160, 32 * sY);
        }

        if (state.activePageId === 'settings') {
            const sbW = 160;
            const sy = Math.min(1, (vp.h - dragbar) / (720 - dragbar));
            if (itemId === 'settings_sidebar') return pct(0, dragbar, sbW, vp.h - dragbar);
            if (itemId === 'settings_accounts_tab') return pct(12, dragbar + 64 * sy, sbW - 24, 44 * Math.max(0.84, sy));
            if (itemId === 'settings_ram_tab') return pct(12, dragbar + 120 * sy, sbW - 24, 44 * Math.max(0.84, sy));
            if (itemId === 'settings_launch_tab') return pct(12, dragbar + 176 * sy, sbW - 24, 44 * Math.max(0.84, sy));
            if (itemId === 'settings_mods_tab') return pct(12, dragbar + 232 * sy, sbW - 24, 44 * Math.max(0.84, sy));
            if (itemId === 'settings_skin_tab') return pct(12, dragbar + 288 * sy, sbW - 24, 44 * Math.max(0.84, sy));
            if (itemId === 'settings_lang_tab') return pct(12, dragbar + 344 * sy, sbW - 24, 44 * Math.max(0.84, sy));
            if (itemId === 'settings_save_tab') return pct(12, vp.h - 20 - 44 * Math.max(0.84, sy), sbW - 24, 44 * Math.max(0.84, sy));

            const contentCenterX = sbW + (vp.w - sbW) / 2;
            const accW = Math.min(500, vp.w - sbW - 80);
            if (itemId === 'settings_add_account_btn') return pct(contentCenterX - accW / 2, dragbar + 68 * sy, accW, 50);
            if (itemId === 'settings_accounts_panel') return pct(contentCenterX - accW / 2, dragbar + 138 * sy, accW, 380 * sy);

            const ramW = Math.min(600, vp.w - sbW - 80);
            const ramX = contentCenterX - ramW / 2;
            if (itemId === 'settings_ram_title') return pct(ramX, dragbar + 54 * sy, ramW, 36);
            if (itemId === 'settings_ram_panel') return pct(ramX, dragbar + 104 * sy, ramW, 430 * sy);
            if (itemId === 'settings_ram_info') return pct(ramX + 24, dragbar + 126 * sy, ramW - 48, 224 * sy);
            if (itemId === 'settings_ram_slider') return pct(ramX + 55, dragbar + 366 * sy, ramW - 110, 66 * sy);
            if (itemId === 'settings_ram_stats') return pct(ramX + 55, dragbar + 448 * sy, ramW - 110, 56 * sy);

            const launchW = Math.min(600, vp.w - sbW - 80);
            const launchX = contentCenterX - launchW / 2;
            if (itemId === 'settings_launch_title') return pct(launchX, dragbar + 84 * sy, launchW, 36);
            if (itemId === 'settings_launch_panel') return pct(launchX, dragbar + 70 * sy, launchW, 240 * sy);
            if (itemId === 'settings_launch_options') return pct(launchX + 30, dragbar + 138 * sy, launchW - 60, 148 * sy);
            if (itemId === 'settings_launch_close') return pct(contentCenterX - 195, dragbar + 157 * sy, 110, 110);
            if (itemId === 'settings_launch_close_all') return pct(contentCenterX - 55, dragbar + 157 * sy, 110, 110);
            if (itemId === 'settings_launch_open') return pct(contentCenterX + 85, dragbar + 157 * sy, 110, 110);

            const modsW = Math.min(700, vp.w - sbW - 80);
            const modsX = contentCenterX - modsW / 2;
            if (itemId === 'settings_mods_title') return pct(modsX, dragbar + 52 * sy, modsW, 36);
            if (itemId === 'settings_mods_panel') return pct(modsX, dragbar + 102 * sy, modsW, 456 * sy);
            if (itemId === 'settings_mods_info') return pct(modsX + 20, dragbar + 120 * sy, modsW - 40, 148 * sy);
            if (itemId === 'settings_mods_list') return pct(modsX + 20, dragbar + 284 * sy, modsW - 40, 250 * sy);

            const skinW = Math.min(700, vp.w - sbW - 80);
            const skinX = contentCenterX - skinW / 2;
            if (itemId === 'settings_skin_title') return pct(skinX, dragbar + 48 * sy, skinW, 36);
            if (itemId === 'settings_skin_panel') return pct(skinX, dragbar + 36 * sy, skinW, 560 * sy);
            if (itemId === 'settings_skin_viewer') return pct(contentCenterX - 282, dragbar + 106 * sy, 319, 326 * sy);
            if (itemId === 'settings_skin_dropzone') return pct(contentCenterX + 62, dragbar + 132 * sy, 220, 200 * sy);
            if (itemId === 'settings_capes_section') return pct(contentCenterX - 330, dragbar + 462 * sy, 660, 112 * sy);

            const langW = Math.min(480, vp.w - sbW - 80);
            const langX = contentCenterX - langW / 2;
            if (itemId === 'settings_lang_title') return pct(langX, dragbar + 84 * sy, langW, 36);
            if (itemId === 'settings_lang_panel') return pct(langX, dragbar + 68 * sy, langW, 250 * sy);
            if (itemId === 'settings_lang_selector') return pct(langX, dragbar + 138 * sy, langW, 148 * sy);
        }

        let mX = 0;
        let mY = dragbar;
        let mW = vp.w;
        let mH = vp.h - dragbar;
        if (pos === 'left') {
            mX = sbThick;
            mW = vp.w - sbThick;
        } else if (pos === 'right') {
            mW = vp.w - sbThick;
        } else if (pos === 'top') {
            mY = dragbar + sbThick;
            mH = vp.h - dragbar - sbThick;
        } else if (pos === 'bottom') {
            mH = vp.h - dragbar - sbThick;
        }

        const pad = 12;
        const gap = 12;
        const innerW = mW - pad * 2;
        const newsW = (innerW - gap) * 0.7;
        const infoW = (innerW - gap) * 0.3;
        const infoX = mX + pad + newsW + gap;
        const topRowH = mH - pad * 2;

        if (itemId === 'news_section') return pct(mX + pad, mY + pad, newsW, topRowH);
        if (itemId === 'maintenance_notice') return pct(infoX, mY + pad, infoW, 56);
        if (itemId === 'server_status') return pct(infoX, mY + pad + 70, infoW, 64);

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

        const sbX = pos === 'right' ? vp.w - sbThick : 0;
        const railW = pos === 'none' ? 72 : sbThick;
        const centerX = sbX + railW / 2;
        const midY = dragbar + (vp.h - dragbar) / 2;

        if (itemId === 'home_navbar') {
            if (pos === 'right') return pct(vp.w - sbThick, dragbar, sbThick, vp.h - dragbar);
            if (pos === 'top') return pct(0, dragbar, vp.w, sbThick);
            if (pos === 'bottom') return pct(0, vp.h - sbThick, vp.w, sbThick);
            return pct(0, dragbar, railW, vp.h - dragbar);
        }

        if (itemId === 'player_avatar') return pct(centerX - 22, dragbar + 20, 44, 44);
        if (itemId === 'player_role') return pct(centerX - 31, dragbar + 70, 62, 19);
        if (itemId === 'player_money') return pct(centerX - 31, dragbar + 95, 62, 19);
        if (itemId === 'instance_selector') return pct(centerX - 22, midY - 56, 44, 44);
        if (itemId === 'play_button') return pct(centerX - 24, midY + 2, 48, 48);
        if (itemId === 'settings_button') return pct(centerX - 22, vp.h - 20 - 44, 44, 44);

        return { x: 10, y: 10, w: 20, h: 10 };
    }

    function getVisualRect(item) {
        if (useLiveIframe && draggingItemId !== item.id && liveRects && liveRects[item.id] && liveRects[item.id].w > 0 && liveRects[item.id].h > 0) {
            const lr = liveRects[item.id];
            return {
                x: clamp(lr.x, 0, 97.5),
                y: clamp(lr.y, 0, 97.0),
                w: clamp(lr.w, 1.0, 100),
                h: clamp(lr.h, 1.0, 100),
            };
        }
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

    // ---------- Canva-style Smart Alignment Guides ----------
    function clearGuides() {
        guidesLayer.innerHTML = '';
    }

    function renderGuides(vGuides, hGuides) {
        guidesLayer.innerHTML = '';
        vGuides.forEach((g) => {
            const line = document.createElement('div');
            line.className = `cc-guide-line vertical${g.center ? ' center' : ''}`;
            line.style.left = `${g.pos}%`;
            guidesLayer.appendChild(line);
        });
        hGuides.forEach((g) => {
            const line = document.createElement('div');
            line.className = `cc-guide-line horizontal${g.center ? ' center' : ''}`;
            line.style.top = `${g.pos}%`;
            guidesLayer.appendChild(line);
        });
    }

    function collectSnapTargets(excludeId) {
        const vp = currentVp();
        const xs = [{ pos: 0, center: false }, { pos: 50, center: true }, { pos: 100, center: false }];
        const ys = [{ pos: 0, center: false }, { pos: (26 / vp.h) * 100, center: false }, { pos: 50, center: true }, { pos: 100, center: false }];

        getCurrentElements().forEach((other) => {
            if (other.id === excludeId || other.visible === false || !isElementShownInActivePreview(other)) return;
            const r = getVisualRect(other);
            xs.push({ pos: r.x, center: false }, { pos: r.x + r.w / 2, center: false }, { pos: r.x + r.w, center: false });
            ys.push({ pos: r.y, center: false }, { pos: r.y + r.h / 2, center: false }, { pos: r.y + r.h, center: false });
        });
        return { xs, ys };
    }

    function applySmartMoveSnap(x, y, w, h, excludeId) {
        if (!state.showGuides) return { x, y, vGuides: [], hGuides: [] };
        const THRESH = 0.85;
        const { xs, ys } = collectSnapTargets(excludeId);
        let bestX = { d: THRESH + 1, val: x, guide: null };
        let bestY = { d: THRESH + 1, val: y, guide: null };

        for (const t of xs) {
            const candidates = [
                { d: Math.abs(x - t.pos), val: t.pos },
                { d: Math.abs(x + w / 2 - t.pos), val: t.pos - w / 2 },
                { d: Math.abs(x + w - t.pos), val: t.pos - w },
            ];
            for (const c of candidates) {
                if (c.d <= THRESH && c.d < bestX.d) {
                    bestX = { d: c.d, val: clamp(c.val, 0, Math.max(0, 100 - w)), guide: t };
                }
            }
        }
        for (const t of ys) {
            const candidates = [
                { d: Math.abs(y - t.pos), val: t.pos },
                { d: Math.abs(y + h / 2 - t.pos), val: t.pos - h / 2 },
                { d: Math.abs(y + h - t.pos), val: t.pos - h },
            ];
            for (const c of candidates) {
                if (c.d <= THRESH && c.d < bestY.d) {
                    bestY = { d: c.d, val: clamp(c.val, 0, Math.max(0, 100 - h)), guide: t };
                }
            }
        }

        return {
            x: bestX.guide ? bestX.val : x,
            y: bestY.guide ? bestY.val : y,
            vGuides: bestX.guide ? [bestX.guide] : [],
            hGuides: bestY.guide ? [bestY.guide] : [],
        };
    }

    function applySmartResizeSnap(x, y, w, h, excludeId) {
        if (!state.showGuides) return { w, h, vGuides: [], hGuides: [] };
        const THRESH = 0.85;
        const { xs, ys } = collectSnapTargets(excludeId);
        let bestR = { d: THRESH + 1, val: w, guide: null };
        let bestB = { d: THRESH + 1, val: h, guide: null };
        for (const t of xs) {
            const d = Math.abs(x + w - t.pos);
            if (d <= THRESH && d < bestR.d) bestR = { d, val: clamp(t.pos - x, 2.5, 100 - x), guide: t };
        }
        for (const t of ys) {
            const d = Math.abs(y + h - t.pos);
            if (d <= THRESH && d < bestB.d) bestB = { d, val: clamp(t.pos - y, 3.0, 100 - y), guide: t };
        }
        return {
            w: bestR.guide ? bestR.val : w,
            h: bestB.guide ? bestB.val : h,
            vGuides: bestR.guide ? [bestR.guide] : [],
            hGuides: bestB.guide ? [bestB.guide] : [],
        };
    }

    function formatCoords(rect) {
        const vp = currentVp();
        const pxX = Math.round((rect.x / 100) * vp.w);
        const pxY = Math.round((rect.y / 100) * vp.h);
        const pxW = Math.round((rect.w / 100) * vp.w);
        const pxH = Math.round((rect.h / 100) * vp.h);
        return `X ${rect.x.toFixed(1)}% (${pxX}px)  •  Y ${rect.y.toFixed(1)}% (${pxY}px)  •  W ${rect.w.toFixed(1)}% (${pxW}px)  •  H ${rect.h.toFixed(1)}% (${pxH}px)`;
    }

    function setStatus(message, kind = 'muted') {
        if (!statusText) return;
        statusText.textContent = message;
        statusText.className = `cc-builder-status text-${kind === 'error' ? 'danger' : kind === 'success' ? 'success' : 'secondary'}`;
    }

    let suppressHistoryPush = false;

    function pushHistory() {
        if (!suppressHistoryPush) {
            state.history.push(deepClone(state.layout));
            if (state.history.length > 40) state.history.shift();
            state.future = [];
        }
        state.dirty = true;
        updateUndoRedoButtons();
    }

    function updateUndoRedoButtons() {
        if (undoBtn) undoBtn.disabled = state.history.length === 0;
        if (redoBtn) redoBtn.disabled = state.future.length === 0;
        if (saveBtn) {
            let badge = saveBtn.querySelector('.cc-dirty-dot');
            if (state.dirty) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'cc-dirty-dot ms-1 badge rounded-pill bg-warning text-dark';
                    badge.textContent = '•';
                    saveBtn.appendChild(badge);
                }
            } else if (badge) {
                badge.remove();
            }
        }
    }

    function getCurrentElements() {
        if (SYSTEM_PAGES.has(state.activePageId)) {
            if (!Array.isArray(state.layout.elements[state.activePageId])) {
                state.layout.elements[state.activePageId] = [];
            }
            return state.layout.elements[state.activePageId];
        }
        const page = (state.layout.custom_pages || []).find((p) => p.id === state.activePageId);
        return page ? page.elements : [];
    }

    function getCurrentCustomPage() {
        return (state.layout.custom_pages || []).find((p) => p.id === state.activePageId) || null;
    }

    const DEFAULT_PARENT_MAP = {
        player_avatar: 'home_navbar',
        player_role: 'home_navbar',
        player_money: 'home_navbar',
        instance_selector: 'home_navbar',
        play_button: 'home_navbar',
        settings_button: 'home_navbar',
        settings_logs_tab: 'settings_sidebar',
        settings_launch_close: 'settings_launch_options',
        settings_launch_close_all: 'settings_launch_options',
        settings_launch_open: 'settings_launch_options',
        login_username_field: 'login_azuriom_form',
        login_password_field: 'login_azuriom_form',
        login_header: 'login_card',
        login_info: 'login_card',
        login_azuriom_form: 'login_card',
        login_button: 'login_card',
        login_forgot_link: 'login_card',
        login_register_link: 'login_card',
        login_auth_divider: 'login_card',
        login_microsoft_desc: 'login_card',
        login_microsoft_section: 'login_card',
        login_cancel_btn: 'login_card',
    };

    function resolveEffectiveParent(item, list) {
        if (!item || !item.layout || item.isVirtualPagePart) return '';
        const explicit = String(item.layout.parent_id || '').trim();
        if (explicit === 'none') return '';
        if (explicit && explicit !== item.id && list.some((x) => x && x.id === explicit && !x.isVirtualPagePart)) {
            return explicit;
        }
        const def = DEFAULT_PARENT_MAP[item.id] || '';
        if (def && def !== item.id && list.some((x) => x && x.id === def)) {
            return def;
        }
        return '';
    }

    function getLinkedDescendants(parentId, list) {
        const result = [];
        const visited = new Set([parentId]);
        const queue = [parentId];
        while (queue.length > 0) {
            const cur = queue.shift();
            list.forEach((cand) => {
                if (!cand || cand.isVirtualPagePart || visited.has(cand.id)) return;
                if (resolveEffectiveParent(cand, list) === cur) {
                    visited.add(cand.id);
                    result.push(cand);
                    queue.push(cand.id);
                }
            });
        }
        return result;
    }

    function wouldCreateParentCycle(childId, candidateParentId, list) {
        if (!candidateParentId || candidateParentId === 'none') return false;
        if (candidateParentId === childId) return true;
        const descendants = getLinkedDescendants(childId, list);
        return descendants.some((d) => d.id === candidateParentId);
    }

    function unlinkElement(item, list) {
        if (!item || !item.layout) return;
        const effParent = resolveEffectiveParent(item, list);
        if (effParent && item.layout.mode !== 'free') {
            const r = getVisualRect(item);
            item.layout.mode = 'free';
            item.layout.x = r.x;
            item.layout.y = r.y;
            item.layout.w = r.w;
            item.layout.h = r.h;
        }
        item.layout.parent_id = 'none';
    }

    function ensureCustomPageMeta(page) {
        if (!page) return null;
        if (page.show_header === undefined) page.show_header = true;
        if (page.show_title === undefined) page.show_title = true;
        if (!page.header_layout || typeof page.header_layout !== 'object') {
            page.header_layout = { mode: 'default', x: 2, y: 6.4, w: 96, h: 8, z: 10, order: 0, align: 'left', parent_id: '' };
        }
        if (!page.header_style || typeof page.header_style !== 'object') {
            page.header_style = { bg: '', color: '', border_color: '', border_width: 0, radius: null, font_family: '', font_size: null, font_weight: '', opacity: 1, padding: null, blur: null, shadow: '' };
        }
        if (!page.back_button || typeof page.back_button !== 'object') {
            page.back_button = {
                visible: true,
                text: '',
                text_i18n: {},
                icon: 'arrow-left',
                icon_url: '',
                icon_mode: 'both',
                tooltip: '',
                tooltip_i18n: {},
                layout: { mode: 'default', x: 84, y: 6, w: 12, h: 5, z: 20, order: 0, align: 'center', parent_id: '' },
                style: { bg: '', color: '', border_color: '', border_width: 0, radius: null, font_family: '', font_size: null, font_weight: '', opacity: 1, padding: null, blur: null, shadow: '' },
            };
        } else {
            if (page.back_button.visible === undefined) page.back_button.visible = true;
            if (page.back_button.icon === undefined) page.back_button.icon = 'arrow-left';
            if (!page.back_button.icon_mode) page.back_button.icon_mode = 'both';
            if (!page.back_button.layout || typeof page.back_button.layout !== 'object') {
                page.back_button.layout = { mode: 'default', x: 84, y: 6, w: 12, h: 5, z: 20, order: 0, align: 'center', parent_id: '' };
            }
            if (!page.back_button.style || typeof page.back_button.style !== 'object') {
                page.back_button.style = { bg: '', color: '', border_color: '', border_width: 0, radius: null, font_family: '', font_size: null, font_weight: '', opacity: 1, padding: null, blur: null, shadow: '' };
            }
        }
        return page;
    }

    function getCustomPageVirtualItems(page) {
        if (!page) return [];
        ensureCustomPageMeta(page);
        const items = [];
        if (page.show_header !== false) {
            items.push({
                id: '__page_header__',
                type: 'card',
                isVirtualPagePart: true,
                pageRef: page,
                label: tr('elements.__page_header__'),
                protected: false,
                hideable: true,
                visible: true,
                text: '',
                layout: page.header_layout,
                style: page.header_style,
                content: {},
            });
        }
        if (page.back_button.visible !== false) {
            items.push({
                id: '__page_back__',
                type: 'button',
                isVirtualPagePart: true,
                pageRef: page,
                label: tr('elements.__page_back__'),
                protected: false,
                hideable: true,
                visible: true,
                get text() { return page.back_button.text || ''; },
                set text(v) { page.back_button.text = v; },
                get text_i18n() { return page.back_button.text_i18n || (page.back_button.text_i18n = {}); },
                set text_i18n(v) { page.back_button.text_i18n = v; },
                layout: page.back_button.layout,
                style: page.back_button.style,
                content: page.back_button,
            });
        }
        return items;
    }

    function hideCustomPageHeader(page) {
        if (!page) return;
        ensureCustomPageMeta(page);
        if (page.back_button.visible !== false && page.back_button.layout.mode !== 'free') {
            const lr = liveRects && liveRects.__page_back__;
            if (lr && lr.w > 0 && lr.h > 0) {
                page.back_button.layout.x = clamp(lr.x, 0, 97.5);
                page.back_button.layout.y = clamp(lr.y, 0, 97.0);
                page.back_button.layout.w = clamp(lr.w, 2.5, 100);
                page.back_button.layout.h = clamp(lr.h, 3.0, 100);
            }
            page.back_button.layout.mode = 'free';
        }
        page.show_header = false;
        if (state.selectedElementId === '__page_header__') {
            state.selectedElementId = page.back_button.visible !== false ? '__page_back__' : null;
        }
    }

    function getSelectedElement() {
        const customPage = getCurrentCustomPage();
        if (customPage && (state.selectedElementId === '__page_header__' || state.selectedElementId === '__page_back__')) {
            return getCustomPageVirtualItems(customPage).find((v) => v.id === state.selectedElementId) || null;
        }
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

        if (pos === 'right') x = clamp(((vp.w - sbThick / 2 - 22) / vp.w) * 100, 0, 96);
        else if (pos === 'top') {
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
            label: tr('screens.label_page', { title: page.title }),
            protected: false,
            hideable: true,
            visible: true,
            text: page.title,
            layout: { mode: 'free', x: clamp(x, 0, 96), y: clamp(y, 0, 93), w, h, z: 18 + existingPageBtns, order: home.length, align: 'center' },
            style: { bg: 'rgba(255, 255, 255, 0.08)', color: '', border_color: 'rgba(255, 255, 255, 0.14)', border_width: 1, radius: 10, font_family: '', font_size: null, font_weight: '600', opacity: 1, padding: 0, blur: null, shadow: '' },
            content: { subtitle: '', body: '', url: '', alt: '', object_fit: 'cover', video_kind: 'youtube', action_type: 'page', action_target: page.id, icon: page.icon || 'file-text', icon_url: '', icon_mode: pos === 'none' ? 'both' : 'icon', tooltip: page.title, scroll: true, scroll_speed: 18, menu_dir: 'auto', menu_items: [], popover: null },
        };
        home.push(btn);
        return btn;
    }

    function renderButtonContent(item, scaleFactor) {
        const c = ensureContent(item);
        const s = item.style || {};
        const defaultIcon = DEFAULT_SYSTEM_ICONS[item.id] || '';
        const defaultText = DEFAULT_SYSTEM_MOCK_TEXT[item.id]?.() || item.label || tr('mocks.button_default');
        const effectiveIconUrl = safeHttpUrl(c.icon_url || '');
        const effectiveIcon = c.icon === 'none' ? '' : (c.icon || defaultIcon);
        const isSettingsTab = item.id?.startsWith('settings_') && item.id?.endsWith('_tab');
        const isSaveTab = item.id === 'settings_save_tab';
        const mode = c.icon_mode && c.icon_mode !== 'default'
            ? c.icon_mode
            : (item.id === 'login_button' ? 'text'
                : (item.id === 'login_microsoft_section' || isSettingsTab || item.id === 'settings_add_account_btn' ? 'both'
                    : (SYSTEM_BUTTON_IDS.has(item.id) && !item.text ? 'icon'
                        : (effectiveIconUrl || effectiveIcon ? (item.text && item.layout?.w >= 7 ? 'both' : 'icon') : 'text'))));

        const showIcon = (mode === 'icon' || mode === 'both') && (effectiveIconUrl || effectiveIcon);
        const showText = mode === 'text' || mode === 'both' || !showIcon;
        const textValue = item.text || (item.type === 'system' ? defaultText : (item.label || tr('mocks.button_default')));

        const isAddAcc = item.id === 'settings_add_account_btn';
        const isLoginBtn = item.id === 'login_button';
        const isMsBtn = item.id === 'login_microsoft_section';
        const isCancelBtn = item.id === 'login_cancel_btn';
        const isSmallHomeBtn = item.id === 'settings_button' || item.id === 'instance_selector';

        const defaultFont = isSaveTab ? 12
            : (isSettingsTab ? 12.5
                : (isLoginBtn ? 14
                    : (isMsBtn ? 13.5
                        : (isCancelBtn ? 12.5
                            : (isAddAcc ? 13
                                : (isSmallHomeBtn ? 12 : 13))))));
        const defaultWeight = isSaveTab ? '600'
            : (isSettingsTab ? '500'
                : (isCancelBtn ? '500'
                    : (isMsBtn || isAddAcc || isSmallHomeBtn ? '600' : '700')));
        const baseFont = s.font_size || defaultFont;
        const iconSize = Math.max(10, Math.round((s.font_size ? s.font_size * 1.1 : (isSettingsTab ? 15 : 19)) * scaleFactor));
        const wrap = el('div', { className: `cc-preview-btn${isSettingsTab ? ' is-single-line' : ''}` });
        wrap.style.fontSize = `${Math.max(8, Math.round(baseFont * scaleFactor))}px`;
        wrap.style.fontWeight = s.font_weight || defaultWeight;
        if (isSettingsTab) {
            wrap.style.gap = `${Math.max(3, Math.round((isSaveTab ? 6 : 7) * scaleFactor))}px`;
            wrap.style.padding = `0 ${Math.max(4, Math.round((isSaveTab ? 8 : 10) * scaleFactor))}px`;
            if (!isSaveTab) wrap.style.justifyContent = 'flex-start';
        } else {
            wrap.style.gap = `${Math.max(3, Math.round(6 * scaleFactor))}px`;
            wrap.style.padding = `${Math.max(2, Math.round(4 * scaleFactor))}px ${Math.max(4, Math.round((isLoginBtn || isMsBtn ? 10 : 8) * scaleFactor))}px`;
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
            leftBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.system_pages') }));

            [
                { id: 'home', title: tr('screens.home'), icon: 'home' },
                { id: 'login', title: tr('screens.login'), icon: 'login' },
                { id: 'settings', title: tr('screens.settings'), icon: 'settings' },
            ].forEach((p) => {
                leftBody.appendChild(el('div', {
                    className: `cc-page-item ${state.activePageId === p.id ? 'active' : ''}`,
                    onclick: () => {
                        state.activePageId = p.id;
                        state.selectedElementId = null;
                        state.previewDropdownId = null;
                        liveRects = {};
                        renderAll();
                    },
                }, [
                    el('div', { className: 'cc-item-main' }, [
                        createSvgIcon(p.icon, 15),
                        el('span', { className: 'cc-item-label', textContent: p.title }),
                    ]),
                    el('span', { className: 'badge bg-secondary-subtle text-secondary', textContent: tr('labels.base') }),
                ]));
            });

            leftBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.custom_pages') }));

            const customPages = state.layout.custom_pages || [];
            customPages.forEach((page, idx) => {
                const linkedCount = findButtonsForPage(page.id).length;
                leftBody.appendChild(el('div', {
                    className: `cc-page-item ${state.activePageId === page.id ? 'active' : ''}`,
                    onclick: () => {
                        state.activePageId = page.id;
                        state.selectedElementId = null;
                        state.previewDropdownId = null;
                        liveRects = {};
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
                            textContent: `${linkedCount}`,
                        }),
                        el('button', {
                            type: 'button',
                            className: 'btn btn-sm btn-outline-danger py-0 px-1',
                            title: tr('buttons.delete_page'),
                            onclick: (e) => {
                                e.stopPropagation();
                                if (!window.confirm(tr('confirm.delete_page', { title: page.title }))) return;
                                pushHistory();
                                const removedId = page.id;
                                state.layout.custom_pages.splice(idx, 1);
                                const cleanList = (list) => {
                                    if (!Array.isArray(list)) return [];
                                    return list
                                        .filter((item) => !(item.type === 'button' && item.content?.action_type === 'page' && item.content?.action_target === removedId))
                                        .map((item) => {
                                            if (Array.isArray(item.content?.menu_items)) {
                                                item.content.menu_items = item.content.menu_items.filter((mi) => !(mi.action_type === 'page' && mi.action_target === removedId));
                                            }
                                            return item;
                                        });
                                };
                                ['home', 'login', 'settings'].forEach((screen) => {
                                    state.layout.elements[screen] = cleanList(state.layout.elements[screen]);
                                });
                                state.layout.custom_pages.forEach((otherPage) => {
                                    otherPage.elements = cleanList(otherPage.elements);
                                });
                                if (state.activePageId === removedId) {
                                    state.activePageId = 'home';
                                    state.selectedElementId = null;
                                    liveRects = {};
                                }
                                renderAll();
                            },
                        }, [el('i', { className: 'bi bi-trash' })]),
                    ]),
                ]));
            });

            leftBody.appendChild(el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-primary w-100 mt-1',
                disabled: customPages.length >= 10,
                onclick: () => {
                    pushHistory();
                    const id = uid('page');
                    state.layout.custom_pages = state.layout.custom_pages || [];
                    const newPage = ensureCustomPageMeta({
                        id,
                        title: `Page ${state.layout.custom_pages.length + 1}`,
                        icon: 'info',
                        order: state.layout.custom_pages.length,
                        bg_color: '',
                        bg_image: '',
                        show_header: true,
                        show_title: true,
                        elements: [{
                            id: uid('el'),
                            type: 'card',
                            label: tr('mocks.card_title'),
                            protected: false,
                            hideable: true,
                            visible: true,
                            text: tr('mocks.page_title'),
                            layout: { mode: 'free', x: 6, y: 18, w: 88, h: 24, z: 5, order: 0, align: 'left', parent_id: '' },
                            style: { bg: '', color: '', border_color: '', border_width: 0, radius: null, font_family: '', font_size: 22, font_weight: '700', opacity: 1, padding: 16, blur: null, shadow: 'soft' },
                            content: { subtitle: tr('mocks.page_subtitle'), body: tr('mocks.page_body'), url: '', alt: '', object_fit: 'cover', video_kind: 'youtube', action_type: 'url', action_target: '', icon: '', icon_url: '', icon_mode: 'default', tooltip: '', scroll: true, scroll_speed: 18, menu_dir: 'auto', menu_items: [], popover: null },
                        }],
                    });
                    state.layout.custom_pages.push(newPage);
                    const navBtn = createPageNavButtonOnHome(newPage);
                    state.activePageId = 'home';
                    state.selectedElementId = navBtn.id;
                    state.rightTab = 'element';
                    liveRects = {};
                    syncRightTabs();
                    renderAll();
                    setStatus(tr('status.page_created', { title: newPage.title }), 'success');
                },
            }, [
                el('i', { className: 'bi bi-plus-lg me-1' }),
                document.createTextNode(`${tr('buttons.new_page')} (${customPages.length}/10)`),
            ]));

            leftBody.appendChild(el('div', { className: 'cc-builder-section-label mt-2', textContent: tr('sections.layers') }));
            const activeCustomPage = getCurrentCustomPage();
            if (activeCustomPage) {
                ensureCustomPageMeta(activeCustomPage);
                [
                    { id: '__page_header__', icon: 'layout', visible: activeCustomPage.show_header !== false },
                    { id: '__page_back__', icon: activeCustomPage.back_button.icon || 'arrow-left', visible: activeCustomPage.back_button.visible !== false },
                ].forEach((vp) => {
                    leftBody.appendChild(el('div', {
                        className: `cc-layer-item ${state.selectedElementId === vp.id ? 'active' : ''}`,
                        onclick: () => {
                            if (!vp.visible) return;
                            state.selectedElementId = vp.id;
                            state.rightTab = 'element';
                            syncRightTabs();
                            renderCanvas();
                            renderLeftPanel();
                            renderRightPanel();
                        },
                    }, [
                        el('div', { className: 'cc-item-main' }, [
                            createSvgIcon(vp.icon === 'none' ? 'arrow-left' : vp.icon, 14) || el('i', { className: 'bi bi-layout-text-window' }),
                            el('span', { className: `cc-item-label${vp.visible ? '' : ' opacity-50'}`, textContent: tr(`elements.${vp.id}`) }),
                        ]),
                        el('div', { className: 'cc-item-badges' }, [
                            el('button', {
                                type: 'button',
                                className: 'btn btn-sm btn-link p-0 text-secondary',
                                title: vp.visible ? tr('buttons.hide') : tr('buttons.show'),
                                onclick: (e) => {
                                    e.stopPropagation();
                                    pushHistory();
                                    if (vp.id === '__page_header__') {
                                        if (activeCustomPage.show_header !== false) hideCustomPageHeader(activeCustomPage);
                                        else activeCustomPage.show_header = true;
                                    } else {
                                        activeCustomPage.back_button.visible = !vp.visible;
                                        if (!activeCustomPage.back_button.visible && state.selectedElementId === '__page_back__') {
                                            state.selectedElementId = null;
                                        }
                                    }
                                    renderAll();
                                },
                            }, [el('i', { className: `bi ${vp.visible ? 'bi-eye' : 'bi-eye-slash'}` })]),
                        ]),
                    ]));
                });
            }

            const layerItems = getCurrentElements();
            layerItems.forEach((item) => {
                const ic = item.protected
                    ? el('i', { className: 'bi bi-lock-fill text-warning' })
                    : (createSvgIcon(item.content?.icon && item.content.icon !== 'none' ? item.content.icon : (item.type === 'dropdown' ? 'menu' : item.type === 'advert' ? 'megaphone' : 'layers'), 14) || el('i', { className: 'bi bi-layers' }));
                const effParent = resolveEffectiveParent(item, layerItems);
                const parentObj = effParent ? layerItems.find((x) => x.id === effParent) : null;
                const childCount = layerItems.filter((x) => resolveEffectiveParent(x, layerItems) === item.id).length;
                const isExplicitUnlinked = item.layout?.parent_id === 'none' && Boolean(DEFAULT_PARENT_MAP[item.id]);
                const badges = [];
                if (childCount > 0) {
                    badges.push(el('span', {
                        className: 'badge bg-info-subtle text-info-emphasis cc-layer-link-badge',
                        title: tr('labels.linked_children'),
                    }, [el('i', { className: 'bi bi-link-45deg' }), document.createTextNode(String(childCount))]));
                } else if (parentObj) {
                    badges.push(el('span', {
                        className: 'cc-layer-link-badge text-info',
                        title: tr('labels.linked_to', { name: systemLabel(parentObj) }),
                    }, [el('i', { className: 'bi bi-link-45deg' })]));
                } else if (isExplicitUnlinked) {
                    badges.push(el('span', {
                        className: 'cc-layer-link-badge text-muted',
                        title: tr('labels.unlinked_badge'),
                    }, [el('i', { className: 'bi bi-scissors' })]));
                }
                badges.push(
                    item.hideable
                        ? el('button', {
                            type: 'button',
                            className: 'btn btn-sm btn-link p-0 text-secondary',
                            title: item.visible ? tr('buttons.hide') : tr('buttons.show'),
                            onclick: (e) => {
                                e.stopPropagation();
                                pushHistory();
                                item.visible = !item.visible;
                                renderAll();
                            },
                        }, [el('i', { className: `bi ${item.visible ? 'bi-eye' : 'bi-eye-slash'}` })])
                        : el('i', { className: 'bi bi-pin-angle-fill text-muted', title: tr('mocks.essential_required') })
                );

                leftBody.appendChild(el('div', {
                    className: `cc-layer-item ${state.selectedElementId === item.id ? 'active' : ''}`,
                    onclick: () => {
                        if (state.activePageId === 'settings' && item.type === 'system' && SETTINGS_CAT_MAP[item.id] && SETTINGS_CAT_MAP[item.id] !== state.settingsCategory) {
                            state.settingsCategory = SETTINGS_CAT_MAP[item.id];
                            liveRects = {};
                        }
                        state.selectedElementId = item.id;
                        state.rightTab = 'element';
                        state.previewPopover = item.id === 'instance_selector';
                        state.previewDropdownId = item.type === 'dropdown' ? item.id : null;
                        syncRightTabs();
                        renderCanvas();
                        renderLeftPanel();
                        renderRightPanel();
                    },
                }, [
                    el('div', { className: 'cc-item-main' }, [
                        ic,
                        el('span', { className: 'cc-item-label', textContent: systemLabel(item) }),
                    ]),
                    el('div', { className: 'cc-item-badges' }, badges),
                ]));
            });
        } else if (state.leftTab === 'add') {
            leftBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.add_static') }));
            leftBody.appendChild(el('p', { className: 'small text-muted mb-2', textContent: tr('labels.add_static_note') }));

            const items = [
                { type: 'text', icon: 'file-text' },
                { type: 'image', icon: 'image' },
                { type: 'video', icon: 'video' },
                { type: 'advert', icon: 'megaphone' },
                { type: 'backdrop', icon: 'layers' },
                { type: 'button', icon: 'external-link' },
                { type: 'dropdown', icon: 'menu' },
                { type: 'card', icon: 'layers' },
                { type: 'divider', icon: 'link' },
            ];
            const grid = el('div', { className: 'cc-palette-grid' });
            items.forEach((def) => {
                grid.appendChild(el('button', {
                    type: 'button',
                    className: 'cc-palette-btn',
                    onclick: () => addCustomElement(def.type),
                }, [
                    createSvgIcon(def.icon, 20),
                    el('span', { textContent: tr(`types.${def.type}`) }),
                ]));
            });
            leftBody.appendChild(grid);
        } else if (state.leftTab === 'presets') {
            leftBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.builtin_presets') }));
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
                        textContent: tr('buttons.apply'),
                        onclick: () => {
                            if (!window.confirm(tr('confirm.apply_preset', { name: entry.name }))) return;
                            pushHistory();
                            state.layout = deepClone(entry.preset);
                            state.layout.explicit_nav = true;
                            state.activePageId = 'home';
                            state.selectedElementId = null;
                            state.previewDropdownId = null;
                            renderAll();
                            setStatus(tr('status.preset_loaded', { name: entry.name }), 'success');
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
            setStatus(tr('status.limit_elements'), 'error');
            return;
        }
        pushHistory();
        const id = uid('el');
        const defaults = {
            text: { text: tr('mocks.text_default'), w: 28, h: 10 },
            image: { text: '', w: 28, h: 24 },
            video: { text: '', w: 27, h: 32 },
            advert: { text: tr('labels.advert_default_msg'), w: 88, h: 6.2 },
            backdrop: { text: '', w: 5.6, h: 96.4 },
            button: { text: tr('mocks.button_default'), w: 12, h: 7 },
            dropdown: { text: tr('mocks.menu_default'), w: 12, h: 7 },
            card: { text: tr('mocks.card_title'), w: 32, h: 22 },
            divider: { text: '', w: 36, h: 3 },
        };
        const d = defaults[type] || defaults.text;
        const offset = (customCount % 6) * 2.5;
        const isBtn = type === 'button' || type === 'dropdown';
        const isAdvert = type === 'advert';
        const isBackdrop = type === 'backdrop';
        const customPages = state.layout.custom_pages || [];

        const newItem = {
            id,
            type,
            label: tr(`types.${type}`),
            protected: false,
            hideable: true,
            visible: true,
            text: d.text,
            text_i18n: {},
            layout: {
                mode: 'free',
                x: isAdvert ? 7 : (isBackdrop ? 0 : clamp(14 + offset, 0, 97.5 - d.w)),
                y: isAdvert ? 90 : (isBackdrop ? 3.6 : clamp(14 + offset, 0, 97 - d.h)),
                w: d.w,
                h: d.h,
                z: isBackdrop ? 2 : (20 + customCount),
                order: list.length,
                align: isBtn || isAdvert ? 'center' : 'left',
            },
            style: {
                bg: isBtn ? (state.layout.theme.accent_color || '#00bd7a') : (isAdvert ? 'rgba(165, 32, 32, 0.94)' : (isBackdrop ? 'rgba(10, 10, 12, 0.72)' : '')),
                color: isBtn || isAdvert ? '#ffffff' : '',
                border_color: isAdvert ? 'rgba(255, 100, 100, 0.25)' : (isBackdrop ? 'rgba(255, 255, 255, 0.08)' : ''),
                border_width: (isAdvert || isBackdrop) ? 1 : 0,
                radius: isBackdrop ? 0 : 10,
                font_family: '',
                font_size: isAdvert ? 15 : null,
                font_weight: isBtn || isAdvert ? '700' : '',
                opacity: 1,
                padding: isBtn || isAdvert || isBackdrop ? 0 : null,
                blur: isBackdrop ? 20 : null,
                shadow: '',
            },
            content: {
                subtitle: type === 'card' ? tr('mocks.card_subtitle') : '',
                subtitle_i18n: {},
                body: type === 'card' ? tr('mocks.card_body') : '',
                body_i18n: {},
                url: '',
                alt: '',
                object_fit: 'cover',
                video_kind: 'youtube',
                action_type: 'url',
                action_target: '',
                icon: type === 'dropdown' ? 'menu' : (type === 'button' ? 'external-link' : ''),
                icon_url: '',
                icon_mode: isBtn ? 'both' : 'default',
                tooltip: '',
                tooltip_i18n: {},
                scroll: true,
                scroll_speed: 18,
                menu_dir: 'auto',
                menu_items: type === 'dropdown' ? [
                    { id: uid('mi'), label: tr('mocks.website'), icon: 'globe', icon_url: '', action_type: 'url', action_target: 'https://example.com' },
                    ...(customPages[0] ? [{ id: uid('mi'), label: customPages[0].title, icon: customPages[0].icon || 'file-text', icon_url: '', action_type: 'page', action_target: customPages[0].id }] : []),
                ] : [],
                popover: null,
            },
        };
        list.push(newItem);
        state.selectedElementId = id;
        state.previewDropdownId = type === 'dropdown' ? id : null;
        state.rightTab = 'element';
        syncRightTabs();
        renderAll();
    }

    function renderPopoverPreview(item, theme, rect) {
        const pop = ensurePopover(item);
        const scale = currentScale();
        const sbPos = theme.sidebar_position || 'left';
        const dir = sbPos === 'right' || rect.x > 65 ? 'left' : (sbPos === 'top' ? 'down' : (sbPos === 'bottom' ? 'up' : 'right'));
        const panel = el('div', { className: `cc-preview-instance-popover dir-${dir}` });
        panel.style.width = `${Math.round(clamp(pop.width || 290, 200, 460) * scale)}px`;
        if (pop.bg) panel.style.background = pop.bg;
        if (pop.border_color) panel.style.borderColor = pop.border_color;
        if (pop.radius !== null && pop.radius !== undefined) panel.style.borderRadius = `${Math.round(pop.radius * scale)}px`;

        if (pop.show_header !== false) {
            panel.appendChild(el('div', { className: 'cc-preview-popover-head', textContent: getLocText(pop, 'header_text', 'header_text_i18n') || tr('mocks.select_instance') }));
        }

        const card = el('div', { className: 'cc-preview-popover-card' });
        if (pop.active_bg) card.style.background = pop.active_bg;
        else card.style.background = `${theme.accent_color || '#00bd7a'}22`;
        card.style.borderColor = pop.active_border || theme.accent_color || '#00bd7a';

        if (pop.show_icon !== false) {
            const icWrap = el('div', { className: 'cc-preview-popover-icon' });
            if (pop.icon_bg) icWrap.style.background = pop.icon_bg;
            icWrap.style.color = pop.active_border || theme.accent_color || '#00bd7a';
            icWrap.appendChild(createSvgIcon('layers', Math.round(18 * scale)));
            card.appendChild(icWrap);
        }

        const body = el('div', { style: { flex: '1', minWidth: '0', display: 'flex', flexDirection: 'column', gap: `${Math.round(3 * scale)}px` } });
        const title = el('strong', { style: { fontSize: `${Math.max(8, Math.round(12 * scale))}px`, color: pop.title_color || '#f0f0f2' }, textContent: tr('mocks.server_name') });
        body.appendChild(title);
        if (pop.show_desc !== false) {
            body.appendChild(el('span', { style: { fontSize: `${Math.max(7, Math.round(10 * scale))}px`, color: 'rgba(240,240,242,0.58)' }, textContent: 'Modded survival' }));
        }
        const badges = el('div', { style: { display: 'flex', gap: `${Math.round(4 * scale)}px` } });
        if (pop.show_version !== false) {
            const p = el('span', { className: 'cc-preview-popover-pill', textContent: '1.20.1' });
            if (pop.pill_bg) p.style.background = pop.pill_bg;
            if (pop.pill_color) p.style.color = pop.pill_color;
            badges.appendChild(p);
        }
        if (pop.show_loader !== false) {
            const p = el('span', { className: 'cc-preview-popover-pill', textContent: 'Forge' });
            p.style.color = pop.pill_color || theme.accent_color || '#00bd7a';
            if (pop.pill_bg) p.style.background = pop.pill_bg;
            badges.appendChild(p);
        }
        if (badges.children.length > 0) body.appendChild(badges);
        card.appendChild(body);

        if (pop.show_dot !== false) {
            const dot = el('span', { className: 'cc-mock-dot' });
            dot.style.background = pop.dot_color || theme.accent_color || '#00bd7a';
            card.appendChild(dot);
        }
        panel.appendChild(card);
        return panel;
    }

    function renderSystemMockup(item, s, theme) {
        const scale = currentScale();
        const box = el('div', { className: 'cc-canvas-el-inner' });

        if (item.id === 'player_avatar') {
            const av = el('div', { className: 'cc-mock-avatar' });
            av.style.borderColor = theme.accent_color || '#00bd7a';
            const face = createSvgIcon('user', Math.round(24 * scale));
            if (face) { face.style.color = '#fff'; av.appendChild(face); }
            box.appendChild(av);
            return box;
        }
        if (item.id === 'player_role') {
            const pill = el('div', { className: 'cc-mock-pill', textContent: tr('mocks.admin') });
            pill.style.background = s.bg || 'rgba(0, 189, 122, 0.16)';
            pill.style.border = `1px solid ${s.border_color || theme.accent_color || '#00bd7a'}`;
            pill.style.color = s.color || theme.accent_color || '#00bd7a';
            box.appendChild(pill);
            return box;
        }
        if (item.id === 'player_money') {
            const pill = el('div', { className: 'cc-mock-pill', textContent: tr('mocks.points') });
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
            box.style.justifyContent = 'flex-start';
            box.appendChild(el('div', { className: 'cc-mock-news' }, [
                el('div', { className: 'cc-mock-news-card' }, [
                    el('div', { className: 'cc-mock-news-head' }, [
                        el('span', { textContent: item.text || tr('mocks.news_title') }),
                        el('span', { style: { color: theme.accent_color || '#00bd7a', fontSize: `${Math.round(12 * scale)}px`, fontWeight: '700' }, textContent: '24/12' }),
                    ]),
                    el('div', { className: 'cc-mock-news-body', textContent: tr('mocks.news_body') }),
                ]),
            ]));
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
            box.appendChild(el('span', { textContent: item.text || tr('mocks.maintenance') }));
            return box;
        }
        if (item.id === 'server_status') {
            box.style.background = s.bg || theme.card_bg || 'rgba(18, 20, 28, 0.78)';
            box.style.border = `1px solid ${s.border_color || theme.card_border || 'rgba(255,255,255,0.1)'}`;
            box.appendChild(el('div', { className: 'cc-mock-server' }, [
                el('div', { style: { display: 'flex', flexDirection: 'column', minWidth: '0', textAlign: 'left' } }, [
                    el('strong', { style: { fontSize: `${Math.max(9, Math.round(13 * scale))}px`, color: s.color || theme.text_primary || '#f0f0f2' }, textContent: item.text || tr('mocks.server_name') }),
                    el('span', { style: { fontSize: `${Math.max(8, Math.round(10 * scale))}px`, color: theme.text_secondary || '#a0a6b5' }, textContent: tr('mocks.online') }),
                ]),
                el('div', { style: { display: 'flex', alignItems: 'center', gap: `${Math.round(5 * scale)}px`, background: 'rgba(0,0,0,0.35)', padding: `${Math.round(3 * scale)}px ${Math.round(7 * scale)}px`, borderRadius: `${Math.round(6 * scale)}px`, fontSize: `${Math.max(8, Math.round(11 * scale))}px` } }, [
                    el('span', { textContent: '12' }),
                    el('span', { className: 'cc-mock-dot' }),
                ]),
            ]));
            return box;
        }
        const accent = theme.accent_color || '#00bd7a';
        const unit = lStr('ram_unit');
        if (item.id === 'login_header') {
            box.style.gap = `${Math.round(10 * scale)}px`;
            box.style.color = s.color || theme.text_primary || '#f0f0f2';
            const c = item.content || {};
            if (state.previewAuthMode === 'microsoft' && (!c.icon || c.icon === 'default')) {
                const msHero = createSvgIcon('microsoft', Math.round(52 * scale));
                if (msHero) box.appendChild(msHero);
            } else {
                const iconEl = createSvgIcon(c.icon && c.icon !== 'none' ? c.icon : 'user', Math.round(48 * scale));
                if (iconEl) {
                    iconEl.style.color = s.color || accent;
                    iconEl.style.filter = `drop-shadow(0 ${Math.round(4 * scale)}px ${Math.round(12 * scale)}px ${accent}66)`;
                    box.appendChild(iconEl);
                }
            }
            box.appendChild(el('span', {
                style: {
                    fontSize: `${Math.max(12, Math.round((s.font_size || 26) * scale))}px`,
                    fontWeight: s.font_weight || '700',
                    color: s.color || '#ffffff',
                    letterSpacing: '-0.3px',
                },
                textContent: getLocText(item, 'text', 'text_i18n') || lStr('connect'),
            }));
            return box;
        }
        if (item.id === 'login_microsoft_desc') {
            box.style.color = s.color || 'rgba(255,255,255,0.72)';
            box.style.fontSize = `${Math.max(9, Math.round((s.font_size || 13) * scale))}px`;
            box.style.lineHeight = '1.4';
            box.style.textAlign = 'center';
            box.textContent = getLocText(item, 'text', 'text_i18n') || lStr('microsoft_login_desc');
            return box;
        }
        if (item.id === 'login_azuriom_form') {
            box.style.gap = `${Math.round(14 * scale)}px`;
            box.style.padding = `${Math.round(2 * scale)}px 0`;
            box.style.justifyContent = 'center';
            const mkField = (lbl) => el('div', { style: { width: '100%', display: 'flex', flexDirection: 'column', gap: `${Math.round(6 * scale)}px`, textAlign: 'left' } }, [
                el('span', {
                    style: { fontSize: `${Math.max(7, Math.round(11 * scale))}px`, fontWeight: '600', letterSpacing: '0.8px', textTransform: 'uppercase', color: 'rgba(255,255,255,0.62)' },
                    textContent: lbl,
                }),
                el('div', {
                    style: { width: '100%', height: `${Math.max(24, Math.round(48 * scale))}px`, borderRadius: `${Math.round(14 * scale)}px`, background: 'rgba(0,0,0,0.32)', border: '1px solid rgba(255,255,255,0.1)', boxSizing: 'border-box' },
                }),
            ]);
            box.appendChild(mkField(lStr('username')));
            box.appendChild(mkField(lStr('password')));
            return box;
        }
        if (item.id === 'login_button') {
            box.style.background = s.bg || `linear-gradient(180deg, ${accent} 0%, ${accent}dd 100%)`;
            box.style.color = s.color || '#0a0a0a';
            box.style.borderRadius = `${Math.round((s.radius ?? 14) * scale)}px`;
            box.style.fontWeight = s.font_weight || '700';
            box.style.letterSpacing = '1px';
            box.style.textTransform = 'uppercase';
            box.style.fontSize = `${Math.max(9, Math.round((s.font_size || 15) * scale))}px`;
            box.style.boxShadow = `0 ${Math.round(6 * scale)}px ${Math.round(18 * scale)}px ${accent}55`;
            box.appendChild(renderButtonContent(item, scale));
            return box;
        }
        if (item.id === 'login_microsoft_section') {
            box.style.background = s.bg || (state.previewAuthMode === 'microsoft' ? 'linear-gradient(180deg, #0078d4 0%, #005a9e 100%)' : 'rgba(255,255,255,0.06)');
            box.style.border = `1px solid ${s.border_color || 'rgba(255,255,255,0.14)'}`;
            box.style.borderRadius = `${Math.round((s.radius ?? 14) * scale)}px`;
            box.style.color = s.color || '#ffffff';
            box.style.fontWeight = '600';
            box.style.fontSize = `${Math.max(8, Math.round((s.font_size || 14) * scale))}px`;
            box.appendChild(renderButtonContent(item, scale));
            return box;
        }
        if (item.id === 'login_forgot_link' || item.id === 'login_register_link') {
            box.style.background = s.bg || 'transparent';
            box.style.color = s.color || 'rgba(255,255,255,0.62)';
            box.style.fontSize = `${Math.max(8, Math.round((s.font_size || 13) * scale))}px`;
            box.style.fontWeight = '500';
            const txt = getLocText(item, 'text', 'text_i18n') || DEFAULT_SYSTEM_MOCK_TEXT[item.id]();
            box.appendChild(el('span', { textContent: txt }));
            return box;
        }
        if (item.id === 'login_cancel_btn') {
            box.style.background = s.bg || 'transparent';
            box.style.color = s.color || 'rgba(255,255,255,0.52)';
            box.style.fontSize = `${Math.max(8, Math.round((s.font_size || 13.5) * scale))}px`;
            box.style.fontWeight = '500';
            box.appendChild(el('span', { textContent: getLocText(item, 'text', 'text_i18n') || lStr('cancel') }));
            return box;
        }
        if (item.id === 'settings_sidebar') {
            box.style.background = s.bg || 'rgba(10, 10, 12, 0.7)';
            box.style.borderRight = `1px solid ${s.border_color || 'rgba(255,255,255,0.06)'}`;
            return box;
        }
        if (item.id === 'settings_save_tab') {
            box.style.background = s.bg || `linear-gradient(180deg, ${accent} 0%, ${accent}dd 100%)`;
            box.style.border = '1px solid transparent';
            box.style.borderRadius = `${Math.round((s.radius ?? 10) * scale)}px`;
            box.style.color = s.color || '#0a0a0a';
            box.style.fontWeight = '600';
            box.style.boxShadow = `0 ${Math.round(2 * scale)}px ${Math.round(10 * scale)}px ${accent}44`;
            box.appendChild(renderButtonContent(item, scale));
            return box;
        }
        if (item.id === 'settings_add_account_btn') {
            box.style.background = s.bg || 'rgba(255,255,255,0.03)';
            box.style.border = `${Math.max(1, Math.round(2 * scale))}px dashed ${s.border_color || 'rgba(255,255,255,0.22)'}`;
            box.style.borderRadius = `${Math.round((s.radius ?? 12) * scale)}px`;
            box.style.color = s.color || 'rgba(255,255,255,0.75)';
            box.style.fontWeight = '600';
            box.style.fontSize = `${Math.max(9, Math.round((s.font_size || 15) * scale))}px`;
            box.style.justifyContent = 'center';
            box.style.alignItems = 'center';
            box.appendChild(renderButtonContent(item, scale));
            return box;
        }
        if (item.id.startsWith('settings_') && item.id.endsWith('_tab')) {
            const tabCat = item.id.replace('settings_', '').replace('_tab', '');
            const isActive = tabCat === state.settingsCategory;
            box.style.background = s.bg || (isActive ? `${accent}26` : 'rgba(255,255,255,0.04)');
            box.style.border = `1px solid ${s.border_color || (isActive ? accent : 'rgba(255,255,255,0.08)')}`;
            box.style.borderRadius = `${Math.round((s.radius ?? 10) * scale)}px`;
            box.style.color = s.color || (isActive ? '#fff' : 'rgba(255,255,255,0.7)');
            if (isActive) box.style.boxShadow = `0 0 ${Math.round(18 * scale)}px ${accent}44`;
            box.style.cursor = 'pointer';
            box.style.justifyContent = 'flex-start';
            box.appendChild(renderButtonContent(item, scale));
            return box;
        }
        if (item.id.startsWith('settings_') && item.id.endsWith('_title')) {
            box.style.background = s.bg || 'transparent';
            box.style.color = s.color || '#ffffff';
            box.style.fontWeight = s.font_weight || '600';
            box.style.fontSize = `${Math.max(10, Math.round((s.font_size || 18) * scale))}px`;
            box.appendChild(el('span', { textContent: getLocText(item, 'text', 'text_i18n') || DEFAULT_SYSTEM_MOCK_TEXT[item.id]?.() || systemLabel(item) }));
            return box;
        }
        if (item.id === 'settings_accounts_panel') {
            box.style.background = s.bg || 'transparent';
            box.style.justifyContent = 'flex-start';
            box.style.alignItems = 'stretch';
            box.style.gap = `${Math.round(12 * scale)}px`;
            const mkAccountCard = (name, provider, uuid, active) => el('div', {
                style: {
                    display: 'flex', alignItems: 'center', gap: `${Math.round(14 * scale)}px`,
                    height: `${Math.round(80 * scale)}px`, padding: `0 ${Math.round(16 * scale)}px`,
                    borderRadius: `${Math.round(14 * scale)}px`,
                    background: 'rgba(0,0,0,0.32)',
                    border: `${active ? Math.max(1, Math.round(2 * scale)) : 1}px solid ${active ? accent : 'rgba(255,255,255,0.1)'}`,
                    boxShadow: active ? `0 0 ${Math.round(22 * scale)}px ${accent}33` : 'none',
                },
            }, [
                createPixelAvatarSvg(Math.round(50 * scale)),
                el('div', { style: { flex: '1', minWidth: '0', textAlign: 'left', display: 'flex', flexDirection: 'column', gap: `${Math.round(3 * scale)}px` } }, [
                    el('strong', { style: { fontSize: `${Math.max(9, Math.round(16 * scale))}px`, color: '#fff' }, textContent: name }),
                    el('div', { style: { display: 'flex', alignItems: 'center', gap: `${Math.round(6 * scale)}px`, fontSize: `${Math.max(7, Math.round(11 * scale))}px`, color: 'rgba(255,255,255,0.52)' } }, [
                        el('span', {
                            style: {
                                padding: `${Math.round(1 * scale)}px ${Math.round(6 * scale)}px`,
                                borderRadius: `${Math.round(5 * scale)}px`,
                                background: provider === 'Microsoft' ? 'rgba(5,166,240,0.18)' : `${accent}26`,
                                border: `1px solid ${provider === 'Microsoft' ? 'rgba(5,166,240,0.4)' : `${accent}55`}`,
                                color: provider === 'Microsoft' ? '#5cc8ff' : accent,
                                fontWeight: '600',
                            },
                            textContent: provider,
                        }),
                        el('span', { style: { overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }, textContent: uuid }),
                    ]),
                ]),
                el('div', {
                    style: {
                        width: `${Math.round(40 * scale)}px`, height: `${Math.round(40 * scale)}px`,
                        borderRadius: `${Math.round(10 * scale)}px`,
                        background: 'rgba(239,68,68,0.15)', border: '1px solid rgba(239,68,68,0.3)',
                        color: '#ef4444', display: 'flex', alignItems: 'center', justifyContent: 'center',
                        flexShrink: '0',
                    },
                }, [createUserDeleteSvg(Math.round(19 * scale))]),
            ]);
            box.appendChild(mkAccountCard('Riptiaz', 'Azuriom', 'bc3f5da2-2869-4c8f-a18e-6b25f7361655', true));
            return box;
        }
        if (item.id === 'settings_ram_info' || item.id === 'settings_mods_info' || item.id === 'settings_logs_info') {
            box.style.background = s.bg || 'transparent';
            box.style.color = s.color || 'rgba(255,255,255,0.78)';
            box.style.fontSize = `${Math.max(8, Math.round((s.font_size || 13) * scale))}px`;
            box.style.lineHeight = '1.5';
            box.style.textAlign = 'left';
            box.style.justifyContent = 'flex-start';
            box.style.alignItems = 'flex-start';
            box.style.overflow = 'hidden';
            const richHolder = el('div', { style: { width: '100%' } });
            appendSafeRichText(richHolder, getLocText(item, 'text', 'text_i18n') || DEFAULT_SYSTEM_MOCK_TEXT[item.id]());
            box.appendChild(richHolder);
            return box;
        }
        if (item.id === 'settings_ram_slider') {
            box.style.background = s.bg || 'transparent';
            box.style.padding = `${Math.round(16 * scale)}px ${Math.round(12 * scale)}px 0`;
            const track = el('div', { style: { width: '100%', height: `${Math.max(3, Math.round(4 * scale))}px`, borderRadius: '999px', background: 'rgba(255,255,255,0.16)', position: 'relative' } }, [
                el('div', { style: { position: 'absolute', left: '12%', width: '28%', top: '0', bottom: '0', borderRadius: '999px', background: accent } }),
            ]);
            const mkThumb = (leftPct, label) => el('div', {
                style: {
                    position: 'absolute', left: leftPct, top: '50%', transform: 'translate(-50%, -50%)',
                    width: `${Math.max(12, Math.round(20 * scale))}px`, height: `${Math.max(12, Math.round(20 * scale))}px`,
                    borderRadius: '50%', background: '#ffffff',
                    border: `${Math.max(2, Math.round(3 * scale))}px solid ${accent}`,
                    boxShadow: '0 2px 8px rgba(0,0,0,0.35)',
                },
            }, [
                el('span', {
                    style: {
                        position: 'absolute', bottom: 'calc(100% + 5px)', left: '50%', transform: 'translateX(-50%)',
                        whiteSpace: 'nowrap', fontSize: `${Math.max(7, Math.round(11 * scale))}px`, fontWeight: '600', color: accent,
                    },
                    textContent: label,
                }),
            ]);
            track.appendChild(mkThumb('12%', `2 ${unit}`));
            track.appendChild(mkThumb('40%', `4 ${unit}`));
            box.appendChild(track);
            return box;
        }
        if (item.id === 'settings_ram_stats') {
            box.style.background = s.bg || 'transparent';
            box.style.color = s.color || 'rgba(255,255,255,0.68)';
            box.style.fontSize = `${Math.max(8, Math.round((s.font_size || 13) * scale))}px`;
            box.style.lineHeight = '1.5';
            box.style.gap = `${Math.round(2 * scale)}px`;
            box.appendChild(el('span', { textContent: `16 ${unit} RAM` }));
            box.appendChild(el('span', { textContent: `6.5 ${unit} ${lStr('free_ram')}` }));
            return box;
        }
        if (item.id === 'settings_launch_options') {
            box.style.background = s.bg || 'transparent';
            box.style.flexDirection = 'row';
            box.style.gap = `${Math.round(30 * scale)}px`;
            const opts = [
                { icon: 'minus', active: true, tip: lStr('close_launcher') },
                { icon: 'x-circle', active: false, tip: lStr('close_all') },
                { icon: 'restore', active: false, tip: lStr('open_launcher') },
            ];
            const mkLaunchGlyph = (kind, sz) => {
                const NS = 'http://www.w3.org/2000/svg';
                const svg = document.createElementNS(NS, 'svg');
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('width', String(sz));
                svg.setAttribute('height', String(sz));
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('stroke-width', '2.6');
                svg.setAttribute('stroke-linecap', 'round');
                svg.setAttribute('stroke-linejoin', 'round');
                if (kind === 'minus') {
                    const l = document.createElementNS(NS, 'line');
                    l.setAttribute('x1', '5'); l.setAttribute('y1', '12'); l.setAttribute('x2', '19'); l.setAttribute('y2', '12');
                    svg.appendChild(l);
                } else if (kind === 'x-circle') {
                    const c = document.createElementNS(NS, 'circle');
                    c.setAttribute('cx', '12'); c.setAttribute('cy', '12'); c.setAttribute('r', '9');
                    const l1 = document.createElementNS(NS, 'line');
                    l1.setAttribute('x1', '9'); l1.setAttribute('y1', '9'); l1.setAttribute('x2', '15'); l1.setAttribute('y2', '15');
                    const l2 = document.createElementNS(NS, 'line');
                    l2.setAttribute('x1', '15'); l2.setAttribute('y1', '9'); l2.setAttribute('x2', '9'); l2.setAttribute('y2', '15');
                    svg.appendChild(c); svg.appendChild(l1); svg.appendChild(l2);
                } else {
                    const r1 = document.createElementNS(NS, 'rect');
                    r1.setAttribute('x', '4'); r1.setAttribute('y', '8'); r1.setAttribute('width', '12'); r1.setAttribute('height', '12'); r1.setAttribute('rx', '2');
                    const r2 = document.createElementNS(NS, 'path');
                    r2.setAttribute('d', 'M8 8V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2');
                    svg.appendChild(r1); svg.appendChild(r2);
                }
                return svg;
            };
            opts.forEach((o) => {
                const chip = el('div', {
                    title: o.tip,
                    style: {
                        width: `${Math.round(110 * scale)}px`, height: `${Math.round(110 * scale)}px`,
                        borderRadius: `${Math.round(18 * scale)}px`,
                        background: o.active ? `${accent}2b` : 'rgba(0,0,0,0.32)',
                        border: `${Math.max(1, Math.round(2 * scale))}px solid ${o.active ? accent : 'rgba(255,255,255,0.12)'}`,
                        color: o.active ? accent : 'rgba(255,255,255,0.62)',
                        boxShadow: o.active ? `0 0 ${Math.round(26 * scale)}px ${accent}55` : 'none',
                        display: 'flex', alignItems: 'center', justifyContent: 'center',
                    },
                }, [mkLaunchGlyph(o.icon, Math.round(36 * scale))]);
                box.appendChild(chip);
            });
            return box;
        }
        if (item.id === 'settings_mods_list') {
            box.style.background = s.bg || 'rgba(0,0,0,0.22)';
            box.style.borderRadius = `${Math.round(10 * scale)}px`;
            box.style.padding = `${Math.round(10 * scale)}px`;
            box.style.justifyContent = 'flex-start';
            box.style.alignItems = 'stretch';
            box.style.gap = `${Math.round(10 * scale)}px`;
            const mkModCard = (name, desc, rec, on) => el('div', {
                style: {
                    display: 'flex', alignItems: 'center', gap: `${Math.round(14 * scale)}px`,
                    padding: `${Math.round(12 * scale)}px`,
                    borderRadius: `${Math.round(12 * scale)}px`,
                    background: 'rgba(255,255,255,0.04)', border: '1px solid rgba(255,255,255,0.08)',
                },
            }, [
                el('div', { style: { width: `${Math.round(48 * scale)}px`, height: `${Math.round(48 * scale)}px`, borderRadius: `${Math.round(10 * scale)}px`, background: `${accent}22`, border: `1px solid ${accent}44`, display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: '0', color: accent } }, [createSvgIcon('layers', Math.round(22 * scale))]),
                el('div', { style: { flex: '1', minWidth: '0', textAlign: 'left' } }, [
                    el('div', { style: { display: 'flex', alignItems: 'center', gap: `${Math.round(8 * scale)}px` } }, [
                        el('strong', { style: { fontSize: `${Math.max(8, Math.round(14 * scale))}px`, color: '#fff' }, textContent: name }),
                        ...(rec ? [el('span', { style: { fontSize: `${Math.max(6, Math.round(10 * scale))}px`, padding: `${Math.round(2 * scale)}px ${Math.round(7 * scale)}px`, borderRadius: `${Math.round(5 * scale)}px`, background: `${accent}2b`, border: `1px solid ${accent}`, color: accent }, textContent: lStr('recommended') })] : []),
                    ]),
                    el('div', { style: { fontSize: `${Math.max(7, Math.round(11 * scale))}px`, color: 'rgba(255,255,255,0.58)', marginTop: `${Math.round(3 * scale)}px` }, textContent: desc }),
                ]),
                el('div', { style: { width: `${Math.round(42 * scale)}px`, height: `${Math.round(24 * scale)}px`, borderRadius: '999px', background: on ? `${accent}44` : 'rgba(239,68,68,0.28)', border: `1px solid ${on ? accent : 'rgba(239,68,68,0.5)'}`, position: 'relative', flexShrink: '0' } }, [
                    el('div', { style: { position: 'absolute', top: '50%', transform: 'translateY(-50%)', left: on ? `calc(100% - ${Math.round(20 * scale)}px)` : `${Math.round(2 * scale)}px`, width: `${Math.round(18 * scale)}px`, height: `${Math.round(18 * scale)}px`, borderRadius: '50%', background: on ? accent : '#fff' } }),
                ]),
            ]);
            box.appendChild(mkModCard('Sodium', 'High-performance rendering optimization mod.', true, true));
            box.appendChild(mkModCard('Xaero\'s Minimap', 'Lightweight in-game minimap and waypoints.', false, false));
            return box;
        }
        if (item.id === 'settings_skin_viewer') {
            box.style.background = 'transparent';
            box.style.gap = `${Math.round(10 * scale)}px`;
            box.appendChild(el('div', {
                style: {
                    width: '100%', flex: '1', minHeight: '0',
                    borderRadius: `${Math.round(14 * scale)}px`,
                    background: s.bg || 'rgba(0,0,0,0.34)',
                    border: `1px solid ${s.border_color || 'rgba(255,255,255,0.1)'}`,
                    boxShadow: `0 ${Math.round(8 * scale)}px ${Math.round(24 * scale)}px rgba(0,0,0,0.3)`,
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                },
            }, [createSteveBodySvg(Math.round(196 * scale))]));
            box.appendChild(el('span', { style: { fontSize: `${Math.max(7, Math.round(11 * scale))}px`, color: 'rgba(255,255,255,0.48)' }, textContent: lStr('skin_drag_rotate') }));
            box.appendChild(el('div', {
                style: {
                    display: 'inline-flex', gap: `${Math.round(4 * scale)}px`, padding: `${Math.round(3 * scale)}px`,
                    borderRadius: `${Math.round(10 * scale)}px`, background: 'rgba(0,0,0,0.4)', border: '1px solid rgba(255,255,255,0.1)',
                },
            }, [
                el('span', { style: { padding: `${Math.round(6 * scale)}px ${Math.round(12 * scale)}px`, borderRadius: `${Math.round(7 * scale)}px`, background: accent, color: '#0a0a0a', fontWeight: '600', fontSize: `${Math.max(7, Math.round(11 * scale))}px` }, textContent: lStr('skin_model_classic') }),
                el('span', { style: { padding: `${Math.round(6 * scale)}px ${Math.round(12 * scale)}px`, borderRadius: `${Math.round(7 * scale)}px`, color: 'rgba(255,255,255,0.68)', fontWeight: '500', fontSize: `${Math.max(7, Math.round(11 * scale))}px` }, textContent: lStr('skin_model_slim') }),
            ]));
            return box;
        }
        if (item.id === 'settings_skin_dropzone') {
            box.style.background = s.bg || 'rgba(0,0,0,0.4)';
            box.style.border = `${Math.max(1, Math.round(2 * scale))}px dashed ${s.border_color || 'rgba(255,255,255,0.2)'}`;
            box.style.borderRadius = `${Math.round((s.radius ?? 14) * scale)}px`;
            box.style.gap = `${Math.round(6 * scale)}px`;
            box.style.padding = `${Math.round(14 * scale)}px`;
            const ic = createSvgIcon('download', Math.round(34 * scale));
            if (ic) { ic.style.color = 'rgba(255,255,255,0.45)'; box.appendChild(ic); }
            box.appendChild(el('span', { style: { fontSize: `${Math.max(8, Math.round(14 * scale))}px`, fontWeight: '600', color: 'rgba(255,255,255,0.88)' }, textContent: lStr('dropzone_drag') }));
            box.appendChild(el('span', { style: { fontSize: `${Math.max(7, Math.round(12 * scale))}px`, color: 'rgba(255,255,255,0.5)' }, textContent: lStr('dropzone_click') }));
            box.appendChild(el('span', {
                style: {
                    marginTop: `${Math.round(6 * scale)}px`,
                    padding: `${Math.round(5 * scale)}px ${Math.round(12 * scale)}px`,
                    borderRadius: '999px', background: `${accent}26`, color: accent,
                    fontSize: `${Math.max(7, Math.round(11 * scale))}px`, fontWeight: '500',
                },
                textContent: lStr('dropzone_requirements'),
            }));
            return box;
        }
        if (item.id === 'settings_capes_section') {
            box.style.background = s.bg || 'rgba(0,0,0,0.3)';
            box.style.border = `1px solid ${s.border_color || 'rgba(255,255,255,0.08)'}`;
            box.style.borderRadius = `${Math.round((s.radius ?? 14) * scale)}px`;
            box.style.padding = `${Math.round(12 * scale)}px ${Math.round(18 * scale)}px`;
            box.style.alignItems = 'flex-start';
            box.style.justifyContent = 'flex-start';
            box.style.gap = `${Math.round(8 * scale)}px`;
            box.appendChild(el('span', { style: { fontSize: `${Math.max(7, Math.round(12 * scale))}px`, fontWeight: '600', color: 'rgba(255,255,255,0.82)' }, textContent: `${lStr('official_capes')} (Microsoft)` }));
            box.appendChild(el('div', { style: { display: 'flex', gap: `${Math.round(10 * scale)}px` } }, [
                el('div', { style: { width: `${Math.round(74 * scale)}px`, height: `${Math.round(56 * scale)}px`, borderRadius: `${Math.round(8 * scale)}px`, background: `${accent}22`, border: `1px solid ${accent}`, display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: `${Math.max(6, Math.round(10 * scale))}px`, color: '#fff' }, textContent: 'Migrator' }),
                el('div', { style: { width: `${Math.round(74 * scale)}px`, height: `${Math.round(56 * scale)}px`, borderRadius: `${Math.round(8 * scale)}px`, background: 'rgba(255,255,255,0.04)', border: '1px solid rgba(255,255,255,0.1)', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: `${Math.max(6, Math.round(10 * scale))}px`, color: 'rgba(255,255,255,0.68)' }, textContent: 'Vanilla' }),
            ]));
            return box;
        }
        if (item.id === 'settings_lang_selector') {
            box.style.background = s.bg || 'rgba(0,0,0,0.32)';
            box.style.border = `1px solid ${s.border_color || 'rgba(255,255,255,0.08)'}`;
            box.style.borderRadius = `${Math.round((s.radius ?? 14) * scale)}px`;
            box.style.gap = `${Math.round(14 * scale)}px`;
            box.style.padding = `${Math.round(20 * scale)}px ${Math.round(26 * scale)}px`;
            box.appendChild(el('span', { style: { fontSize: `${Math.max(8, Math.round(13 * scale))}px`, color: 'rgba(255,255,255,0.75)', lineHeight: '1.5' }, textContent: lStr('language_desc') }));
            const curLangLabel = activePreviewLang().toUpperCase();
            box.appendChild(el('div', {
                style: {
                    width: '82%', padding: `${Math.round(11 * scale)}px ${Math.round(16 * scale)}px`,
                    borderRadius: `${Math.round(10 * scale)}px`, background: 'rgba(12,14,22,0.85)',
                    border: '1px solid rgba(255,255,255,0.14)', color: '#f0f0f2',
                    display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                    fontSize: `${Math.max(8, Math.round(14 * scale))}px`, fontWeight: '500',
                },
            }, [
                el('span', { textContent: `Auto (${curLangLabel})` }),
                el('span', { style: { opacity: '0.7' }, textContent: '⌄' }),
            ]));
            return box;
        }
        if (item.id.startsWith('settings_') && item.id.endsWith('_panel')) {
            const isCardPanel = item.id === 'settings_ram_panel' || item.id === 'settings_mods_panel';
            box.style.background = s.bg || (isCardPanel ? 'rgba(0,0,0,0.3)' : 'transparent');
            box.style.border = isCardPanel ? `1px solid ${s.border_color || 'rgba(255,255,255,0.08)'}` : '1px dashed rgba(255,255,255,0.1)';
            box.style.borderRadius = `${Math.round((s.radius ?? 14) * scale)}px`;
            box.style.color = 'rgba(240,240,242,0.35)';
            box.style.fontSize = `${Math.max(7, Math.round(10 * scale))}px`;
            box.style.justifyContent = 'flex-start';
            box.style.alignItems = 'flex-start';
            box.style.padding = `${Math.round(5 * scale)}px ${Math.round(9 * scale)}px`;
            box.appendChild(el('span', { textContent: systemLabel(item) }));
            return box;
        }
        box.appendChild(el('span', { textContent: getLocText(item, 'text', 'text_i18n') || systemLabel(item) }));
        return box;
    }

    function renderCanvas(skipIframePost = false) {
        const theme = state.layout.theme || {};
        const customPage = getCurrentCustomPage();
        const vp = currentVp();

        canvasFrame.classList.toggle('show-grid', state.showGrid);
        canvasFrame.classList.toggle('vp-compact', state.viewport === 'compact');
        canvasFrame.classList.toggle('vp-large', state.viewport === 'large');
        updateCanvasScale();
        const scale = currentScale();

        if (useLiveIframe && !skipIframePost) {
            postPreviewRender();
        }

        const bgColor = (customPage && customPage.bg_color) || theme.bg_color || '#0e1015';
        const bgImageUrl = safeHttpUrl((customPage && customPage.bg_image) || theme.bg_image || '');
        canvasFrame.style.backgroundColor = bgColor;
        canvasFrame.style.backgroundImage = bgImageUrl
            ? `url("${bgImageUrl}")`
            : 'radial-gradient(circle at 20% 20%, rgba(40, 56, 82, 0.45), transparent 55%), radial-gradient(circle at 80% 80%, rgba(0, 189, 122, 0.14), transparent 50%)';
        canvasFrame.style.backgroundSize = 'cover';
        canvasFrame.style.backgroundPosition = 'center';
        canvasFrame.style.fontFamily = resolveFontStack(theme) || FONT_STACKS.Poppins;

        canvasOverlay.style.background = `rgba(0, 0, 0, ${clamp(theme.bg_overlay_opacity ?? 0.4, 0, 0.95)})`;

        let contextBar = root.querySelector('#cc-context-bar');
        if (!contextBar) {
            const stageWrap = root.querySelector('.cc-builder-stage-wrap');
            const vpOuter = root.querySelector('.cc-builder-viewport-outer');
            if (stageWrap && vpOuter) {
                contextBar = el('div', { id: 'cc-context-bar', className: 'd-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 border-bottom bg-body-tertiary' });
                stageWrap.insertBefore(contextBar, vpOuter);
            }
        }
        if (contextBar) {
            contextBar.innerHTML = '';
            const leftGrp = el('div', { className: 'd-flex align-items-center gap-1 flex-wrap' });
            if (state.activePageId === 'settings') {
                leftGrp.appendChild(el('span', { className: 'small text-muted me-1 fw-semibold', textContent: `${tr('sections.settings_category')} :` }));
                SETTINGS_CATEGORIES.forEach((cat) => {
                    leftGrp.appendChild(el('button', {
                        type: 'button',
                        className: `btn btn-sm ${state.settingsCategory === cat ? 'btn-primary' : 'btn-outline-secondary'}`,
                        textContent: tr(`labels.cat_${cat}`),
                        onclick: () => {
                            state.settingsCategory = cat;
                            state.selectedElementId = null;
                            liveRects = {};
                            renderCanvas();
                            renderLeftPanel();
                            renderRightPanel();
                        },
                    }));
                });
            } else if (state.activePageId === 'login') {
                leftGrp.appendChild(el('span', { className: 'small text-muted me-1 fw-semibold', textContent: `${tr('sections.login_auth_preview')} :` }));
                ['azuriom', 'microsoft', 'both'].forEach((m) => {
                    leftGrp.appendChild(el('button', {
                        type: 'button',
                        className: `btn btn-sm ${state.previewAuthMode === m ? 'btn-primary' : 'btn-outline-secondary'}`,
                        textContent: tr(`labels.auth_${m}`),
                        onclick: () => {
                            state.previewAuthMode = m;
                            liveRects = {};
                            const sel = getSelectedElement();
                            if (sel && !isElementShownInActivePreview(sel)) {
                                state.selectedElementId = null;
                            }
                            renderCanvas();
                            renderLeftPanel();
                            renderRightPanel();
                        },
                    }));
                });
            }
            contextBar.appendChild(leftGrp);

            const langGrp = el('div', { className: 'd-flex align-items-center gap-1' });
            langGrp.appendChild(el('span', { className: 'small text-muted fw-semibold', textContent: `${tr('labels.edit_lang')} :` }));
            const langSel = el('select', {
                className: 'form-select form-select-sm',
                style: { width: 'auto', minWidth: '130px' },
                onchange: (e) => {
                    state.editLang = e.target.value;
                    renderCanvas();
                    renderRightPanel();
                },
            }, [
                el('option', { value: '', textContent: tr('labels.edit_lang_base'), selected: state.editLang === '' }),
                ...(state.layout.languages || []).map((l) => el('option', {
                    value: l.code,
                    textContent: `${l.name} (${l.code})`,
                    selected: state.editLang === l.code,
                })),
            ]);
            langGrp.appendChild(langSel);
            contextBar.appendChild(langGrp);
        }

        const homeEls = state.layout.elements?.home || [];
        const hasBackdropNavbar = Boolean(state.layout.explicit_nav || homeEls.some((i) => i && i.type === 'backdrop'));
        const sbPos = theme.sidebar_position || 'left';
        const showGuide = state.activePageId === 'home' && sbPos !== 'none' && !hasBackdropNavbar;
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
        if (state.activePageId === 'login') {
            canvasLoginCard.style.background = theme.card_bg || 'rgba(10, 10, 12, 0.7)';
            canvasLoginCard.style.backdropFilter = `blur(${clamp(theme.glass_blur ?? 20, 0, 32)}px)`;
            canvasLoginCard.style.webkitBackdropFilter = `blur(${clamp(theme.glass_blur ?? 20, 0, 32)}px)`;
            canvasLoginCard.style.borderColor = theme.card_border || 'rgba(255, 255, 255, 0.12)';
        }

        if (activePageLabel) {
            activePageLabel.textContent = customPage
                ? tr('screens.label_page', { title: getLocText(customPage, 'title', 'title_i18n') || customPage.title })
                : tr(`screens.label_${state.activePageId}`);
        }

        canvasSurface.innerHTML = '';
        if (!useLiveIframe && state.activePageId === 'login' && state.previewAuthMode === 'both') {
            const loginEls = getCurrentElements();
            const loginDetached = loginEls.some((it) =>
                it && (it.id === 'login_azuriom_form' || it.id === 'login_button' || it.id === 'login_microsoft_section')
                && it.layout?.mode === 'free'
            );
            if (!loginDetached) {
                const dragbarPx = 26;
                const cardW = Math.min(420, vp.w - 40);
                const cardH = Math.min(580, vp.h - 56);
                const sY = cardH / 580;
                const cy = dragbarPx + (vp.h - dragbarPx - cardH) / 2;
                const innerW = cardW - 72;
                const ix = (vp.w - cardW) / 2 + 36;
                const midY = cy + 367 * sY;
                canvasSurface.appendChild(el('div', {
                    style: {
                        position: 'absolute',
                        left: `${(ix / vp.w) * 100}%`,
                        width: `${(innerW / vp.w) * 100}%`,
                        top: `${(midY / vp.h) * 100}%`,
                        transform: 'translateY(-50%)',
                        display: 'flex', alignItems: 'center', gap: `${Math.round(10 * scale)}px`,
                        pointerEvents: 'none', zIndex: '4',
                        fontSize: `${Math.max(7, Math.round(11 * scale))}px`, fontWeight: '600',
                        color: 'rgba(255,255,255,0.45)', letterSpacing: '1px',
                    },
                }, [
                    el('div', { style: { flex: '1', height: '1px', background: 'rgba(255,255,255,0.12)' } }),
                    el('span', { textContent: lStr('or_divider') }),
                    el('div', { style: { flex: '1', height: '1px', background: 'rgba(255,255,255,0.12)' } }),
                ]));
            }
        }
        const list = getCurrentElements().filter((it) => isElementShownInActivePreview(it));
        if (customPage) {
            list.push(...getCustomPageVirtualItems(customPage));
        }

        const CONTAINER_HITBOX_LOW = new Set(['login_card', 'settings_sidebar', '__page_header__']);
        const CONTAINER_HITBOX_MID = new Set(['login_azuriom_form', 'login_microsoft_section', 'settings_launch_options']);

        list.forEach((item) => {
            if (!item.isVirtualPagePart) ensureContent(item);
            if (useLiveIframe && previewReady && draggingItemId !== item.id && (item.type === 'system' || item.isVirtualPagePart)) {
                const lr = liveRects && liveRects[item.id];
                // Never draw phantom fallback hitboxes at (10%, 10%, 20%, 10%) for hidden/0px/unmeasured real elements
                if (!lr || (!lr.visible && item.visible !== false)) {
                    return;
                }
            }
            const rect = getVisualRect(item);
            const s = item.style || {};
            const isSelected = state.selectedElementId === item.id;
            const idStr = String(item.id || '');
            const isBackdrop = item.type === 'backdrop';
            const isContainer = isBackdrop
                || CONTAINER_HITBOX_LOW.has(idStr)
                || CONTAINER_HITBOX_MID.has(idStr)
                || idStr === 'news_section'
                || idStr.endsWith('_panel');

            const node = el('div', {
                className: `cc-canvas-el${isContainer ? ' is-container-hitbox' : ''}${isSelected ? ' selected' : ''}${item.visible === false ? ' hidden-el' : ''}`,
                'data-el-id': item.id,
                title: getLocText(item.content, 'tooltip', 'tooltip_i18n') || '',
            });
            node.style.left = `${rect.x}%`;
            node.style.top = `${rect.y}%`;
            node.style.width = `${rect.w}%`;
            node.style.height = `${rect.h}%`;
            let hitboxZ = Math.max(15, Number(item.layout?.z || 20));
            if (isBackdrop || CONTAINER_HITBOX_LOW.has(idStr)) hitboxZ = 1;
            else if (idStr.endsWith('_panel')) hitboxZ = 2;
            else if (CONTAINER_HITBOX_MID.has(idStr)) hitboxZ = 3;
            else if (idStr === 'news_section') hitboxZ = 4;
            node.style.zIndex = String(hitboxZ);
            const radiusPx = s.radius !== null && s.radius !== undefined ? s.radius : (theme.border_radius ?? 12);
            node.style.borderRadius = `${Math.round(radiusPx * scale)}px`;
            if (!useLiveIframe) {
                node.style.opacity = String(clamp(s.opacity ?? 1, 0.1, 1));
                const customStack = resolveFontStack(s);
                if (customStack) node.style.fontFamily = customStack;
                if (s.font_weight) node.style.fontWeight = s.font_weight;
            }

            node.appendChild(el('span', {
                className: 'cc-canvas-el-badge',
                textContent: `${item.protected ? '🔒 ' : ''}${systemLabel(item)}${item.layout?.mode === 'default' ? ' (auto)' : ''}`,
            }));

            if (useLiveIframe) {
                // Real Launcher pixels are rendered inside the scaled iframe below this transparent hitbox.
            } else if (item.type === 'system') {
                node.appendChild(renderSystemMockup(item, s, theme));
                if (item.id === 'instance_selector' && isSelected && state.previewPopover) {
                    node.appendChild(renderPopoverPreview(item, theme, rect));
                }
            } else if (item.type === 'backdrop') {
                const inner = el('div', { className: 'cc-canvas-el-inner' });
                inner.style.background = s.bg || 'rgba(10, 10, 12, 0.72)';
                inner.style.border = `${s.border_width > 0 ? s.border_width : 1}px solid ${s.border_color || 'rgba(255, 255, 255, 0.08)'}`;
                inner.style.borderRadius = `${Math.round(radiusPx * scale)}px`;
                const blur = s.blur !== null && s.blur !== undefined ? s.blur : theme.glass_blur;
                if (blur > 0) inner.style.backdropFilter = `blur(${Math.round(blur * scale)}px)`;
                if (s.shadow && SHADOW_MAP[s.shadow]) inner.style.boxShadow = SHADOW_MAP[s.shadow];
                node.appendChild(inner);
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

                if (item.type === 'dropdown' && (state.previewDropdownId === item.id || isSelected)) {
                    const dir = resolveDropdownDir(item, rect);
                    const menu = el('div', { className: `cc-preview-dropdown-menu dir-${dir}` });
                    const mItems = item.content.menu_items || [];
                    if (mItems.length === 0) {
                        menu.appendChild(el('div', { className: 'cc-preview-dropdown-item text-muted', textContent: tr('labels.menu_empty') }));
                    } else {
                        mItems.forEach((mi) => {
                            const row = el('div', { className: 'cc-preview-dropdown-item' });
                            if (mi.icon_url && safeHttpUrl(mi.icon_url)) {
                                row.appendChild(el('img', { src: safeHttpUrl(mi.icon_url), alt: '', className: 'cc-preview-btn-img' }));
                            } else if (mi.icon && mi.icon !== 'none') {
                                const ico = createSvgIcon(mi.icon, Math.max(10, Math.round(13 * scale)));
                                if (ico) row.appendChild(ico);
                            }
                            row.appendChild(el('span', { textContent: mi.label || tr('mocks.link_default') }));
                            menu.appendChild(row);
                        });
                    }
                    node.appendChild(menu);
                }
            } else if (item.type === 'advert') {
                const inner = el('div', { className: 'cc-canvas-el-inner' });
                inner.style.background = s.bg || 'linear-gradient(90deg, rgba(180,40,40,0.92), rgba(140,25,25,0.95))';
                inner.style.border = `${s.border_width || 1}px solid ${s.border_color || 'rgba(255,100,100,0.25)'}`;
                inner.style.color = s.color || '#ffffff';
                const adv = el('div', { className: 'cc-preview-advert', textContent: item.text || tr('labels.advert_default_msg') });
                adv.style.fontSize = `${Math.max(8, Math.round((s.font_size || 15) * scale))}px`;
                inner.appendChild(adv);
                node.appendChild(inner);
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
                        inner.appendChild(el('span', { style: { fontSize: `${Math.round(11 * scale)}px`, opacity: '0.7' }, textContent: tr('mocks.image_empty') }));
                    }
                } else if (item.type === 'video') {
                    inner.appendChild(createSvgIcon('video', Math.round(26 * scale)));
                    inner.appendChild(el('span', { style: { fontSize: `${Math.round(11 * scale)}px`, opacity: '0.75' }, textContent: item.content?.url ? tr('mocks.video_configured') : tr('mocks.video_empty') }));
                } else if (item.type === 'divider') {
                    inner.appendChild(el('div', { style: { width: '100%', height: '2px', borderRadius: '2px', background: s.color || theme.accent_color || '#00bd7a' } }));
                } else if (item.type === 'card') {
                    inner.appendChild(el('strong', { textContent: getLocText(item, 'text', 'text_i18n') || systemLabel(item) }));
                    const subTxt = getLocText(item.content, 'subtitle', 'subtitle_i18n');
                    if (subTxt) {
                        inner.appendChild(el('span', { style: { opacity: '0.8', fontSize: '0.86em' }, textContent: subTxt }));
                    }
                } else if (item.type === 'text') {
                    const holder = el('div', { style: { width: '100%' } });
                    appendSafeRichText(holder, getLocText(item, 'text', 'text_i18n') || systemLabel(item));
                    inner.appendChild(holder);
                } else {
                    inner.appendChild(el('span', { textContent: getLocText(item, 'text', 'text_i18n') || systemLabel(item) }));
                }
                node.appendChild(inner);
            }

            const handle = el('div', { className: 'cc-resize-handle' });
            node.appendChild(handle);

            // Selection & Drag with smart alignment guides + overlap click-cycling
            node.addEventListener('pointerdown', (ev) => {
                if (ev.target === handle) return;
                ev.preventDefault();

                const stackNodes = (typeof document.elementsFromPoint === 'function'
                    ? document.elementsFromPoint(ev.clientX, ev.clientY)
                    : [node]
                ).filter((n) => n.classList && n.classList.contains('cc-canvas-el') && canvasSurface.contains(n));
                const stackIds = stackNodes.map((n) => n.dataset.elId).filter(Boolean);
                const stackKey = stackIds.join('|');
                const sameSpot = Math.hypot(ev.clientX - lastOverlapClick.x, ev.clientY - lastOverlapClick.y) <= 8
                    && lastOverlapClick.key === stackKey;
                const prevSelectedId = state.selectedElementId;
                const activeItem = (sameSpot && stackIds.includes(prevSelectedId))
                    ? (list.find((it) => it.id === prevSelectedId) || item)
                    : item;
                const activeNode = (activeItem.id === item.id)
                    ? node
                    : (stackNodes.find((n) => n.dataset.elId === activeItem.id) || node);

                state.selectedElementId = activeItem.id;
                state.previewDropdownId = activeItem.type === 'dropdown' ? activeItem.id : null;
                state.previewPopover = activeItem.id === 'instance_selector';
                state.rightTab = 'element';
                syncRightTabs();

                const startRect = canvasSurface.getBoundingClientRect();
                const startX = ev.clientX;
                const startY = ev.clientY;
                const origRect = getVisualRect(activeItem);
                const fullPageList = getCurrentElements();
                const linkedSnaps = activeItem.isVirtualPagePart
                    ? []
                    : getLinkedDescendants(activeItem.id, fullPageList).map((child) => ({
                        item: child,
                        node: canvasSurface.querySelector(`[data-el-id="${CSS.escape(child.id)}"]`),
                        origRect: getVisualRect(child),
                        shouldPersistFree: child.layout?.mode === 'free' || (child.layout?.parent_id && child.layout.parent_id !== 'none'),
                    }));
                let moved = false;
                coordReadout.textContent = formatCoords(origRect);

                const onMove = (moveEv) => {
                    const dx = ((moveEv.clientX - startX) / startRect.width) * 100;
                    const dy = ((moveEv.clientY - startY) / startRect.height) * 100;
                    if (!moved && Math.abs(dx) < 0.35 && Math.abs(dy) < 0.35) return;
                    if (!moved) {
                        pushHistory();
                        moved = true;
                        draggingItemId = activeItem.id;
                        activeItem.layout.mode = 'free';
                        activeItem.layout.x = origRect.x;
                        activeItem.layout.y = origRect.y;
                        activeItem.layout.w = origRect.w;
                        activeItem.layout.h = origRect.h;
                        linkedSnaps.forEach((snap) => {
                            if (snap.shouldPersistFree && snap.item.layout) {
                                snap.item.layout.mode = 'free';
                                snap.item.layout.x = snap.origRect.x;
                                snap.item.layout.y = snap.origRect.y;
                                snap.item.layout.w = snap.origRect.w;
                                snap.item.layout.h = snap.origRect.h;
                            }
                        });
                    }
                    const rawX = clamp(origRect.x + dx, 0, Math.max(0, 100 - activeItem.layout.w));
                    const rawY = clamp(origRect.y + dy, 0, Math.max(0, 100 - activeItem.layout.h));
                    const snapped = applySmartMoveSnap(rawX, rawY, activeItem.layout.w, activeItem.layout.h, activeItem.id);
                    const nextX = snapped.vGuides.length ? snapped.x : snap(rawX, state.snapToGrid);
                    const nextY = snapped.hGuides.length ? snapped.y : snap(rawY, state.snapToGrid);
                    const actualDx = nextX - origRect.x;
                    const actualDy = nextY - origRect.y;
                    activeItem.layout.x = nextX;
                    activeItem.layout.y = nextY;
                    activeNode.style.left = `${nextX}%`;
                    activeNode.style.top = `${nextY}%`;
                    postPreviewPatch(activeItem.id, activeItem.layout);
                    linkedSnaps.forEach((ls) => {
                        const cx = clamp(ls.origRect.x + actualDx, 0, Math.max(0, 100 - ls.origRect.w));
                        const cy = clamp(ls.origRect.y + actualDy, 0, Math.max(0, 100 - ls.origRect.h));
                        if (ls.node) {
                            ls.node.style.left = `${cx}%`;
                            ls.node.style.top = `${cy}%`;
                        }
                        if (ls.shouldPersistFree && ls.item.layout) {
                            ls.item.layout.x = cx;
                            ls.item.layout.y = cy;
                            postPreviewPatch(ls.item.id, ls.item.layout);
                        }
                    });
                    renderGuides(snapped.vGuides, snapped.hGuides);
                    coordReadout.textContent = formatCoords(activeItem.layout);
                };

                const onUp = () => {
                    window.removeEventListener('pointermove', onMove);
                    window.removeEventListener('pointerup', onUp);
                    draggingItemId = null;
                    clearGuides();
                    if (!moved && sameSpot && stackIds.length > 1) {
                        // Second click at the exact same overlapping spot cycles to the next element underneath
                        const curIdx = stackIds.indexOf(prevSelectedId);
                        const nextId = stackIds[(curIdx + 1) % stackIds.length];
                        const nextItem = list.find((it) => it.id === nextId);
                        if (nextItem) {
                            state.selectedElementId = nextItem.id;
                            state.previewDropdownId = nextItem.type === 'dropdown' ? nextItem.id : null;
                            state.previewPopover = nextItem.id === 'instance_selector';
                        }
                    }
                    if (!moved) {
                        lastOverlapClick = { x: startX, y: startY, key: stackKey, idx: stackIds.indexOf(state.selectedElementId) };
                    } else {
                        lastOverlapClick = { x: -999, y: -999, key: '', idx: 0 };
                    }
                    renderLeftPanel();
                    renderCanvas();
                    renderRightPanel();
                };

                window.addEventListener('pointermove', onMove);
                window.addEventListener('pointerup', onUp);
                canvasSurface.querySelectorAll('.cc-canvas-el').forEach((n) => n.classList.toggle('selected', n === activeNode));
                renderLeftPanel();
                renderRightPanel();
            });

            // Resize handle with smart alignment guides
            handle.addEventListener('pointerdown', (ev) => {
                ev.preventDefault();
                ev.stopPropagation();
                let resizeHistoryPushed = false;
                const origRect = getVisualRect(item);
                draggingItemId = item.id;

                const startRect = canvasSurface.getBoundingClientRect();
                const startX = ev.clientX;
                const startY = ev.clientY;

                const onMove = (moveEv) => {
                    const dw = ((moveEv.clientX - startX) / startRect.width) * 100;
                    const dh = ((moveEv.clientY - startY) / startRect.height) * 100;
                    if (!resizeHistoryPushed && (Math.abs(moveEv.clientX - startX) > 1 || Math.abs(moveEv.clientY - startY) > 1)) {
                        pushHistory();
                        resizeHistoryPushed = true;
                        item.layout.mode = 'free';
                        item.layout.x = origRect.x;
                        item.layout.y = origRect.y;
                        item.layout.w = origRect.w;
                        item.layout.h = origRect.h;
                    }
                    if (!resizeHistoryPushed) return;
                    const rawW = clamp(origRect.w + dw, 2.5, 100 - item.layout.x);
                    const rawH = clamp(origRect.h + dh, 3.0, 100 - item.layout.y);
                    const snapped = applySmartResizeSnap(item.layout.x, item.layout.y, rawW, rawH, item.id);
                    const nextW = snapped.vGuides.length ? snapped.w : snap(rawW, state.snapToGrid);
                    const nextH = snapped.hGuides.length ? snapped.h : snap(rawH, state.snapToGrid);
                    item.layout.w = nextW;
                    item.layout.h = nextH;
                    node.style.width = `${nextW}%`;
                    node.style.height = `${nextH}%`;
                    postPreviewPatch(item.id, item.layout);
                    renderGuides(snapped.vGuides, snapped.hGuides);
                    coordReadout.textContent = formatCoords(item.layout);
                };

                const onUp = () => {
                    window.removeEventListener('pointermove', onMove);
                    window.removeEventListener('pointerup', onUp);
                    draggingItemId = null;
                    clearGuides();
                    if (resizeHistoryPushed) {
                        renderCanvas();
                        renderRightPanel();
                    }
                };

                window.addEventListener('pointermove', onMove);
                window.addEventListener('pointerup', onUp);
            });

            canvasSurface.appendChild(node);
        });

        const sel = getSelectedElement();
        coordReadout.textContent = sel
            ? `${systemLabel(sel)} — ${formatCoords(getVisualRect(sel))}`
            : tr('labels.preview_fidelity', { w: vp.w, h: vp.h, pos: sbPos === 'none' ? tr('labels.bar_none_short') : sbPos });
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
        const picker = el('input', { type: 'color', className: 'form-control form-control-color', value: hexMatch ? value : '#00bd7a' });
        const text = el('input', { type: 'text', className: 'form-control form-control-sm', value: value || '', placeholder: tr('labels.color_placeholder') });
        const clearBtn = el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary px-2', title: tr('buttons.reset_color'), textContent: '×', onclick: () => { text.value = ''; onChange(''); } });
        let pickerSnapTaken = false;
        const resetPickerSnap = () => { pickerSnapTaken = false; };
        picker.addEventListener('pointerdown', resetPickerSnap);
        picker.addEventListener('focus', resetPickerSnap);
        picker.addEventListener('input', () => {
            text.value = picker.value;
            if (!pickerSnapTaken) {
                pickerSnapTaken = true;
                onChange(picker.value);
            } else {
                suppressHistoryPush = true;
                try {
                    onChange(picker.value);
                } finally {
                    suppressHistoryPush = false;
                }
            }
        });
        text.addEventListener('change', () => onChange(text.value));
        return field(labelText, el('div', { className: 'cc-color-row' }, [picker, text, clearBtn]));
    }

    function iconPicker(currentIcon, onSelect) {
        const wrap = el('div', { className: 'cc-icon-picker-wrap' });
        let selectedCat = 'all';
        let showAllLimit = false;
        const allowedSet = new Set(ALLOWED_ICONS);

        const catRow = el('div', { className: 'cc-icon-cat-row' });
        const catSel = el('select', { className: 'form-select form-select-sm flex-fill', title: tr('labels.icon_category') });
        const countBadge = el('span', { className: 'badge bg-secondary-subtle text-secondary-emphasis flex-shrink-0' });
        catRow.appendChild(catSel);
        catRow.appendChild(countBadge);

        const searchIn = el('input', {
            type: 'search',
            className: 'form-control form-control-sm mb-1',
            placeholder: tr('labels.icon_search'),
        });
        const grid = el('div', { className: 'cc-icon-picker-grid' });

        const rebuildCats = () => {
            catSel.textContent = '';
            const total = ALLOWED_ICONS.length;
            catSel.appendChild(el('option', { value: 'all', textContent: `${tr('labels.icon_all')} (${total})`, selected: selectedCat === 'all' }));
            LUCIDE_CATEGORIES.forEach(([catId, names]) => {
                const validCount = (names || []).filter((n) => allowedSet.has(n)).length;
                if (!validCount) return;
                catSel.appendChild(el('option', { value: catId, textContent: `${iconCatLabel(catId)} (${validCount})`, selected: selectedCat === catId }));
            });
        };

        const makeSwatch = (ic) => el('button', {
            type: 'button',
            className: `cc-icon-swatch${currentIcon === ic ? ' active' : ''}`,
            title: `${iconLabel(ic)} (${ic})`,
            onclick: () => onSelect(ic),
        }, [
            ic === 'none'
                ? el('span', { style: { fontSize: '11px', fontWeight: '700' }, textContent: '∅' })
                : (createSvgIcon(ic, 16) || el('span', { textContent: '?' })),
        ]);

        const renderGrid = () => {
            grid.textContent = '';
            const q = String(searchIn.value || '').trim().toLowerCase();
            let totalShown = 0;

            if (!q && selectedCat === 'all' && LUCIDE_LOADED && !showAllLimit) {
                if (allowedSet.has('none')) {
                    grid.appendChild(makeSwatch('none'));
                    totalShown += 1;
                }
                const cap = 160;
                let count = 0;
                for (const [catId, names] of LUCIDE_CATEGORIES) {
                    const filtered = (names || []).filter((n) => allowedSet.has(n));
                    if (!filtered.length) continue;
                    const take = filtered.slice(0, Math.min(filtered.length, cap - count, 21));
                    if (!take.length) break;
                    grid.appendChild(el('div', { className: 'cc-icon-cat-header', textContent: `${iconCatLabel(catId)} (${filtered.length})` }));
                    take.forEach((ic) => { grid.appendChild(makeSwatch(ic)); count += 1; totalShown += 1; });
                    if (count >= cap) break;
                }
                const remaining = ALLOWED_ICONS.length - totalShown;
                countBadge.textContent = tr('labels.icon_count', { count: ALLOWED_ICONS.length });
                if (remaining > 0) {
                    grid.appendChild(el('button', {
                        type: 'button',
                        className: 'btn btn-sm btn-outline-secondary cc-icon-picker-more',
                        textContent: `+ ${remaining} (${tr('labels.icon_all')})`,
                        onclick: () => { showAllLimit = true; renderGrid(); },
                    }));
                }
                return;
            }

            if (selectedCat === 'all' && !q) {
                if (allowedSet.has('none')) { grid.appendChild(makeSwatch('none')); totalShown += 1; }
                LUCIDE_CATEGORIES.forEach(([catId, names]) => {
                    const filtered = (names || []).filter((n) => allowedSet.has(n));
                    if (!filtered.length) return;
                    grid.appendChild(el('div', { className: 'cc-icon-cat-header', textContent: `${iconCatLabel(catId)} (${filtered.length})` }));
                    filtered.forEach((ic) => { grid.appendChild(makeSwatch(ic)); totalShown += 1; });
                });
                countBadge.textContent = tr('labels.icon_count', { count: totalShown });
                return;
            }

            let pool = ALLOWED_ICONS;
            if (selectedCat !== 'all') {
                const catEntry = LUCIDE_CATEGORIES.find(([c]) => c === selectedCat);
                pool = catEntry ? catEntry[1].filter((n) => allowedSet.has(n)) : [];
            }

            pool.forEach((ic) => {
                const lbl = iconLabel(ic);
                const catNames = (ICON_CATEGORY_MAP.get(ic) || []).map((c) => iconCatLabel(c).toLowerCase()).join(' ');
                if (q && !ic.toLowerCase().includes(q) && !lbl.toLowerCase().includes(q) && !catNames.includes(q)) return;
                grid.appendChild(makeSwatch(ic));
                totalShown += 1;
            });
            countBadge.textContent = tr('labels.icon_count', { count: totalShown });
        };

        catSel.addEventListener('change', () => {
            selectedCat = catSel.value;
            showAllLimit = false;
            renderGrid();
        });
        searchIn.addEventListener('input', () => {
            showAllLimit = false;
            renderGrid();
        });

        const onLucideLoaded = () => {
            if (!wrap.isConnected) {
                document.removeEventListener('cc-lucide-loaded', onLucideLoaded);
                return;
            }
            rebuildCats();
            renderGrid();
        };
        document.addEventListener('cc-lucide-loaded', onLucideLoaded);

        rebuildCats();
        renderGrid();
        wrap.appendChild(catRow);
        wrap.appendChild(searchIn);
        wrap.appendChild(grid);
        return wrap;
    }

    function createCustomFontField(targetObj, onApply) {
        const wrap = el('div', { className: 'cc-custom-font-wrap' });
        const input = el('input', {
            type: 'text',
            className: 'form-control form-control-sm',
            value: targetObj.custom_font || '',
            placeholder: tr('labels.custom_font_placeholder'),
        });
        const statusEl = el('div', { className: 'small mt-1' });
        const setMsg = (txt, cls) => {
            statusEl.className = `small mt-1 ${cls || 'text-muted'}`;
            statusEl.textContent = txt || '';
        };
        const btn = el('button', {
            type: 'button',
            className: 'btn btn-sm btn-outline-primary flex-shrink-0',
            textContent: tr('labels.verify_font'),
            onclick: async () => {
                const raw = input.value.trim();
                if (!raw) {
                    pushHistory();
                    targetObj.custom_font = '';
                    setMsg('', '');
                    onApply('');
                    return;
                }
                btn.disabled = true;
                setMsg('…', 'text-muted');
                const res = await verifyGoogleFont(raw);
                btn.disabled = false;
                if (!res.ok) {
                    setMsg(tr(res.reason === 'invalid' ? 'labels.font_invalid' : 'labels.font_missing'), 'text-danger');
                    return;
                }
                pushHistory();
                input.value = res.name;
                targetObj.custom_font = res.name;
                setMsg(tr('labels.font_ok'), 'text-success');
                onApply(res.name);
            },
        });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                btn.click();
            }
        });
        input.addEventListener('change', () => {
            if (!input.value.trim()) {
                pushHistory();
                targetObj.custom_font = '';
                setMsg('', '');
                onApply('');
            }
        });
        wrap.appendChild(el('div', { className: 'd-flex gap-1' }, [input, btn]));
        wrap.appendChild(statusEl);
        return field(tr('labels.custom_font'), wrap);
    }

    function ensureAccountCard(item) {
        const c = ensureContent(item);
        if (!c.account_card || typeof c.account_card !== 'object') {
            c.account_card = {
                show_avatar: true,
                show_name: true,
                show_uuid: true,
                show_badge: true,
                show_delete: true,
                avatar_size: 50,
                avatar_radius: 10,
                card_bg: '',
                card_border: '',
                card_radius: null,
                card_height: 80,
                gap: 12,
                name_color: '',
                uuid_color: '',
                delete_bg: '',
                delete_border: '',
                delete_color: '',
                delete_icon: '',
                delete_icon_url: '',
                badge_az_bg: '',
                badge_az_color: '',
                badge_ms_bg: '',
                badge_ms_color: '',
            };
        }
        return c.account_card;
    }

    function renderAccountCardInspector(item, container) {
        if (item.id !== 'settings_accounts_panel') return;
        const ac = ensureAccountCard(item);
        container.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.account_card_style') }));

        const toggleRow = (key, labelKey) => {
            const id = `cc-acc-${key}`;
            container.appendChild(el('div', { className: 'form-check form-switch mb-1' }, [
                el('input', {
                    type: 'checkbox',
                    className: 'form-check-input',
                    id,
                    checked: ac[key] !== false,
                    onchange: (e) => { pushHistory(); ac[key] = e.target.checked; renderCanvas(); },
                }),
                el('label', { className: 'form-check-label small', for: id, textContent: tr(`labels.${labelKey}`) }),
            ]));
        };
        toggleRow('show_avatar', 'acc_show_avatar');
        toggleRow('show_name', 'acc_show_name');
        toggleRow('show_uuid', 'acc_show_uuid');
        toggleRow('show_badge', 'acc_show_badge');
        toggleRow('show_delete', 'acc_show_delete');

        container.appendChild(el('div', { className: 'cc-builder-inspector-grid mt-1' }, [
            field(tr('labels.acc_avatar_size'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '24', max: '72', value: String(ac.avatar_size ?? 50), onchange: (e) => { pushHistory(); ac.avatar_size = clamp(e.target.value, 24, 72); renderCanvas(); } })),
            field(tr('labels.acc_avatar_radius'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '0', max: '36', value: String(ac.avatar_radius ?? 10), onchange: (e) => { pushHistory(); ac.avatar_radius = clamp(e.target.value, 0, 36); renderCanvas(); } })),
            field(tr('labels.acc_card_height'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '52', max: '120', value: String(ac.card_height ?? 80), onchange: (e) => { pushHistory(); ac.card_height = clamp(e.target.value, 52, 120); renderCanvas(); } })),
            field(tr('labels.acc_card_radius'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '0', max: '48', value: ac.card_radius ?? '', placeholder: tr('labels.auto'), onchange: (e) => { pushHistory(); ac.card_radius = e.target.value === '' ? null : clamp(e.target.value, 0, 48); renderCanvas(); } })),
            field(tr('labels.acc_gap'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '4', max: '32', value: String(ac.gap ?? 12), onchange: (e) => { pushHistory(); ac.gap = clamp(e.target.value, 4, 32); renderCanvas(); } })),
        ]));

        container.appendChild(colorField(tr('labels.acc_card_bg'), ac.card_bg || '', (v) => { pushHistory(); ac.card_bg = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.acc_card_border'), ac.card_border || '', (v) => { pushHistory(); ac.card_border = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.acc_name_color'), ac.name_color || '', (v) => { pushHistory(); ac.name_color = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.acc_uuid_color'), ac.uuid_color || '', (v) => { pushHistory(); ac.uuid_color = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.acc_delete_bg'), ac.delete_bg || '', (v) => { pushHistory(); ac.delete_bg = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.acc_delete_border'), ac.delete_border || '', (v) => { pushHistory(); ac.delete_border = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.acc_delete_color'), ac.delete_color || '', (v) => { pushHistory(); ac.delete_color = v; renderCanvas(); }));
        container.appendChild(field(`${tr('labels.acc_delete_icon')} (${iconLabel(ac.delete_icon || 'trash')})`, iconPicker(ac.delete_icon || '', (chosen) => {
            pushHistory();
            ac.delete_icon = chosen === 'none' ? '' : chosen;
            renderCanvas();
            renderRightPanel();
        })));
        container.appendChild(field(tr('labels.icon_url'), el('input', {
            type: 'url',
            className: 'form-control form-control-sm',
            value: ac.delete_icon_url || '',
            placeholder: 'https://...',
            onchange: (e) => {
                pushHistory();
                ac.delete_icon_url = e.target.value;
                renderCanvas();
            },
        })));
        container.appendChild(colorField(tr('labels.acc_badge_az_bg'), ac.badge_az_bg || '', (v) => { pushHistory(); ac.badge_az_bg = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.acc_badge_az_color'), ac.badge_az_color || '', (v) => { pushHistory(); ac.badge_az_color = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.acc_badge_ms_bg'), ac.badge_ms_bg || '', (v) => { pushHistory(); ac.badge_ms_bg = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.acc_badge_ms_color'), ac.badge_ms_color || '', (v) => { pushHistory(); ac.badge_ms_color = v; renderCanvas(); }));
    }

    function renderIconControls(item, container) {
        const c = item.isVirtualPagePart ? (item.content || {}) : ensureContent(item);
        const s = item.style || {};
        if (item.type !== 'button' && item.type !== 'dropdown' && !SYSTEM_BUTTON_IDS.has(item.id) && item.id !== '__page_back__') return;

        container.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.icon_display') }));
        container.appendChild(field(tr('labels.icon_mode'), el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => { pushHistory(); c.icon_mode = e.target.value; renderCanvas(); },
        }, [
            el('option', { value: 'default', textContent: tr('labels.icon_mode_default'), selected: (c.icon_mode || 'default') === 'default' }),
            el('option', { value: 'icon', textContent: tr('labels.icon_mode_icon'), selected: c.icon_mode === 'icon' }),
            el('option', { value: 'text', textContent: tr('labels.icon_mode_text'), selected: c.icon_mode === 'text' }),
            el('option', { value: 'both', textContent: tr('labels.icon_mode_both'), selected: c.icon_mode === 'both' }),
        ])));
        container.appendChild(el('p', { className: 'small text-muted mb-2', textContent: tr('labels.icon_display_hint') }));

        const defaultIc = item.id === '__page_back__' ? 'arrow-left' : (DEFAULT_SYSTEM_ICONS[item.id] || '');
        const selectedIc = c.icon === '' ? 'none' : (c.icon || defaultIc || 'none');
        container.appendChild(field(`${tr('labels.builtin_icon')} (${iconLabel(selectedIc)})`, iconPicker(selectedIc, (chosen) => {
            pushHistory();
            c.icon = chosen;
            if (chosen === 'none' && c.icon_mode === 'icon') c.icon_mode = 'text';
            renderLeftPanel();
            renderCanvas();
            renderRightPanel();
        })));

        container.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
            field(tr('labels.icon_size'), el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '10',
                max: '64',
                value: s.icon_size ?? '',
                placeholder: tr('labels.auto'),
                onchange: (e) => { pushHistory(); item.style.icon_size = e.target.value === '' ? null : clamp(e.target.value, 10, 64); renderCanvas(); },
            })),
        ]));
        container.appendChild(colorField(tr('labels.icon_color'), s.icon_color || '', (v) => { pushHistory(); item.style.icon_color = v; renderCanvas(); }));

        container.appendChild(field(tr('labels.custom_icon_url'), el('input', {
            type: 'url',
            className: 'form-control form-control-sm',
            value: c.icon_url || '',
            placeholder: 'https://.../icon.png',
            onchange: (e) => { pushHistory(); c.icon_url = e.target.value; renderCanvas(); },
        })));
    }

    function renderPopoverInspector(item, container) {
        if (item.id !== 'instance_selector') return;
        const pop = ensurePopover(item);
        container.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.popover_style') }));

        const previewChk = el('input', {
            type: 'checkbox',
            className: 'form-check-input',
            id: 'cc-pop-preview',
            checked: state.previewPopover,
            onchange: (e) => { state.previewPopover = e.target.checked; renderCanvas(); },
        });
        container.appendChild(el('div', { className: 'form-check form-switch mb-1' }, [
            previewChk,
            el('label', { className: 'form-check-label small', for: 'cc-pop-preview', textContent: tr('buttons.preview_popover') }),
        ]));

        container.appendChild(field(tr('labels.popover_header'), el('input', {
            type: 'text',
            className: 'form-control form-control-sm',
            value: getLocText(pop, 'header_text', 'header_text_i18n'),
            placeholder: tr('mocks.select_instance'),
            oninput: (e) => { setLocText(pop, 'header_text', 'header_text_i18n', e.target.value); renderCanvas(); },
        })));

        container.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
            field(tr('labels.popover_width'), el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '200',
                max: '460',
                value: String(pop.width ?? 290),
                onchange: (e) => { pushHistory(); pop.width = clamp(e.target.value, 200, 460); renderCanvas(); },
            })),
            field(tr('labels.popover_radius'), el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '0',
                max: '32',
                value: pop.radius ?? '',
                placeholder: tr('labels.global'),
                onchange: (e) => { pushHistory(); pop.radius = e.target.value === '' ? null : clamp(e.target.value, 0, 32); renderCanvas(); },
            })),
        ]));

        container.appendChild(colorField(tr('labels.popover_bg'), pop.bg, (v) => { pushHistory(); pop.bg = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.popover_border'), pop.border_color, (v) => { pushHistory(); pop.border_color = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.popover_card_bg'), pop.card_bg, (v) => { pushHistory(); pop.card_bg = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.popover_card_border'), pop.card_border || '', (v) => { pushHistory(); pop.card_border = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.popover_active_bg'), pop.active_bg, (v) => { pushHistory(); pop.active_bg = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.popover_active_border'), pop.active_border, (v) => { pushHistory(); pop.active_border = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.popover_icon_bg'), pop.icon_bg, (v) => { pushHistory(); pop.icon_bg = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.popover_title_color'), pop.title_color, (v) => { pushHistory(); pop.title_color = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.popover_pill_bg'), pop.pill_bg, (v) => { pushHistory(); pop.pill_bg = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.popover_pill_color'), pop.pill_color, (v) => { pushHistory(); pop.pill_color = v; renderCanvas(); }));
        container.appendChild(colorField(tr('labels.popover_dot_color'), pop.dot_color, (v) => { pushHistory(); pop.dot_color = v; renderCanvas(); }));

        const toggles = [
            ['show_header', 'labels.popover_show_header'],
            ['show_icon', 'labels.popover_show_icon'],
            ['show_desc', 'labels.popover_show_desc'],
            ['show_version', 'labels.popover_show_version'],
            ['show_loader', 'labels.popover_show_loader'],
            ['show_dot', 'labels.popover_show_dot'],
        ];
        toggles.forEach(([key, labelKey]) => {
            const id = `cc-pop-${key}`;
            container.appendChild(el('div', { className: 'form-check form-switch mb-0' }, [
                el('input', {
                    type: 'checkbox',
                    className: 'form-check-input',
                    id,
                    checked: pop[key] !== false,
                    onchange: (e) => { pushHistory(); pop[key] = e.target.checked; renderCanvas(); },
                }),
                el('label', { className: 'form-check-label small', for: id, textContent: tr(labelKey) }),
            ]));
        });
    }

    function renderDropdownEditor(item, container) {
        const c = ensureContent(item);
        container.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.dropdown_list') }));
        container.appendChild(field(tr('labels.menu_dir'), el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => { pushHistory(); c.menu_dir = e.target.value; renderCanvas(); },
        }, [
            el('option', { value: 'auto', textContent: tr('labels.dir_auto'), selected: c.menu_dir === 'auto' }),
            el('option', { value: 'down', textContent: tr('labels.dir_down'), selected: c.menu_dir === 'down' }),
            el('option', { value: 'up', textContent: tr('labels.dir_up'), selected: c.menu_dir === 'up' }),
            el('option', { value: 'left', textContent: tr('labels.dir_left'), selected: c.menu_dir === 'left' }),
            el('option', { value: 'right', textContent: tr('labels.dir_right'), selected: c.menu_dir === 'right' }),
        ])));

        const items = c.menu_items;
        items.forEach((mi, idx) => {
            const card = el('div', { className: 'cc-menu-item-card' });
            let miLabelHist = false;
            card.appendChild(el('div', { className: 'd-flex gap-1 align-items-center' }, [
                el('input', {
                    type: 'text',
                    className: 'form-control form-control-sm',
                    value: mi.label || '',
                    placeholder: tr('labels.item_label'),
                    onfocus: () => { miLabelHist = false; },
                    oninput: (e) => {
                        if (!miLabelHist) { pushHistory(); miLabelHist = true; }
                        mi.label = e.target.value;
                        state.dirty = true;
                        renderCanvas();
                    },
                }),
                el('button', { type: 'button', className: 'btn btn-sm btn-outline-danger px-2', title: tr('buttons.remove'), onclick: () => { pushHistory(); items.splice(idx, 1); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-trash' })]),
            ]));
            card.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
                (() => {
                    const sel = el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); mi.icon = e.target.value; renderCanvas(); } });
                    const allowedSet = new Set(ALLOWED_ICONS);
                    sel.appendChild(el('option', { value: 'none', textContent: iconLabel('none'), selected: (mi.icon || 'none') === 'none' }));
                    const added = new Set(['none']);
                    LUCIDE_CATEGORIES.forEach(([catId, names]) => {
                        const valid = (names || []).filter((n) => allowedSet.has(n));
                        if (!valid.length) return;
                        const grp = el('optgroup', { label: iconCatLabel(catId) });
                        valid.forEach((ic) => {
                            added.add(ic);
                            grp.appendChild(el('option', { value: ic, textContent: iconLabel(ic), selected: (mi.icon || 'none') === ic }));
                        });
                        sel.appendChild(grp);
                    });
                    ALLOWED_ICONS.forEach((ic) => {
                        if (!added.has(ic)) sel.appendChild(el('option', { value: ic, textContent: iconLabel(ic), selected: (mi.icon || 'none') === ic }));
                    });
                    return sel;
                })(),
                el('select', {
                    className: 'form-select form-select-sm',
                    onchange: (e) => {
                        pushHistory();
                        mi.action_type = e.target.value;
                        if (mi.action_type === 'page' && !(state.layout.custom_pages || []).some((p) => p.id === mi.action_target)) {
                            mi.action_target = (state.layout.custom_pages || [])[0]?.id || '';
                        } else if (mi.action_type === 'home') {
                            mi.action_target = 'home';
                        } else if (mi.action_type === 'url' && !/^https?:\/\//i.test(mi.action_target || '')) {
                            mi.action_target = '';
                        }
                        renderRightPanel();
                    },
                }, [
                    el('option', { value: 'url', textContent: tr('labels.item_url'), selected: mi.action_type === 'url' }),
                    el('option', { value: 'page', textContent: tr('labels.item_page'), selected: mi.action_type === 'page' }),
                    el('option', { value: 'home', textContent: tr('labels.item_home'), selected: mi.action_type === 'home' }),
                ]),
            ]));
            if (mi.action_type === 'url') {
                card.appendChild(el('input', { type: 'url', className: 'form-control form-control-sm', value: mi.action_target || '', placeholder: 'https://...', onchange: (e) => { pushHistory(); mi.action_target = e.target.value; } }));
            } else if (mi.action_type === 'page') {
                const pSel = el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); mi.action_target = e.target.value; } });
                (state.layout.custom_pages || []).forEach((p) => { pSel.appendChild(el('option', { value: p.id, textContent: p.title, selected: mi.action_target === p.id })); });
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
                items.push({ id: uid('mi'), label: `${tr('mocks.link_default')} ${items.length + 1}`, icon: 'link', icon_url: '', action_type: 'url', action_target: '' });
                state.previewDropdownId = item.id;
                renderCanvas();
                renderRightPanel();
            },
        }, [el('i', { className: 'bi bi-plus-lg me-1' }), document.createTextNode(`${tr('buttons.add_link')} (${items.length}/15)`)]));
    }

    function renderTextsInspector() {
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.launcher_texts') }));
        rightBody.appendChild(el('p', { className: 'small text-muted mb-2', textContent: tr('labels.texts_hint') }));

        const langs = Array.isArray(state.layout.languages) && state.layout.languages.length
            ? state.layout.languages
            : [{ code: 'en', name: 'English' }, { code: 'fr', name: 'Français' }, { code: 'es', name: 'Español' }, { code: 'de', name: 'Deutsch' }, { code: 'ru', name: 'Русский' }];
        const activeCode = state.editLang || (state.layout.default_language && state.layout.default_language !== 'auto' ? state.layout.default_language : (CONFIG.locale === 'fr' ? 'fr' : 'en'));
        const langSel = el('select', {
            className: 'form-select form-select-sm mb-2',
            onchange: (e) => {
                state.editLang = e.target.value;
                renderCanvas();
                renderRightPanel();
            },
        }, langs.map((l) => el('option', { value: l.code, textContent: `${l.name} (${l.code})`, selected: l.code === activeCode })));
        rightBody.appendChild(field(tr('labels.texts_select_lang'), langSel));

        const filterInput = el('input', {
            type: 'search',
            className: 'form-control form-control-sm mb-2',
            placeholder: tr('labels.texts_search'),
            value: state.textsFilter || '',
            oninput: (e) => {
                state.textsFilter = e.target.value.toLowerCase();
                renderTextsList();
            },
        });
        rightBody.appendChild(filterInput);

        const listHost = el('div', { className: 'd-flex flex-column gap-2' });
        rightBody.appendChild(listHost);

        const ensureStringsMap = () => {
            if (!state.layout.launcher_strings || typeof state.layout.launcher_strings !== 'object') {
                state.layout.launcher_strings = {};
            }
            if (!state.layout.launcher_strings[activeCode] || typeof state.layout.launcher_strings[activeCode] !== 'object') {
                state.layout.launcher_strings[activeCode] = {};
            }
            return state.layout.launcher_strings[activeCode];
        };

        const renderTextsList = () => {
            listHost.innerHTML = '';
            const q = (state.textsFilter || '').trim().toLowerCase();
            const short = activeCode.split('-')[0];
            const defaultsDict = LAUNCHER_STRING_DEFAULTS[short] || LAUNCHER_STRING_DEFAULTS.en;
            const currentOverrides = (state.layout.launcher_strings && state.layout.launcher_strings[activeCode]) || {};

            LAUNCHER_STRING_GROUPS.forEach((group) => {
                const matchingKeys = group.keys.filter((k) => {
                    if (!q) return true;
                    const defVal = String(defaultsDict[k] || '').toLowerCase();
                    const curVal = String(currentOverrides[k] || '').toLowerCase();
                    return k.toLowerCase().includes(q) || group.title.toLowerCase().includes(q) || defVal.includes(q) || curVal.includes(q);
                });
                if (!matchingKeys.length) return;

                listHost.appendChild(el('div', { className: 'cc-builder-section-label mt-1', textContent: group.title }));
                matchingKeys.forEach((k) => {
                    const defVal = defaultsDict[k] || LAUNCHER_STRING_DEFAULTS.en[k] || k;
                    const curVal = typeof currentOverrides[k] === 'string' ? currentOverrides[k] : '';
                    const isLong = MULTILINE_RICH_KEYS.has(k) || defVal.length > 75 || defVal.includes('\n');
                    let textHist = false;
                    const recordHist = () => { if (!textHist) { pushHistory(); textHist = true; } };
                    const inputEl = isLong
                        ? createRichTextareaField(curVal, defVal, defVal.length > 250 ? 6 : 3, (val) => {
                            recordHist();
                            const map = ensureStringsMap();
                            if (val.trim()) map[k] = val;
                            else delete map[k];
                            state.dirty = true;
                            renderCanvas();
                        })
                        : el('input', {
                            type: 'text',
                            className: 'form-control form-control-sm',
                            placeholder: defVal,
                            value: curVal,
                            onfocus: () => { textHist = false; },
                            oninput: (e) => {
                                recordHist();
                                const map = ensureStringsMap();
                                if (e.target.value.trim()) map[k] = e.target.value;
                                else delete map[k];
                                state.dirty = true;
                                renderCanvas();
                            },
                        });
                    if (isLong) {
                        const ta = inputEl.querySelector('textarea');
                        if (ta) ta.addEventListener('focus', () => { textHist = false; });
                    }
                    const rowHeader = el('div', { className: 'd-flex align-items-center justify-content-between gap-1 mb-1' }, [
                        el('code', { className: 'small text-muted', textContent: k }),
                        ...(curVal ? [el('button', {
                            type: 'button',
                            className: 'btn btn-link btn-sm p-0 text-decoration-none',
                            style: { fontSize: '0.7rem' },
                            textContent: tr('labels.texts_reset'),
                            onclick: () => {
                                pushHistory();
                                const map = ensureStringsMap();
                                delete map[k];
                                state.dirty = true;
                                renderCanvas();
                                renderTextsList();
                            },
                        })] : []),
                    ]);
                    listHost.appendChild(el('div', {}, [rowHeader, inputEl]));
                });
            });
        };

        renderTextsList();
    }

    function renderRightPanel() {
        rightBody.innerHTML = '';

        if (state.rightTab === 'theme') {
            renderThemeInspector();
            return;
        }
        if (state.rightTab === 'texts') {
            renderTextsInspector();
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
                document.createTextNode(tr('labels.empty_selection')),
            ]));
            return;
        }

        const isVirtual = Boolean(item.isVirtualPagePart);
        const c = isVirtual ? (item.content || {}) : ensureContent(item);

        rightBody.appendChild(el('div', { className: 'd-flex align-items-center justify-content-between mb-1' }, [
            el('strong', { className: 'small', textContent: systemLabel(item) }),
            el('span', {
                className: `badge ${item.protected ? 'bg-warning-subtle text-warning-emphasis' : 'bg-info-subtle text-info-emphasis'}`,
                textContent: item.protected ? tr('labels.essential') : (isVirtual ? tr('sections.page_header') : tr(`types.${item.type}`)),
            }),
        ]));

        if (item.id === '__page_header__' && item.pageRef) {
            const p = item.pageRef;
            rightBody.appendChild(el('div', { className: 'form-check form-switch mb-2' }, [
                el('input', {
                    type: 'checkbox',
                    className: 'form-check-input',
                    id: 'cc-hdr-show-title',
                    checked: p.show_title !== false,
                    onchange: (e) => { pushHistory(); p.show_title = e.target.checked; renderAll(); },
                }),
                el('label', { className: 'form-check-label small', for: 'cc-hdr-show-title', textContent: tr('labels.show_page_title') }),
            ]));
        }

        // Hide useless Display Text input for avatar/role/money/containers/media/backdrop
        const hideTextInput = item.id === '__page_header__' || item.type === 'divider' || item.type === 'image' || item.type === 'video' || item.type === 'backdrop' || NO_TEXT_INPUT_IDS.has(item.id);
        const langSuffix = state.editLang ? ` [${state.editLang.toUpperCase()}]` : '';
        if (!hideTextInput) {
            const useRichEditor = item.id === 'settings_ram_info' || item.id === 'settings_mods_info' || item.id === 'settings_logs_info' || item.id === 'login_microsoft_desc' || item.type === 'text';
            const defPlaceholder = DEFAULT_SYSTEM_MOCK_TEXT[item.id] ? `${tr('labels.default_prefix')}: ${DEFAULT_SYSTEM_MOCK_TEXT[item.id]()}` : tr('labels.display_text_placeholder');
            let elTextHist = false;
            const recElTextHist = () => { if (!elTextHist) { pushHistory(); elTextHist = true; } };
            if (useRichEditor) {
                const rf = createRichTextareaField(
                    getLocText(item, 'text', 'text_i18n'),
                    defPlaceholder,
                    item.type === 'text' ? 4 : 6,
                    (val) => { recElTextHist(); setLocText(item, 'text', 'text_i18n', val); renderCanvas(); }
                );
                const ta = rf.querySelector('textarea');
                if (ta) ta.addEventListener('focus', () => { elTextHist = false; });
                rightBody.appendChild(field(`${tr('labels.display_text')}${langSuffix}`, rf));
            } else {
                rightBody.appendChild(field(`${tr('labels.display_text')}${langSuffix}`, el('input', {
                    type: 'text',
                    className: 'form-control form-control-sm',
                    value: getLocText(item, 'text', 'text_i18n'),
                    placeholder: defPlaceholder,
                    onfocus: () => { elTextHist = false; },
                    oninput: (e) => { recElTextHist(); setLocText(item, 'text', 'text_i18n', e.target.value); renderCanvas(); },
                })));
            }
        }

        // Placeholder text & color for granular login text fields
        if (item.id === 'login_username_field' || item.id === 'login_password_field') {
            rightBody.appendChild(field(`${tr('labels.placeholder_text')}${langSuffix}`, el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: getLocText(c, 'placeholder', 'placeholder_i18n'),
                placeholder: tr('labels.placeholder_hint'),
                oninput: (e) => { setLocText(c, 'placeholder', 'placeholder_i18n', e.target.value); renderCanvas(); },
            })));
            rightBody.appendChild(colorField(tr('labels.placeholder_color'), item.style.placeholder_color || '', (v) => {
                pushHistory();
                item.style.placeholder_color = v;
                renderCanvas();
            }));
        }

        // Extra texts for skin PNG dropzone (subtext + format requirements badge)
        if (item.id === 'settings_skin_dropzone') {
            rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.dropzone_texts') }));
            rightBody.appendChild(field(`${tr('labels.dropzone_subtext')}${langSuffix}`, el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: getLocText(c, 'subtitle', 'subtitle_i18n'),
                placeholder: lStr('dropzone_click'),
                oninput: (e) => { setLocText(c, 'subtitle', 'subtitle_i18n', e.target.value); renderCanvas(); },
            })));
            rightBody.appendChild(field(`${tr('labels.dropzone_requirements')}${langSuffix}`, el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: getLocText(c, 'body', 'body_i18n'),
                placeholder: lStr('dropzone_requirements'),
                oninput: (e) => { setLocText(c, 'body', 'body_i18n', e.target.value); renderCanvas(); },
            })));
        }

        // Hover Tooltip input available for ALL elements (except pure backdrop)!
        if (item.type !== 'backdrop') {
            rightBody.appendChild(field(`${tr('labels.tooltip_text')}${langSuffix}`, el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: getLocText(c, 'tooltip', 'tooltip_i18n'),
                placeholder: tr('labels.tooltip_placeholder'),
                oninput: (e) => { setLocText(c, 'tooltip', 'tooltip_i18n', e.target.value); renderCanvas(); },
            })));
        }

        if (!item.protected && !isVirtual) {
            rightBody.appendChild(field(tr('labels.layer_name'), el('input', {
                type: 'text',
                className: 'form-control form-control-sm',
                value: item.label || '',
                onchange: (e) => { pushHistory(); item.label = e.target.value; renderLeftPanel(); renderCanvas(); },
            })));
        }

        renderIconControls(item, rightBody);
        if (!isVirtual) {
            renderPopoverInspector(item, rightBody);
            renderAccountCardInspector(item, rightBody);
        }

        if (isVirtual) {
            // Virtual header/back controls handled above & below
        } else if (item.type === 'advert') {
            rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.advert_options') }));
            rightBody.appendChild(el('div', { className: 'form-check form-switch mb-1' }, [
                el('input', {
                    type: 'checkbox',
                    className: 'form-check-input',
                    id: 'cc-advert-scroll',
                    checked: c.scroll !== false,
                    onchange: (e) => { pushHistory(); c.scroll = e.target.checked; renderCanvas(); },
                }),
                el('label', { className: 'form-check-label small', for: 'cc-advert-scroll', textContent: tr('labels.advert_scroll') }),
            ]));
            rightBody.appendChild(field(tr('labels.advert_speed'), el('input', {
                type: 'number',
                className: 'form-control form-control-sm',
                min: '5',
                max: '60',
                value: String(c.scroll_speed ?? 18),
                onchange: (e) => { pushHistory(); c.scroll_speed = clamp(e.target.value, 5, 60); },
            })));
        } else if (item.type === 'image') {
            rightBody.appendChild(field(tr('labels.image_url'), el('input', { type: 'url', className: 'form-control form-control-sm', value: c.url || '', placeholder: 'https://...', onchange: (e) => { pushHistory(); c.url = e.target.value; renderCanvas(); } })));
            rightBody.appendChild(field(tr('labels.alt_text'), el('input', { type: 'text', className: 'form-control form-control-sm', value: c.alt || '', onchange: (e) => { pushHistory(); c.alt = e.target.value; } })));
            rightBody.appendChild(field(tr('labels.object_fit'), el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); c.object_fit = e.target.value; renderCanvas(); } }, [
                el('option', { value: 'cover', textContent: tr('labels.fit_cover'), selected: c.object_fit !== 'contain' }),
                el('option', { value: 'contain', textContent: tr('labels.fit_contain'), selected: c.object_fit === 'contain' }),
            ])));
        } else if (item.type === 'video') {
            rightBody.appendChild(field(tr('labels.video_url'), el('input', { type: 'url', className: 'form-control form-control-sm', value: c.url || '', placeholder: 'https://www.youtube.com/watch?v=...', onchange: (e) => { pushHistory(); c.url = e.target.value; renderCanvas(); } })));
        } else if (item.type === 'card') {
            rightBody.appendChild(field(tr('labels.subtitle'), el('input', { type: 'text', className: 'form-control form-control-sm', value: getLocText(c, 'subtitle', 'subtitle_i18n'), oninput: (e) => { setLocText(c, 'subtitle', 'subtitle_i18n', e.target.value); renderCanvas(); } })));
            rightBody.appendChild(field(tr('labels.body_text'), createRichTextareaField(
                getLocText(c, 'body', 'body_i18n'),
                '',
                4,
                (val) => { setLocText(c, 'body', 'body_i18n', val); renderCanvas(); }
            )));
        } else if (item.type === 'button') {
            rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.click_action') }));
            rightBody.appendChild(field(tr('labels.action'), el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => {
                    pushHistory();
                    c.action_type = e.target.value;
                    if (c.action_type === 'page' && !(state.layout.custom_pages || []).some((p) => p.id === c.action_target)) {
                        c.action_target = (state.layout.custom_pages || [])[0]?.id || '';
                    } else if (c.action_type === 'home') {
                        c.action_target = 'home';
                    } else if (c.action_type === 'url' && !/^https?:\/\//i.test(c.action_target || '')) {
                        c.action_target = '';
                    }
                    renderRightPanel();
                },
            }, [
                el('option', { value: 'url', textContent: tr('labels.action_url'), selected: c.action_type === 'url' }),
                el('option', { value: 'page', textContent: tr('labels.action_page'), selected: c.action_type === 'page' }),
                el('option', { value: 'home', textContent: tr('labels.action_home'), selected: c.action_type === 'home' }),
            ])));
            if (c.action_type === 'url') {
                rightBody.appendChild(field(tr('labels.target_url'), el('input', { type: 'url', className: 'form-control form-control-sm', value: c.action_target || '', placeholder: 'https://...', onchange: (e) => { pushHistory(); c.action_target = e.target.value; } })));
            } else if (c.action_type === 'page') {
                const pageSel = el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); c.action_target = e.target.value; renderLeftPanel(); } });
                (state.layout.custom_pages || []).forEach((p) => { pageSel.appendChild(el('option', { value: p.id, textContent: p.title, selected: c.action_target === p.id })); });
                rightBody.appendChild(field(tr('labels.target_page'), pageSel));
            }
        } else if (item.type === 'dropdown') {
            renderDropdownEditor(item, rightBody);
        }

        if (item.hideable && !isVirtual) {
            rightBody.appendChild(el('div', { className: 'form-check form-switch mt-1' }, [
                el('input', { type: 'checkbox', className: 'form-check-input', id: 'cc-el-visible', checked: item.visible !== false, onchange: (e) => { pushHistory(); item.visible = e.target.checked; renderAll(); } }),
                el('label', { className: 'form-check-label small', for: 'cc-el-visible', textContent: tr('labels.visible_in_launcher') }),
            ]));
        } else if (item.id === '__page_back__' && item.pageRef) {
            const p = item.pageRef;
            rightBody.appendChild(el('div', { className: 'form-check form-switch mt-1' }, [
                el('input', { type: 'checkbox', className: 'form-check-input', id: 'cc-el-visible', checked: p.back_button.visible !== false, onchange: (e) => { pushHistory(); p.back_button.visible = e.target.checked; if (!p.back_button.visible) state.selectedElementId = null; renderAll(); } }),
                el('label', { className: 'form-check-label small', for: 'cc-el-visible', textContent: tr('labels.show_back_btn') }),
            ]));
        }

        if (!isVirtual) {
            const pageList = getCurrentElements();
            const curParentId = String(item.layout?.parent_id || '');
            const defaultParentId = DEFAULT_PARENT_MAP[item.id] || '';
            const hasDefaultParent = Boolean(defaultParentId && pageList.some((x) => x.id === defaultParentId));
            const effectiveParentId = resolveEffectiveParent(item, pageList);
            const children = pageList.filter((x) => resolveEffectiveParent(x, pageList) === item.id);

            rightBody.appendChild(el('div', { className: 'cc-builder-section-label mt-2', textContent: tr('sections.parent_link') }));
            const parentSel = el('select', {
                className: 'form-select form-select-sm',
                onchange: (e) => {
                    pushHistory();
                    const nextVal = e.target.value;
                    if (nextVal === 'none') {
                        unlinkElement(item, pageList);
                    } else if (nextVal === '') {
                        item.layout.parent_id = '';
                    } else if (!wouldCreateParentCycle(item.id, nextVal, pageList)) {
                        item.layout.parent_id = nextVal;
                    }
                    renderAll();
                },
            });
            const defLabel = hasDefaultParent
                ? `${tr('labels.parent_default')} — ${systemLabel(pageList.find((x) => x.id === defaultParentId))}`
                : tr('labels.parent_default');
            parentSel.appendChild(el('option', { value: '', textContent: defLabel, selected: curParentId === '' }));
            parentSel.appendChild(el('option', { value: 'none', textContent: tr('labels.parent_none'), selected: curParentId === 'none' }));
            pageList.forEach((cand) => {
                if (!cand || cand.id === item.id || wouldCreateParentCycle(item.id, cand.id, pageList)) return;
                parentSel.appendChild(el('option', {
                    value: cand.id,
                    textContent: systemLabel(cand),
                    selected: curParentId === cand.id,
                }));
            });
            rightBody.appendChild(field(tr('labels.parent_block'), parentSel));

            if (effectiveParentId) {
                rightBody.appendChild(el('button', {
                    type: 'button',
                    className: 'btn btn-sm btn-outline-warning w-100 mb-1',
                    onclick: () => {
                        pushHistory();
                        unlinkElement(item, pageList);
                        renderAll();
                    },
                }, [el('i', { className: 'bi bi-scissors me-1' }), document.createTextNode(tr('buttons.unlink'))]));
            } else if (hasDefaultParent && curParentId === 'none') {
                rightBody.appendChild(el('button', {
                    type: 'button',
                    className: 'btn btn-sm btn-outline-info w-100 mb-1',
                    onclick: () => {
                        pushHistory();
                        item.layout.parent_id = '';
                        renderAll();
                    },
                }, [el('i', { className: 'bi bi-link-45deg me-1' }), document.createTextNode(tr('buttons.link_default'))]));
            }

            if (children.length > 0) {
                rightBody.appendChild(el('div', { className: 'small fw-semibold text-muted mt-1 mb-1', textContent: `${tr('labels.linked_children')} (${children.length})` }));
                rightBody.appendChild(el('p', { className: 'small text-muted mb-1', textContent: tr('labels.default_parent_hint') }));
                children.forEach((ch) => {
                    rightBody.appendChild(el('div', { className: 'cc-linked-child-row mb-1' }, [
                        el('span', { className: 'text-truncate', textContent: systemLabel(ch) }),
                        el('button', {
                            type: 'button',
                            className: 'btn btn-sm btn-link p-0 text-danger',
                            title: tr('buttons.unlink'),
                            onclick: () => {
                                pushHistory();
                                unlinkElement(ch, pageList);
                                renderAll();
                            },
                        }, [el('i', { className: 'bi bi-x-lg' })]),
                    ]));
                });
            }
        }

        const vr = getVisualRect(item);
        const vp = currentVp();
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.layout_precision') }));
        rightBody.appendChild(field(tr('labels.position_mode'), el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => {
                pushHistory();
                const nextMode = e.target.value;
                if (nextMode === 'free' && item.layout.mode !== 'free') {
                    item.layout.x = vr.x; item.layout.y = vr.y; item.layout.w = vr.w; item.layout.h = vr.h;
                }
                item.layout.mode = nextMode;
                renderCanvas();
                renderRightPanel();
            },
        }, [
            el('option', { value: (SYSTEM_PAGES.has(state.activePageId) || isVirtual) ? 'default' : 'flow', textContent: tr('labels.mode_auto'), selected: item.layout.mode !== 'free' }),
            el('option', { value: 'free', textContent: tr('labels.mode_free'), selected: item.layout.mode === 'free' }),
        ])));

        const switchToFree = () => {
            if (item.layout.mode !== 'free') {
                item.layout.x = vr.x; item.layout.y = vr.y; item.layout.w = vr.w; item.layout.h = vr.h; item.layout.mode = 'free';
            }
        };
        rightBody.appendChild(el('div', { className: 'cc-align-bar mb-1' }, [
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: tr('align_titles.left'), onclick: () => { pushHistory(); switchToFree(); item.layout.x = 0; renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-start' })]),
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: tr('align_titles.center_h'), onclick: () => { pushHistory(); switchToFree(); item.layout.x = clamp((100 - item.layout.w) / 2, 0, 97.5); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-center' })]),
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: tr('align_titles.right'), onclick: () => { pushHistory(); switchToFree(); item.layout.x = clamp(100 - item.layout.w, 0, 97.5); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-end' })]),
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: tr('align_titles.top'), onclick: () => { pushHistory(); switchToFree(); item.layout.y = clamp((26 / vp.h) * 100, 0, 97); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-top' })]),
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: tr('align_titles.center_v'), onclick: () => { pushHistory(); switchToFree(); item.layout.y = clamp((100 - item.layout.h) / 2, 0, 97); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-middle' })]),
            el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary py-0', title: tr('align_titles.bottom'), onclick: () => { pushHistory(); switchToFree(); item.layout.y = clamp(100 - item.layout.h, 0, 97); renderCanvas(); renderRightPanel(); } }, [el('i', { className: 'bi bi-align-bottom' })]),
        ]));

        const numInput = (val, min, max, step, cb) => el('input', {
            type: 'number',
            className: 'form-control form-control-sm',
            min: String(min), max: String(max), step: String(step),
            value: String(Number(val).toFixed(step < 1 ? 1 : 0)),
            onchange: (e) => { pushHistory(); cb(clamp(e.target.value, min, max)); renderCanvas(); renderRightPanel(); },
        });

        rightBody.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
            field(`X (%) · ${Math.round((vr.x / 100) * vp.w)}px`, numInput(vr.x, 0, 97.5, 0.5, (v) => { switchToFree(); item.layout.x = v; })),
            field(`Y (%) · ${Math.round((vr.y / 100) * vp.h)}px`, numInput(vr.y, 0, 97, 0.5, (v) => { switchToFree(); item.layout.y = v; })),
            field(`W (%) · ${Math.round((vr.w / 100) * vp.w)}px`, numInput(vr.w, 2.5, 100, 0.5, (v) => { switchToFree(); item.layout.w = v; })),
            field(`H (%) · ${Math.round((vr.h / 100) * vp.h)}px`, numInput(vr.h, 3, 100, 0.5, (v) => { switchToFree(); item.layout.h = v; })),
            field(tr('labels.z_index'), numInput(item.layout.z || 5, 1, 100, 1, (v) => { item.layout.z = Math.round(v); })),
            field(tr('labels.alignment'), el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); item.layout.align = e.target.value; renderCanvas(); } }, [
                el('option', { value: 'left', textContent: tr('labels.align_left'), selected: item.layout.align === 'left' }),
                el('option', { value: 'center', textContent: tr('labels.align_center'), selected: item.layout.align === 'center' }),
                el('option', { value: 'right', textContent: tr('labels.align_right'), selected: item.layout.align === 'right' }),
            ])),
        ]));

        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.visual_style') }));
        rightBody.appendChild(colorField(tr('labels.bg_color'), item.style.bg, (v) => { pushHistory(); item.style.bg = v; renderCanvas(); }));
        rightBody.appendChild(colorField(tr('labels.text_color'), item.style.color, (v) => { pushHistory(); item.style.color = v; renderCanvas(); }));
        rightBody.appendChild(colorField(tr('labels.border_color'), item.style.border_color, (v) => { pushHistory(); item.style.border_color = v; renderCanvas(); }));

        rightBody.appendChild(field(tr('labels.font'), el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); item.style.font_family = e.target.value; renderCanvas(); } }, [
            el('option', { value: '', textContent: tr('labels.global_font'), selected: !item.style.font_family }),
            ...ALLOWED_FONTS.map((f) => el('option', { value: f, textContent: f, selected: item.style.font_family === f })),
        ])));
        rightBody.appendChild(createCustomFontField(item.style, () => renderCanvas()));

        rightBody.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
            field(tr('labels.font_size'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '10', max: '72', value: item.style.font_size ?? '', placeholder: tr('labels.auto'), onchange: (e) => { pushHistory(); item.style.font_size = e.target.value === '' ? null : clamp(e.target.value, 10, 72); renderCanvas(); } })),
            field(tr('labels.font_weight'), el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); item.style.font_weight = e.target.value; renderCanvas(); } }, ['', '400', '500', '600', '700', '800'].map((val) => el('option', { value: val, textContent: tr(`weights.${val || 'auto'}`), selected: (item.style.font_weight || '') === val })))),
            field(tr('labels.radius'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '0', max: '64', value: item.style.radius ?? '', placeholder: tr('labels.global'), onchange: (e) => { pushHistory(); item.style.radius = e.target.value === '' ? null : clamp(e.target.value, 0, 64); renderCanvas(); } })),
            field(tr('labels.border_width'), numInput(item.style.border_width || 0, 0, 12, 1, (v) => { item.style.border_width = Math.round(v); })),
            field(tr('labels.padding'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '0', max: '64', value: item.style.padding ?? '', placeholder: tr('labels.auto'), onchange: (e) => { pushHistory(); item.style.padding = e.target.value === '' ? null : clamp(e.target.value, 0, 64); renderCanvas(); } })),
            field(tr('labels.blur'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '0', max: '32', value: item.style.blur ?? '', placeholder: tr('labels.global'), onchange: (e) => { pushHistory(); item.style.blur = e.target.value === '' ? null : clamp(e.target.value, 0, 32); renderCanvas(); } })),
            field(tr('labels.shadow'), el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); item.style.shadow = e.target.value; renderCanvas(); } }, ['', 'none', 'soft', 'strong', 'glow'].map((val) => el('option', { value: val, textContent: tr(`shadows.${val || 'auto'}`), selected: (item.style.shadow || '') === val })))),
            field(tr('labels.opacity'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '0.1', max: '1', step: '0.05', value: String(item.style.opacity ?? 1), onchange: (e) => { pushHistory(); item.style.opacity = clamp(e.target.value, 0.1, 1); renderCanvas(); } })),
        ]));

        const hasStateOverride = Boolean(
            item.style.hover_bg || item.style.hover_color || item.style.hover_border_color || item.style.hover_shadow ||
            item.style.active_bg || item.style.active_color || item.style.active_border_color || item.style.active_shadow
        );
        const statesDetails = el('details', { className: 'cc-states-details mt-2', open: hasStateOverride });
        statesDetails.appendChild(el('summary', { className: 'cc-builder-section-label mb-1', style: { cursor: 'pointer' }, textContent: tr('sections.states_style') }));
        const statesBody = el('div', { className: 'pt-1' });
        statesBody.appendChild(colorField(tr('labels.hover_bg'), item.style.hover_bg || '', (v) => { pushHistory(); item.style.hover_bg = v; renderCanvas(); }));
        statesBody.appendChild(colorField(tr('labels.hover_color'), item.style.hover_color || '', (v) => { pushHistory(); item.style.hover_color = v; renderCanvas(); }));
        statesBody.appendChild(colorField(tr('labels.hover_border_color'), item.style.hover_border_color || '', (v) => { pushHistory(); item.style.hover_border_color = v; renderCanvas(); }));
        statesBody.appendChild(field(tr('labels.hover_shadow'), el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); item.style.hover_shadow = e.target.value; renderCanvas(); } }, ['', 'none', 'soft', 'strong', 'glow'].map((val) => el('option', { value: val, textContent: tr(`shadows.${val || 'auto'}`), selected: (item.style.hover_shadow || '') === val })))));
        statesBody.appendChild(colorField(tr('labels.active_bg'), item.style.active_bg || '', (v) => { pushHistory(); item.style.active_bg = v; renderCanvas(); }));
        statesBody.appendChild(colorField(tr('labels.active_color'), item.style.active_color || '', (v) => { pushHistory(); item.style.active_color = v; renderCanvas(); }));
        statesBody.appendChild(colorField(tr('labels.active_border_color'), item.style.active_border_color || '', (v) => { pushHistory(); item.style.active_border_color = v; renderCanvas(); }));
        statesBody.appendChild(field(tr('labels.active_shadow'), el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); item.style.active_shadow = e.target.value; renderCanvas(); } }, ['', 'none', 'soft', 'strong', 'glow'].map((val) => el('option', { value: val, textContent: tr(`shadows.${val || 'auto'}`), selected: (item.style.active_shadow || '') === val })))));
        statesDetails.appendChild(statesBody);
        rightBody.appendChild(statesDetails);

        if (item.id === '__page_header__' && item.pageRef) {
            rightBody.appendChild(el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-danger w-100 mt-2',
                onclick: () => {
                    pushHistory();
                    hideCustomPageHeader(item.pageRef);
                    renderAll();
                },
            }, [el('i', { className: 'bi bi-trash me-1' }), document.createTextNode(tr('buttons.remove_header'))]));
        } else if (isVirtual) {
            // Back button visibility is controlled via the switch above
        } else if (!item.protected) {
            rightBody.appendChild(el('div', { className: 'd-flex gap-2 mt-2' }, [
                el('button', {
                    type: 'button',
                    className: 'btn btn-sm btn-outline-secondary flex-fill',
                    onclick: () => {
                        pushHistory();
                        const clone = deepClone(item);
                        clone.id = uid('el');
                        clone.label = `${clone.label} (${tr('mocks.layer_copy')})`;
                        clone.layout.x = clamp(clone.layout.x + 2, 0, 95);
                        clone.layout.y = clamp(clone.layout.y + 2, 0, 95);
                        clone.layout.z = (clone.layout.z || 10) + 1;
                        getCurrentElements().push(clone);
                        state.selectedElementId = clone.id;
                        renderAll();
                    },
                }, [el('i', { className: 'bi bi-copy me-1' }), document.createTextNode(tr('buttons.duplicate'))]),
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
                }, [el('i', { className: 'bi bi-trash me-1' }), document.createTextNode(tr('buttons.delete'))]),
            ]));
        } else {
            rightBody.appendChild(el('div', { className: 'alert alert-warning py-2 px-2 small mt-2 mb-0', textContent: tr('labels.protected_hint') }));
        }
    }

    function renderPageInspector(page) {
        ensureCustomPageMeta(page);
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.page_props') }));
        rightBody.appendChild(field(tr('labels.page_title'), el('input', { type: 'text', className: 'form-control form-control-sm', value: getLocText(page, 'title', 'title_i18n'), onchange: (e) => { pushHistory(); setLocText(page, 'title', 'title_i18n', e.target.value.slice(0, 60) || 'Page'); renderAll(); } })));
        rightBody.appendChild(field(`${tr('labels.default_icon')} (${iconLabel(page.icon)})`, iconPicker(page.icon || 'file-text', (chosen) => { pushHistory(); page.icon = chosen === 'none' ? 'file-text' : chosen; renderLeftPanel(); renderRightPanel(); })));
        rightBody.appendChild(colorField(tr('labels.bg_color'), page.bg_color || '', (v) => { pushHistory(); page.bg_color = v; renderCanvas(); }));
        rightBody.appendChild(field(tr('labels.bg_image_url'), el('input', { type: 'url', className: 'form-control form-control-sm', value: page.bg_image || '', placeholder: 'https://...', onchange: (e) => { pushHistory(); page.bg_image = e.target.value; renderCanvas(); } })));

        rightBody.appendChild(el('div', { className: 'cc-builder-section-label mt-2', textContent: tr('sections.page_header') }));
        rightBody.appendChild(el('div', { className: 'form-check form-switch mb-1' }, [
            el('input', {
                type: 'checkbox',
                className: 'form-check-input',
                id: 'cc-page-show-header',
                checked: page.show_header !== false,
                onchange: (e) => {
                    pushHistory();
                    if (!e.target.checked) hideCustomPageHeader(page);
                    else page.show_header = true;
                    renderAll();
                },
            }),
            el('label', { className: 'form-check-label small', for: 'cc-page-show-header', textContent: tr('labels.show_page_header') }),
        ]));
        if (page.show_header !== false) {
            rightBody.appendChild(el('div', { className: 'form-check form-switch mb-1' }, [
                el('input', {
                    type: 'checkbox',
                    className: 'form-check-input',
                    id: 'cc-page-show-title',
                    checked: page.show_title !== false,
                    onchange: (e) => { pushHistory(); page.show_title = e.target.checked; renderAll(); },
                }),
                el('label', { className: 'form-check-label small', for: 'cc-page-show-title', textContent: tr('labels.show_page_title') }),
            ]));
        } else {
            rightBody.appendChild(el('p', { className: 'small text-muted mb-1', textContent: tr('labels.header_hidden_note') }));
        }
        rightBody.appendChild(el('div', { className: 'form-check form-switch mb-2' }, [
            el('input', {
                type: 'checkbox',
                className: 'form-check-input',
                id: 'cc-page-show-back',
                checked: page.back_button.visible !== false,
                onchange: (e) => { pushHistory(); page.back_button.visible = e.target.checked; renderAll(); },
            }),
            el('label', { className: 'form-check-label small', for: 'cc-page-show-back', textContent: tr('labels.show_back_btn') }),
        ]));
        rightBody.appendChild(el('div', { className: 'd-flex flex-column gap-1 mb-2' }, [
            page.show_header !== false ? el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-secondary w-100',
                onclick: () => { state.selectedElementId = '__page_header__'; renderAll(); },
            }, [el('i', { className: 'bi bi-layout-text-window me-1' }), document.createTextNode(tr('buttons.edit_page_header'))]) : null,
            page.back_button.visible !== false ? el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-primary w-100',
                onclick: () => { state.selectedElementId = '__page_back__'; renderAll(); },
            }, [el('i', { className: 'bi bi-arrow-left-circle me-1' }), document.createTextNode(tr('buttons.edit_back_btn'))]) : null,
        ].filter(Boolean)));

        rightBody.appendChild(el('div', { className: 'cc-builder-section-label mt-2', textContent: tr('sections.linked_buttons') }));
        const linked = findButtonsForPage(page.id);
        if (linked.length === 0) {
            rightBody.appendChild(el('p', { className: 'small text-muted mb-1', textContent: tr('labels.no_linked_buttons') }));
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
                    el('span', { className: 'text-truncate', textContent: `${via === 'dropdown' ? `${tr('mocks.menu_default')}: ` : ''}${systemLabel(btn)}` }),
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
        }, [el('i', { className: 'bi bi-plus-lg me-1' }), document.createTextNode(tr('buttons.create_page_btn'))]));
    }

    function renderThemeInspector() {
        const theme = state.layout.theme;
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.nav_bar') }));
        rightBody.appendChild(field(tr('labels.sidebar_pos'), el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => {
                pushHistory();
                const nextPos = e.target.value;
                const prevPos = theme.sidebar_position || 'left';
                if (nextPos === 'none' && prevPos !== 'none') {
                    const prevActive = state.activePageId;
                    state.activePageId = 'home';
                    (state.layout.elements.home || []).forEach((item) => {
                        if (item.type === 'system' && item.layout.mode !== 'free') {
                            const r = computeDefaultRect(item.id, theme);
                            item.layout.x = r.x; item.layout.y = r.y; item.layout.w = r.w; item.layout.h = r.h; item.layout.mode = 'free';
                        }
                    });
                    state.activePageId = prevActive;
                }
                theme.sidebar_position = nextPos;
                renderAll();
            },
        }, [
            el('option', { value: 'left', textContent: tr('labels.pos_left'), selected: (theme.sidebar_position || 'left') === 'left' }),
            el('option', { value: 'right', textContent: tr('labels.pos_right'), selected: theme.sidebar_position === 'right' }),
            el('option', { value: 'top', textContent: tr('labels.pos_top'), selected: theme.sidebar_position === 'top' }),
            el('option', { value: 'bottom', textContent: tr('labels.pos_bottom'), selected: theme.sidebar_position === 'bottom' }),
            el('option', { value: 'none', textContent: tr('labels.pos_none'), selected: theme.sidebar_position === 'none' }),
        ])));

        rightBody.appendChild(el('div', { className: 'd-flex gap-1 mb-2' }, [
            el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-primary flex-fill',
                onclick: () => {
                    pushHistory();
                    const prevActive = state.activePageId;
                    state.activePageId = 'home';
                    (state.layout.elements.home || []).forEach((item) => {
                        if (item.type === 'system' && item.layout.mode !== 'free') {
                            const r = computeDefaultRect(item.id, theme);
                            item.layout.x = r.x; item.layout.y = r.y; item.layout.w = r.w; item.layout.h = r.h; item.layout.mode = 'free';
                        }
                    });
                    state.activePageId = prevActive;
                    theme.sidebar_position = 'none';
                    renderAll();
                    setStatus(tr('status.free_mode_enabled'), 'success');
                },
            }, [document.createTextNode(tr('buttons.free_all'))]),
            el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-secondary flex-fill',
                onclick: () => {
                    pushHistory();
                    if (theme.sidebar_position === 'none') theme.sidebar_position = 'left';
                    (state.layout.elements.home || []).forEach((item) => { if (item.type === 'system') item.layout.mode = 'default'; });
                    renderAll();
                },
            }, [document.createTextNode(tr('buttons.realign'))]),
        ]));

        const langSuffix = state.editLang ? ` [${state.editLang.toUpperCase()}]` : '';
        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.languages') }));
        rightBody.appendChild(field(tr('labels.default_launcher_lang'), el('select', {
            className: 'form-select form-select-sm',
            onchange: (e) => { pushHistory(); state.layout.default_language = e.target.value; },
        }, [
            el('option', { value: 'auto', textContent: tr('labels.lang_auto'), selected: (state.layout.default_language || 'auto') === 'auto' }),
            ...(state.layout.languages || []).map((l) => el('option', { value: l.code, textContent: `${l.name} (${l.code})`, selected: state.layout.default_language === l.code })),
        ])));

        const langChips = el('div', { className: 'd-flex flex-wrap gap-1 mb-2' });
        (state.layout.languages || []).forEach((l, idx) => {
            const chip = el('span', { className: `badge d-inline-flex align-items-center gap-1 ${state.editLang === l.code ? 'bg-primary' : 'bg-secondary-subtle text-body'}` }, [
                el('span', {
                    style: { cursor: 'pointer' },
                    textContent: `${l.name} (${l.code})`,
                    onclick: () => { state.editLang = l.code; renderCanvas(); renderRightPanel(); },
                }),
                ...(state.layout.languages.length > 1 ? [el('button', {
                    type: 'button',
                    className: `btn-close${state.editLang === l.code ? ' btn-close-white' : ''}`,
                    style: { fontSize: '0.55rem' },
                    title: tr('buttons.remove'),
                    onclick: () => {
                        pushHistory();
                        state.layout.languages.splice(idx, 1);
                        if (state.editLang === l.code) state.editLang = '';
                        renderCanvas();
                        renderRightPanel();
                    },
                })] : []),
            ]);
            langChips.appendChild(chip);
        });
        rightBody.appendChild(langChips);

        const newCodeIn = el('input', { type: 'text', className: 'form-control form-control-sm', placeholder: tr('labels.lang_code'), style: { width: '90px' } });
        const newNameIn = el('input', { type: 'text', className: 'form-control form-control-sm', placeholder: tr('labels.lang_name') });
        const langErr = el('div', { className: 'small text-danger mb-1', style: { display: 'none' } });
        rightBody.appendChild(el('div', { className: 'd-flex gap-1 mb-1' }, [
            newCodeIn,
            newNameIn,
            el('button', {
                type: 'button',
                className: 'btn btn-sm btn-outline-primary flex-shrink-0',
                title: tr('buttons.add_lang'),
                textContent: '+',
                onclick: () => {
                    const code = newCodeIn.value.trim().toLowerCase().replace('_', '-');
                    if (!/^[a-z]{2}(-[a-z]{2})?$/.test(code)) {
                        langErr.textContent = tr('labels.lang_hint');
                        langErr.style.display = 'block';
                        return;
                    }
                    if (!Array.isArray(state.layout.languages)) state.layout.languages = [];
                    if (state.layout.languages.some((x) => x.code === code)) {
                        langErr.textContent = tr('labels.lang_exists', { code });
                        langErr.style.display = 'block';
                        return;
                    }
                    langErr.style.display = 'none';
                    pushHistory();
                    state.layout.languages.push({ code, name: newNameIn.value.trim() || code.toUpperCase() });
                    state.editLang = code;
                    renderCanvas();
                    renderRightPanel();
                },
            }),
        ]));
        rightBody.appendChild(langErr);
        rightBody.appendChild(el('div', { className: 'small text-muted mb-2', textContent: tr('labels.lang_hint') }));

        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.splash_screen') }));
        rightBody.appendChild(field(`${tr('labels.splash_msg')}${langSuffix}`, el('input', {
            type: 'text',
            className: 'form-control form-control-sm',
            value: getLocText(theme, 'splash', 'splash_i18n'),
            placeholder: tr('labels.splash_placeholder'),
            oninput: (e) => { setLocText(theme, 'splash', 'splash_i18n', e.target.value); },
        })));
        rightBody.appendChild(field(`${tr('labels.splash_author')}${langSuffix}`, el('input', {
            type: 'text',
            className: 'form-control form-control-sm',
            value: getLocText(theme, 'splash_author', 'splash_author_i18n'),
            placeholder: 'CentralCorp',
            oninput: (e) => { setLocText(theme, 'splash_author', 'splash_author_i18n', e.target.value); },
        })));

        rightBody.appendChild(el('div', { className: 'cc-builder-section-label', textContent: tr('sections.global_theme') }));
        rightBody.appendChild(colorField(tr('labels.accent_color'), theme.accent_color, (v) => { pushHistory(); theme.accent_color = v || '#00bd7a'; renderCanvas(); }));
        rightBody.appendChild(field(tr('labels.bg_image_global'), el('input', { type: 'url', className: 'form-control form-control-sm', value: theme.bg_image || '', placeholder: 'https://...', onchange: (e) => { pushHistory(); theme.bg_image = e.target.value; renderCanvas(); } })));
        rightBody.appendChild(colorField(tr('labels.card_bg'), theme.card_bg, (v) => { pushHistory(); theme.card_bg = v || 'rgba(18, 20, 28, 0.78)'; renderCanvas(); }));
        rightBody.appendChild(colorField(tr('labels.card_border'), theme.card_border, (v) => { pushHistory(); theme.card_border = v || 'rgba(255, 255, 255, 0.1)'; renderCanvas(); }));
        rightBody.appendChild(colorField(tr('labels.text_primary'), theme.text_primary, (v) => { pushHistory(); theme.text_primary = v || '#f0f0f2'; renderCanvas(); }));
        rightBody.appendChild(colorField(tr('labels.text_secondary'), theme.text_secondary, (v) => { pushHistory(); theme.text_secondary = v || '#a0a6b5'; renderCanvas(); }));
        rightBody.appendChild(el('div', { className: 'small text-muted p-2 rounded border mb-2', textContent: tr('labels.navbar_hint') }));

        rightBody.appendChild(field(tr('labels.font'), el('select', { className: 'form-select form-select-sm', onchange: (e) => { pushHistory(); theme.font_family = e.target.value; renderCanvas(); } }, ALLOWED_FONTS.map((f) => el('option', { value: f, textContent: f, selected: theme.font_family === f })))));
        rightBody.appendChild(createCustomFontField(theme, () => renderCanvas()));

        rightBody.appendChild(el('div', { className: 'cc-builder-inspector-grid' }, [
            field(tr('labels.global_radius'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '0', max: '48', value: String(theme.border_radius ?? 12), onchange: (e) => { pushHistory(); theme.border_radius = clamp(e.target.value, 0, 48); renderCanvas(); } })),
            field(tr('labels.global_blur'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '0', max: '32', value: String(theme.glass_blur ?? 14), onchange: (e) => { pushHistory(); theme.glass_blur = clamp(e.target.value, 0, 32); renderCanvas(); } })),
            field(tr('labels.bar_thickness'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '48', max: '140', value: String(theme.sidebar_width ?? 72), onchange: (e) => { pushHistory(); theme.sidebar_width = clamp(e.target.value, 48, 140); renderCanvas(); } })),
            field(tr('labels.overlay_opacity'), el('input', { type: 'number', className: 'form-control form-control-sm', min: '0', max: '0.95', step: '0.05', value: String(theme.bg_overlay_opacity ?? 0.4), onchange: (e) => { pushHistory(); theme.bg_overlay_opacity = clamp(e.target.value, 0, 0.95); renderCanvas(); } })),
        ]));
    }

    function syncLeftTabs() { root.querySelectorAll('[data-left-tab]').forEach((btn) => btn.classList.toggle('active', btn.dataset.leftTab === state.leftTab)); }
    function syncRightTabs() { root.querySelectorAll('[data-right-tab]').forEach((btn) => btn.classList.toggle('active', btn.dataset.rightTab === state.rightTab)); }

    root.querySelectorAll('[data-left-tab]').forEach((btn) => btn.addEventListener('click', () => { state.leftTab = btn.dataset.leftTab; syncLeftTabs(); renderLeftPanel(); }));
    root.querySelectorAll('[data-right-tab]').forEach((btn) => btn.addEventListener('click', () => { state.rightTab = btn.dataset.rightTab; syncRightTabs(); renderRightPanel(); }));
    root.querySelectorAll('[data-viewport]').forEach((btn) => btn.addEventListener('click', () => {
        state.viewport = btn.dataset.viewport;
        root.querySelectorAll('[data-viewport]').forEach((b) => b.classList.toggle('active', b === btn));
        renderCanvas();
        renderRightPanel();
    }));

    if (presetNameInput) presetNameInput.addEventListener('change', () => { pushHistory(); state.layout.preset_name = presetNameInput.value.trim().slice(0, 120) || tr('mocks.preset_custom'); });
    if (gridToggle) gridToggle.addEventListener('change', () => { state.showGrid = gridToggle.checked; renderCanvas(); });
    if (snapToggle) snapToggle.addEventListener('change', () => { state.snapToGrid = snapToggle.checked; });
    if (guidesToggle) guidesToggle.addEventListener('change', () => { state.showGuides = guidesToggle.checked; if (!state.showGuides) clearGuides(); });

    function sanitizeSelectionAfterRestore() {
        const validPages = new Set(['home', 'login', 'settings', ...(state.layout.custom_pages || []).map((p) => p.id)]);
        if (!validPages.has(state.activePageId)) {
            state.activePageId = 'home';
        }
        const els = getCurrentElements();
        const customPage = getCurrentCustomPage();
        const isValidVirtual = customPage && getCustomPageVirtualItems(customPage).some((v) => v.id === state.selectedElementId);
        if (state.selectedElementId && !isValidVirtual && !els.some((it) => it && it.id === state.selectedElementId)) {
            state.selectedElementId = null;
        }
        if (state.selectedElementId !== 'instance_selector') {
            state.previewPopover = false;
        }
        if (state.previewDropdownId && !els.some((it) => it && it.id === state.previewDropdownId && it.type === 'dropdown')) {
            state.previewDropdownId = null;
        }
        liveRects = {};
    }

    window.addEventListener('beforeunload', (e) => {
        if (state.dirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    if (undoBtn) undoBtn.addEventListener('click', () => { if (!state.history.length) return; state.future.push(deepClone(state.layout)); state.layout = state.history.pop(); sanitizeSelectionAfterRestore(); renderAll(); });
    if (redoBtn) redoBtn.addEventListener('click', () => { if (!state.future.length) return; state.history.push(deepClone(state.layout)); state.layout = state.future.pop(); sanitizeSelectionAfterRestore(); renderAll(); });

    document.addEventListener('keydown', (e) => {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName || '')) return;
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.shiftKey) { e.preventDefault(); undoBtn?.click(); }
        else if ((e.ctrlKey || e.metaKey) && (e.key.toLowerCase() === 'y' || (e.shiftKey && e.key.toLowerCase() === 'z'))) { e.preventDefault(); redoBtn?.click(); }
        else if ((e.key === 'Delete' || e.key === 'Backspace') && state.selectedElementId === '__page_header__') {
            const p = getCurrentCustomPage();
            if (p && p.show_header !== false) {
                e.preventDefault();
                pushHistory();
                hideCustomPageHeader(p);
                renderAll();
            }
        }
    });

    canvasSurface.addEventListener('pointerdown', (e) => {
        if (e.target === canvasSurface) {
            state.selectedElementId = null;
            state.previewDropdownId = null;
            state.previewPopover = false;
            lastOverlapClick = { x: -999, y: -999, key: '', idx: 0 };
            renderLeftPanel();
            renderCanvas();
            renderRightPanel();
        }
    });

    if (saveBtn) {
        saveBtn.addEventListener('click', async () => {
            saveBtn.disabled = true;
            setStatus(tr('status.saving'));
            try {
                state.layout.explicit_nav = true;
                const res = await fetch(URLS.save, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({ layout: state.layout }),
                });
                const data = await res.json();
                if (!res.ok || data.status !== 'ok') throw new Error(data.message || tr('status.save_error'));
                state.layout = deepClone(data.layout);
                state.dirty = false;
                updateUndoRedoButtons();
                renderAll();
                setStatus(data.message || tr('status.saved'), 'success');
            } catch (err) {
                setStatus(err.message || tr('status.network_error'), 'error');
            } finally {
                saveBtn.disabled = false;
            }
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', async () => {
            if (!window.confirm(tr('confirm.reset'))) return;
            resetBtn.disabled = true;
            try {
                const res = await fetch(URLS.reset, { method: 'POST', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF } });
                const data = await res.json();
                if (!res.ok || data.status !== 'ok') throw new Error(data.message || tr('status.reset_error'));
                state.history = [];
                state.future = [];
                liveRects = {};
                state.layout = deepClone(data.layout);
                state.activePageId = 'home';
                state.selectedElementId = null;
                state.previewDropdownId = null;
                state.previewPopover = false;
                state.dirty = false;
                updateUndoRedoButtons();
                renderAll();
                setStatus(data.message || tr('status.reset_ok'), 'success');
            } catch (err) {
                setStatus(err.message || tr('status.network_error'), 'error');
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
            setStatus(tr('status.validating_import'));
            try {
                const res = await fetch(URLS.import, { method: 'POST', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF }, body: formData });
                const data = await res.json();
                if (!res.ok || data.status !== 'ok') throw new Error(data.message || tr('status.invalid_preset'));
                state.history = [];
                state.future = [];
                liveRects = {};
                state.layout = deepClone(data.layout);
                state.activePageId = 'home';
                state.selectedElementId = null;
                state.previewDropdownId = null;
                state.previewPopover = false;
                state.dirty = false;
                updateUndoRedoButtons();
                renderAll();
                setStatus(data.message || tr('status.import_ok'), 'success');
            } catch (err) {
                setStatus(err.message || tr('status.invalid_preset'), 'error');
            }
        });
    }

    renderAll();
})();
