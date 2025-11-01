<?php
/**
 * Arquivo de Configuração Inicial do Sistema
 * CINE HAX Play - Settings
 * Define os dados iniciais que o `Setup.php` usará para popular o banco de dados.
 */

require_once __DIR__ . '/EnvironmentConfig.php';
require_once __DIR__ . '/UrlConfig.php';
require_once __DIR__ . '/StyleConfig.php';

// Carrega configurações do ambiente
$env = EnvironmentConfig::getInstance();
$urlConfig = UrlConfig::getInstance();
$styleConfig = StyleConfig::getInstance();

return [
    /**
     * Configuração Inicial das APIs com Temas
     */
    'initial_apis' => [
        [
            'version' => 'v5', 'name' => $env->get('API_V5_NAME', 'Superflix V5 Premium'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V5_MOVIE_ENDPOINT', '/v5/movie/{tmdb_id}'), 
            'tv_endpoint' => $env->get('API_V5_TV_ENDPOINT', '/v5/tv/{tmdb_id}/{season}/{episode}'),
            'is_active' => $env->getInt('API_V5_ACTIVE', 1), 
            'priority' => $env->getInt('API_V5_PRIORITY', 0), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'simple_map', 'path' => 'languages']),
            'theme_color' => $styleConfig->get('api_themes.v5.color'), 
            'theme_text' => $styleConfig->get('api_themes.v5.text')
        ],
        [
            'version' => 'v4', 'name' => $env->get('API_V4_NAME', 'API Gnula v4'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V4_MOVIE_ENDPOINT', '/v4/movie/{tmdb_id}'), 
            'tv_endpoint' => $env->get('API_V4_TV_ENDPOINT', '/v4/tv/{tmdb_id}/{season}/{episode}'),
            'is_active' => $env->getInt('API_V4_ACTIVE', 1), 
            'priority' => $env->getInt('API_V4_PRIORITY', 1), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'simple_map', 'path' => 'languages']),
            'theme_color' => $styleConfig->get('api_themes.v4.color'), 
            'theme_text' => $styleConfig->get('api_themes.v4.text')
        ],
        [
            'version' => 'v1', 'name' => $env->get('API_V1_NAME', 'API Principal v1'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V1_MOVIE_ENDPOINT', '/v1/movie/{tmdb_id}'), 
            'tv_endpoint' => $env->get('API_V1_TV_ENDPOINT', '/v1/tv/{tmdb_id}/{season}/{episode}'),
            'is_active' => $env->getInt('API_V1_ACTIVE', 1), 
            'priority' => $env->getInt('API_V1_PRIORITY', 2), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'simple_map', 'path' => 'languages']),
            'theme_color' => $styleConfig->get('api_themes.v1.color'), 
            'theme_text' => $styleConfig->get('api_themes.v1.text')
        ],
        [
            'version' => 'v2', 'name' => $env->get('API_V2_NAME', 'API Secundária v2'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V2_MOVIE_ENDPOINT', '/v2/movie/{tmdb_id}'), 
            'tv_endpoint' => $env->get('API_V2_TV_ENDPOINT', '/v2/tv/{tmdb_id}/{season}/{episode}'),
            'is_active' => $env->getInt('API_V2_ACTIVE', 1), 
            'priority' => $env->getInt('API_V2_PRIORITY', 3), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'simple_map', 'path' => 'embeds']),
            'theme_color' => $styleConfig->get('api_themes.v2.color'), 
            'theme_text' => $styleConfig->get('api_themes.v2.text')
        ],
        [
            'version' => 'v3', 'name' => $env->get('API_V3_NAME', 'API Terciária v3'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V3_MOVIE_ENDPOINT', '/v3/movie/{tmdb_id}'), 
            'tv_endpoint' => $env->get('API_V3_TV_ENDPOINT', '/v3/tv/{tmdb_id}/{season}/{episode}'),
            'is_active' => $env->getInt('API_V3_ACTIVE', 1), 
            'priority' => $env->getInt('API_V3_PRIORITY', 4), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'nested_map', 'path' => 'data.sources']),
            'theme_color' => $styleConfig->get('api_themes.v3.color'), 
            'theme_text' => $styleConfig->get('api_themes.v3.text')
        ],
        [
            'version' => 'v6', 'name' => $env->get('API_V6_NAME', 'Peliplay API v6'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V6_MOVIE_ENDPOINT', '/v6/movie/{tmdb_id}/'), 
            'tv_endpoint' => $env->get('API_V6_TV_ENDPOINT', '/v6/tv/{tmdb_id}/{season}/{episode}/'),
            'is_active' => $env->getInt('API_V6_ACTIVE', 1), 
            'priority' => $env->getInt('API_V6_PRIORITY', 5), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'simple_map', 'path' => 'languages']),
            'theme_color' => $styleConfig->get('api_themes.v6.color'), 
            'theme_text' => $styleConfig->get('api_themes.v6.text')
        ],
        [
            'version' => 'v7', 'name' => $env->get('API_V7_NAME', 'Peliplay Direct v7'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V7_MOVIE_ENDPOINT', '/v7/movie/{tmdb_id}/'), 
            'tv_endpoint' => $env->get('API_V7_TV_ENDPOINT', '/v7/tv/{tmdb_id}/{season}/{episode}/'),
            'is_active' => $env->getInt('API_V7_ACTIVE', 1), 
            'priority' => $env->getInt('API_V7_PRIORITY', 6), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'simple_map', 'path' => 'languages']),
            'theme_color' => $styleConfig->get('api_themes.v7.color'), 
            'theme_text' => $styleConfig->get('api_themes.v7.text')
        ],
        [
            'version' => 'v8', 'name' => $env->get('API_V8_NAME', 'Playcine API v8'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V8_MOVIE_ENDPOINT', '/v8/movie/{tmdb_id}/'), 
            'tv_endpoint' => $env->get('API_V8_TV_ENDPOINT', '/v8/tv/{tmdb_id}/{season}/{episode}/'),
            'is_active' => $env->getInt('API_V8_ACTIVE', 1), 
            'priority' => $env->getInt('API_V8_PRIORITY', 7), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'simple_map', 'path' => 'languages']),
            'theme_color' => $styleConfig->get('api_themes.v8.color'), 
            'theme_text' => $styleConfig->get('api_themes.v8.text')
        ],
        [
            'version' => 'v9', 'name' => $env->get('API_V9_NAME', 'Megafrix API v9'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V9_MOVIE_ENDPOINT', '/v9/movie/{tmdb_id}/'), 
            'tv_endpoint' => $env->get('API_V9_TV_ENDPOINT', '/v9/tv/{tmdb_id}/{season}/{episode}/'),
            'is_active' => $env->getInt('API_V9_ACTIVE', 1), 
            'priority' => $env->getInt('API_V9_PRIORITY', 8), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'simple_map', 'path' => 'languages']),
            'theme_color' => $styleConfig->get('api_themes.v9.color'), 
            'theme_text' => $styleConfig->get('api_themes.v9.text')
        ],
        [
            'version' => 'v10', 'name' => $env->get('API_V10_NAME', 'Peliplay API v10'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V10_MOVIE_ENDPOINT', '/v10/movie/{tmdb_id}/'), 
            'tv_endpoint' => $env->get('API_V10_TV_ENDPOINT', '/v10/tv/{tmdb_id}/{season}/{episode}/'),
            'is_active' => $env->getInt('API_V10_ACTIVE', 1), 
            'priority' => $env->getInt('API_V10_PRIORITY', 9), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'simple_map', 'path' => 'languages']),
            'theme_color' => $styleConfig->get('api_themes.v10.color'), 
            'theme_text' => $styleConfig->get('api_themes.v10.text')
        ],
        [
            'version' => 'v11', 'name' => $env->get('API_V11_NAME', 'Gocine API v11'),
            'base_url' => $urlConfig->get('external_apis.primary_base_url'), 
            'movie_endpoint' => $env->get('API_V11_MOVIE_ENDPOINT', '/v11/movie/{tmdb_id}/'), 
            'tv_endpoint' => $env->get('API_V11_TV_ENDPOINT', '/v11/tv/{tmdb_id}/{season}/{episode}/'),
            'is_active' => $env->getInt('API_V11_ACTIVE', 1), 
            'priority' => $env->getInt('API_V11_PRIORITY', 10), 
            'timeout' => $urlConfig->get('external_apis.timeout'),
            'parser_profile' => json_encode(['type' => 'simple_map', 'path' => 'languages']),
            'theme_color' => $styleConfig->get('api_themes.v11.color'), 
            'theme_text' => $styleConfig->get('api_themes.v11.text')
        ],
    ],

    /**
     * Mapeamento Inicial de Hosts
     */
    'initial_host_mappings' => [
        // api_host_key => [gdplayer_host, is_compatible, url_pattern]
        'firevideoplayer' => ['firevideoplayer', 1, '%s'], 
        'servidor_premium' => ['firevideoplayer', 1, '%s'], 
        'superflix' => ['firevideoplayer', 1, '%s'],
        'dood' => ['dood', 1, $urlConfig->get('streaming_services.dood', 'https://dood.to/e/%s')], 
        'filemoon' => ['filemoon', 1, $urlConfig->get('streaming_services.filemoon', 'https://filemoon.to/d/%s')], 
        'mixdrop' => ['mixdrop', 1, $urlConfig->get('streaming_services.mixdrop', 'https://mixdrop.ag/f/%s')],
        'streamtape' => ['streamtape', 1, $urlConfig->get('streaming_services.streamtape', 'https://stapadblockuser.xyz/e/%s')], 
        'streamhg' => ['streamhg', 1, $urlConfig->get('streaming_services.streamhg', 'https://hglink.to/%s')], 
        'streamwish' => ['streamhg', 1, $urlConfig->get('streaming_services.streamhg', 'https://hglink.to/%s')],
        'earnvids' => ['earnvids', 1, $urlConfig->get('streaming_services.earnvids', 'https://movearnpre.com/file/%s')], 
        'vidhide' => ['earnvids', 1, $urlConfig->get('streaming_services.earnvids', 'https://movearnpre.com/file/%s')],
        'voe' => ['voe', 1, $urlConfig->get('streaming_services.voe', 'https://voe.sx/%s')],
        'netu' => ['netu', 1, $urlConfig->get('streaming_services.netu', 'https://waaw.to/f/%s')],
        'acteia' => ['direct', 1, '%s'],
        'direct' => ['direct', 1, '%s'],
        'gocine' => ['direct', 1, '%s'],
        'playcine' => ['direct', 1, '%s'],
        'bembed' => ['vidguard', 1, $urlConfig->get('streaming_services.vidguard', 'https://listeamed.net/v/%s')],
        'playhide' => ['earnvids', 1, $urlConfig->get('streaming_services.earnvids', 'https://movearnpre.com/file/%s')],
        'playerwish' => ['streamhg', 1, $urlConfig->get('streaming_services.streamhg', 'https://hglink.to/%s')]
    ],

    /**
     * Regras de Pontuação Iniciais
     */
    'initial_scoring_rules' => [
        'api' => [
            'v5' => $env->getInt('SCORE_API_V5', 35), 
            'v4' => $env->getInt('SCORE_API_V4', 25), 
            'v1' => $env->getInt('SCORE_API_V1', 12), 
            'v2' => $env->getInt('SCORE_API_V2', 10), 
            'v3' => $env->getInt('SCORE_API_V3', 8),
            'v6' => $env->getInt('SCORE_API_V6', 20),
            'v7' => $env->getInt('SCORE_API_V7', 40),
            'v8' => $env->getInt('SCORE_API_V8', 30),
            'v9' => $env->getInt('SCORE_API_V9', 28),
            'v10' => $env->getInt('SCORE_API_V10', 32),
            'v11' => $env->getInt('SCORE_API_V11', 45)
        ],
        'language' => [
            'latino' => $env->getInt('SCORE_LANG_LATINO', 10), 
            'español' => $env->getInt('SCORE_LANG_ESPANOL', 8), 
            'portugues' => $env->getInt('SCORE_LANG_PORTUGUES', 9), 
            'subtitulado' => $env->getInt('SCORE_LANG_SUBTITULADO', 6), 
            'legendado' => $env->getInt('SCORE_LANG_LEGENDADO', 6),
            'ingles' => $env->getInt('SCORE_LANG_INGLES', 4), 
            'japones' => $env->getInt('SCORE_LANG_JAPONES', 3)
        ],
        'server' => [
            'firevideoplayer' => $env->getInt('SCORE_SERVER_FIRE', 30), 
            'direct' => $env->getInt('SCORE_SERVER_DIRECT', 35),
            'gocine' => $env->getInt('SCORE_SERVER_GOCINE', 40),
            'playcine' => $env->getInt('SCORE_SERVER_PLAYCINE', 35),
            'filemoon' => $env->getInt('SCORE_SERVER_FILEMOON', 15), 
            'earnvids' => $env->getInt('SCORE_SERVER_EARNVIDS', 14), 
            'playhide' => $env->getInt('SCORE_SERVER_PLAYHIDE', 14),
            'streamhg' => $env->getInt('SCORE_SERVER_STREAMHG', 13),
            'playerwish' => $env->getInt('SCORE_SERVER_PLAYERWISH', 13),
            'bembed' => $env->getInt('SCORE_SERVER_BEMBED', 12),
            'vidguard' => $env->getInt('SCORE_SERVER_VIDGUARD', 12),
            'mixdrop' => $env->getInt('SCORE_SERVER_MIXDROP', 10),
            'dood' => $env->getInt('SCORE_SERVER_DOOD', 5)
        ],
        'keyword' => [
            '4k' => $env->getInt('SCORE_KEYWORD_4K', 30), 
            '1080p' => $env->getInt('SCORE_KEYWORD_1080P', 25), 
            'hd' => $env->getInt('SCORE_KEYWORD_HD', 15), 
            'cam' => $env->getInt('SCORE_KEYWORD_CAM', -25)
        ]
    ],
    
    /**
     * Configurações Gerais Iniciais
     */
    'initial_general_settings' => [
        'enable_api_fallback' => $env->getBool('ENABLE_API_FALLBACK', true) ? 1 : 0,
        'default_site_profile' => $env->get('DEFAULT_SITE_PROFILE', 'default'),
        'trusted_hosts' => json_encode([
            'servidor_premium',
            'firevideoplayer', 
            'superflix',
            'llanfairpwllgwyngyll.com'
        ]),
        'streaming_url_patterns' => json_encode([
            '/\/video\/[a-f0-9]{32}/',
            '/\/e\/[a-zA-Z0-9]+/',
            '/\/d\/[a-zA-Z0-9]+/',
            '/\/f\/[a-zA-Z0-9]+/',
        ]),
        'trusted_api_versions' => json_encode(['v5', 'v1']),
        'bypass_validation_for_trusted_apis' => $env->getBool('BYPASS_VALIDATION_TRUSTED_APIS', true) ? 1 : 0,
    ],
    
    /**
     * Perfis de Site Iniciais
     */
    'initial_site_profiles' => [
        [
            'profile_key' => 'default', 
            'profile_name' => $env->get('DEFAULT_PROFILE_NAME', 'Perfil Padrão'),
            'active_apis' => explode(',', $env->get('DEFAULT_PROFILE_APIS', 'v11,v10,v7,v9,v8,v5,v6,v4,v1,v2,v3')),
            'active_languages' => explode(',', $env->get('DEFAULT_PROFILE_LANGUAGES', 'portugues,português,latino,español,subtitulado,legendado')),
            'tmdb_language' => $env->get('DEFAULT_TMDB_LANGUAGE', 'pt-BR'), 
            'text_language' => $env->get('DEFAULT_UI_LANGUAGE', 'pt-BR'),
            'multi_api_enabled' => false,
            'multi_api_versions' => []
        ],
        [
            'profile_key' => 'peliplus', 
            'profile_name' => $env->get('PELIPLUS_PROFILE_NAME', 'Peliplus Site'),
            'active_apis' => explode(',', $env->get('PELIPLUS_PROFILE_APIS', 'v10,v6,v5,v1')),
            'active_languages' => explode(',', $env->get('PELIPLUS_PROFILE_LANGUAGES', 'latino,español,subtitulado,legendado')),
            'tmdb_language' => $env->get('PELIPLUS_TMDB_LANGUAGE', 'es-MX'), 
            'text_language' => $env->get('PELIPLUS_UI_LANGUAGE', 'es-ES'),
            'multi_api_enabled' => false,
            'multi_api_versions' => []
        ]
    ],

    /**
     * Textos Padrão do Player (Multilíngue)
     * Estes são os textos iniciais, mas podem ser sobrescritos via configuração
     */
    'initial_player_texts' => [
        'pt-BR' => [
            'loading_title' => $env->get('LOADING_TITLE_PT', 'Carregando Conteúdo'), 
            'loading_subtitle' => $env->get('LOADING_SUBTITLE_PT', 'Preparando a melhor experiência'),
            'loading_complete' => $env->get('LOADING_COMPLETE_PT', 'Concluído!'), 
            'progress_connecting' => $env->get('PROGRESS_CONNECTING_PT', 'Conectando...'),
            'progress_processing' => $env->get('PROGRESS_PROCESSING_PT', 'Processando dados...'), 
            'progress_analyzing' => $env->get('PROGRESS_ANALYZING_PT', 'Analisando qualidade...'),
            'error_loading_title' => $env->get('ERROR_LOADING_TITLE_PT', 'Erro no Carregamento'), 
            'error_not_found' => $env->get('ERROR_NOT_FOUND_PT', 'Conteúdo não encontrado.'),
            'coming_soon_title' => $env->get('COMING_SOON_TITLE_PT', '🎬 Em Breve'),
            'coming_soon_subtitle' => $env->get('COMING_SOON_SUBTITLE_PT', 'Este conteúdo estará disponível em breve!'),
        ],
        'es-ES' => [
            'loading_title' => $env->get('LOADING_TITLE_ES', 'Cargando Contenido'), 
            'loading_subtitle' => $env->get('LOADING_SUBTITLE_ES', 'Preparando la mejor experiencia'),
            'loading_complete' => $env->get('LOADING_COMPLETE_ES', '¡Completado!'), 
            'progress_connecting' => $env->get('PROGRESS_CONNECTING_ES', 'Conectando...'),
            'progress_processing' => $env->get('PROGRESS_PROCESSING_ES', 'Procesando datos...'), 
            'progress_analyzing' => $env->get('PROGRESS_ANALYZING_ES', 'Analizando calidad...'),
            'error_loading_title' => $env->get('ERROR_LOADING_TITLE_ES', 'Error al Cargar'), 
            'error_not_found' => $env->get('ERROR_NOT_FOUND_ES', 'Contenido no encontrado.'),
            'coming_soon_title' => $env->get('COMING_SOON_TITLE_ES', '🎬 Próximamente'),
            'coming_soon_subtitle' => $env->get('COMING_SOON_SUBTITLE_ES', '¡Este contenido estará disponible pronto!'),
        ]
    ],
];

