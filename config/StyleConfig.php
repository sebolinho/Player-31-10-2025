<?php
/**
 * Configuração de Estilos e Temas do Sistema
 * Centraliza todas as configurações de CSS, cores e temas
 */

require_once __DIR__ . '/EnvironmentConfig.php';

class StyleConfig
{
    private static $instance = null;
    private $config = [];

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->loadConfiguration();
    }

    private function loadConfiguration()
    {
        $env = EnvironmentConfig::getInstance();

        $this->config = [
            // Cores principais do sistema
            'colors' => [
                'primary' => $env->get('PRIMARY_COLOR', '#667eea'),
                'primary_dark' => $env->get('PRIMARY_DARK_COLOR', '#764ba2'),
                'secondary' => $env->get('SECONDARY_COLOR', '#f093fb'),
                'secondary_dark' => $env->get('SECONDARY_DARK_COLOR', '#f5576c'),
                'success' => $env->get('SUCCESS_COLOR', '#28a745'),
                'error' => $env->get('ERROR_COLOR', '#dc3545'),
                'warning' => $env->get('WARNING_COLOR', '#ffc107'),
                'info' => $env->get('INFO_COLOR', '#007bff'),
                'dark' => $env->get('DARK_COLOR', '#1f2937'),
                'light' => $env->get('LIGHT_COLOR', '#f4f7f9'),
            ],

            // Gradientes do sistema
            'gradients' => [
                'primary' => $env->get('PRIMARY_GRADIENT', 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)'),
                'secondary' => $env->get('SECONDARY_GRADIENT', 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)'),
                'success' => $env->get('SUCCESS_GRADIENT', 'linear-gradient(135deg, #38ef7d 0%, #11998e 100%)'),
                'warning' => $env->get('WARNING_GRADIENT', 'linear-gradient(135deg, #ffd700 0%, #ffb347 100%)'),
                'info' => $env->get('INFO_GRADIENT', 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)'),
                'background' => $env->get('BACKGROUND_GRADIENT', 'linear-gradient(45deg, #0f0f23, #1a1a2e, #16213e)'),
            ],

            // Temas pré-definidos para APIs
            'api_themes' => [
                'v5' => [
                    'color' => $env->get('THEME_V5_COLOR', 'linear-gradient(135deg, #ffd700 0%, #ffb347 100%)'),
                    'text' => $env->get('THEME_V5_TEXT', 'Fonte Premium V5'),
                ],
                'v4' => [
                    'color' => $env->get('THEME_V4_COLOR', 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)'),
                    'text' => $env->get('THEME_V4_TEXT', 'Fonte Gnula V4'),
                ],
                'v1' => [
                    'color' => $env->get('THEME_V1_COLOR', 'linear-gradient(135deg, #38ef7d 0%, #11998e 100%)'),
                    'text' => $env->get('THEME_V1_TEXT', 'Fonte Principal V1'),
                ],
                'v2' => [
                    'color' => $env->get('THEME_V2_COLOR', 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)'),
                    'text' => $env->get('THEME_V2_TEXT', 'Fonte Secundária V2'),
                ],
                'v3' => [
                    'color' => $env->get('THEME_V3_COLOR', 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)'),
                    'text' => $env->get('THEME_V3_TEXT', 'Fonte Terciária V3'),
                ],
                'v6' => [
                    'color' => $env->get('THEME_V6_COLOR', 'linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%)'),
                    'text' => $env->get('THEME_V6_TEXT', 'Fonte Peliplay V6'),
                ],
                'v7' => [
                    'color' => $env->get('THEME_V7_COLOR', 'linear-gradient(135deg, #a8edea 0%, #fed6e3 100%)'),
                    'text' => $env->get('THEME_V7_TEXT', 'Fonte Direct V7'),
                ],
                'v8' => [
                    'color' => $env->get('THEME_V8_COLOR', 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)'),
                    'text' => $env->get('THEME_V8_TEXT', 'Fonte Playcine V8'),
                ],
                'v9' => [
                    'color' => $env->get('THEME_V9_COLOR', 'linear-gradient(135deg, #30cfd0 0%, #330867 100%)'),
                    'text' => $env->get('THEME_V9_TEXT', 'Fonte Megafrix V9'),
                ],
                'v10' => [
                    'color' => $env->get('THEME_V10_COLOR', 'linear-gradient(135deg, #ff9a56 0%, #ff6a88 100%)'),
                    'text' => $env->get('THEME_V10_TEXT', 'Fonte Peliplay V10'),
                ],
                'v11' => [
                    'color' => $env->get('THEME_V11_COLOR', 'linear-gradient(135deg, #00c9ff 0%, #92fe9d 100%)'),
                    'text' => $env->get('THEME_V11_TEXT', 'Fonte Gocine V11'),
                ],
                'MultiAPI' => [
                    'color' => $env->get('THEME_MULTIAPI_COLOR', 'linear-gradient(135deg, #9333ea 0%, #7c3aed 100%)'),
                    'text' => $env->get('THEME_MULTIAPI_TEXT', 'Fonte MultiAPI'),
                ],
            ],

            // Configurações de layout
            'layout' => [
                'max_width' => $env->get('MAX_LAYOUT_WIDTH', '1200px'),
                'sidebar_width' => $env->get('SIDEBAR_WIDTH', '256px'),
                'border_radius' => $env->get('BORDER_RADIUS', '8px'),
                'border_radius_large' => $env->get('BORDER_RADIUS_LARGE', '24px'),
                'box_shadow' => $env->get('BOX_SHADOW', '0 2px 10px rgba(0,0,0,0.1)'),
                'box_shadow_large' => $env->get('BOX_SHADOW_LARGE', '0 35px 60px -12px rgba(0, 0, 0, 0.35)'),
            ],

            // Configurações de fonte
            'typography' => [
                'font_family' => $env->get('FONT_FAMILY', 'Inter, sans-serif'),
                'font_family_mono' => $env->get('FONT_FAMILY_MONO', 'SFMono-Regular, Consolas, monospace'),
                'font_size_base' => $env->get('FONT_SIZE_BASE', '14px'),
                'font_size_large' => $env->get('FONT_SIZE_LARGE', '18px'),
                'font_size_small' => $env->get('FONT_SIZE_SMALL', '12px'),
                'line_height' => $env->get('LINE_HEIGHT', '1.6'),
            ],

            // Configurações de animação
            'animation' => [
                'transition_duration' => $env->get('TRANSITION_DURATION', '0.3s'),
                'transition_timing' => $env->get('TRANSITION_TIMING', 'cubic-bezier(0.4, 0, 0.2, 1)'),
                'animation_duration' => $env->get('ANIMATION_DURATION', '3s'),
                'animation_timing' => $env->get('ANIMATION_TIMING', 'ease-in-out'),
            ],

            // Configurações específicas do player
            'player' => [
                'background_overlay' => $env->get('PLAYER_BACKGROUND_OVERLAY', 'rgba(0,0,0,0.85)'),
                'backdrop_filter' => $env->get('PLAYER_BACKDROP_FILTER', 'blur(20px)'),
                'card_background' => $env->get('PLAYER_CARD_BACKGROUND', 'rgba(255, 255, 255, 0.05)'),
                'card_border' => $env->get('PLAYER_CARD_BORDER', '1px solid rgba(255, 255, 255, 0.1)'),
                'text_primary' => $env->get('PLAYER_TEXT_PRIMARY', '#ffffff'),
                'text_secondary' => $env->get('PLAYER_TEXT_SECONDARY', 'rgba(255, 255, 255, 0.8)'),
                'progress_height' => $env->get('PLAYER_PROGRESS_HEIGHT', '8px'),
                'progress_background' => $env->get('PLAYER_PROGRESS_BACKGROUND', 'rgba(255, 255, 255, 0.1)'),
            ],

            // Configurações do dashboard
            'dashboard' => [
                'sidebar_background' => $env->get('DASHBOARD_SIDEBAR_BG', '#1f2937'),
                'sidebar_text' => $env->get('DASHBOARD_SIDEBAR_TEXT', '#d1d5db'),
                'sidebar_hover' => $env->get('DASHBOARD_SIDEBAR_HOVER', '#374151'),
                'header_background' => $env->get('DASHBOARD_HEADER_BG', '#ffffff'),
                'main_background' => $env->get('DASHBOARD_MAIN_BG', '#f4f7f9'),
                'card_background' => $env->get('DASHBOARD_CARD_BG', '#ffffff'),
                'border_color' => $env->get('DASHBOARD_BORDER_COLOR', '#e5e7eb'),
            ]
        ];
    }

    /**
     * Obtém uma configuração de estilo
     */
    public function get($path, $default = null)
    {
        $keys = explode('.', $path);
        $value = $this->config;

        foreach ($keys as $key) {
            if (isset($value[$key])) {
                $value = $value[$key];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Gera CSS customizado baseado nas configurações
     */
    public function generateCSS($section = null)
    {
        if ($section) {
            return $this->generateSectionCSS($section);
        }

        $css = ":root {\n";
        
        // Variáveis CSS para cores
        foreach ($this->config['colors'] as $name => $value) {
            $css .= "    --color-{$name}: {$value};\n";
        }

        // Variáveis CSS para gradientes
        foreach ($this->config['gradients'] as $name => $value) {
            $css .= "    --gradient-{$name}: {$value};\n";
        }

        // Variáveis CSS para layout
        foreach ($this->config['layout'] as $name => $value) {
            $css .= "    --{$name}: {$value};\n";
        }

        // Variáveis CSS para tipografia
        foreach ($this->config['typography'] as $name => $value) {
            $css .= "    --{$name}: {$value};\n";
        }

        $css .= "}\n";

        return $css;
    }

    /**
     * Gera CSS para uma seção específica
     */
    private function generateSectionCSS($section)
    {
        switch ($section) {
            case 'player':
                return $this->generatePlayerCSS();
            case 'dashboard':
                return $this->generateDashboardCSS();
            default:
                return '';
        }
    }

    /**
     * Gera CSS específico para o player
     */
    private function generatePlayerCSS()
    {
        $config = $this->config['player'];
        return "
        :root {
            --player-bg-overlay: {$config['background_overlay']};
            --player-backdrop-filter: {$config['backdrop_filter']};
            --player-card-bg: {$config['card_background']};
            --player-card-border: {$config['card_border']};
            --player-text-primary: {$config['text_primary']};
            --player-text-secondary: {$config['text_secondary']};
            --player-progress-height: {$config['progress_height']};
            --player-progress-bg: {$config['progress_background']};
        }
        ";
    }

    /**
     * Gera CSS específico para o dashboard
     */
    private function generateDashboardCSS()
    {
        $config = $this->config['dashboard'];
        return "
        :root {
            --dashboard-sidebar-bg: {$config['sidebar_background']};
            --dashboard-sidebar-text: {$config['sidebar_text']};
            --dashboard-sidebar-hover: {$config['sidebar_hover']};
            --dashboard-header-bg: {$config['header_background']};
            --dashboard-main-bg: {$config['main_background']};
            --dashboard-card-bg: {$config['card_background']};
            --dashboard-border-color: {$config['border_color']};
        }
        ";
    }

    /**
     * Obtém configuração de tema para API
     */
    public function getApiTheme($version)
    {
        return $this->config['api_themes'][$version] ?? [
            'color' => $this->config['gradients']['primary'],
            'text' => 'Fonte ' . strtoupper($version)
        ];
    }

    /**
     * Obtém todas as configurações
     */
    public function getAll()
    {
        return $this->config;
    }
}