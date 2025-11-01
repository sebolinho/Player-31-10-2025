<?php
/**
 * CINE HAX Play - Arquivo Principal com suporte a Perfis de Site e Temas de API
 * Design PREMIUM integrado com a nova estrutura dinâmica e configurável.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/ContentProcessor.php';
require_once __DIR__ . '/includes/HttpClient.php';
require_once __DIR__ . '/includes/MaintenanceMode.php';
require_once __DIR__ . '/config/SettingsManager.php';
require_once __DIR__ . '/config/EnvironmentConfig.php';
require_once __DIR__ . '/config/UrlConfig.php';
require_once __DIR__ . '/config/TextConfig.php';
require_once __DIR__ . '/config/StyleConfig.php';

// Check maintenance mode first
$maintenance = MaintenanceMode::getInstance();
$maintenance->checkMaintenanceMode();

// Inicializa configurações
$env = EnvironmentConfig::getInstance();
$urlConfig = UrlConfig::getInstance();
$textConfig = TextConfig::getInstance();
$styleConfig = StyleConfig::getInstance();

$site_key = $_GET['site'] ?? null;

$isApi = isset($_GET['api']);

if ($isApi) {
    // =====================================================
    // LÓGICA DA API (Backend)
    // =====================================================
    header('Content-Type: application/json');
    try {
        if (empty($site_key)) {
             // Se nenhum site for especificado na API, usa o padrão das configurações gerais
            $settingsManager = SettingsManager::getInstance();
            $site_key = $settingsManager->getSetting('default_site_profile', 'default');
        }

        $uri = $_SERVER['REQUEST_URI'];
        $processor = new ContentProcessor($site_key);
        $result = null;

        // Extrai idiomas da URL (?langs=pt,es)
        $preferredLanguages = isset($_GET['langs']) ? array_map('trim', explode(',', strtolower($_GET['langs']))) : [];

        if (preg_match('/\/embed\/movie\/(\d+)/', $uri, $matches)) {
            $tmdbId = $matches[1];
            $result = $processor->processContent($tmdbId, 'movie', null, null, $preferredLanguages);
        } elseif (preg_match('/\/embed\/tv\/(\d+)\/(\d+)\/(\d+)/', $uri, $matches)) {
            [$_, $tmdbId, $season, $episode] = $matches;
            $result = $processor->processContent($tmdbId, 'tv', (int)$season, (int)$episode, $preferredLanguages);
        } else {
            http_response_code(400);
            $result = ['success' => false, 'error' => 'URL inválida.'];
        }
        echo json_encode($result);

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// =====================================================
// INTERFACE VISUAL (Frontend)
// =====================================================
$settingsManager = SettingsManager::getInstance();
if ($site_key) {
    $settingsManager->loadProfile($site_key);
} else {
    // Carrega o perfil padrão se nenhum for especificado
    $defaultProfileKey = $settingsManager->getSetting('default_site_profile', 'default');
    $settingsManager->loadProfile($defaultProfileKey);
    $site_key = $defaultProfileKey;
}

// Support for language override via URL parameter (&lang=xx-XX)
$urlLanguage = $_GET['lang'] ?? $_GET['language'] ?? null;
if ($urlLanguage && $settingsManager->setPlayerTextsLanguage($urlLanguage)) {
    // Language override successful
    error_log("Language override applied: {$urlLanguage}");
} elseif ($urlLanguage) {
    // Language not found, log warning but continue with profile default
    error_log("Language override failed: {$urlLanguage} not found, using profile default");
}

$playerTexts = $settingsManager->getPlayerTexts();
$tmdbLanguage = $settingsManager->getTmdbLanguage();

$uri = $_SERVER['REQUEST_URI'];
$backdropUrl = ''; $posterUrl = '';
$title = $textConfig->get('site_title', $env->get('DEFAULT_UI_LANGUAGE'), 'CineHax Play');
$tmdbId = null; $type = null; $season = null; $episode = null;

if (preg_match('/\/embed\/movie\/(\d+)/', $uri, $matches)) {
    [$_, $tmdbId] = $matches; $type = 'movie';
} elseif (preg_match('/\/embed\/tv\/(\d+)\/(\d+)\/(\d+)/', $uri, $matches)) {
    [$_, $tmdbId, $season, $episode] = $matches; $type = 'tv';
}

if ($tmdbId) {
    $tmdbUrl = $urlConfig->getTmdbUrl($type, $tmdbId);
    
    // Use HttpClient instead of file_get_contents for better error handling
    $httpClient = HttpClient::getInstance();
    $tmdbResponse = $httpClient->getTmdbData($tmdbUrl, $env->getInt('TMDB_REQUEST_TIMEOUT', 15));
    
    if ($tmdbResponse['success'] && !empty($tmdbResponse['data'])) {
        $data = $tmdbResponse['data'];
        
        if (!empty($data['backdrop_path'])) {
            $backdropUrl = $urlConfig->getTmdbImageUrl($data['backdrop_path'], 'w1280');
        }
        
        // ===== CORREÇÃO DA SELEÇÃO DE LOGO =====
        // Buscar logo nas imagens (versão corrigida baseada no play.php)
        if (isset($data['images']['logos']) && !empty($data['images']['logos'])) {
            $logoFound = false;
            $primaryLanguage = explode('-', $tmdbLanguage)[0]; // ex: 'pt' de 'pt-BR'
            
            // Primeira tentativa: buscar logo no idioma principal ou espanhol
            foreach ($data['images']['logos'] as $logo) {
                if (($logo['iso_639_1'] === $primaryLanguage || $logo['iso_639_1'] === 'es' || $logo['iso_639_1'] === null) && !$logoFound) {
                    $posterUrl = $urlConfig->getTmdbImageUrl($logo['file_path'], 'w500');
                    $logoFound = true;
                    break;
                }
            }
            
            // Segunda tentativa: buscar logo em inglês se não encontrou
            if (!$logoFound) {
                foreach ($data['images']['logos'] as $logo) {
                    if ($logo['iso_639_1'] === 'en') {
                        $posterUrl = $urlConfig->getTmdbImageUrl($logo['file_path'], 'w500');
                        $logoFound = true;
                        break;
                    }
                }
            }
            
            // Terceira tentativa: pegar o primeiro logo disponível
            if (!$logoFound && !empty($data['images']['logos'])) {
                $posterUrl = $urlConfig->getTmdbImageUrl($data['images']['logos'][0]['file_path'], 'w500');
                $logoFound = true;
            }
        }
        
        // Fallback ao poster apenas se não encontrou nenhum logo
        if (empty($posterUrl) && !empty($data['poster_path'])) {
            $posterUrl = $urlConfig->getTmdbImageUrl($data['poster_path'], 'w500');
        }
        // ===== FIM DA CORREÇÃO =====
        
        $title = ($type === 'movie' ? ($data['title'] ?? 'Filme') : ($data['name'] ?? 'Série'));
        if ($type === 'tv') $title .= " - T{$season}E{$episode}";
        $title .= ' - ' . $textConfig->get('site_title', $env->get('DEFAULT_UI_LANGUAGE'), 'CineHax Play');
    } else {
        // Log TMDB request failure for analytics
        $httpClient->logRequest($tmdbUrl, $tmdbResponse, 'tmdb');
        error_log("Failed to fetch TMDB data: " . ($tmdbResponse['error'] ?? 'Unknown error'));
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($title); ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="<?= $urlConfig->get('cdn.google_fonts') ?>?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        <?= $styleConfig->generateCSS('player') ?>
        
        :root { 
            --primary-gradient: <?= $styleConfig->get('gradients.primary') ?>; 
            --secondary-gradient: <?= $styleConfig->get('gradients.secondary') ?>; 
            --text-primary: <?= $styleConfig->get('player.text_primary') ?>; 
            --text-secondary: <?= $styleConfig->get('player.text_secondary') ?>;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: <?= $styleConfig->get('typography.font_family') ?>; 
            background: <?= $styleConfig->get('colors.dark') ?>; 
            color: var(--text-primary); 
            overflow: hidden; 
        }
        .bg { 
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: 1; 
            background: <?= $styleConfig->get('gradients.background') ?>; 
        }
        .backdrop-overlay { 
            position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 15; 
            background-size: cover; background-position: center; 
            transition: all <?= $styleConfig->get('animation.transition_duration') ?> <?= $styleConfig->get('animation.transition_timing') ?>; 
        }
        .backdrop-overlay::before { 
            content: ''; position: absolute; inset: 0; 
            background: linear-gradient(135deg, rgba(0,0,0,0.4) 0%, rgba(0,0,0,0.2) 50%, rgba(0,0,0,0.6) 100%); 
            backdrop-filter: <?= $styleConfig->get('player.backdrop_filter', 'blur(1px)') ?>; 
        }
        .backdrop-overlay.hidden { opacity: 0; pointer-events: none; }
        .backdrop-overlay.no-content { filter: grayscale(100%) contrast(1.2) brightness(0.3); }
        .container { position: relative; z-index: 10; width: 100vw; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .player { width: 100%; height: 100%; background: transparent; position: relative; overflow: hidden; }
        .loading { 
            position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; 
            background: <?= $styleConfig->get('player.background_overlay') ?>; 
            backdrop-filter: <?= $styleConfig->get('player.backdrop_filter') ?>; 
            z-index: 20; 
            transition: all 0.6s <?= $styleConfig->get('animation.transition_timing') ?>; 
        }
        .loading-card { 
            background: <?= $styleConfig->get('player.card_background') ?>; 
            backdrop-filter: <?= $styleConfig->get('player.backdrop_filter') ?>; 
            border: <?= $styleConfig->get('player.card_border') ?>; 
            border-radius: <?= $styleConfig->get('layout.border_radius_large') ?>; 
            padding: 48px 32px; 
            box-shadow: <?= $styleConfig->get('layout.box_shadow_large') ?>; 
            text-align: center; max-width: 480px; width: 90%; position: relative; overflow: hidden; 
        }
        .poster-image {
            max-width: 354px; max-height: 200px; object-fit: contain; 
            border-radius: <?= $styleConfig->get('layout.border_radius') ?>; 
            filter: drop-shadow(0 8px 32px rgba(255,255,255,0.2)); 
            animation: logoFloat <?= $styleConfig->get('animation.animation_duration') ?> <?= $styleConfig->get('animation.animation_timing') ?> infinite; 
            transition: all 0.8s ease; 
        }
        .loading-title { 
            font-size: 24px; font-weight: 600; margin-bottom: 8px; letter-spacing: -0.02em; 
            transition: color 0.8s ease; padding: 4px 12px; 
            border-radius: <?= $styleConfig->get('layout.border_radius') ?>; 
        }
        .loading-title.themed { color: white; -webkit-background-clip: unset; -webkit-text-fill-color: unset; background-clip: unset; }
        .loading-subtitle { 
            font-size: <?= $styleConfig->get('typography.font_size_base') ?>; 
            color: var(--text-secondary); margin-bottom: 32px; font-weight: 400; letter-spacing: 0.02em; 
        }
        .progress-container { 
            width: 100%; 
            height: <?= $styleConfig->get('player.progress_height') ?>; 
            background: <?= $styleConfig->get('player.progress_background') ?>; 
            border-radius: 4px; overflow: hidden; margin-bottom: 16px; position: relative; 
        }
        .progress-bar { 
            height: 100%; width: 0%; background: var(--primary-gradient); 
            border-radius: 4px; 
            transition: width 0.4s <?= $styleConfig->get('animation.transition_timing') ?>, background 0.8s ease; 
        }
        .languages { position: absolute; top: 24px; right: 24px; z-index: 30; display: none; }
        .lang-toggle { 
            background: <?= $styleConfig->get('player.card_background') ?>; 
            backdrop-filter: <?= $styleConfig->get('player.backdrop_filter') ?>; 
            border: <?= $styleConfig->get('player.card_border') ?>; 
            border-radius: 16px; padding: 16px; cursor: pointer; 
            transition: all <?= $styleConfig->get('animation.transition_duration') ?> <?= $styleConfig->get('animation.transition_timing') ?>; 
            display: flex; align-items: center; justify-content: center; color: var(--text-primary); width: 56px; height: 56px; 
        }
        .lang-menu { 
            background: <?= $styleConfig->get('player.card_background') ?>; 
            backdrop-filter: <?= $styleConfig->get('player.backdrop_filter') ?>; 
            border: <?= $styleConfig->get('player.card_border') ?>; 
            border-radius: 20px; padding: 16px; min-width: 200px; position: absolute; top: calc(100% + 16px); right: 0; 
            opacity: 0; visibility: hidden; transform: translateY(-20px) scale(0.95); 
            transition: all 0.4s <?= $styleConfig->get('animation.transition_timing') ?>; 
        }
        .lang-menu.show { opacity: 1; visibility: visible; transform: translateY(0) scale(1); }
        .lang-btn { 
            width: 100%; padding: 16px 20px; background: transparent; border: none; color: var(--text-secondary); 
            cursor: pointer; border-radius: <?= $styleConfig->get('layout.border_radius') ?>; margin-bottom: 6px; 
            font-size: <?= $styleConfig->get('typography.font_size_base') ?>; text-align: left; 
            transition: all <?= $styleConfig->get('animation.transition_duration') ?> ease; 
            display: flex; align-items: center; gap: 16px; 
        }
        .lang-btn:hover { color: var(--text-primary); background: rgba(255, 255, 255, 0.05); }
        .lang-btn.active { 
            background: rgba(255, 255, 255, 0.05); color: var(--text-primary); 
            border: <?= $styleConfig->get('player.card_border') ?>; 
        }
        .flag-icon { width: 28px; height: 20px; border-radius: 4px; object-fit: cover; }
        .embed { width: 100%; height: 100%; opacity: 0; transition: opacity 0.6s ease; }
        .embed.loaded { opacity: 1; }
        .embed iframe { width: 100%; height: 100%; border: none; }
        @keyframes logoFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
    </style>
    <script src="<?= $urlConfig->get('cdn.lordicon') ?>"></script>
</head>
<body>
    <div class="bg"></div>
    <div class="container">
        <div class="player">
            <div class="backdrop-overlay" id="backdropOverlay" <?php if ($backdropUrl): ?>style="background-image: url('<?= htmlspecialchars($backdropUrl) ?>');"<?php endif; ?>></div>
            <div class="loading" id="loading">
                <div class="loading-card">
                    <?php if ($posterUrl): ?><img src="<?= htmlspecialchars($posterUrl) ?>" alt="Logo" class="poster-image" id="posterImage"><?php endif; ?>
                    <div class="loading-title" id="loadingTitle"></div>
                    <div class="loading-subtitle" id="loadingSubtitle"></div>
                    <div class="progress-container"><div class="progress-bar" id="progressBar"></div></div>
                    <div class="progress-text" id="progressText">0%</div>
                </div>
            </div>
            <div class="languages" id="languages"><div class="lang-toggle" id="langToggle"><lord-icon src="https://cdn.lordicon.com/xvuzxnig.json" trigger="hover" colors="primary:#ffffff" style="width:24px;height:24px"></lord-icon></div><div class="lang-menu" id="langMenu"></div></div>
            <div class="embed" id="embed"><iframe id="frame" allowfullscreen></iframe></div>
        </div>
    </div>
    <script>
        document.addEventListener('contextmenu', e => e.preventDefault());
        document.addEventListener('keydown', e => { if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && e.key === 'I')) e.preventDefault(); });
        
        const PLAYER_TEXTS = <?php echo json_encode($playerTexts); ?>;
        const SITE_KEY = '<?= htmlspecialchars($site_key, ENT_QUOTES, 'UTF-8') ?>';
        let contentData = [], currentLanguage = '', contentNotFound = false, progressInterval = null;
        
        const ui = {
            loading: document.getElementById('loading'), backdrop: document.getElementById('backdropOverlay'),
            poster: document.getElementById('posterImage'), title: document.getElementById('loadingTitle'),
            subtitle: document.getElementById('loadingSubtitle'), progressBar: document.getElementById('progressBar'),
            progressText: document.getElementById('progressText'), languages: document.getElementById('languages'),
            langToggle: document.getElementById('langToggle'), langMenu: document.getElementById('langMenu'),
            embed: document.getElementById('embed'), frame: document.getElementById('frame')
        };

        const updateProgress = (p, text = null) => {
            ui.progressBar.style.width = `${p}%`;
            ui.progressText.textContent = text || `${Math.round(p)}%`;
        };

        const stopProgress = () => { if (progressInterval) clearInterval(progressInterval); };
        
        const applyTheme = (theme_color, theme_text) => {
            const color = theme_color || 'var(--primary-gradient)';
            ui.title.style.background = color;
            ui.title.textContent = theme_text || PLAYER_TEXTS.loading_title;
            ui.progressBar.style.background = color;
            // Garante que o texto seja legível
            if (theme_color) {
                ui.title.classList.add('themed');
            } else {
                ui.title.classList.remove('themed');
            }
        };
        
        const stopLoadingAndShowError = (message) => {
            contentNotFound = true;
            stopProgress();
            Object.values(ui).forEach(el => el && el.classList.add('no-content'));
            ui.title.style.background = 'var(--secondary-gradient)';
            ui.title.textContent = PLAYER_TEXTS.error_loading_title;
            ui.subtitle.textContent = message || PLAYER_TEXTS.error_not_found;
            ui.title.classList.add('themed');
        };

        async function init() {
            try {
                ui.title.textContent = PLAYER_TEXTS.loading_title;
                ui.subtitle.textContent = PLAYER_TEXTS.loading_subtitle;
                updateProgress(15, PLAYER_TEXTS.progress_connecting);
                let p = 15;
                progressInterval = setInterval(() => { if (!contentNotFound && p < 90) updateProgress(p += 0.5); }, 100);

                let apiUrl = window.location.pathname + '?api=1&site=' + SITE_KEY;
                if (window.location.search) {
                   const params = new URLSearchParams(window.location.search);
                   params.delete('api'); 
                   params.delete('site');
                   if (params.toString()) {
                       apiUrl += '&' + params.toString();
                   }
                }

                const response = await fetch(apiUrl);
                updateProgress(65, PLAYER_TEXTS.progress_processing);
                
                if (!response.ok) throw new Error(`${PLAYER_TEXTS.error_loading_title}: ${response.statusText}`);
                const data = await response.json();
                
                // Handle special "coming soon" case
                if (!data.success && data.coming_soon) {
                    console.log('Conteúdo em breve detectado:', data);
                    stopProgress();
                    ui.title.style.background = 'linear-gradient(135deg, #ffb347, #ff8c42)';
                    ui.title.textContent = PLAYER_TEXTS.coming_soon_title || '🎬 Em Breve';
                    ui.subtitle.textContent = data.error || PLAYER_TEXTS.coming_soon_subtitle || 'Este conteúdo estará disponível em breve!';
                    ui.title.classList.add('themed');
                    updateProgress(100, 'Em breve...');
                    
                    // Show debug information if available
                    if (data.search_details && data.search_details.api_indicated_coming_soon) {
                        console.log(`API ${data.search_details.api_indicated_coming_soon} indicou conteúdo em breve`);
                    }
                    return; // Don't proceed to show player
                }
                
                if (!data.success || !data.data || data.data.length === 0) {
                    // Enhanced error handling with debug information
                    let errorDetails = '';
                    if (data.debug_id) {
                        errorDetails += `\nDebug ID: ${data.debug_id}`;
                    }
                    if (data.search_details) {
                        errorDetails += `\nAPIs testadas: ${data.search_details.apis_tried ? data.search_details.apis_tried.join(', ') : 'N/A'}`;
                        errorDetails += `\nIdiomas buscados: ${data.search_details.requested_languages ? data.search_details.requested_languages.join(', ') : 'N/A'}`;
                        errorDetails += `\nConteúdo existente: ${data.search_details.existing_content_count || 0} registros`;
                    }
                    
                    console.error('Erro detalhado:', data);
                    console.error('Detalhes de busca:', data.search_details);
                    
                    const fullError = (data.error || PLAYER_TEXTS.error_not_found) + errorDetails;
                    throw new Error(fullError);
                }
                
                contentData = data.data;
                updateProgress(85, PLAYER_TEXTS.progress_analyzing);

                if (contentData[0] && contentData[0].theme) {
                    applyTheme(contentData[0].theme.color, contentData[0].theme.text);
                }
                
                await new Promise(r => setTimeout(r, 600));
                stopProgress();
                updateProgress(100, PLAYER_TEXTS.loading_complete);
                setTimeout(showPlayer, 1000);

            } catch (error) { 
                console.error('Erro no carregamento:', error);
                // Enhanced error display with debug information
                let displayMessage = error.message;
                
                // If error contains debug information, format it better for display
                if (error.message.includes('Debug ID:')) {
                    const lines = error.message.split('\n');
                    displayMessage = lines[0]; // Main error message
                    
                    // Show debug details in console for developers
                    console.group('Informações de Debug');
                    lines.slice(1).forEach(line => {
                        if (line.trim()) console.log(line.trim());
                    });
                    console.groupEnd();
                }
                
                stopLoadingAndShowError(displayMessage); 
            }
        }
        
        const showPlayer = () => {
            ui.loading.style.opacity = '0';
            ui.loading.addEventListener('transitionend', () => ui.loading.style.display = 'none');
            if (contentData[0]) loadLanguage(contentData[0].language);
            if (contentData.length > 1) setupLanguagesUI();
        };

        const setupLanguagesUI = () => {
            ui.languages.style.display = 'block';
            ui.langMenu.innerHTML = '';
            const flagMap = { 'latino': 'mx', 'español': 'es', 'subtitulado': 'us', 'portugues': 'br', 'ingles': 'us', 'japones': 'jp' };
            const flagsBaseUrl = '<?= $urlConfig->get("cdn.flags_base_url") ?>';
            
            contentData.forEach(item => {
                const btn = document.createElement('button');
                btn.className = 'lang-btn';
                const flagCode = flagMap[item.language.toLowerCase()] || 'xx';
                btn.innerHTML = `<img src="${flagsBaseUrl}/w40/${flagCode}.png" class="flag-icon"><span>${getLangName(item.language)}</span>`;
                btn.onclick = () => { loadLanguage(item.language); ui.langMenu.classList.remove('show'); };
                ui.langMenu.appendChild(btn);
            });
            ui.langToggle.onclick = e => { e.stopPropagation(); ui.langMenu.classList.toggle('show'); };
            document.addEventListener('click', e => { if (!ui.languages.contains(e.target)) ui.langMenu.classList.remove('show'); });
        };
        
        const loadLanguage = (lang) => {
            if (currentLanguage === lang) return;
            currentLanguage = lang;
            const item = contentData.find(d => d.language === lang);
            
            if (item) {
                ui.embed.classList.remove('loaded');
                if (item.theme) {
                    applyTheme(item.theme.color, item.theme.text);
                }
                ui.frame.src = item.embed_url;
                ui.frame.onload = () => {
                    ui.embed.classList.add('loaded');
                    setTimeout(() => ui.backdrop.classList.add('hidden'), 400);
                };
                document.querySelectorAll('.lang-btn').forEach(b => b.classList.toggle('active', b.textContent === getLangName(lang)));
            }
        };

        const getLangName = code => {
            const names = {'latino':'Latino','español':'Español','subtitulado':'Subtitulado','portugues':'Português','ingles':'Inglês','japones':'Japonês'};
            return names[code.toLowerCase()] || code;
        };
        
        document.addEventListener('DOMContentLoaded', init);
    </script>
</body>
</html>