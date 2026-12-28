<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Shared schema, default presets, and strict sanitizer for the no-code Canva-like launcher UI builder.
 *
 * Security guarantees:
 * - Zero raw HTML, script, or arbitrary CSS execution.
 * - Strict allowlists for fonts, icons, element types, sidebar position, and layout modes.
 * - URLs are restricted strictly to http:// and https:// (blocks javascript:, data:, vbscript:, file:).
 * - Protected essential launcher elements cannot be deleted; non-hideable elements stay visible.
 * - Hard limits on JSON byte size, custom pages count, and elements per page.
 */
class LauncherLayout
{
    public const SCHEMA = 'centralcorp-ui-preset';
    public const VERSION = 1;
    public const MAX_JSON_BYTES = 524288; // 512 KB
    public const MAX_CUSTOM_PAGES = 10;
    public const MAX_ELEMENTS_PER_PAGE = 40;
    public const MAX_TEXT_LENGTH = 4000;
    public const MAX_LABEL_LENGTH = 120;
    public const MAX_URL_LENGTH = 1000;
    public const MAX_MENU_ITEMS = 15;
    public const MAX_LANGUAGES = 20;
    public const MAX_STRING_OVERRIDES = 120;

    /** @var array<int, string> */
    public const ALLOWED_SIDEBAR_POSITIONS = [
        'left',
        'right',
        'top',
        'bottom',
        'none',
    ];

    /** @var array<int, string> */
    public const ALLOWED_FONTS = [
        'Poppins',
        'Inter',
        'Roboto',
        'Roboto Mono',
        'Outfit',
        'Space Grotesk',
        'Plus Jakarta Sans',
        'Montserrat',
        'Open Sans',
        'Lato',
        'Nunito',
        'Raleway',
        'Sora',
        'Syne',
        'DM Sans',
        'Urbanist',
        'Manrope',
        'Lexend',
        'Rubik',
        'Work Sans',
        'Ubuntu',
        'Fira Code',
        'JetBrains Mono',
        'Orbitron',
        'Oxanium',
        'Rajdhani',
        'Playfair Display',
        'Merriweather',
        'Bebas Neue',
        'System UI',
    ];

