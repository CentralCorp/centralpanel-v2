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

    /** @var array<int, string> */
    public const ALLOWED_FONTS = [
        'Poppins',
        'Inter',
        'Roboto Mono',
        'Outfit',
        'Space Grotesk',
        'Plus Jakarta Sans',
        'Montserrat',
        'System UI',
    ];

    /** @var array<int, string> */
    public const ALLOWED_ICONS = [
        'home',
        'info',
        'book',
        'star',
        'gift',
        'shield',
        'globe',
        'video',
        'image',
        'heart',
        'trophy',
        'calendar',
        'megaphone',
        'users',
        'compass',
        'sparkles',
        'file-text',
        'link',
    ];

    /** @var array<int, string> */
    public const ALLOWED_CUSTOM_TYPES = [
        'text',
        'image',
        'video',
        'button',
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
                'border_radius' => 12,
                'glass_blur' => 14,
                'sidebar_bg' => 'rgba(14, 16, 22, 0.82)',
                'sidebar_width' => 72,
                'sidebar_position' => 'left',
            ],
            'elements' => [
                'home' => self::defaultHomeElements(),
                'login' => self::defaultLoginElements(),
            ],
            'custom_pages' => [],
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
        foreach ($minimal['elements']['home'] as &$el) {
            if ($el['id'] === 'video_widget') {
                $el['visible'] = false;
            }
            if ($el['id'] === 'advert_banner') {
                $el['visible'] = false;
            }
        }
        unset($el);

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
                        'content' => [
                            'subtitle' => 'Découvrez nos règles, événements et liens utiles.',
                            'body' => 'Cette page est 100% statique et sécurisée : modifiez librement le texte, ajoutez des images ou des vidéos depuis le panel.',
                            'url' => '',
                            'alt' => '',
                            'object_fit' => 'cover',
                            'video_kind' => 'youtube',
                            'action_type' => 'url',
                            'action_target' => '',
                        ],
                    ],
                ],
            ],
        ];

        return [
            ['key' => 'default', 'name' => $default['preset_name'], 'preset' => $default],
            ['key' => 'minimal', 'name' => $minimal['preset_name'], 'preset' => $minimal],
            ['key' => 'hero_banner', 'name' => $hero['preset_name'], 'preset' => $hero],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultHomeElements(): array
    {
        return [
            self::systemElement('player_avatar', 'Avatar joueur', true, true, '', self::makeLayout('default', 1, 3, 6, 10, 10, 0, 'center')),
            self::systemElement('player_role', 'Grade / Rôle', true, true, '', self::makeLayout('default', 1, 14, 6, 5, 10, 1, 'center')),
            self::systemElement('player_money', 'Points / Monnaie', true, true, '', self::makeLayout('default', 1, 20, 6, 5, 10, 2, 'center')),
            self::systemElement('instance_selector', 'Sélecteur d\'instance', true, false, '', self::makeLayout('default', 1, 34, 6, 10, 12, 3, 'center')),
            self::systemElement('play_button', 'Bouton Jouer', true, false, '', self::makeLayout('default', 1, 47, 6, 12, 15, 4, 'center')),
            self::systemElement('settings_button', 'Bouton Paramètres', true, false, '', self::makeLayout('default', 1, 88, 6, 9, 10, 5, 'center')),
            self::systemElement('news_section', 'Actualités', true, true, '', self::makeLayout('default', 9, 4, 61, 78, 5, 6, 'left')),
            self::systemElement('maintenance_notice', 'Avis de maintenance', true, true, '', self::makeLayout('default', 72, 4, 26, 12, 8, 7, 'left')),
            self::systemElement('server_status', 'Statut du serveur', true, true, '', self::makeLayout('default', 72, 18, 26, 18, 5, 8, 'left')),
            self::systemElement('video_widget', 'Widget Vidéo', true, true, '', self::makeLayout('default', 72, 38, 26, 44, 5, 9, 'left')),
            self::systemElement('advert_banner', 'Bannière d\'annonce', true, true, '', self::makeLayout('default', 9, 85, 89, 11, 5, 10, 'center')),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultLoginElements(): array
    {
        return [
            self::systemElement('login_header', 'En-tête de connexion', true, true, '', self::makeLayout('default', 30, 12, 40, 14, 10, 0, 'center')),
            self::systemElement('login_azuriom_form', 'Formulaire Azuriom', true, false, '', self::makeLayout('default', 30, 28, 40, 34, 10, 1, 'left')),
            self::systemElement('login_button', 'Bouton Connexion', true, false, '', self::makeLayout('default', 32, 56, 36, 9, 12, 2, 'center')),
            self::systemElement('login_microsoft_section', 'Connexion Microsoft', true, false, '', self::makeLayout('default', 30, 68, 40, 18, 10, 3, 'center')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function systemElement(
        string $id,
        string $label,
        bool $protected,
        bool $hideable,
        string $text,
        array $layout
    ): array {
        return [
            'id' => $id,
            'type' => 'system',
            'label' => $label,
            'protected' => $protected,
            'hideable' => $hideable,
            'visible' => true,
            'text' => $text,
            'layout' => $layout,
            'style' => self::makeStyle(),
            'content' => self::emptyContent(),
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
        string $align = 'left'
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
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function emptyContent(): array
    {
        return [
            'subtitle' => '',
            'body' => '',
            'url' => '',
            'alt' => '',
            'object_fit' => 'cover',
            'video_kind' => 'youtube',
            'action_type' => 'url',
            'action_target' => '',
        ];
    }

    /**
     * Normalize and strictly sanitize any saved/imported layout payload.
     *
     * @return array<string, mixed>
     */
    public static function normalize(mixed $input, ?string $fallbackAccent = null): array
    {
        $default = self::defaultPreset($fallbackAccent);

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

        $sidebarPosition = ($themeInput['sidebar_position'] ?? 'left') === 'right' ? 'right' : 'left';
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
            'border_radius' => self::clampInt($themeInput['border_radius'] ?? $defaultTheme['border_radius'], 0, 48),
            'glass_blur' => self::clampInt($themeInput['glass_blur'] ?? $defaultTheme['glass_blur'], 0, 32),
            'sidebar_bg' => self::sanitizeColor($themeInput['sidebar_bg'] ?? null, $defaultTheme['sidebar_bg']),
            'sidebar_width' => self::clampInt($themeInput['sidebar_width'] ?? $defaultTheme['sidebar_width'], 56, 120),
            'sidebar_position' => $sidebarPosition,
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

        $customPages = self::normalizeCustomPages(is_array($input['custom_pages'] ?? null) ? $input['custom_pages'] : []);

        // Validate internal page navigation targets against real custom page IDs
        $validPageIds = array_column($customPages, 'id');
        foreach ([&$homeElements, &$loginElements] as &$list) {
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

        return [
            'version' => self::VERSION,
            'preset_name' => $presetName,
            'theme' => $theme,
            'elements' => [
                'home' => $homeElements,
                'login' => $loginElements,
            ],
            'custom_pages' => $customPages,
        ];
    }

    /**
     * Validate raw JSON for import endpoint; throws InvalidArgumentException on hard errors.
     *
     * @return array<string, mixed>
     */
    public static function validateImportJson(string $rawJson, ?string $fallbackAccent = null): array
    {
        $trimmed = trim($rawJson);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Le fichier JSON est vide.');
        }

        if (strlen($trimmed) > self::MAX_JSON_BYTES) {
            throw new InvalidArgumentException('Le fichier preset dépasse la taille maximale autorisée (512 Ko).');
        }

        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            throw new InvalidArgumentException('Format JSON invalide.');
        }

        if (isset($decoded['schema']) && $decoded['schema'] !== self::SCHEMA) {
            throw new InvalidArgumentException('Schéma de preset non reconnu.');
        }

        if (isset($decoded['schema']) && $decoded['schema'] === self::SCHEMA) {
            if (!isset($decoded['preset']) || !is_array($decoded['preset'])) {
                throw new InvalidArgumentException('Le champ "preset" est manquant ou invalide.');
            }
            $payload = $decoded['preset'];
        } else {
            $payload = $decoded;
        }

        $version = (int) ($decoded['version'] ?? $payload['version'] ?? self::VERSION);
        if ($version !== self::VERSION) {
            throw new InvalidArgumentException('Version de preset non supportée.');
        }

        if (!isset($payload['theme']) && !isset($payload['elements']) && !isset($payload['custom_pages'])) {
            throw new InvalidArgumentException('Ce fichier ne contient aucune configuration d\'interface valide.');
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
            $protectedMap[$def['id']] = $def;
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
                $result[] = [
                    'id' => $def['id'],
                    'type' => 'system',
                    'label' => $def['label'],
                    'protected' => true,
                    'hideable' => $def['hideable'],
                    'visible' => $visible,
                    'text' => self::sanitizePlainText($raw['text'] ?? $def['text'], self::MAX_LABEL_LENGTH),
                    'layout' => self::normalizeLayout(is_array($raw['layout'] ?? null) ? $raw['layout'] : [], $def['layout'], true),
                    'style' => self::normalizeStyle(is_array($raw['style'] ?? null) ? $raw['style'] : []),
                    'content' => self::normalizeContent(is_array($raw['content'] ?? null) ? $raw['content'] : [], 'system'),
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
            $fallbackLayout = self::makeLayout($allowSystem ? 'free' : 'flow', 10, 10, 35, 16, 6, count($result), 'left');

            $result[] = [
                'id' => $id,
                'type' => $type,
                'label' => self::sanitizePlainText($raw['label'] ?? ucfirst($type), self::MAX_LABEL_LENGTH) ?: ucfirst($type),
                'protected' => false,
                'hideable' => true,
                'visible' => (bool) ($raw['visible'] ?? true),
                'text' => self::sanitizePlainText($raw['text'] ?? '', self::MAX_TEXT_LENGTH),
                'layout' => self::normalizeLayout(is_array($raw['layout'] ?? null) ? $raw['layout'] : [], $fallbackLayout, $allowSystem),
                'style' => self::normalizeStyle(is_array($raw['style'] ?? null) ? $raw['style'] : []),
                'content' => self::normalizeContent(is_array($raw['content'] ?? null) ? $raw['content'] : [], $type),
            ];
        }

        // Security guarantee: always re-insert any missing protected essential elements
        if ($allowSystem) {
            foreach ($protectedDefaults as $def) {
                if (!isset($seenIds[$def['id']])) {
                    $result[] = $def;
                }
            }
        }

        return array_values($result);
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
                'icon' => $icon,
                'order' => self::clampInt($rawPage['order'] ?? count($pages), 0, 99),
                'bg_color' => self::sanitizeColor($rawPage['bg_color'] ?? '', ''),
                'bg_image' => self::sanitizeUrl($rawPage['bg_image'] ?? ''),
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
            'x' => self::clampFloat($input['x'] ?? $fallback['x'], 0.0, 95.0),
            'y' => self::clampFloat($input['y'] ?? $fallback['y'], 0.0, 95.0),
            'w' => self::clampFloat($input['w'] ?? $fallback['w'], 5.0, 100.0),
            'h' => self::clampFloat($input['h'] ?? $fallback['h'], 3.0, 100.0),
            'z' => self::clampInt($input['z'] ?? $fallback['z'], 1, 100),
            'order' => self::clampInt($input['order'] ?? $fallback['order'], 0, 200),
            'align' => $align,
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
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private static function normalizeContent(array $input, string $type): array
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

        return [
            'subtitle' => self::sanitizePlainText($input['subtitle'] ?? '', 300),
            'body' => self::sanitizePlainText($input['body'] ?? '', self::MAX_TEXT_LENGTH),
            'url' => $url,
            'alt' => self::sanitizePlainText($input['alt'] ?? '', 200),
            'object_fit' => $objectFit,
            'video_kind' => $videoKind,
            'action_type' => $actionType,
            'action_target' => $actionTarget,
        ];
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

        $text = strip_tags((string) $value);
        $text = str_replace("\0", '', $text);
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

        if (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*(0|1|0?\.\d+))?\s*\)$/i', $trimmed, $m)) {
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

        if (preg_match('/[\x00-\x1F\x7F"\'<>`\\\\]/', $trimmed)) {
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
