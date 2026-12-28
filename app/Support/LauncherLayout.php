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
        'none',
        'play',
        'settings',
        'layers',
        'user',
        'login',
        'microsoft',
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
        'menu',
        'chevron-down',
        'discord',
        'shopping-cart',
        'wallet',
        'map',
        'help-circle',
        'download',
        'external-link',
        'sword',
        'pickaxe',
        'crown',
        'bell',
        'lock',
        'mail',
        'terminal',
        'folder',
        'refresh',
        'save',
        'tshirt',
        'minus',
        'x-circle',
        'restore',
        'upload',
        'cloud-upload',
        'trash',
        'edit',
        'plus',
        'plus-circle',
        'check',
        'check-circle',
        'x',
        'alert-triangle',
        'alert-circle',
        'ban',
        'eye',
        'eye-off',
        'key',
        'unlock',
        'log-out',
        'search',
        'sliders',
        'palette',
        'brush',
        'wand',
        'zap',
        'flame',
        'snowflake',
        'sun',
        'moon',
        'music',
        'headphones',
        'mic',
        'volume',
        'camera',
        'monitor',
        'smartphone',
        'laptop',
        'cpu',
        'hard-drive',
        'database',
        'wifi',
        'server',
        'package',
        'box',
        'archive',
        'bookmark',
        'flag',
        'tag',
        'award',
        'gem',
        'coins',
        'rocket',
        'gamepad',
        'dice',
        'target',
        'smile',
        'message-circle',
        'share',
        'copy',
        'clock',
        'hourglass',
        'power',
        'pause',
        'chevron-up',
        'chevron-left',
        'chevron-right',
        'arrow-left',
        'arrow-right',
        'arrow-up',
        'arrow-down',
        'list',
        'grid',
        'layout',
        'youtube',
        'twitch',
        'github',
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
                'layout' => self::makeLayout('free', 0.0, 3.6, 5.6, 96.4, 2, 0, 'left'),
                'style' => self::makeStyle('rgba(10, 10, 12, 0.72)', '', 'rgba(255, 255, 255, 0.08)', 1, 0, '', null, '', 1.0, 0, 20, ''),
                'content' => self::emptyContent(),
            ],
            self::systemElement('player_avatar', 'Avatar joueur', true, true, '', self::makeLayout('default', 1.1, 6.4, 3.4, 6.1, 10, 1, 'center')),
            self::systemElement('player_role', 'Grade / Rôle', true, true, '', self::makeLayout('default', 0.4, 13.5, 4.8, 3.2, 10, 2, 'center')),
            self::systemElement('player_money', 'Points / Monnaie', true, true, '', self::makeLayout('default', 0.4, 17.5, 4.8, 3.2, 10, 3, 'center')),
            self::systemElement('instance_selector', 'Sélecteur d\'instance', true, false, '', self::makeLayout('default', 1.1, 41.5, 3.4, 6.1, 12, 4, 'center'), ['icon' => 'layers', 'icon_mode' => 'icon', 'popover' => self::defaultPopover()]),
            self::systemElement('play_button', 'Bouton Jouer', true, false, '', self::makeLayout('default', 0.9, 50.0, 3.8, 6.7, 15, 5, 'center'), ['icon' => 'play', 'icon_mode' => 'icon']),
            self::systemElement('settings_button', 'Bouton Paramètres', true, false, '', self::makeLayout('default', 1.1, 89.2, 3.4, 6.1, 10, 6, 'center'), ['icon' => 'settings', 'icon_mode' => 'icon']),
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

        $rawVersion = $decoded['version'] ?? $payload['version'] ?? self::VERSION;
        if (is_bool($rawVersion) || is_array($rawVersion) || is_object($rawVersion) || !is_numeric($rawVersion) || (float) $rawVersion !== (float) (int) $rawVersion || (int) $rawVersion !== self::VERSION) {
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
                $isMultiline = in_array($def['id'], ['settings_ram_info', 'settings_mods_info', 'login_microsoft_desc'], true);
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
            'x' => self::clampFloat($input['x'] ?? $fallback['x'], 0.0, 97.5),
            'y' => self::clampFloat($input['y'] ?? $fallback['y'], 0.0, 97.0),
            'w' => self::clampFloat($input['w'] ?? $fallback['w'], 2.5, 100.0),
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
            $multilineKeys = ['ram_detailed_info', 'mods_detailed_info', 'microsoft_login_desc', 'settings_ram_info', 'settings_mods_info', 'login_microsoft_desc'];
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