    /** @var array<int, string> */
    public const ALLOWED_ICONS = [
        'none', 'a-arrow-down', 'a-arrow-up', 'a-large-small', 'activity', 'ad', 'air-vent', 'airplay', 'alarm-clock', 'alarm-clock-check',
        'alarm-clock-minus', 'alarm-clock-off', 'alarm-clock-plus', 'alarm-smoke', 'alert-circle', 'alert-triangle', 'align-center-horizontal', 'align-center-vertical', 'align-end-horizontal', 'align-end-vertical',
        'align-horizontal-distribute-center', 'align-horizontal-distribute-end', 'align-horizontal-distribute-start', 'align-horizontal-justify-center', 'align-horizontal-justify-end', 'align-horizontal-justify-start', 'align-horizontal-space-around', 'align-horizontal-space-between', 'align-start-horizontal', 'align-start-vertical',
        'align-vertical-distribute-center', 'align-vertical-distribute-end', 'align-vertical-distribute-start', 'align-vertical-justify-center', 'align-vertical-justify-end', 'align-vertical-justify-start', 'align-vertical-space-around', 'align-vertical-space-between', 'ambulance', 'ampersand',
        'ampersands', 'amphora', 'anchor', 'angle', 'antenna', 'anvil', 'aperture', 'app-window', 'app-window-mac', 'app-window-mac-minus',
        'app-window-mac-plus', 'app-window-mac-x', 'app-window-minus', 'app-window-plus', 'app-window-x', 'apple', 'archive', 'archive-arrow-down', 'archive-arrow-up', 'archive-x',
        'armchair', 'armenian-dram', 'arrow-big-down', 'arrow-big-down-dash', 'arrow-big-left', 'arrow-big-left-dash', 'arrow-big-right', 'arrow-big-right-dash', 'arrow-big-up', 'arrow-big-up-dash',
        'arrow-down', 'arrow-down-0-1', 'arrow-down-1-0', 'arrow-down-a-z', 'arrow-down-from-line', 'arrow-down-left', 'arrow-down-narrow-wide', 'arrow-down-right', 'arrow-down-to-dot', 'arrow-down-to-line',
        'arrow-down-up', 'arrow-down-wide-narrow', 'arrow-down-z-a', 'arrow-left', 'arrow-left-from-line', 'arrow-left-right', 'arrow-left-to-line', 'arrow-right', 'arrow-right-from-line', 'arrow-right-left',
        'arrow-right-to-line', 'arrow-up', 'arrow-up-0-1', 'arrow-up-1-0', 'arrow-up-a-z', 'arrow-up-down', 'arrow-up-from-dot', 'arrow-up-from-line', 'arrow-up-left', 'arrow-up-narrow-wide',
        'arrow-up-right', 'arrow-up-to-line', 'arrow-up-wide-narrow', 'arrow-up-z-a', 'arrows-from-axis-dashed-horizontal', 'arrows-from-axis-dashed-vertical', 'arrows-from-axis-horizontal', 'arrows-from-axis-vertical', 'arrows-to-axis-dashed-horizontal', 'arrows-to-axis-dashed-vertical',
        'arrows-to-axis-horizontal', 'arrows-to-axis-vertical', 'arrows-up-from-line', 'asterisk', 'asterism', 'astroid', 'at-sign', 'atom', 'audio-lines', 'audio-lines-off',
        'audio-lines-x', 'audio-waveform', 'avocado', 'award', 'axe', 'axis-3d', 'azerbaijani-manat', 'baby', 'backpack', 'bacon',
        'badge', 'badge-cent', 'badge-check', 'badge-dollar-sign', 'badge-euro', 'badge-exclamation-point', 'badge-indian-rupee', 'badge-info', 'badge-japanese-yen', 'badge-minus',
        'badge-off', 'badge-percent', 'badge-plus', 'badge-pound-sterling', 'badge-question-mark', 'badge-russian-ruble', 'badge-swiss-franc', 'badge-turkish-lira', 'badge-x', 'baggage-claim',
        'balcony', 'ball-wave', 'balloon', 'ban', 'banana', 'bandage', 'bangladeshi-taka', 'banknote', 'banknote-arrow-down', 'banknote-arrow-up',
        'banknote-check', 'banknote-x', 'barcode', 'barrel', 'baseball', 'baseline', 'basketball', 'bath', 'battery', 'battery-charging',
        'battery-exclamation-point', 'battery-full', 'battery-low', 'battery-medium', 'battery-plus', 'beach-ball', 'beaker', 'bean', 'bean-off', 'bed',
        'bed-double', 'bed-single', 'beef', 'beef-off', 'beer', 'beer-off', 'belarusian-ruble', 'bell', 'bell-check', 'bell-dot',
        'bell-electric', 'bell-minus', 'bell-off', 'bell-plus', 'bell-ring', 'between-horizontal-end', 'between-horizontal-start', 'between-vertical-end', 'between-vertical-start', 'biceps-flexed',
        'big-wave', 'binary', 'binoculars', 'biohazard', 'bird', 'birdhouse', 'bitcoin', 'blend', 'blender', 'blinds',
        'blocks', 'bluetooth', 'bluetooth-connected', 'bluetooth-off', 'bluetooth-searching', 'bolt', 'bomb', 'bone', 'bone-fracture', 'book',
        'book-a', 'book-audio', 'book-bookmark', 'book-check', 'book-copy', 'book-dashed', 'book-down', 'book-exclamation-point', 'book-headphones', 'book-heart',
        'book-image', 'book-key', 'book-lock', 'book-minus', 'book-open', 'book-open-check', 'book-open-text', 'book-plus', 'book-search', 'book-text',
        'book-type', 'book-up', 'book-up-2', 'book-user', 'book-x', 'bookmark', 'bookmark-check', 'bookmark-minus', 'bookmark-off', 'bookmark-plus',
        'bookmark-x', 'boom-box', 'bot', 'bot-check', 'bot-message-square', 'bot-minus', 'bot-off', 'bot-plus', 'bot-x', 'bottle-wine',
        'bow-arrow', 'bowl-chopsticks', 'bowling', 'box', 'box-dashed', 'boxes', 'boxes-linked', 'boxing-glove', 'braces', 'braces-sigma',
        'brackets', 'brain', 'brain-circuit', 'brain-cog', 'brain-off', 'brick-wall', 'brick-wall-fire', 'brick-wall-shield', 'bridge', 'briefcase',
        'briefcase-business', 'briefcase-conveyor-belt', 'briefcase-medical', 'briefcase-plus', 'bring-to-front', 'broccoli', 'broom', 'broom-sparkles', 'brush', 'brush-cleaning',
        'bubbles', 'bug', 'bug-off', 'bug-play', 'bug-stop', 'bug-x', 'building', 'building-complex', 'building-complex-plus', 'bus',
        'bus-front', 'cable', 'cable-car', 'cake', 'cake-slice', 'calculator', 'calendar', 'calendar-1', 'calendar-arrow-down', 'calendar-arrow-left',
        'calendar-arrow-right', 'calendar-arrow-up', 'calendar-check', 'calendar-check-2', 'calendar-chevrons-left', 'calendar-chevrons-right', 'calendar-clock', 'calendar-cog', 'calendar-day-first', 'calendar-day-last',
        'calendar-days', 'calendar-dot', 'calendar-fold', 'calendar-heart', 'calendar-minus', 'calendar-minus-2', 'calendar-off', 'calendar-plus', 'calendar-plus-2', 'calendar-range',
        'calendar-rss', 'calendar-search', 'calendar-sync', 'calendar-x', 'calendar-x-2', 'calendars', 'camcorder', 'camcorder-off', 'camera', 'camera-off',
        'can', 'can-soda', 'candy', 'candy-cane', 'candy-off', 'cannabis', 'cannabis-off', 'cap', 'captions', 'captions-off',
        'car', 'car-battery', 'car-front', 'car-plug', 'car-taxi-front', 'car-zap', 'caravan', 'card-sim', 'carets-from-axis-dashed-horizontal', 'carets-from-axis-dashed-vertical',
        'carets-from-axis-horizontal', 'carets-from-axis-vertical', 'carets-to-axis-dashed-horizontal', 'carets-to-axis-dashed-vertical', 'carets-to-axis-horizontal', 'carets-to-axis-vertical', 'carrot', 'carton', 'carton-off', 'case-lower',
        'case-sensitive', 'case-upper', 'cassette-tape', 'cast', 'castle', 'cat', 'cctv', 'cctv-off', 'certificate', 'chart-area',
        'chart-bar', 'chart-bar-big', 'chart-bar-decreasing', 'chart-bar-increasing', 'chart-bar-stacked', 'chart-bell-curve', 'chart-candlestick', 'chart-column', 'chart-column-big', 'chart-column-decreasing',
        'chart-column-increasing', 'chart-column-stacked', 'chart-gantt', 'chart-line', 'chart-network', 'chart-no-axes-column', 'chart-no-axes-column-decreasing', 'chart-no-axes-column-increasing', 'chart-no-axes-combined', 'chart-no-axes-gantt',
        'chart-pie', 'chart-quadrant', 'chart-radar', 'chart-scatter', 'chart-spline', 'check', 'check-check', 'check-circle', 'check-line', 'cheese',
        'chef-hat', 'cherry', 'chess-bishop', 'chess-king', 'chess-knight', 'chess-pawn', 'chess-queen', 'chess-rook', 'chevron-down', 'chevron-first',
        'chevron-last', 'chevron-left', 'chevron-right', 'chevron-up', 'chevrons-down', 'chevrons-down-up', 'chevrons-down-up-offset', 'chevrons-from-axis-dashed-horizontal', 'chevrons-from-axis-dashed-vertical', 'chevrons-from-axis-horizontal',
        'chevrons-from-axis-vertical', 'chevrons-left', 'chevrons-left-right', 'chevrons-left-right-ellipsis', 'chevrons-right', 'chevrons-right-left', 'chevrons-right-left-offset', 'chevrons-to-axis-dashed-horizontal', 'chevrons-to-axis-dashed-vertical', 'chevrons-to-axis-horizontal',
        'chevrons-to-axis-vertical', 'chevrons-up', 'chevrons-up-down', 'chocolate-bar', 'church', 'cigarette', 'cigarette-off', 'cinema', 'circle', 'circle-arrow-down',
        'circle-arrow-down-left-exit', 'circle-arrow-down-right-exit', 'circle-arrow-left', 'circle-arrow-right', 'circle-arrow-up', 'circle-arrow-up-left-exit', 'circle-arrow-up-right-exit', 'circle-bounce', 'circle-check', 'circle-check-big',
        'circle-chevron-down', 'circle-chevron-left', 'circle-chevron-right', 'circle-chevron-up', 'circle-chevrons-down', 'circle-chevrons-left', 'circle-chevrons-right', 'circle-chevrons-up', 'circle-dashed', 'circle-dashed-check',
        'circle-divide', 'circle-dollar-sign', 'circle-dollar-sign-off', 'circle-dot', 'circle-dot-dashed', 'circle-ellipsis', 'circle-equal', 'circle-euro', 'circle-exclamation-point', 'circle-fading-arrow-up',
        'circle-fading-check', 'circle-fading-play', 'circle-fading-plus', 'circle-gauge', 'circle-letter-a', 'circle-letter-b', 'circle-letter-c', 'circle-letter-d', 'circle-letter-e', 'circle-letter-f',
        'circle-letter-g', 'circle-letter-h', 'circle-letter-i', 'circle-letter-j', 'circle-letter-k', 'circle-letter-l', 'circle-letter-m', 'circle-letter-n', 'circle-letter-o', 'circle-letter-p',
        'circle-letter-p-off', 'circle-letter-q', 'circle-letter-r', 'circle-letter-s', 'circle-letter-t', 'circle-letter-u', 'circle-letter-v', 'circle-letter-w', 'circle-letter-x', 'circle-letter-y',
        'circle-letter-z', 'circle-list', 'circle-minus', 'circle-off', 'circle-pause', 'circle-percent', 'circle-person-arms-spread', 'circle-pile', 'circle-play', 'circle-plus',
        'circle-pound-sterling', 'circle-power', 'circle-question-mark', 'circle-slash', 'circle-slash-2', 'circle-small', 'circle-small-off', 'circle-speed-lines', 'circle-star', 'circle-stop',
        'circle-user', 'circle-user-round', 'circle-x', 'circles-small', 'circuit-board', 'citrus', 'clapperboard', 'clef-alto', 'clef-bass', 'clef-treble',
        'clipboard', 'clipboard-check', 'clipboard-clock', 'clipboard-copy', 'clipboard-list', 'clipboard-minus', 'clipboard-paste', 'clipboard-pen', 'clipboard-pen-line', 'clipboard-plus',
        'clipboard-type', 'clipboard-x', 'clock', 'clock-1', 'clock-10', 'clock-11', 'clock-12', 'clock-2', 'clock-3', 'clock-4',
        'clock-5', 'clock-6', 'clock-7', 'clock-8', 'clock-9', 'clock-arrow-down', 'clock-arrow-left', 'clock-arrow-right', 'clock-arrow-up', 'clock-check',
        'clock-exclamation-point', 'clock-fading', 'clock-plus', 'clock-x', 'closed-caption', 'cloud', 'cloud-backup', 'cloud-check', 'cloud-cog', 'cloud-download',
        'cloud-drizzle', 'cloud-exclamation-point', 'cloud-fog', 'cloud-hail', 'cloud-lightning', 'cloud-moon', 'cloud-moon-rain', 'cloud-off', 'cloud-rain', 'cloud-rain-wind',
        'cloud-snow', 'cloud-sun', 'cloud-sun-rain', 'cloud-sync', 'cloud-upload', 'cloudy', 'clover', 'club', 'code', 'code-xml',
        'coffee', 'cog', 'coins', 'columns-2', 'columns-2-plus-left', 'columns-2-plus-right', 'columns-3', 'columns-3-cog', 'columns-4', 'combine',
        'command', 'compass', 'component', 'computer', 'concierge-bell', 'cone', 'construction', 'contact', 'contact-round', 'container',
        'contrast', 'cookie', 'cooking-pot', 'copy', 'copy-check', 'copy-minus', 'copy-plus', 'copy-slash', 'copy-x', 'copyleft',
        'corner-down-left', 'corner-down-right', 'corner-left-down', 'corner-left-up', 'corner-right-down', 'corner-right-up', 'corner-up-left', 'corner-up-right', 'cpu', 'cpu-ai',
        'creative-commons', 'credit-card', 'credit-card-check', 'credit-card-minus', 'credit-card-plus', 'credit-card-reader', 'credit-card-x', 'croissant', 'crop', 'cross',
        'crosshair', 'crown', 'cuboid', 'cup-soda', 'cupcake', 'currency', 'cylinder', 'dam', 'database', 'database-arrow-down',
        'database-arrow-up', 'database-backup', 'database-check', 'database-cog', 'database-minus', 'database-plus', 'database-search', 'database-x', 'database-zap', 'decimals-arrow-left',
        'decimals-arrow-right', 'delete', 'dessert', 'diagram-flow-horizontal', 'diagram-flow-vertical', 'diagram-sankey', 'diameter', 'diamond', 'diamond-minus', 'diamond-percent',
        'diamond-plus', 'dice', 'dice-1', 'dice-2', 'dice-3', 'dice-4', 'dice-5', 'dice-6', 'dices', 'diff',
        'disc', 'disc-2', 'disc-3', 'disc-album', 'discord', 'display-port', 'divide', 'dna', 'dna-off', 'dock',
        'dog', 'doghouse', 'dollar-sign', 'dome', 'donut', 'door-closed', 'door-closed-cog', 'door-closed-locked', 'door-closed-package', 'door-open',
        'door-stairwell', 'dot', 'download', 'drafting-compass', 'drama', 'drill', 'drone', 'droplet', 'droplet-off', 'droplets',
        'drum', 'drumstick', 'duck', 'dumbbell', 'ear', 'ear-off', 'earbuds', 'earbuds-off', 'earth', 'earth-lock',
        'eclipse', 'edit', 'egg', 'egg-crack', 'egg-fried', 'egg-off', 'eighth-note', 'eighth-notes', 'eject', 'elevator',
        'ellipse', 'ellipsis', 'ellipsis-vertical', 'emirati-dirham', 'engine', 'equal', 'equal-approximately', 'equal-approximately-not', 'equal-not', 'eraser',
        'ethernet-port', 'euro', 'ev-charger', 'exclamation-mark', 'expand', 'external-link', 'eye', 'eye-closed', 'eye-dashed', 'eye-off',
        'face-angry', 'face-expressionless', 'face-grinning', 'face-neutral', 'face-slightly-frowning', 'face-slightly-smiling', 'face-slightly-smiling-plus', 'factory', 'fan', 'fast-forward',
        'faucet', 'feather', 'fence', 'ferris-wheel', 'file', 'file-archive', 'file-axis-3d', 'file-badge', 'file-box', 'file-braces',
        'file-braces-corner', 'file-chart-column', 'file-chart-column-increasing', 'file-chart-line', 'file-chart-pie', 'file-check', 'file-check-corner', 'file-clock', 'file-code', 'file-code-corner',
        'file-cog', 'file-database', 'file-diff', 'file-digit', 'file-down', 'file-exclamation-point', 'file-headphone', 'file-heart', 'file-image', 'file-input',
        'file-key', 'file-lock', 'file-minus', 'file-minus-corner', 'file-music', 'file-output', 'file-pen', 'file-pen-line', 'file-play', 'file-plus',
        'file-plus-corner', 'file-question-mark', 'file-scan', 'file-search', 'file-search-corner', 'file-signal', 'file-sliders', 'file-spreadsheet', 'file-stack', 'file-symlink',
        'file-terminal', 'file-text', 'file-text-sparkles', 'file-type', 'file-type-corner', 'file-up', 'file-user', 'file-video-camera', 'file-volume', 'file-x',
        'file-x-corner', 'files', 'film', 'fingerprint-pattern', 'fire-extinguisher', 'fish', 'fish-off', 'fish-symbol', 'fishing-hook', 'fishing-rod',
        'flag', 'flag-off', 'flag-triangle-left', 'flag-triangle-right', 'flame', 'flame-kindling', 'flashlight', 'flashlight-off', 'flask-conical', 'flask-conical-off',
        'flask-round', 'flower', 'flower-2', 'focus', 'folder', 'folder-archive', 'folder-bookmark', 'folder-box', 'folder-check', 'folder-clock',
        'folder-closed', 'folder-code', 'folder-cog', 'folder-dot', 'folder-down', 'folder-git', 'folder-git-2', 'folder-heart', 'folder-input', 'folder-kanban',
        'folder-key', 'folder-lock', 'folder-minus', 'folder-network', 'folder-open', 'folder-open-dot', 'folder-output', 'folder-pen', 'folder-plus', 'folder-plus-corner',
        'folder-root', 'folder-search', 'folder-search-2', 'folder-symlink', 'folder-sync', 'folder-tree', 'folder-up', 'folder-user', 'folder-users', 'folder-x',
        'folders', 'football', 'football-helmet', 'footprints', 'forklift', 'form', 'forward', 'frame', 'fuel', 'fullscreen',
        'funnel', 'funnel-plus', 'funnel-x', 'galaxy', 'gallery-horizontal', 'gallery-horizontal-end', 'gallery-thumbnails', 'gallery-vertical', 'gallery-vertical-end', 'gamepad',
        'gamepad-2', 'gamepad-directional', 'gap-horizontal', 'gap-vertical', 'gauge', 'gavel', 'gem', 'georgian-lari', 'germ', 'germ-off',
        'ghost', 'gift', 'git-branch', 'git-branch-minus', 'git-branch-plus', 'git-commit-horizontal', 'git-commit-vertical', 'git-compare', 'git-compare-arrows', 'git-fork',
        'git-graph', 'git-merge', 'git-merge-conflict', 'git-pull-request', 'git-pull-request-arrow', 'git-pull-request-closed', 'git-pull-request-create', 'git-pull-request-create-arrow', 'git-pull-request-draft', 'github',
        'glass-water', 'glasses', 'globe', 'globe-ban', 'globe-check', 'globe-clock', 'globe-code', 'globe-lock', 'globe-off', 'globe-plus',
        'globe-x', 'goal', 'golf-ball', 'gpu', 'graduation-cap', 'grape', 'graph-hub', 'graph-path', 'graph-ring', 'graph-star',
        'grid', 'grid-2x2', 'grid-2x2-check', 'grid-2x2-plus', 'grid-2x2-x', 'grid-3x2', 'grid-3x3', 'grid-3x3-off', 'grid-lines', 'grid-lines-horizontal',
        'grid-lines-vertical', 'grip', 'grip-horizontal', 'grip-vertical', 'groceries', 'group', 'guitar', 'guitar-electric', 'half-note', 'ham',
        'hamburger', 'hammer', 'hammer-ball-peen', 'hand', 'hand-coins', 'hand-fist', 'hand-grab', 'hand-heart', 'hand-helping', 'hand-metal',
        'hand-platter', 'hand-truck', 'handbag', 'handle-bottom-right', 'hands-folded', 'handshake', 'hard-drive', 'hard-drive-download', 'hard-drive-upload', 'hard-hat',
        'hash', 'hat-glasses', 'haze', 'hd', 'hdmi-port', 'heading-1', 'heading-2', 'heading-3', 'heading-4', 'heading-5',
        'heading-6', 'headphone-off', 'headphones', 'headset', 'heart', 'heart-crack', 'heart-handshake', 'heart-minus', 'heart-off', 'heart-plus',
        'heart-pulse', 'heart-x', 'heater', 'helicopter', 'help-circle', 'hexagon', 'highlighter', 'hiking-stick', 'hockey-stick', 'hole',
        'home', 'hop', 'hop-off', 'hospital', 'hot-air-balloon', 'hotel', 'hourglass', 'hourglass-cog', 'house', 'house-arrow-left',
        'house-arrow-right', 'house-cog', 'house-crack-ground', 'house-heart', 'house-plug', 'house-plus', 'house-plus-center', 'house-wifi', 'houses', 'ice-cream-bowl',
        'ice-cream-cone', 'ice-skate', 'id-card', 'id-card-lanyard', 'image', 'image-down', 'image-exclamation-point', 'image-minus', 'image-off', 'image-play',
        'image-plus', 'image-sparkles', 'image-up', 'image-upscale', 'images', 'import', 'inbox', 'indian-rupee', 'infinity', 'info',
        'inspection-panel', 'italic', 'iteration-ccw', 'iteration-cw', 'iv-bag', 'jacket', 'japanese-yen', 'joystick', 'kanban', 'kayak',
        'kazakh-tenge', 'key', 'key-round', 'key-square', 'keyboard', 'keyboard-music', 'keyboard-off', 'lambda', 'lamp', 'lamp-ceiling',
        'lamp-desk', 'lamp-floor', 'lamp-wall-down', 'lamp-wall-up', 'land-plot', 'landmark', 'languages', 'laptop', 'laptop-minimal', 'laptop-minimal-check',
        'laptop-minimal-off', 'laptop-minimal-x', 'laser', 'lasso', 'lasso-select', 'layer-arrow-down', 'layer-arrow-up', 'layers', 'layers-2', 'layers-arrow-down',
        'layers-arrow-up', 'layers-minus', 'layers-plus', 'layout', 'layout-arrow-down', 'layout-arrow-right', 'layout-dashboard', 'layout-freeform', 'layout-grid', 'layout-grid-circles',
        'layout-grid-plus', 'layout-list', 'layout-panel-left', 'layout-panel-top', 'layout-template', 'leaf', 'leafy-green', 'leather', 'leather-off', 'lectern',
        'lens', 'lens-concave', 'lens-convex', 'letter-a', 'letter-b', 'letter-c', 'letter-d', 'letter-e', 'letter-f', 'letter-g',
        'letter-h', 'letter-i', 'letter-j', 'letter-k', 'letter-l', 'letter-m', 'letter-n', 'letter-o', 'letter-p', 'letter-q',
        'letter-r', 'letter-s', 'letter-spacing', 'letter-t', 'letter-u', 'letter-v', 'letter-w', 'letter-x', 'letter-y', 'letter-z',
        'letters', 'library', 'library-big', 'life-buoy', 'ligature', 'lightbulb', 'lightbulb-off', 'lighthouse', 'line-dot-bottom-vertical', 'line-dot-left-horizontal',
        'line-dot-right-horizontal', 'line-dot-top-vertical', 'line-height', 'line-squiggle', 'line-style', 'link', 'link-broken', 'link-horizontal', 'link-horizontal-broken', 'link-horizontal-off',
        'link-interlocked', 'link-off', 'list', 'list-check', 'list-checks', 'list-chevrons-down-up', 'list-chevrons-up-down', 'list-clock', 'list-collapse', 'list-end',
        'list-filter', 'list-filter-plus', 'list-indent-decrease', 'list-indent-increase', 'list-minus', 'list-music', 'list-ordered', 'list-plus', 'list-restart', 'list-sort-ascending',
        'list-sort-descending', 'list-start', 'list-todo', 'list-tree', 'list-video', 'list-x', 'list-x-corner', 'loader', 'loader-circle', 'loader-pinwheel',
        'locate', 'locate-fixed', 'locate-off', 'lock', 'lock-keyhole', 'lock-keyhole-open', 'lock-open', 'log-in', 'log-out', 'login',
        'logs', 'lollipop', 'luggage', 'magnet', 'mail', 'mail-badge', 'mail-check', 'mail-clock', 'mail-dot', 'mail-exclamation-point',
        'mail-minus', 'mail-open', 'mail-pen', 'mail-plus', 'mail-question-mark', 'mail-search', 'mail-send', 'mail-x', 'mailbox', 'mails',
        'mango', 'map', 'map-minus', 'map-pin', 'map-pin-check', 'map-pin-check-inside', 'map-pin-house', 'map-pin-minus', 'map-pin-minus-inside', 'map-pin-off',
        'map-pin-pen', 'map-pin-plus', 'map-pin-plus-inside', 'map-pin-search', 'map-pin-x', 'map-pin-x-inside', 'map-pinned', 'map-plus', 'margin', 'margin-bottom',
        'margin-horizontal', 'margin-left', 'margin-right', 'margin-top', 'margin-vertical', 'mars', 'mars-stroke', 'martini', 'maximize', 'maximize-2',
        'medal', 'megaphone', 'megaphone-off', 'memory-stick', 'menu', 'merge', 'message-circle', 'message-circle-check', 'message-circle-code', 'message-circle-dashed',
        'message-circle-dashed-check', 'message-circle-exclamation-point', 'message-circle-heart', 'message-circle-more', 'message-circle-off', 'message-circle-plus', 'message-circle-question-mark', 'message-circle-reply', 'message-circle-text', 'message-circle-x',
        'message-square', 'message-square-check', 'message-square-code', 'message-square-dashed', 'message-square-diff', 'message-square-dot', 'message-square-exclamation-point', 'message-square-heart', 'message-square-lock', 'message-square-more',
        'message-square-off', 'message-square-plus', 'message-square-quote', 'message-square-reply', 'message-square-share', 'message-square-text', 'message-square-x', 'messages-circle', 'messages-square', 'metronome',
        'mic', 'mic-audio-lines', 'mic-off', 'mic-signal', 'mic-vocal', 'microchip', 'microscope', 'microsoft', 'microwave', 'midi-port',
        'milestone', 'milk', 'milk-off', 'minimize', 'minimize-2', 'minus', 'mirror-rectangular', 'mirror-round', 'monitor', 'monitor-activity',
        'monitor-check', 'monitor-cloud', 'monitor-cog', 'monitor-dot', 'monitor-down', 'monitor-off', 'monitor-pause', 'monitor-pc', 'monitor-play', 'monitor-smartphone',
        'monitor-speaker', 'monitor-stop', 'monitor-up', 'monitor-x', 'moon', 'moon-star', 'mop', 'mop-sparkles', 'moped', 'mosque',
        'motorbike', 'mound-shovel', 'mountain', 'mountain-snow', 'mouse', 'mouse-left', 'mouse-off', 'mouse-pointer', 'mouse-pointer-2', 'mouse-pointer-2-off',
        'mouse-pointer-ban', 'mouse-pointer-click', 'mouse-right', 'mouth', 'mouth-off', 'move', 'move-3d', 'move-diagonal', 'move-diagonal-2', 'move-down',
        'move-down-left', 'move-down-right', 'move-horizontal', 'move-left', 'move-right', 'move-up', 'move-up-left', 'move-up-right', 'move-vertical', 'music',
        'navigation', 'navigation-off', 'navigation-vertical', 'navigation-vertical-off', 'nepali-rupee', 'network', 'newspaper', 'nfc', 'nigerian-naira', 'non-binary',
        'notebook', 'notebook-dot', 'notebook-pen', 'notebook-tabs', 'notebook-text', 'notepad-text', 'notepad-text-dashed', 'numbers', 'nut', 'nut-off',
        'octagon', 'octagon-exclamation-point', 'octagon-minus', 'octagon-pause', 'octagon-x', 'omega', 'opacity', 'option', 'orbit', 'origami',
        'package', 'package-2', 'package-arrow-bend-up-left', 'package-check', 'package-minus', 'package-open', 'package-pen', 'package-plus', 'package-question-mark', 'package-search',
        'package-x', 'paint-bucket', 'paint-gun', 'paint-roller', 'paintbrush', 'paintbrush-vertical', 'palette', 'panda', 'panel-bottom', 'panel-bottom-close',
        'panel-bottom-dashed', 'panel-bottom-open', 'panel-left', 'panel-left-close', 'panel-left-dashed', 'panel-left-open', 'panel-left-right-dashed', 'panel-right', 'panel-right-close', 'panel-right-dashed',
        'panel-right-open', 'panel-top', 'panel-top-bottom-dashed', 'panel-top-close', 'panel-top-dashed', 'panel-top-open', 'panels-left-bottom', 'panels-right-bottom', 'panels-top-left', 'paper-bag',
        'paperclip', 'parallelogram', 'parasol', 'parentheses', 'park', 'parking-meter', 'party-popper', 'pause', 'paw-print', 'pc-case',
        'pen', 'pen-line', 'pen-off', 'pen-tool', 'pencil', 'pencil-line', 'pencil-off', 'pencil-ruler', 'pencil-sparkles', 'pentagon',
        'percent', 'perfume-bottle', 'person', 'person-arms-spread', 'person-cycling', 'person-ellipse', 'person-height', 'person-running', 'person-sitting', 'person-swimming',
        'person-walking', 'person-walking-cane', 'person-walking-stick', 'person-wheelchair', 'person-wheelchair-mobility', 'persons-holding-hands', 'phi', 'philippine-peso', 'phone', 'phone-call',
        'phone-forwarded', 'phone-incoming', 'phone-log', 'phone-missed', 'phone-off', 'phone-outgoing', 'pi', 'piano', 'pickaxe', 'picture-in-picture',
        'picture-in-picture-2', 'piggy-bank', 'pilcrow', 'pilcrow-left', 'pilcrow-right', 'pill', 'pill-bottle', 'pin', 'pin-off', 'pipette',
        'pizza', 'plane', 'plane-landing', 'plane-off', 'plane-takeoff', 'plant-pot', 'play', 'play-off', 'playing-card', 'playing-cards',
        'playing-cards-fan', 'plug', 'plug-2', 'plug-zap', 'plus', 'plus-circle', 'pocket-knife', 'podium', 'pointer', 'pointer-off',
        'popcorn', 'popsicle', 'pound-sterling', 'power', 'power-off', 'presentation', 'printer', 'printer-3d', 'printer-check', 'printer-x',
        'projector', 'proportions', 'puzzle', 'pyramid', 'qr-code', 'question-mark', 'quote', 'rabbit', 'radar', 'radiation',
        'radical', 'radio', 'radio-off', 'radio-receiver', 'radio-tower', 'radius', 'rainbow', 'rat', 'ratio', 'receipt',
        'receipt-cent', 'receipt-euro', 'receipt-indian-rupee', 'receipt-japanese-yen', 'receipt-pound-sterling', 'receipt-russian-ruble', 'receipt-swiss-franc', 'receipt-text', 'receipt-turkish-lira', 'rectangle-circle',
        'rectangle-ellipsis', 'rectangle-goggles', 'rectangle-horizontal', 'rectangle-horizontal-play', 'rectangle-horizontal-plus', 'rectangle-vertical', 'rectangle-vertical-arrow-down', 'recycle', 'redo', 'redo-2',
        'redo-dot', 'refresh', 'refresh-ccw', 'refresh-ccw-dot', 'refresh-cw', 'refresh-cw-off', 'refrigerator', 'regex', 'remove-formatting', 'repeat',
        'repeat-1', 'repeat-2', 'repeat-off', 'replace', 'replace-all', 'reply', 'reply-all', 'restore', 'rewind', 'ribbon',
        'road', 'robot-arm', 'robot-vacuum', 'rocket', 'rocking-chair', 'roller-coaster', 'rose', 'rotate-3d', 'rotate-ccw', 'rotate-ccw-clock',
        'rotate-ccw-key', 'rotate-ccw-square', 'rotate-cw', 'rotate-cw-clock', 'rotate-cw-fading-clock', 'rotate-cw-square', 'route', 'route-arrow-right', 'route-off', 'router',
        'rows-2', 'rows-2-plus-bottom', 'rows-2-plus-top', 'rows-3', 'rows-4', 'rss', 'rugby-ball', 'ruler', 'ruler-dimension-line', 'russian-ruble',
        'sailboat', 'salad', 'sandwich', 'satellite', 'satellite-dish', 'saudi-riyal', 'save', 'save-all', 'save-check', 'save-off',
        'save-pen', 'save-plus', 'scale', 'scale-3d', 'scaling', 'scan', 'scan-barcode', 'scan-box', 'scan-eye', 'scan-face',
        'scan-heart', 'scan-line', 'scan-qr-code', 'scan-search', 'scan-square', 'scan-text', 'school', 'scissors', 'scissors-line-dashed', 'scooter',
        'scratch-blocks', 'screen-share', 'screen-share-off', 'screw', 'screwdriver', 'scroll', 'scroll-text', 'search', 'search-check', 'search-code',
        'search-exclamation-point', 'search-plus', 'search-slash', 'search-sparkles', 'search-x', 'section', 'send', 'send-horizontal', 'send-to-back', 'separator-horizontal',
        'separator-vertical', 'server', 'server-cog', 'server-crash', 'server-nas', 'server-off', 'server-plus', 'settings', 'settings-2', 'shapes',
        'share', 'share-2', 'sheet', 'shell', 'shelving-unit', 'shield', 'shield-arrow-right-enter', 'shield-ban', 'shield-check', 'shield-cog',
        'shield-cog-corner', 'shield-ellipsis', 'shield-exclamation-point', 'shield-half', 'shield-house', 'shield-keyhole', 'shield-lock', 'shield-minus', 'shield-off', 'shield-plus',
        'shield-question-mark', 'shield-user', 'shield-x', 'ship', 'ship-cargo', 'ship-wheel', 'shirt', 'shopping-bag', 'shopping-basket', 'shopping-cart',
        'shopping-cart-minus', 'shopping-cart-plus', 'shovel', 'shower-head', 'shredder', 'shrimp', 'shrimp-off', 'shrink', 'shrub', 'shuffle',
        'shuttlecock', 'sigma', 'signal', 'signal-high', 'signal-low', 'signal-medium', 'signal-zero', 'signature', 'signpost', 'signpost-big',
        'siren', 'siren-off', 'sixteenth-notes', 'skip-back', 'skip-forward', 'skull', 'slash', 'slice', 'sliders', 'sliders-horizontal',
        'sliders-vertical', 'smartphone', 'smartphone-charging', 'smartphone-nfc', 'smartphone-user-round', 'smile', 'snail', 'snowflake', 'soap-dispenser-droplet', 'sofa',
        'solar-panel', 'soup', 'space', 'spade', 'sparkle', 'sparkles', 'speaker', 'speech', 'spell-check', 'spell-check-2',
        'spline', 'spline-pointer', 'split', 'spool', 'sport-shoe', 'spotlight', 'spray-can', 'sprout', 'square', 'square-activity',
        'square-arrow-down', 'square-arrow-down-enter', 'square-arrow-down-exit', 'square-arrow-down-left', 'square-arrow-down-left-enter', 'square-arrow-down-left-exit', 'square-arrow-down-right', 'square-arrow-down-right-enter', 'square-arrow-down-right-exit', 'square-arrow-left',
        'square-arrow-left-enter', 'square-arrow-left-exit', 'square-arrow-right', 'square-arrow-right-enter', 'square-arrow-right-exit', 'square-arrow-up', 'square-arrow-up-enter', 'square-arrow-up-exit', 'square-arrow-up-left', 'square-arrow-up-left-enter',
        'square-arrow-up-left-exit', 'square-arrow-up-right', 'square-arrow-up-right-enter', 'square-arrow-up-right-exit', 'square-asterisk', 'square-axis-dashed-horizontal', 'square-axis-dashed-vertical', 'square-axis-horizontal', 'square-axis-vertical', 'square-bookmark',
        'square-bottom-dashed-scissors', 'square-chart-gantt', 'square-check', 'square-check-big', 'square-chevron-down', 'square-chevron-left', 'square-chevron-right', 'square-chevron-up', 'square-chevrons-down', 'square-chevrons-left',
        'square-chevrons-right', 'square-chevrons-up', 'square-code', 'square-dashed', 'square-dashed-bottom', 'square-dashed-bottom-code', 'square-dashed-kanban', 'square-dashed-mouse-pointer', 'square-dashed-plus', 'square-dashed-search',
        'square-dashed-text', 'square-dashed-top-solid', 'square-dashed-x', 'square-dashed-x-corner', 'square-dimensions', 'square-divide', 'square-dot', 'square-equal', 'square-exclamation-point', 'square-function',
        'square-kanban', 'square-kanban-plus', 'square-letter-a', 'square-letter-b', 'square-letter-c', 'square-letter-d', 'square-letter-e', 'square-letter-f', 'square-letter-g', 'square-letter-h',
        'square-letter-i', 'square-letter-j', 'square-letter-k', 'square-letter-l', 'square-letter-m', 'square-letter-n', 'square-letter-o', 'square-letter-p', 'square-letter-p-off', 'square-letter-q',
        'square-letter-r', 'square-letter-s', 'square-letter-t', 'square-letter-u', 'square-letter-v', 'square-letter-w', 'square-letter-x', 'square-letter-y', 'square-letter-z', 'square-library',
        'square-list', 'square-menu', 'square-minus', 'square-mouse-pointer', 'square-off', 'square-padding', 'square-padding-bottom', 'square-padding-horizontal', 'square-padding-left', 'square-padding-right',
        'square-padding-top', 'square-padding-vertical', 'square-pause', 'square-pen', 'square-percent', 'square-pi', 'square-pilcrow', 'square-play', 'square-plus', 'square-plus-corner',
        'square-power', 'square-radical', 'square-round-corner', 'square-scissors', 'square-sigma', 'square-slash', 'square-sparkles', 'square-square', 'square-stack', 'square-star',
        'square-stop', 'square-terminal', 'square-text', 'square-text-align-bottom-center', 'square-text-align-bottom-left', 'square-text-align-bottom-right', 'square-text-align-middle-center', 'square-text-align-middle-left', 'square-text-align-middle-right', 'square-text-align-top-center',
        'square-text-align-top-left', 'square-text-align-top-right', 'square-user', 'square-user-round', 'square-x', 'squares-exclude', 'squares-intersect', 'squares-subtract', 'squares-unite', 'squircle',
        'squircle-dashed', 'squirrel', 'stairs-arrow-down-left', 'stairs-arrow-up-right', 'stamp', 'star', 'star-check', 'star-half', 'star-minus', 'star-off',
        'star-plus', 'star-x', 'steering-wheel', 'step-back', 'step-forward', 'stethoscope', 'sticker', 'sticky-note', 'sticky-note-check', 'sticky-note-minus',
        'sticky-note-off', 'sticky-note-plus', 'sticky-note-x', 'sticky-notes', 'stone', 'store', 'stretch-horizontal', 'stretch-vertical', 'strikethrough', 'stroke-line-cap-butt',
        'stroke-line-cap-round', 'stroke-line-cap-square', 'stroke-line-join-bevel', 'stroke-line-join-miter', 'stroke-line-join-round', 'stroke-width', 'subscript', 'summary', 'sun', 'sun-dim',
        'sun-medium', 'sun-moon', 'sun-snow', 'sunrise', 'sunset', 'superscript', 'swatch-book', 'swiss-franc', 'switch-camera', 'sword',
        'swords', 'syringe', 'table', 'table-2', 'table-cells-merge', 'table-cells-split', 'table-columns-split', 'table-dictionary', 'table-of-contents', 'table-properties',
        'table-rows-split', 'table-tennis', 'tablet', 'tablet-smartphone', 'tablets', 'tag', 'tag-cog', 'tag-plus', 'tag-x', 'tags',
        'tally-1', 'tally-2', 'tally-3', 'tally-4', 'tally-5', 'tangent', 'target', 'telescope', 'tennis-ball', 'tent',
        'tent-tree', 'terminal', 'test-tube', 'test-tube-diagonal', 'test-tubes', 'text-align-center', 'text-align-end', 'text-align-justify', 'text-align-justify-center', 'text-align-justify-end',
        'text-align-justify-start', 'text-align-start', 'text-cursor', 'text-cursor-input', 'text-initial', 'text-pen', 'text-quote', 'text-search', 'text-wrap', 'theater',
        'thermometer', 'thermometer-snowflake', 'thermometer-sun', 'thumbs-down', 'thumbs-up', 'tic-tac-toe', 'ticket', 'ticket-check', 'ticket-minus', 'ticket-percent',
        'ticket-plus', 'ticket-slash', 'ticket-x', 'tickets', 'tickets-plane', 'timeline', 'timer', 'timer-off', 'timer-reset', 'toggle-left',
        'toggle-right', 'toilet', 'tombstone', 'tool-case', 'toolbox', 'toothbrush', 'toothbrush-sparkles', 'tornado', 'torus', 'touchpad',
        'touchpad-off', 'towel-rack', 'tower-control', 'toy-brick', 'tractor', 'traffic-cone', 'trailer', 'train-front', 'train-front-tunnel', 'train-high-speed',
        'train-track', 'tram-front', 'transgender', 'trash', 'trash-leaf', 'trash-off', 'tree-deciduous', 'tree-palm', 'tree-pine', 'trees',
        'trending-down', 'trending-up', 'trending-up-down', 'triangle', 'triangle-dashed', 'triangle-exclamation-point', 'triangle-right', 'trophy', 'trowel', 'truck',
        'truck-electric', 'tshirt', 'tube-lotion', 'turkish-lira', 'turntable', 'turtle', 'tv', 'tv-minimal', 'tv-minimal-play', 'twitch',
        'type', 'type-outline', 'umbrella', 'umbrella-off', 'underline', 'undo', 'undo-2', 'undo-dot', 'ungroup', 'university',
        'unlock', 'unplug', 'upload', 'usb', 'usb-c-port', 'user', 'user-check', 'user-clock', 'user-cog', 'user-exclamation-point',
        'user-group', 'user-key', 'user-lock', 'user-minus', 'user-pen', 'user-plus', 'user-question-mark', 'user-round', 'user-round-arrow-left', 'user-round-check',
        'user-round-clock', 'user-round-cog', 'user-round-exclamation-point', 'user-round-group', 'user-round-key', 'user-round-minus', 'user-round-pen', 'user-round-plus', 'user-round-question-mark', 'user-round-search',
        'user-round-shield', 'user-round-star', 'user-round-stethoscope', 'user-round-x', 'user-search', 'user-shield', 'user-star', 'user-x', 'users', 'users-collaboration',
        'users-round', 'users-round-collaboration', 'utensils', 'utensils-crossed', 'utility-pole', 'van', 'variable', 'vault', 'vector-polygon', 'vector-square',
        'vegan', 'venetian-mask', 'venus', 'venus-and-mars', 'vibrate', 'vibrate-off', 'video', 'video-off', 'videotape', 'view',
        'virus', 'virus-off', 'voicemail', 'volcano', 'volleyball', 'volume', 'volume-1', 'volume-2', 'volume-off', 'volume-x',
        'vote', 'wallet', 'wallet-cards', 'wallet-minimal', 'wallpaper', 'wand', 'wand-sparkles', 'wardrobe', 'warehouse', 'warehouse-waves',
        'washing-machine', 'watch', 'waves-arrow-down', 'waves-arrow-up', 'waves-horizontal', 'waves-ladder', 'waves-vertical', 'waypoints', 'webcam', 'webcam-off',
        'webhook', 'webhook-off', 'weight', 'weight-tilde', 'wheat', 'wheat-off', 'whistle', 'whole-word', 'wifi', 'wifi-cog',
        'wifi-high', 'wifi-lock', 'wifi-low', 'wifi-off', 'wifi-pen', 'wifi-sync', 'wifi-zero', 'wind', 'wind-arrow-down', 'wind-arrow-up',
        'wine', 'wine-off', 'workflow', 'worm', 'wrench', 'wrench-off', 'x', 'x-circle', 'x-line-top', 'youtube',
        'zap', 'zap-off', 'zodiac-aquarius', 'zodiac-aries', 'zodiac-cancer', 'zodiac-capricorn', 'zodiac-gemini', 'zodiac-leo', 'zodiac-libra', 'zodiac-ophiuchus',
        'zodiac-pisces', 'zodiac-sagittarius', 'zodiac-scorpio', 'zodiac-taurus', 'zodiac-virgo', 'zoom-in', 'zoom-out',
    ];

    /** @var array<int, string> */
    public const ALLOWED_ICON_MODES = ['default', 'icon', 'text', 'both'];

    /** @var array<int, string> */
    public const ALLOWED_DROPDOWN_DIRS = ['auto', 'down', 'up', 'left', 'right'];

    /** @var array<int, string> */
    public const ALLOWED_CUSTOM_TYPES = [
        'text',
        'image',
        'video',
        'button',
        'dropdown',
        'advert',
        'backdrop',
        'card',
        'divider',
    ];

    /** @var array<int, string> */
    public const ALLOWED_FONT_WEIGHTS = ['', '400', '500', '600', '700', '800'];

    /** @var array<int, string> */
    public const ALLOWED_ALIGNS = ['left', 'center', 'right'];

    /** @var array<int, string> */
    public const ALLOWED_OBJECT_FITS = ['cover', 'contain'];

    /** @var array<int, string> */
    public const ALLOWED_ACTION_TYPES = ['url', 'page', 'home'];

    /**
     * @return array<int, array{code: string, name: string}>
     */
    public static function defaultLanguages(): array
    {
        return [
            ['code' => 'fr', 'name' => 'Français'],
            ['code' => 'en', 'name' => 'English'],
            ['code' => 'es', 'name' => 'Español'],
            ['code' => 'de', 'name' => 'Deutsch'],
            ['code' => 'ru', 'name' => 'Русский'],
        ];
    }

    /**
     * Exact default preset representing the current CentralCorp Launcher v5.0.0 interface.
     *
     * @return array<string, mixed>
     */
    public static function defaultPreset(?string $accentColor = null): array
    {
        $accent = self::sanitizeColor($accentColor, '#00bd7a') ?: '#00bd7a';

        return [
            'version' => self::VERSION,
            'preset_name' => 'CentralCorp Défaut',
            'default_language' => 'auto',
            'languages' => self::defaultLanguages(),
            'launcher_strings' => (object) [],
            'theme' => [
                'accent_color' => $accent,
                'bg_color' => '#0e1015',
                'bg_image' => '',
                'bg_overlay_opacity' => 0.4,
                'card_bg' => 'rgba(18, 20, 28, 0.78)',
                'card_border' => 'rgba(255, 255, 255, 0.1)',
                'text_primary' => '#f0f0f2',
                'text_secondary' => '#a0a6b5',
                'font_family' => 'Poppins',
                'custom_font' => '',
                'border_radius' => 12,
                'glass_blur' => 14,
                'sidebar_bg' => 'rgba(14, 16, 22, 0.82)',
                'sidebar_width' => 72,
                'sidebar_position' => 'left',
                'splash' => '',
                'splash_i18n' => (object) [],
                'splash_author' => '',
                'splash_author_i18n' => (object) [],
            ],
            'elements' => [
                'home' => self::defaultHomeElements(),
                'login' => self::defaultLoginElements(),
                'settings' => self::defaultSettingsElements(),
            ],
            'custom_pages' => [],
            'explicit_nav' => true,
        ];
    }

    /**
     * Built-in starter presets for quick no-code customization.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function builtinPresets(?string $accentColor = null): array
    {
        $default = self::defaultPreset($accentColor);

        $minimal = self::defaultPreset('#3b82f6');
        $minimal['preset_name'] = 'Minimaliste Bleu';
        $minimal['theme']['bg_color'] = '#0b1120';
        $minimal['theme']['bg_overlay_opacity'] = 0.55;
        $minimal['theme']['card_bg'] = 'rgba(15, 23, 42, 0.84)';
        $minimal['theme']['card_border'] = 'rgba(148, 163, 184, 0.16)';
        $minimal['theme']['font_family'] = 'Inter';
        $minimal['theme']['border_radius'] = 16;
        $minimal['theme']['glass_blur'] = 18;
        $minimal['theme']['sidebar_width'] = 76;

        $hero = self::defaultPreset('#f59e0b');
        $hero['preset_name'] = 'Bannière Hero Ambre';
        $hero['theme']['bg_color'] = '#120f0b';
        $hero['theme']['bg_overlay_opacity'] = 0.5;
        $hero['theme']['card_bg'] = 'rgba(24, 20, 16, 0.8)';
        $hero['theme']['card_border'] = 'rgba(245, 158, 11, 0.25)';
        $hero['theme']['font_family'] = 'Outfit';
        $hero['theme']['border_radius'] = 14;
        $hero['theme']['sidebar_position'] = 'right';
        $hero['custom_pages'] = [
            [
                'id' => 'page_infos',
                'title' => 'Informations',
                'icon' => 'info',
                'order' => 0,
                'bg_color' => '',
                'bg_image' => '',
                'elements' => [
                    [
                        'id' => 'el_hero_title',
                        'type' => 'card',
                        'label' => 'Bienvenue',
                        'protected' => false,
                        'hideable' => true,
                        'visible' => true,
                        'text' => 'Bienvenue sur notre serveur',
                        'layout' => self::makeLayout('flow', 4, 4, 92, 26, 5, 0, 'left'),
                        'style' => self::makeStyle('rgba(245, 158, 11, 0.14)', '#fef3c7', 'rgba(245, 158, 11, 0.35)', 1, 14, 'Outfit', 26, '700', 1, 24, 12, 'soft'),
                        'content' => self::emptyContent([
                            'subtitle' => 'Découvrez nos règles, événements et liens utiles.',
                            'body' => 'Cette page est 100% statique et sécurisée : modifiez librement le texte, ajoutez des images ou des vidéos depuis le panel.',
                        ]),
                    ],
                ],
            ],
        ];
        $hero['elements']['home'][] = self::makePageNavButton('page_infos', 'Informations', 'info', 95.2, 62, 18);

        return [
            ['key' => 'default', 'name' => $default['preset_name'], 'preset' => $default],
            ['key' => 'minimal', 'name' => $minimal['preset_name'], 'preset' => $minimal],
            ['key' => 'hero_banner', 'name' => $hero['preset_name'], 'preset' => $hero],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function makePageNavButton(string $pageId, string $title, string $icon, float $x, float $y, int $z = 18): array
    {
        return [
            'id' => 'btn_' . $pageId,
            'type' => 'button',
            'label' => 'Page : ' . $title,
            'protected' => false,
            'hideable' => true,
            'visible' => true,
            'text' => $title,
            'layout' => self::makeLayout('free', $x, $y, 3.6, 6.2, $z, 50, 'center'),
            'style' => self::makeStyle('', '', '', 1, 10, '', null, '600', 1.0, 0, null, ''),
            'content' => self::emptyContent([
                'action_type' => 'page',
                'action_target' => $pageId,
                'icon' => $icon,
                'icon_mode' => 'icon',
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultPopover(): array
    {
        return [
            'header_text' => '',
            'header_text_i18n' => (object) [],
            'width' => 290,
            'bg' => '',
            'border_color' => '',
            'radius' => null,
            'card_bg' => '',
            'card_border' => '',
            'active_bg' => '',
            'active_border' => '',
            'icon_bg' => '',
            'pill_bg' => '',
            'pill_color' => '',
            'dot_color' => '',
            'title_color' => '',
            'show_header' => true,
            'show_icon' => true,
            'show_desc' => true,
            'show_version' => true,
            'show_loader' => true,
            'show_dot' => true,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultHomeElements(): array
    {
        return [
            [
                'id' => 'home_navbar',
                'type' => 'backdrop',
                'label' => 'Barre de navigation',
                'protected' => false,
                'hideable' => true,
                'visible' => true,
                'text' => '',
                'text_i18n' => (object) [],
                'layout' => self::makeLayout('default', 0.0, 3.6, 5.6, 96.4, 2, 0, 'left'),
                'style' => self::makeStyle('rgba(10, 10, 12, 0.72)', '', 'rgba(255, 255, 255, 0.08)', 1, 0, '', null, '', 1.0, 0, 20, ''),
                'content' => self::emptyContent(),
            ],
            self::systemElement('player_avatar', 'Avatar joueur', true, true, '', self::makeLayout('default', 1.1, 6.4, 3.4, 6.1, 10, 1, 'center', 'home_navbar')),
            self::systemElement('player_role', 'Grade / Rôle', true, true, '', self::makeLayout('default', 0.4, 13.5, 4.8, 3.2, 10, 2, 'center', 'home_navbar')),
            self::systemElement('player_money', 'Points / Monnaie', true, true, '', self::makeLayout('default', 0.4, 17.5, 4.8, 3.2, 10, 3, 'center', 'home_navbar')),
            self::systemElement('instance_selector', 'Sélecteur d\'instance', true, false, '', self::makeLayout('default', 1.1, 41.5, 3.4, 6.1, 12, 4, 'center', 'home_navbar'), ['icon' => 'layers', 'icon_mode' => 'icon', 'popover' => self::defaultPopover()]),
            self::systemElement('play_button', 'Bouton Jouer', true, false, '', self::makeLayout('default', 0.9, 50.0, 3.8, 6.7, 15, 5, 'center', 'home_navbar'), ['icon' => 'play', 'icon_mode' => 'icon']),
            self::systemElement('settings_button', 'Bouton Paramètres', true, false, '', self::makeLayout('default', 1.1, 89.2, 3.4, 6.1, 10, 6, 'center', 'home_navbar'), ['icon' => 'settings', 'icon_mode' => 'icon']),
            self::systemElement('news_section', 'Actualités', true, true, '', self::makeLayout('default', 6.6, 5.3, 64.0, 91.0, 5, 7, 'left')),
            self::systemElement('maintenance_notice', 'Avis de maintenance', true, true, '', self::makeLayout('default', 71.8, 5.3, 27.0, 8.2, 8, 8, 'left')),
            self::systemElement('server_status', 'Statut du serveur', true, true, '', self::makeLayout('default', 71.8, 15.0, 27.0, 9.2, 5, 9, 'left')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultAccountCard(): array
    {
        return [
            'show_avatar' => true,
            'show_name' => true,
            'show_uuid' => true,
            'show_badge' => true,
            'show_delete' => true,
            'avatar_size' => 50,
            'avatar_radius' => 10,
            'card_bg' => '',
            'card_border' => '',
            'card_radius' => null,
            'card_height' => 80,
            'gap' => 12,
            'name_color' => '',
            'uuid_color' => '',
            'delete_bg' => '',
            'delete_border' => '',
            'delete_color' => '',
            'delete_icon' => '',
            'delete_icon_url' => '',
            'badge_az_bg' => '',
            'badge_az_color' => '',
            'badge_ms_bg' => '',
            'badge_ms_color' => '',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultLoginElements(): array
    {
        return [
            self::systemElement('login_card', 'Carte de connexion (fond)', true, false, '', self::makeLayout('default', 33.6, 12.5, 32.8, 79.5, 2, 0, 'center')),
            self::systemElement('login_header', 'En-tête de connexion', true, true, '', self::makeLayout('default', 36.7, 15.0, 26.6, 12.0, 10, 1, 'center'), ['icon' => 'user', 'icon_mode' => 'both']),
            self::systemElement('login_info', 'Message / Statut connexion', true, true, '', self::makeLayout('default', 36.7, 27.5, 26.6, 4.0, 10, 2, 'center')),
            self::systemElement('login_azuriom_form', 'Formulaire Azuriom', true, false, '', self::makeLayout('default', 36.7, 32.0, 26.6, 26.0, 8, 3, 'left')),
            self::systemElement('login_username_field', 'Champ Identifiant', true, false, '', self::makeLayout('default', 36.7, 32.0, 26.6, 9.0, 11, 4, 'left')),
            self::systemElement('login_password_field', 'Champ Mot de passe', true, false, '', self::makeLayout('default', 36.7, 42.0, 26.6, 9.0, 11, 5, 'left')),
            self::systemElement('login_button', 'Bouton Connexion', true, false, '', self::makeLayout('default', 36.7, 52.0, 26.6, 6.2, 12, 6, 'center'), ['icon' => 'login', 'icon_mode' => 'text']),
            self::systemElement('login_auth_divider', 'Séparateur OU', true, true, '', self::makeLayout('default', 36.7, 59.5, 26.6, 3.0, 10, 7, 'center')),
            self::systemElement('login_microsoft_desc', 'Texte connexion Microsoft', true, true, '', self::makeLayout('default', 36.7, 56.5, 26.6, 6.0, 11, 8, 'center')),
            self::systemElement('login_microsoft_section', 'Connexion Microsoft', true, false, '', self::makeLayout('default', 36.7, 63.5, 26.6, 6.2, 10, 9, 'center'), ['icon' => 'microsoft', 'icon_mode' => 'both']),
            self::systemElement('login_forgot_link', 'Lien Mot de passe oublié', true, false, '', self::makeLayout('default', 36.7, 71.2, 26.6, 3.4, 12, 10, 'center')),
            self::systemElement('login_register_link', 'Lien Pas de compte ?', true, false, '', self::makeLayout('default', 36.7, 74.8, 26.6, 3.4, 12, 11, 'center')),
            self::systemElement('login_cancel_btn', 'Bouton Annuler', true, false, '', self::makeLayout('default', 42.5, 79.8, 15.0, 4.4, 12, 12, 'center')),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultSettingsElements(): array
    {
        return [
            self::systemElement('settings_sidebar', 'Barre des paramètres', true, true, '', self::makeLayout('default', 0.0, 3.6, 12.5, 96.4, 5, 0, 'left')),
            self::systemElement('settings_accounts_tab', 'Onglet Comptes', true, false, '', self::makeLayout('default', 0.9, 12.5, 10.7, 6.1, 10, 1, 'left'), ['icon' => 'user', 'icon_mode' => 'both']),
            self::systemElement('settings_ram_tab', 'Onglet RAM', true, true, '', self::makeLayout('default', 0.9, 20.3, 10.7, 6.1, 10, 2, 'left'), ['icon' => 'terminal', 'icon_mode' => 'both']),
            self::systemElement('settings_launch_tab', 'Onglet Lancement', true, true, '', self::makeLayout('default', 0.9, 28.1, 10.7, 6.1, 10, 3, 'left'), ['icon' => 'play', 'icon_mode' => 'both']),
            self::systemElement('settings_mods_tab', 'Onglet Mods', true, true, '', self::makeLayout('default', 0.9, 35.9, 10.7, 6.1, 10, 4, 'left'), ['icon' => 'layers', 'icon_mode' => 'both']),
            self::systemElement('settings_skin_tab', 'Onglet Skin', true, true, '', self::makeLayout('default', 0.9, 43.7, 10.7, 6.1, 10, 5, 'left'), ['icon' => 'tshirt', 'icon_mode' => 'both']),
            self::systemElement('settings_lang_tab', 'Onglet Langue', true, false, '', self::makeLayout('default', 0.9, 51.5, 10.7, 6.1, 10, 6, 'left'), ['icon' => 'globe', 'icon_mode' => 'both']),
            self::systemElement('settings_save_tab', 'Bouton Enregistrer', true, false, '', self::makeLayout('default', 0.9, 91.1, 10.7, 6.1, 12, 7, 'center'), ['icon' => 'save', 'icon_mode' => 'both']),

            self::systemElement('settings_add_account_btn', 'Bouton Ajouter compte', true, true, '', self::makeLayout('default', 36.7, 13.0, 39.1, 6.9, 8, 8, 'center'), ['icon' => 'user', 'icon_mode' => 'both']),
            self::systemElement('settings_accounts_panel', 'Zone Comptes', true, true, '', self::makeLayout('default', 36.7, 22.8, 39.1, 62.0, 4, 9, 'center'), ['account_card' => self::defaultAccountCard()]),

            self::systemElement('settings_ram_title', 'Titre RAM', true, true, '', self::makeLayout('default', 32.8, 9.7, 46.9, 5.0, 6, 10, 'center')),
            self::systemElement('settings_ram_info', 'Texte info RAM', true, true, '', self::makeLayout('default', 32.8, 17.5, 46.9, 34.0, 6, 11, 'left')),
            self::systemElement('settings_ram_slider', 'Curseur RAM', true, true, '', self::makeLayout('default', 35.0, 55.0, 42.5, 9.5, 6, 12, 'center')),
            self::systemElement('settings_ram_stats', 'Stats mémoire (RAM)', true, true, '', self::makeLayout('default', 35.0, 66.5, 42.5, 7.5, 6, 13, 'center')),
            self::systemElement('settings_ram_panel', 'Zone RAM', true, true, '', self::makeLayout('default', 32.8, 15.6, 46.9, 61.5, 4, 14, 'center')),

            self::systemElement('settings_launch_title', 'Titre Lancement', true, true, '', self::makeLayout('default', 32.8, 12.5, 46.9, 5.0, 6, 15, 'center')),
            self::systemElement('settings_launch_options', 'Options de lancement', true, true, '', self::makeLayout('default', 32.8, 20.5, 46.9, 21.0, 5, 16, 'center')),
            self::systemElement('settings_launch_close', 'Option Fermer au lancement', true, true, '', self::makeLayout('default', 39.8, 22.0, 8.6, 15.3, 8, 17, 'center'), ['icon' => 'minus', 'icon_mode' => 'icon']),
            self::systemElement('settings_launch_close_all', 'Option Tout fermer', true, true, '', self::makeLayout('default', 50.8, 22.0, 8.6, 15.3, 8, 18, 'center'), ['icon' => 'x-circle', 'icon_mode' => 'icon']),
            self::systemElement('settings_launch_open', 'Option Garder ouvert', true, true, '', self::makeLayout('default', 61.8, 22.0, 8.6, 15.3, 8, 19, 'center'), ['icon' => 'restore', 'icon_mode' => 'icon']),
            self::systemElement('settings_launch_panel', 'Zone Lancement', true, true, '', self::makeLayout('default', 32.8, 10.5, 46.9, 34.0, 4, 20, 'center')),

            self::systemElement('settings_mods_title', 'Titre Mods', true, true, '', self::makeLayout('default', 28.9, 10.5, 54.7, 5.0, 6, 21, 'center')),
            self::systemElement('settings_mods_info', 'Texte info Mods', true, true, '', self::makeLayout('default', 28.9, 18.5, 54.7, 22.0, 6, 22, 'left')),
            self::systemElement('settings_mods_list', 'Liste des mods optionnels', true, true, '', self::makeLayout('default', 28.9, 43.0, 54.7, 36.0, 6, 23, 'left')),
            self::systemElement('settings_mods_panel', 'Zone Mods', true, true, '', self::makeLayout('default', 28.9, 16.5, 54.7, 65.5, 4, 24, 'left')),

            self::systemElement('settings_skin_title', 'Titre Skin', true, true, '', self::makeLayout('default', 28.9, 10.0, 54.7, 5.0, 6, 25, 'center')),
            self::systemElement('settings_skin_viewer', 'Aperçu 3D Skin & Modèle', true, true, '', self::makeLayout('default', 34.2, 18.5, 25.0, 45.0, 6, 26, 'center')),
            self::systemElement('settings_skin_dropzone', 'Zone import Skin PNG', true, true, '', self::makeLayout('default', 61.2, 22.0, 17.2, 28.0, 6, 27, 'center'), ['icon' => 'cloud-upload', 'icon_mode' => 'both']),
            self::systemElement('settings_capes_section', 'Capes officielles', true, true, '', self::makeLayout('default', 30.5, 68.5, 51.5, 16.5, 6, 28, 'center')),
            self::systemElement('settings_skin_panel', 'Zone Skin', true, true, '', self::makeLayout('default', 28.9, 8.0, 54.7, 80.0, 4, 29, 'center')),

            self::systemElement('settings_lang_title', 'Titre Langue', true, true, '', self::makeLayout('default', 37.5, 14.5, 37.5, 5.0, 6, 30, 'center')),
            self::systemElement('settings_lang_selector', 'Sélecteur de langue', true, false, '', self::makeLayout('default', 37.5, 22.5, 37.5, 21.0, 6, 31, 'center'), ['icon' => 'globe', 'icon_mode' => 'both']),
            self::systemElement('settings_lang_panel', 'Zone Langue', true, false, '', self::makeLayout('default', 37.5, 12.5, 37.5, 34.0, 4, 32, 'center')),
            self::systemElement('settings_logs_tab', 'Onglet Logs', true, true, '', self::makeLayout('default', 0.9, 59.3, 10.7, 6.1, 10, 7, 'left', 'settings_sidebar'), ['icon' => 'file-text', 'icon_mode' => 'both']),
            self::systemElement('settings_logs_title', 'Titre Logs', true, true, '', self::makeLayout('default', 28.9, 9.7, 54.7, 5.0, 6, 33, 'center')),
            self::systemElement('settings_logs_info', 'Texte info Logs', true, true, '', self::makeLayout('default', 28.9, 14.5, 54.7, 3.0, 6, 39, 'center')),
            self::systemElement('settings_logs_viewer', 'Visionneuse Logs anonymisés', true, true, '', self::makeLayout('default', 28.9, 17.5, 54.7, 47.0, 6, 34, 'left')),
            self::systemElement('settings_logs_refresh_btn', 'Bouton Actualiser Logs', true, true, '', self::makeLayout('default', 41.0, 67.5, 14.5, 6.5, 8, 35, 'center'), ['icon' => 'refresh', 'icon_mode' => 'both']),
            self::systemElement('settings_logs_send_btn', 'Bouton Envoyer Logs', true, true, '', self::makeLayout('default', 57.0, 67.5, 16.0, 6.5, 8, 36, 'center'), ['icon' => 'send', 'icon_mode' => 'both']),
            self::systemElement('settings_logs_report_id', 'ID Rapport Support', true, true, '', self::makeLayout('default', 34.0, 76.5, 44.5, 8.0, 6, 37, 'center')),
            self::systemElement('settings_logs_panel', 'Zone Logs', true, true, '', self::makeLayout('default', 28.9, 8.0, 54.7, 80.0, 4, 38, 'center')),
        ];
    }

    /**
     * @param  array<string, mixed>  $contentOverrides
     * @return array<string, mixed>
     */
    private static function systemElement(
        string $id,
        string $label,
        bool $protected,
        bool $hideable,
        string $text,
        array $layout,
        array $contentOverrides = []
    ): array {
        return [
            'id' => $id,
            'type' => 'system',
            'label' => $label,
            'protected' => $protected,
            'hideable' => $hideable,
            'visible' => true,
            'text' => $text,
            'text_i18n' => (object) [],
            'layout' => $layout,
            'style' => self::makeStyle(),
            'content' => self::emptyContent($contentOverrides),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function makeLayout(
        string $mode = 'default',
        float $x = 10,
        float $y = 10,
        float $w = 30,
        float $h = 15,
        int $z = 5,
        int $order = 0,
        string $align = 'left',
        string $parentId = ''
    ): array {
        return [
            'mode' => $mode,
            'x' => $x,
            'y' => $y,
            'w' => $w,
            'h' => $h,
            'z' => $z,
            'order' => $order,
            'align' => $align,
            'parent_id' => $parentId,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function makeStyle(
        string $bg = '',
        string $color = '',
        string $borderColor = '',
        int $borderWidth = 0,
        ?int $radius = null,
        string $fontFamily = '',
        ?int $fontSize = null,
        string $fontWeight = '',
        float $opacity = 1.0,
        ?int $padding = null,
        ?int $blur = null,
        string $shadow = ''
    ): array {
        return [
            'bg' => $bg,
            'color' => $color,
            'border_color' => $borderColor,
            'border_width' => $borderWidth,
            'radius' => $radius,
            'font_family' => $fontFamily,
            'font_size' => $fontSize,
            'font_weight' => $fontWeight,
            'opacity' => $opacity,
            'padding' => $padding,
            'blur' => $blur,
            'shadow' => $shadow,
            'hover_bg' => '',
            'hover_color' => '',
            'hover_border_color' => '',
            'hover_shadow' => '',
            'active_bg' => '',
            'active_color' => '',
            'active_border_color' => '',
            'active_shadow' => '',
            'placeholder_color' => '',
            'icon_color' => '',
            'icon_size' => null,
            'custom_font' => '',
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private static function emptyContent(array $overrides = []): array
    {
        return array_merge([
            'subtitle' => '',
            'subtitle_i18n' => (object) [],
            'body' => '',
            'body_i18n' => (object) [],
            'url' => '',
            'alt' => '',
            'object_fit' => 'cover',
            'video_kind' => 'youtube',
            'action_type' => 'url',
            'action_target' => '',
            'icon' => '',
            'icon_url' => '',
            'icon_mode' => 'default',
            'tooltip' => '',
            'tooltip_i18n' => (object) [],
            'placeholder' => '',
            'placeholder_i18n' => (object) [],
            'scroll' => true,
            'scroll_speed' => 18,
            'menu_dir' => 'auto',
            'menu_items' => [],
            'popover' => null,
            'account_card' => null,
        ], $overrides);
    }

    /**
     * Normalize and strictly sanitize any saved/imported layout payload.
     *
     * @return array<string, mixed>
     */
    public static function normalize(mixed $input, ?string $fallbackAccent = null, ?string $fallbackSplash = null, ?string $fallbackSplashAuthor = null): array
    {
        $default = self::defaultPreset($fallbackAccent);
        if ($fallbackSplash !== null) {
            $default['theme']['splash'] = self::sanitizePlainText($fallbackSplash, 255);
        }
        if ($fallbackSplashAuthor !== null) {
            $default['theme']['splash_author'] = self::sanitizePlainText($fallbackSplashAuthor, 120);
        }

        if (is_string($input)) {
            $trimmed = trim($input);
            if ($trimmed === '' || strlen($trimmed) > self::MAX_JSON_BYTES) {
                return $default;
            }
            $decoded = json_decode($trimmed, true);
            $input = is_array($decoded) ? $decoded : null;
        }

        if (!is_array($input)) {
            return $default;
        }

        // Unwrap export envelope if provided
        if (isset($input['schema']) && $input['schema'] === self::SCHEMA && isset($input['preset']) && is_array($input['preset'])) {
            $input = $input['preset'];
        }

        $themeInput = is_array($input['theme'] ?? null) ? $input['theme'] : [];
        $defaultTheme = $default['theme'];

        $rawPos = strtolower(trim((string) ($themeInput['sidebar_position'] ?? 'left')));
        $sidebarPosition = in_array($rawPos, self::ALLOWED_SIDEBAR_POSITIONS, true) ? $rawPos : 'left';
        $fontFamily = in_array($themeInput['font_family'] ?? '', self::ALLOWED_FONTS, true)
            ? (string) $themeInput['font_family']
            : $defaultTheme['font_family'];

        $theme = [
            'accent_color' => self::sanitizeColor($themeInput['accent_color'] ?? null, $defaultTheme['accent_color']),
            'bg_color' => self::sanitizeColor($themeInput['bg_color'] ?? null, $defaultTheme['bg_color']),
            'bg_image' => self::sanitizeUrl($themeInput['bg_image'] ?? ''),
            'bg_overlay_opacity' => self::clampFloat($themeInput['bg_overlay_opacity'] ?? $defaultTheme['bg_overlay_opacity'], 0.0, 0.95),
            'card_bg' => self::sanitizeColor($themeInput['card_bg'] ?? null, $defaultTheme['card_bg']),
            'card_border' => self::sanitizeColor($themeInput['card_border'] ?? null, $defaultTheme['card_border']),
            'text_primary' => self::sanitizeColor($themeInput['text_primary'] ?? null, $defaultTheme['text_primary']),
            'text_secondary' => self::sanitizeColor($themeInput['text_secondary'] ?? null, $defaultTheme['text_secondary']),
            'font_family' => $fontFamily,
            'custom_font' => self::sanitizeFontName($themeInput['custom_font'] ?? ''),
            'border_radius' => self::clampInt($themeInput['border_radius'] ?? $defaultTheme['border_radius'], 0, 48),
            'glass_blur' => self::clampInt($themeInput['glass_blur'] ?? $defaultTheme['glass_blur'], 0, 32),
            'sidebar_bg' => self::sanitizeColor($themeInput['sidebar_bg'] ?? null, $defaultTheme['sidebar_bg']),
            'sidebar_width' => self::clampInt($themeInput['sidebar_width'] ?? $defaultTheme['sidebar_width'], 48, 140),
            'sidebar_position' => $sidebarPosition,
            'splash' => self::sanitizePlainText(
                array_key_exists('splash', $themeInput) ? $themeInput['splash'] : $defaultTheme['splash'],
                255
            ),
            'splash_i18n' => self::normalizeI18nMap($themeInput['splash_i18n'] ?? null, 255),
            'splash_author' => self::sanitizePlainText(
                array_key_exists('splash_author', $themeInput) ? $themeInput['splash_author'] : $defaultTheme['splash_author'],
                120
            ),
            'splash_author_i18n' => self::normalizeI18nMap($themeInput['splash_author_i18n'] ?? null, 120),
        ];

        $elementsInput = is_array($input['elements'] ?? null) ? $input['elements'] : [];

        $homeElements = self::normalizePageElements(
            is_array($elementsInput['home'] ?? null) ? $elementsInput['home'] : [],
            self::defaultHomeElements(),
            true
        );
        $loginElements = self::normalizePageElements(
            is_array($elementsInput['login'] ?? null) ? $elementsInput['login'] : [],
            self::defaultLoginElements(),
            true
        );
        $settingsElements = self::normalizePageElements(
            is_array($elementsInput['settings'] ?? null) ? $elementsInput['settings'] : [],
            self::defaultSettingsElements(),
            true
        );

        $customPages = self::normalizeCustomPages(is_array($input['custom_pages'] ?? null) ? $input['custom_pages'] : []);

        // Legacy v1 presets without explicit_nav used hidden auto-injected sidebar buttons;
        // materialize them once as real editable buttons on Home so they show up on the canvas.
        $isExplicitNav = (bool) ($input['explicit_nav'] ?? false);
        if (!$isExplicitNav && !empty($customPages)) {
            $homeElements = self::materializeLegacyPageButtons($homeElements, $customPages, $theme);
        }

        // Validate internal page navigation targets against real custom page IDs
        $validPageIds = array_column($customPages, 'id');
        foreach ([&$homeElements, &$loginElements, &$settingsElements] as &$list) {
            self::cleanActionTargets($list, $validPageIds);
        }
        unset($list);
        foreach ($customPages as &$page) {
            self::cleanActionTargets($page['elements'], $validPageIds);
        }
        unset($page);

        $presetName = self::sanitizePlainText($input['preset_name'] ?? $default['preset_name'], self::MAX_LABEL_LENGTH);
        if ($presetName === '') {
            $presetName = $default['preset_name'];
        }

        $languages = self::normalizeLanguages($input['languages'] ?? null);
        $defaultLangRaw = strtolower(trim((string) ($input['default_language'] ?? 'auto')));
        $defaultLang = $defaultLangRaw === 'auto'
            ? 'auto'
            : (self::sanitizeLangCode($defaultLangRaw) ?: 'auto');

        return [
            'version' => self::VERSION,
            'preset_name' => $presetName,
            'default_language' => $defaultLang,
            'languages' => $languages,
            'launcher_strings' => self::normalizeLauncherStrings($input['launcher_strings'] ?? null),
            'theme' => $theme,
            'elements' => [
                'home' => $homeElements,
                'login' => $loginElements,
                'settings' => $settingsElements,
            ],
            'custom_pages' => $customPages,
            'explicit_nav' => true,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $homeElements
     * @param  array<int, array<string, mixed>>  $customPages
     * @param  array<string, mixed>  $theme
     * @return array<int, array<string, mixed>>
     */
    private static function materializeLegacyPageButtons(array $homeElements, array $customPages, array $theme): array
    {
        $referenced = [];
        foreach ($homeElements as $el) {
            $c = is_array($el['content'] ?? null) ? $el['content'] : [];
            if (($el['type'] ?? '') === 'button' && ($c['action_type'] ?? '') === 'page' && !empty($c['action_target'])) {
                $referenced[(string) $c['action_target']] = true;
            }
            if (($el['type'] ?? '') === 'dropdown' && is_array($c['menu_items'] ?? null)) {
                foreach ($c['menu_items'] as $mi) {
                    if (is_array($mi) && ($mi['action_type'] ?? '') === 'page' && !empty($mi['action_target'])) {
                        $referenced[(string) $mi['action_target']] = true;
                    }
                }
            }
        }

        $pos = $theme['sidebar_position'] ?? 'left';
        $idx = 0;
        foreach ($customPages as $page) {
            $pid = (string) ($page['id'] ?? '');
            if ($pid === '' || isset($referenced[$pid])) {
                continue;
            }
            $x = $pos === 'right' ? 95.2 : ($pos === 'top' || $pos === 'bottom' ? (35 + $idx * 5) : 1.0);
            $y = $pos === 'top' ? 4.8 : ($pos === 'bottom' ? 91.5 : (60 + $idx * 7.5));
            $homeElements[] = self::makePageNavButton($pid, (string) ($page['title'] ?? 'Page'), (string) ($page['icon'] ?? 'file-text'), min(95.0, $x), min(92.0, $y), 18 + $idx);
            $idx++;
        }

        return array_values($homeElements);
    }

    /**
     * Validate raw JSON for import endpoint; throws InvalidArgumentException on hard errors.
     *
     * @return array<string, mixed>
     */
    private static function layoutError(string $key, string $fallback): string
    {
        if (!function_exists('trans') || !function_exists('app') || !app()->bound('translator')) {
            return $fallback;
        }
        $prefix = class_exists('Azuriom\\Azuriom') ? 'centralcorp::messages.layout_errors.' : 'messages.layout_errors.';
        $translated = trans($prefix . $key);

        return is_string($translated) && $translated !== $prefix . $key ? $translated : $fallback;
    }

    public static function validateImportJson(string $rawJson, ?string $fallbackAccent = null): array
    {
        $trimmed = trim($rawJson);
        if ($trimmed === '') {
            throw new InvalidArgumentException(self::layoutError('json_empty', 'The JSON file is empty.'));
        }

        if (strlen($trimmed) > self::MAX_JSON_BYTES) {
            throw new InvalidArgumentException(self::layoutError('preset_too_large', 'The preset file exceeds the maximum allowed size (512 KB).'));
        }

        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            throw new InvalidArgumentException(self::layoutError('invalid_json', 'Invalid JSON format.'));
        }

        if (isset($decoded['schema']) && $decoded['schema'] !== self::SCHEMA) {
            throw new InvalidArgumentException(self::layoutError('unrecognized_schema', 'Unrecognized preset schema.'));
        }

        if (isset($decoded['schema']) && $decoded['schema'] === self::SCHEMA) {
            if (!isset($decoded['preset']) || !is_array($decoded['preset'])) {
                throw new InvalidArgumentException(self::layoutError('missing_preset_field', 'The "preset" field is missing or invalid.'));
            }
            $payload = $decoded['preset'];
        } else {
            $payload = $decoded;
        }

        $rawVersion = $decoded['version'] ?? $payload['version'] ?? self::VERSION;
        if (is_bool($rawVersion) || is_array($rawVersion) || is_object($rawVersion) || !is_numeric($rawVersion) || (float) $rawVersion !== (float) (int) $rawVersion || (int) $rawVersion !== self::VERSION) {
            throw new InvalidArgumentException(self::layoutError('unsupported_version', 'Unsupported preset version.'));
        }

        if (!isset($payload['theme']) && !isset($payload['elements']) && !isset($payload['custom_pages'])) {
            throw new InvalidArgumentException(self::layoutError('no_valid_ui_config', 'This file does not contain a valid interface configuration.'));
        }

        return self::normalize($payload, $fallbackAccent);
    }

    /**
     * Build downloadable JSON export wrapper.
     *
     * @param  array<string, mixed>  $layout
     * @return array<string, mixed>
     */
    public static function exportPayload(array $layout): array
    {
        return [
            'schema' => self::SCHEMA,
            'version' => self::VERSION,
            'exported_at' => gmdate('c'),
            'preset' => self::normalize($layout),
        ];
    }

    /**
     * Encode layout cleanly for storage or API transport.
     *
     * @param  array<string, mixed>  $layout
     */
    public static function encode(array $layout): string
    {
        return json_encode(
            self::normalize($layout),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }

    /**
     * @param  array<int, mixed>  $incoming
     * @param  array<int, array<string, mixed>>  $protectedDefaults
     * @return array<int, array<string, mixed>>
     */
    private static function normalizePageElements(array $incoming, array $protectedDefaults, bool $allowSystem): array
    {
        $protectedMap = [];
        foreach ($protectedDefaults as $def) {
            if (($def['type'] ?? 'system') === 'system') {
                $protectedMap[$def['id']] = $def;
            }
        }

        $result = [];
        $seenIds = [];
        $customCount = 0;

        foreach ($incoming as $raw) {
            if (!is_array($raw)) {
                continue;
            }

            $id = self::sanitizeId((string) ($raw['id'] ?? ''));
            if ($id === '' || isset($seenIds[$id])) {
                continue;
            }

            if ($allowSystem && isset($protectedMap[$id])) {
                $def = $protectedMap[$id];
                $seenIds[$id] = true;
                $visible = $def['hideable'] ? (bool) ($raw['visible'] ?? true) : true;
                $isMultiline = in_array($def['id'], ['settings_ram_info', 'settings_mods_info', 'settings_logs_info', 'login_microsoft_desc'], true);
                $textLimit = $isMultiline ? self::MAX_TEXT_LENGTH : self::MAX_LABEL_LENGTH;
                $result[] = [
                    'id' => $def['id'],
                    'type' => 'system',
                    'label' => $def['label'],
                    'protected' => true,
                    'hideable' => $def['hideable'],
                    'visible' => $visible,
                    'text' => self::sanitizePlainText($raw['text'] ?? $def['text'], $textLimit),
                    'text_i18n' => self::normalizeI18nMap($raw['text_i18n'] ?? null, $textLimit),
                    'layout' => self::normalizeLayout(is_array($raw['layout'] ?? null) ? $raw['layout'] : [], $def['layout'], true),
                    'style' => self::normalizeStyle(is_array($raw['style'] ?? null) ? $raw['style'] : []),
                    'content' => self::normalizeContent(is_array($raw['content'] ?? null) ? $raw['content'] : [], 'system', $def['content']),
                ];
                continue;
            }

            // Custom element
            if ($customCount >= self::MAX_ELEMENTS_PER_PAGE) {
                continue;
            }

            $type = strtolower(trim((string) ($raw['type'] ?? '')));
            if (!in_array($type, self::ALLOWED_CUSTOM_TYPES, true)) {
                continue;
            }

            $seenIds[$id] = true;
            $customCount++;
            $fallbackLayout = self::makeLayout($allowSystem ? 'free' : 'flow', 10, 10, 35, 16, $type === 'backdrop' ? 2 : 6, count($result), 'left');

            $result[] = [
                'id' => $id,
                'type' => $type,
                'label' => self::sanitizePlainText($raw['label'] ?? ucfirst($type), self::MAX_LABEL_LENGTH) ?: ucfirst($type),
                'protected' => false,
                'hideable' => true,
                'visible' => (bool) ($raw['visible'] ?? true),
                'text' => self::sanitizePlainText($raw['text'] ?? '', self::MAX_TEXT_LENGTH),
                'text_i18n' => self::normalizeI18nMap($raw['text_i18n'] ?? null, self::MAX_TEXT_LENGTH),
                'layout' => self::normalizeLayout(is_array($raw['layout'] ?? null) ? $raw['layout'] : [], $fallbackLayout, $allowSystem),
                'style' => self::normalizeStyle(is_array($raw['style'] ?? null) ? $raw['style'] : []),
                'content' => self::normalizeContent(is_array($raw['content'] ?? null) ? $raw['content'] : [], $type),
            ];
        }

        // Security guarantee: always re-insert any missing protected essential elements
        if ($allowSystem) {
            foreach ($protectedDefaults as $def) {
                if (($def['type'] ?? 'system') !== 'system') {
                    continue;
                }
                if (!isset($seenIds[$def['id']])) {
                    $result[] = $def;
                }
            }
        }

        return array_values($result);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function normalizeBackButton(array $input): array
    {
        $rawIcon = isset($input['icon']) ? (string) $input['icon'] : 'arrow-left';
        $icon = ($rawIcon === '' || in_array($rawIcon, self::ALLOWED_ICONS, true))
            ? $rawIcon
            : 'arrow-left';
        $rawMode = (string) ($input['icon_mode'] ?? 'both');
        $iconMode = in_array($rawMode, ['default', 'icon', 'text', 'both'], true) ? $rawMode : 'both';

        return [
            'visible' => array_key_exists('visible', $input) ? (bool) $input['visible'] : true,
            'text' => self::sanitizePlainText($input['text'] ?? '', 80),
            'text_i18n' => self::normalizeI18nMap($input['text_i18n'] ?? null, 80),
            'icon' => $icon,
            'icon_url' => self::sanitizeUrl($input['icon_url'] ?? ''),
            'icon_mode' => $iconMode,
            'tooltip' => self::sanitizePlainText($input['tooltip'] ?? '', 140),
            'tooltip_i18n' => self::normalizeI18nMap($input['tooltip_i18n'] ?? null, 140),
            'layout' => self::normalizeLayout(
                is_array($input['layout'] ?? null) ? $input['layout'] : [],
                self::makeLayout('default', 84.0, 6.0, 12.0, 5.0, 20, 0, 'center'),
                true
            ),
            'style' => self::normalizeStyle(is_array($input['style'] ?? null) ? $input['style'] : []),
        ];
    }

    /**
     * @param  array<int, mixed>  $incoming
     * @return array<int, array<string, mixed>>
     */
    private static function normalizeCustomPages(array $incoming): array
    {
        $pages = [];
        $seen = [];

        foreach ($incoming as $rawPage) {
            if (count($pages) >= self::MAX_CUSTOM_PAGES || !is_array($rawPage)) {
                continue;
            }

            $id = self::sanitizeId((string) ($rawPage['id'] ?? ''));
            if ($id === '' || in_array($id, ['home', 'login', 'settings'], true) || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;

            $title = self::sanitizePlainText($rawPage['title'] ?? 'Page', 60) ?: 'Page';
            $icon = in_array($rawPage['icon'] ?? '', self::ALLOWED_ICONS, true)
                ? (string) $rawPage['icon']
                : 'file-text';

            $pages[] = [
                'id' => $id,
                'title' => $title,
                'title_i18n' => self::normalizeI18nMap($rawPage['title_i18n'] ?? null, 60),
                'icon' => $icon,
                'order' => self::clampInt($rawPage['order'] ?? count($pages), 0, 99),
                'bg_color' => self::sanitizeColor($rawPage['bg_color'] ?? '', ''),
                'bg_image' => self::sanitizeUrl($rawPage['bg_image'] ?? ''),
                'show_header' => array_key_exists('show_header', $rawPage) ? (bool) $rawPage['show_header'] : true,
                'show_title' => array_key_exists('show_title', $rawPage) ? (bool) $rawPage['show_title'] : true,
                'header_layout' => self::normalizeLayout(
                    is_array($rawPage['header_layout'] ?? null) ? $rawPage['header_layout'] : [],
                    self::makeLayout('default', 2.0, 6.4, 96.0, 8.0, 10, 0, 'left'),
                    true
                ),
                'header_style' => self::normalizeStyle(is_array($rawPage['header_style'] ?? null) ? $rawPage['header_style'] : []),
                'back_button' => self::normalizeBackButton(is_array($rawPage['back_button'] ?? null) ? $rawPage['back_button'] : []),
                'elements' => self::normalizePageElements(
                    is_array($rawPage['elements'] ?? null) ? $rawPage['elements'] : [],
                    [],
                    false
                ),
            ];
        }

        usort($pages, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return array_values($pages);
    }

    private static function sanitizeParentId(mixed $raw): string
    {
        $str = trim((string) ($raw ?? ''));
        if ($str === '') {
            return '';
        }
        if ($str === 'none') {
            return 'none';
        }

        return self::sanitizeId($str);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $fallback
     * @return array<string, mixed>
     */
    private static function normalizeLayout(array $input, array $fallback, bool $isSystemPage): array
    {
        $allowedModes = $isSystemPage ? ['default', 'free'] : ['flow', 'free'];
        $mode = in_array($input['mode'] ?? '', $allowedModes, true)
            ? (string) $input['mode']
            : $fallback['mode'];
        $align = in_array($input['align'] ?? '', self::ALLOWED_ALIGNS, true)
            ? (string) $input['align']
            : $fallback['align'];

        return [
            'mode' => $mode,
            'x' => self::clampFloat($input['x'] ?? $fallback['x'], 0.0, 97.5),
            'y' => self::clampFloat($input['y'] ?? $fallback['y'], 0.0, 97.0),
            'w' => self::clampFloat($input['w'] ?? $fallback['w'], 2.5, 100.0),
            'h' => self::clampFloat($input['h'] ?? $fallback['h'], 3.0, 100.0),
            'z' => self::clampInt($input['z'] ?? $fallback['z'], 1, 100),
            'order' => self::clampInt($input['order'] ?? $fallback['order'], 0, 200),
            'align' => $align,
            'parent_id' => self::sanitizeParentId($input['parent_id'] ?? ($fallback['parent_id'] ?? '')),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function normalizeStyle(array $input): array
    {
        $font = (string) ($input['font_family'] ?? '');
        if ($font !== '' && !in_array($font, self::ALLOWED_FONTS, true)) {
            $font = '';
        }

        $weight = (string) ($input['font_weight'] ?? '');
        if (!in_array($weight, self::ALLOWED_FONT_WEIGHTS, true)) {
            $weight = '';
        }

        $shadowRaw = (string) ($input['shadow'] ?? '');
        $shadow = in_array($shadowRaw, ['', 'none', 'soft', 'strong', 'glow'], true)
            ? $shadowRaw
            : '';

        $hoverShadowRaw = (string) ($input['hover_shadow'] ?? '');
        $hoverShadow = in_array($hoverShadowRaw, ['', 'none', 'soft', 'strong', 'glow'], true) ? $hoverShadowRaw : '';
        $activeShadowRaw = (string) ($input['active_shadow'] ?? '');
        $activeShadow = in_array($activeShadowRaw, ['', 'none', 'soft', 'strong', 'glow'], true) ? $activeShadowRaw : '';

        return [
            'bg' => self::sanitizeColor($input['bg'] ?? '', ''),
            'color' => self::sanitizeColor($input['color'] ?? '', ''),
            'border_color' => self::sanitizeColor($input['border_color'] ?? '', ''),
            'border_width' => self::clampInt($input['border_width'] ?? 0, 0, 12),
            'radius' => self::nullableClampInt($input['radius'] ?? null, 0, 64),
            'font_family' => $font,
            'font_size' => self::nullableClampInt($input['font_size'] ?? null, 10, 72),
            'font_weight' => $weight,
            'opacity' => self::clampFloat($input['opacity'] ?? 1.0, 0.1, 1.0),
            'padding' => self::nullableClampInt($input['padding'] ?? null, 0, 64),
            'blur' => self::nullableClampInt($input['blur'] ?? null, 0, 32),
            'shadow' => $shadow,
            'hover_bg' => self::sanitizeColor($input['hover_bg'] ?? '', ''),
            'hover_color' => self::sanitizeColor($input['hover_color'] ?? '', ''),
            'hover_border_color' => self::sanitizeColor($input['hover_border_color'] ?? '', ''),
            'hover_shadow' => $hoverShadow,
            'active_bg' => self::sanitizeColor($input['active_bg'] ?? '', ''),
            'active_color' => self::sanitizeColor($input['active_color'] ?? '', ''),
            'active_border_color' => self::sanitizeColor($input['active_border_color'] ?? '', ''),
            'active_shadow' => $activeShadow,
            'placeholder_color' => self::sanitizeColor($input['placeholder_color'] ?? '', ''),
            'icon_color' => self::sanitizeColor($input['icon_color'] ?? '', ''),
            'icon_size' => self::nullableClampInt($input['icon_size'] ?? null, 10, 64),
            'custom_font' => self::sanitizeFontName($input['custom_font'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $fallback
     * @return array<string, mixed>
     */
    private static function normalizeContent(array $input, string $type, array $fallback = []): array
    {
        $objectFit = in_array($input['object_fit'] ?? '', self::ALLOWED_OBJECT_FITS, true)
            ? (string) $input['object_fit']
            : 'cover';

        $url = self::sanitizeUrl($input['url'] ?? '');
        $videoKind = ($input['video_kind'] ?? '') === 'direct' ? 'direct' : 'youtube';

        if ($type === 'video' && $url !== '') {
            $ytId = YouTubeUrl::extractVideoId($url);
            if ($ytId) {
                $videoKind = 'youtube';
                $url = 'https://www.youtube.com/watch?v=' . $ytId;
            } elseif (preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $url)) {
                $videoKind = 'direct';
            } else {
                // Reject arbitrary non-YouTube / non-direct video embeds
                $url = '';
            }
        }

        $actionType = in_array($input['action_type'] ?? '', self::ALLOWED_ACTION_TYPES, true)
            ? (string) $input['action_type']
            : 'url';

        $actionTarget = (string) ($input['action_target'] ?? '');
        if ($actionType === 'url') {
            $actionTarget = self::sanitizeUrl($actionTarget);
        } elseif ($actionType === 'page') {
            $actionTarget = self::sanitizeId($actionTarget);
        } else {
            $actionTarget = 'home';
        }

        $rawIcon = isset($input['icon']) ? (string) $input['icon'] : (string) ($fallback['icon'] ?? '');
        $icon = ($rawIcon === '' || in_array($rawIcon, self::ALLOWED_ICONS, true))
            ? $rawIcon
            : (string) ($fallback['icon'] ?? '');

        $iconUrl = self::sanitizeUrl($input['icon_url'] ?? '');

        $rawIconMode = isset($input['icon_mode']) ? (string) $input['icon_mode'] : (string) ($fallback['icon_mode'] ?? 'default');
        $iconMode = in_array($rawIconMode, self::ALLOWED_ICON_MODES, true)
            ? $rawIconMode
            : 'default';

        $rawMenuDir = (string) ($input['menu_dir'] ?? 'auto');
        $menuDir = in_array($rawMenuDir, self::ALLOWED_DROPDOWN_DIRS, true)
            ? $rawMenuDir
            : 'auto';

        $menuItems = ($type === 'dropdown' && is_array($input['menu_items'] ?? null))
            ? self::normalizeMenuItems($input['menu_items'])
            : [];

        $tooltip = self::sanitizePlainText($input['tooltip'] ?? '', 200);
        $scroll = array_key_exists('scroll', $input) ? (bool) $input['scroll'] : (bool) ($fallback['scroll'] ?? true);
        $scrollSpeed = self::clampInt($input['scroll_speed'] ?? ($fallback['scroll_speed'] ?? 18), 5, 60);
        $popover = null;
        if (isset($input['popover']) && is_array($input['popover'])) {
            $popover = self::normalizePopover($input['popover']);
        } elseif (isset($fallback['popover']) && is_array($fallback['popover'])) {
            $popover = self::normalizePopover($fallback['popover']);
        }
        $accountCard = null;
        if (isset($input['account_card']) && is_array($input['account_card'])) {
            $accountCard = self::normalizeAccountCard($input['account_card']);
        } elseif (isset($fallback['account_card']) && is_array($fallback['account_card'])) {
            $accountCard = self::normalizeAccountCard($fallback['account_card']);
        }

        return [
            'subtitle' => self::sanitizePlainText($input['subtitle'] ?? '', 300),
            'subtitle_i18n' => self::normalizeI18nMap($input['subtitle_i18n'] ?? null, 300),
            'body' => self::sanitizePlainText($input['body'] ?? '', self::MAX_TEXT_LENGTH),
            'body_i18n' => self::normalizeI18nMap($input['body_i18n'] ?? null, self::MAX_TEXT_LENGTH),
            'url' => $url,
            'alt' => self::sanitizePlainText($input['alt'] ?? '', 200),
            'object_fit' => $objectFit,
            'video_kind' => $videoKind,
            'action_type' => $actionType,
            'action_target' => $actionTarget,
            'icon' => $icon,
            'icon_url' => $iconUrl,
            'icon_mode' => $iconMode,
            'tooltip' => $tooltip,
            'tooltip_i18n' => self::normalizeI18nMap($input['tooltip_i18n'] ?? null, 200),
            'placeholder' => self::sanitizePlainText($input['placeholder'] ?? '', 120),
            'placeholder_i18n' => self::normalizeI18nMap($input['placeholder_i18n'] ?? null, 120),
            'scroll' => $scroll,
            'scroll_speed' => $scrollSpeed,
            'menu_dir' => $menuDir,
            'menu_items' => $menuItems,
            'popover' => $popover,
            'account_card' => $accountCard,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function normalizeAccountCard(array $input): array
    {
        $def = self::defaultAccountCard();
        $rawIcon = (string) ($input['delete_icon'] ?? '');
        $delIcon = ($rawIcon === '' || in_array($rawIcon, self::ALLOWED_ICONS, true)) ? $rawIcon : '';

        return [
            'show_avatar' => array_key_exists('show_avatar', $input) ? (bool) $input['show_avatar'] : true,
            'show_name' => array_key_exists('show_name', $input) ? (bool) $input['show_name'] : true,
            'show_uuid' => array_key_exists('show_uuid', $input) ? (bool) $input['show_uuid'] : true,
            'show_badge' => array_key_exists('show_badge', $input) ? (bool) $input['show_badge'] : true,
            'show_delete' => array_key_exists('show_delete', $input) ? (bool) $input['show_delete'] : true,
            'avatar_size' => self::clampInt($input['avatar_size'] ?? $def['avatar_size'], 24, 72),
            'avatar_radius' => self::clampInt($input['avatar_radius'] ?? $def['avatar_radius'], 0, 36),
            'card_bg' => self::sanitizeColor($input['card_bg'] ?? '', ''),
            'card_border' => self::sanitizeColor($input['card_border'] ?? '', ''),
            'card_radius' => self::nullableClampInt($input['card_radius'] ?? null, 0, 48),
            'card_height' => self::clampInt($input['card_height'] ?? $def['card_height'], 52, 120),
            'gap' => self::clampInt($input['gap'] ?? $def['gap'], 4, 32),
            'name_color' => self::sanitizeColor($input['name_color'] ?? '', ''),
            'uuid_color' => self::sanitizeColor($input['uuid_color'] ?? '', ''),
            'delete_bg' => self::sanitizeColor($input['delete_bg'] ?? '', ''),
            'delete_border' => self::sanitizeColor($input['delete_border'] ?? '', ''),
            'delete_color' => self::sanitizeColor($input['delete_color'] ?? '', ''),
            'delete_icon' => $delIcon,
            'delete_icon_url' => self::sanitizeUrl($input['delete_icon_url'] ?? ''),
            'badge_az_bg' => self::sanitizeColor($input['badge_az_bg'] ?? '', ''),
            'badge_az_color' => self::sanitizeColor($input['badge_az_color'] ?? '', ''),
            'badge_ms_bg' => self::sanitizeColor($input['badge_ms_bg'] ?? '', ''),
            'badge_ms_color' => self::sanitizeColor($input['badge_ms_color'] ?? '', ''),
        ];
    }

    public static function sanitizeFontName(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $clean = trim(preg_replace('/\s+/', ' ', $value) ?? '');
        if ($clean === '' || strlen($clean) < 2 || strlen($clean) > 48) {
            return '';
        }

        return preg_match('/^[A-Za-z0-9 ]+$/', $clean) ? $clean : '';
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private static function normalizePopover(array $input): array
    {
        $def = self::defaultPopover();

        return [
            'header_text' => self::sanitizePlainText($input['header_text'] ?? $def['header_text'], 80),
            'header_text_i18n' => self::normalizeI18nMap($input['header_text_i18n'] ?? null, 80),
            'width' => self::clampInt($input['width'] ?? $def['width'], 200, 460),
            'bg' => self::sanitizeColor($input['bg'] ?? '', ''),
            'border_color' => self::sanitizeColor($input['border_color'] ?? '', ''),
            'radius' => self::nullableClampInt($input['radius'] ?? null, 0, 32),
            'card_bg' => self::sanitizeColor($input['card_bg'] ?? '', ''),
            'card_border' => self::sanitizeColor($input['card_border'] ?? '', ''),
            'active_bg' => self::sanitizeColor($input['active_bg'] ?? '', ''),
            'active_border' => self::sanitizeColor($input['active_border'] ?? '', ''),
            'icon_bg' => self::sanitizeColor($input['icon_bg'] ?? '', ''),
            'pill_bg' => self::sanitizeColor($input['pill_bg'] ?? '', ''),
            'pill_color' => self::sanitizeColor($input['pill_color'] ?? '', ''),
            'dot_color' => self::sanitizeColor($input['dot_color'] ?? '', ''),
            'title_color' => self::sanitizeColor($input['title_color'] ?? '', ''),
            'show_header' => array_key_exists('show_header', $input) ? (bool) $input['show_header'] : true,
            'show_icon' => array_key_exists('show_icon', $input) ? (bool) $input['show_icon'] : true,
            'show_desc' => array_key_exists('show_desc', $input) ? (bool) $input['show_desc'] : true,
            'show_version' => array_key_exists('show_version', $input) ? (bool) $input['show_version'] : true,
            'show_loader' => array_key_exists('show_loader', $input) ? (bool) $input['show_loader'] : true,
            'show_dot' => array_key_exists('show_dot', $input) ? (bool) $input['show_dot'] : true,
        ];
    }

    public static function sanitizeLangCode(string $raw): string
    {
        $clean = strtolower(trim(str_replace('_', '-', $raw)));
        if (preg_match('/^[a-z]{2}(?:-[a-z]{2})?$/', $clean)) {
            return $clean;
        }

        return '';
    }

    /**
     * @return array<int, array{code: string, name: string}>
     */
    private static function normalizeLanguages(mixed $incoming): array
    {
        if (!is_array($incoming) || empty($incoming)) {
            return self::defaultLanguages();
        }

        $out = [];
        $seen = [];
        foreach ($incoming as $item) {
            if (count($out) >= self::MAX_LANGUAGES || !is_array($item)) {
                continue;
            }
            $code = self::sanitizeLangCode((string) ($item['code'] ?? ''));
            if ($code === '' || isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            $name = self::sanitizePlainText($item['name'] ?? strtoupper($code), 40) ?: strtoupper($code);
            $out[] = ['code' => $code, 'name' => $name];
        }

        return !empty($out) ? $out : self::defaultLanguages();
    }

    private static function normalizeI18nMap(mixed $incoming, int $maxLength): object
    {
        if (!is_array($incoming) && !is_object($incoming)) {
            return (object) [];
        }

        $arr = (array) $incoming;
        $out = [];
        $count = 0;
        foreach ($arr as $langKey => $val) {
            if ($count >= self::MAX_LANGUAGES) {
                break;
            }
            $code = self::sanitizeLangCode((string) $langKey);
            if ($code === '') {
                continue;
            }
            $text = self::sanitizePlainText($val, $maxLength);
            if ($text !== '') {
                $out[$code] = $text;
                $count++;
            }
        }

        return (object) $out;
    }

    private static function normalizeLauncherStrings(mixed $incoming): object
    {
        if (!is_array($incoming) && !is_object($incoming)) {
            return (object) [];
        }

        $out = [];
        $langCount = 0;
        foreach ((array) $incoming as $langKey => $entries) {
            if ($langCount >= self::MAX_LANGUAGES || (!is_array($entries) && !is_object($entries))) {
                continue;
            }
            $code = self::sanitizeLangCode((string) $langKey);
            if ($code === '') {
                continue;
            }
            $cleanEntries = [];
            $entryCount = 0;
            $multilineKeys = ['ram_detailed_info', 'mods_detailed_info', 'microsoft_login_desc', 'settings_ram_info', 'settings_mods_info', 'settings_logs_info', 'login_microsoft_desc'];
            foreach ((array) $entries as $strKey => $val) {
                if ($entryCount >= self::MAX_STRING_OVERRIDES) {
                    break;
                }
                $sk = self::sanitizeId((string) $strKey);
                $limit = in_array($sk, $multilineKeys, true) ? self::MAX_TEXT_LENGTH : 300;
                $text = self::sanitizePlainText($val, $limit);
                if ($sk !== '' && $text !== '') {
                    $cleanEntries[$sk] = $text;
                    $entryCount++;
                }
            }
            if (!empty($cleanEntries)) {
                $out[$code] = (object) $cleanEntries;
                $langCount++;
            }
        }

        return (object) $out;
    }

    /**
     * @param  array<int, mixed>  $incoming
     * @return array<int, array<string, mixed>>
     */
    private static function normalizeMenuItems(array $incoming): array
    {
        $items = [];
        $seen = [];

        foreach ($incoming as $raw) {
            if (count($items) >= self::MAX_MENU_ITEMS || !is_array($raw)) {
                continue;
            }
            $id = self::sanitizeId((string) ($raw['id'] ?? ''));
            if ($id === '' || isset($seen[$id])) {
                $id = 'mi_' . (count($items) + 1);
                while (isset($seen[$id])) {
                    $id .= '_x';
                }
            }
            $seen[$id] = true;

            $label = self::sanitizePlainText($raw['label'] ?? 'Lien', 80) ?: 'Lien';
            $labelI18n = self::normalizeI18nMap($raw['label_i18n'] ?? null, 80);
            $rawIcon = (string) ($raw['icon'] ?? '');
            $icon = ($rawIcon === '' || in_array($rawIcon, self::ALLOWED_ICONS, true)) ? $rawIcon : '';
            $iconUrl = self::sanitizeUrl($raw['icon_url'] ?? '');

            $actionType = in_array($raw['action_type'] ?? '', self::ALLOWED_ACTION_TYPES, true)
                ? (string) $raw['action_type']
                : 'url';
            $actionTarget = (string) ($raw['action_target'] ?? '');
            if ($actionType === 'url') {
                $actionTarget = self::sanitizeUrl($actionTarget);
            } elseif ($actionType === 'page') {
                $actionTarget = self::sanitizeId($actionTarget);
            } else {
                $actionTarget = 'home';
            }

            $items[] = [
                'id' => $id,
                'label' => $label,
                'label_i18n' => $labelI18n,
                'icon' => $icon,
                'icon_url' => $iconUrl,
                'action_type' => $actionType,
                'action_target' => $actionTarget,
            ];
        }

        return $items;
    }

    /**
     * @param  array<int, array<string, mixed>>  $elements
     * @param  array<int, string>  $validPageIds
     */
    private static function cleanActionTargets(array &$elements, array $validPageIds): void
    {
        foreach ($elements as &$el) {
            if (($el['content']['action_type'] ?? '') === 'page') {
                if (!in_array($el['content']['action_target'] ?? '', $validPageIds, true)) {
                    $el['content']['action_type'] = 'home';
                    $el['content']['action_target'] = 'home';
                }
            }
            if (!empty($el['content']['menu_items']) && is_array($el['content']['menu_items'])) {
                foreach ($el['content']['menu_items'] as &$mi) {
                    if (($mi['action_type'] ?? '') === 'page' && !in_array($mi['action_target'] ?? '', $validPageIds, true)) {
                        $mi['action_type'] = 'home';
                        $mi['action_target'] = 'home';
                    }
                }
                unset($mi);
            }
        }
        unset($el);
    }

    public static function sanitizeId(string $raw): string
    {
        $clean = strtolower(trim($raw));
        $clean = preg_replace('/[^a-z0-9_-]/', '_', $clean) ?? '';
        $clean = trim($clean, '_-');

        return substr($clean, 0, 64);
    }

    public static function sanitizePlainText(mixed $value, int $maxLength): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        $text = str_replace("\0", '', (string) $value);
        // Strip HTML tags cleanly without destroying standalone "<" comparisons like "RAM < 4 GB"
        $text = preg_replace('/<\/?[a-zA-Z!?][^>]*>/', '', $text) ?? $text;
        $text = trim($text);

        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, $maxLength);
        }

        return substr($text, 0, $maxLength);
    }

    public static function sanitizeColor(mixed $value, string $fallback): string
    {
        if (!is_string($value)) {
            return $fallback;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $trimmed)) {
            return strtolower($trimmed);
        }

        if (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*(0|1(?:\.0+)?|0?\.\d+))?\s*\)$/i', $trimmed, $m)) {
            $r = min(255, (int) $m[1]);
            $g = min(255, (int) $m[2]);
            $b = min(255, (int) $m[3]);
            if (isset($m[4]) && $m[4] !== '') {
                $a = max(0.0, min(1.0, (float) $m[4]));

                return "rgba({$r}, {$g}, {$b}, {$a})";
            }

            return "rgb({$r}, {$g}, {$b})";
        }

        return $fallback;
    }

    public static function sanitizeUrl(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $trimmed = trim($value);
        if ($trimmed === '' || strlen($trimmed) > self::MAX_URL_LENGTH) {
            return '';
        }

        if (preg_match('/[\x00-\x1F\x7F"\'<>`\\\\()]/', $trimmed)) {
            return '';
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }

        return $trimmed;
    }

    private static function clampFloat(mixed $value, float $min, float $max): float
    {
        $num = is_numeric($value) ? (float) $value : $min;
        if (!is_finite($num)) {
            $num = $min;
        }

        return round(max($min, min($max, $num)), 2);
    }

    private static function clampInt(mixed $value, int $min, int $max): int
    {
        $num = is_numeric($value) ? (int) round((float) $value) : $min;

        return max($min, min($max, $num));
    }

    private static function nullableClampInt(mixed $value, int $min, int $max): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return self::clampInt($value, $min, $max);
    }
}
