<?php
/**
 * Dashboard de Administração Centralizado - Com suporte a Perfis de Site e Temas de API
 * CINE HAX Play - O novo centro de controle do seu sistema.
 * PROTEGIDO POR AUTENTICAÇÃO
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/ApiManager.php';
require_once __DIR__ . '/includes/AdvancedAnalytics.php';
require_once __DIR__ . '/includes/CronManager.php';
require_once __DIR__ . '/config/SettingsManager.php';
require_once __DIR__ . '/config/EnvironmentConfig.php';
require_once __DIR__ . '/config/UrlConfig.php';
require_once __DIR__ . '/config/TextConfig.php';
require_once __DIR__ . '/config/StyleConfig.php';

// Security: Require authentication
$auth = Auth::getInstance();
$auth->requireAuth();

// Handle logout
if (isset($_GET['logout'])) {
    $auth->logout();
    header('Location: login.php');
    exit;
}

// Inicializa configurações
$env = EnvironmentConfig::getInstance();
$urlConfig = UrlConfig::getInstance();
$textConfig = TextConfig::getInstance();
$styleConfig = StyleConfig::getInstance();

// O ApiManager no dashboard não precisa de um site_key específico, pois gerencia todas as APIs.
$apiManager = new ApiManager('default'); 
$settingsManager = SettingsManager::getInstance();

// Initialize database connection with error handling
$db = null;
$dbAvailable = false;
try {
    $db = DatabaseConfig::getInstance()->getConnection();
    $dbAvailable = true;
} catch (Exception $e) {
    error_log("Dashboard: Database connection failed - " . $e->getMessage());
    $dbAvailable = false;
}

$message = '';
$error = '';
$page = $_GET['page'] ?? 'profiles'; // Página padrão agora é Perfis

// Set Content Security Policy for enhanced security
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com; img-src 'self' data: https:; connect-src 'self'; font-src 'self' https://cdnjs.cloudflare.com;");

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $page === 'analytics') {
    try {
        $analytics = new AdvancedAnalytics();
        $days = $_GET['days'] ?? 30;
        $exportType = $_GET['type'] ?? 'full';
        
        $data = $analytics->exportToCsv($exportType, $days);
        
        if (!empty($data)) {
            $filename = "cinehax_analytics_{$exportType}_" . date('Y-m-d') . ".csv";
            
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-cache, must-revalidate');
            
            $output = fopen('php://output', 'w');
            
            // Write CSV header
            if (!empty($data)) {
                fputcsv($output, array_keys($data[0]));
                
                // Write data
                foreach ($data as $row) {
                    fputcsv($output, $row);
                }
            }
            
            fclose($output);
            exit;
        }
    } catch (Exception $e) {
        error_log("CSV Export error: " . $e->getMessage());
        header('Location: ?page=analytics&error=export_failed');
        exit;
    }
}

// Handle AJAX requests for cron manager
if (isset($_GET['action']) && $page === 'cron_manager') {
    header('Content-Type: application/json');
    try {
        $cronManager = new CronManager();
        
        if ($_GET['action'] === 'get_job' && isset($_GET['id'])) {
            $job = $cronManager->getJob((int)$_GET['id']);
            echo json_encode($job ?: ['error' => 'Job not found']);
            exit;
        }
        
        if ($_GET['action'] === 'get_logs' && isset($_GET['job_id'])) {
            $logs = $cronManager->getJobLogs((int)$_GET['job_id']);
            echo json_encode($logs ?: []);
            exit;
        }
        
        if ($_GET['action'] === 'test_command' && isset($_POST['command'])) {
            $result = $cronManager->testCommand($_POST['command']);
            echo json_encode($result);
            exit;
        }
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        // Check if database is available for operations that require it
        if (!$dbAvailable && in_array($_POST['action'], ['add_profile', 'update_profile', 'delete_profile', 'add_api', 'update_api', 'delete_api', 'add_host', 'update_host', 'delete_host', 'add_user', 'delete_user', 'edit_user'])) {
            throw new Exception("Database connection not available. Please check your configuration.");
        }
        
        switch ($_POST['action']) {
            // Ações de Perfil de Site
            case 'add_profile':
                $multiApiEnabled = isset($_POST['multi_api_enabled']) ? 1 : 0;
                $multiApiVersions = $multiApiEnabled ? ($_POST['multi_api_versions'] ?? []) : [];
                $multiApiThemeColor = $multiApiEnabled ? ($_POST['multi_api_theme_color'] ?? null) : null;
                $multiApiThemeText = $multiApiEnabled ? ($_POST['multi_api_theme_text'] ?? null) : null;
                $stmt = $db->prepare("INSERT INTO tb_site_profiles (profile_key, profile_name, active_apis, active_languages, tmdb_language, text_language, multi_api_enabled, multi_api_versions, multi_api_theme_color, multi_api_theme_text) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['profile_key'], $_POST['profile_name'], 
                    json_encode($_POST['active_apis'] ?? []), 
                    json_encode($_POST['active_languages'] ?? []),
                    $_POST['tmdb_language'], $_POST['text_language'],
                    $multiApiEnabled, json_encode($multiApiVersions),
                    $multiApiThemeColor, $multiApiThemeText
                ]);
                $message = $textConfig->get('success_profile_added');
                break;
            case 'update_profile':
                $multiApiEnabled = isset($_POST['multi_api_enabled']) ? 1 : 0;
                $multiApiVersions = $multiApiEnabled ? ($_POST['multi_api_versions'] ?? []) : [];
                $multiApiThemeColor = $multiApiEnabled ? ($_POST['multi_api_theme_color'] ?? null) : null;
                $multiApiThemeText = $multiApiEnabled ? ($_POST['multi_api_theme_text'] ?? null) : null;
                 $stmt = $db->prepare("UPDATE tb_site_profiles SET profile_name = ?, active_apis = ?, active_languages = ?, tmdb_language = ?, text_language = ?, multi_api_enabled = ?, multi_api_versions = ?, multi_api_theme_color = ?, multi_api_theme_text = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['profile_name'],
                    json_encode($_POST['active_apis'] ?? []),
                    json_encode($_POST['active_languages'] ?? []),
                    $_POST['tmdb_language'], 
                    $_POST['text_language'],
                    $multiApiEnabled, json_encode($multiApiVersions),
                    $multiApiThemeColor, $multiApiThemeText,
                    (int)$_POST['id']
                ]);
                $message = $textConfig->get('success_profile_updated');
                break;
             case 'delete_profile':
                $stmt = $db->prepare("DELETE FROM tb_site_profiles WHERE id = ?");
                $stmt->execute([(int)$_POST['id']]);
                $message = $textConfig->get('success_profile_deleted');
                break;

            // Ações de API
            case 'add_api':
                $apiManager->addApi($_POST);
                $message = $textConfig->get('success_api_added');
                break;
            case 'update_api':
                $apiManager->updateApi((int)$_POST['id'], $_POST);
                $message = $textConfig->get('success_api_updated');
                break;
            case 'toggle_api':
                $apiManager->toggleApi((int)$_POST['id']);
                $message = $textConfig->get('status_active');
                break;
            case 'delete_api':
                $apiManager->deleteApi((int)$_POST['id']);
                $message = $textConfig->get('success_api_deleted');
                break;

            // Ações de Hosts
            case 'add_host':
                $stmt = $db->prepare("INSERT INTO tb_host_mappings (api_host_key, gdplayer_host, is_gdplayer_compatible, url_pattern) VALUES (?, ?, ?, ?)");
                $stmt->execute([$_POST['api_host_key'], $_POST['gdplayer_host'], (int)isset($_POST['is_gdplayer_compatible']), $_POST['url_pattern']]);
                $message = "Mapeamento de host adicionado com sucesso.";
                break;
            case 'update_host':
                $stmt = $db->prepare("UPDATE tb_host_mappings SET api_host_key = ?, gdplayer_host = ?, is_gdplayer_compatible = ?, url_pattern = ? WHERE id = ?");
                $stmt->execute([$_POST['api_host_key'], $_POST['gdplayer_host'], (int)isset($_POST['is_gdplayer_compatible']), $_POST['url_pattern'], (int)$_POST['id']]);
                $message = "Mapeamento de host atualizado com sucesso.";
                break;
            case 'delete_host':
                $stmt = $db->prepare("DELETE FROM tb_host_mappings WHERE id = ?");
                $stmt->execute([(int)$_POST['id']]);
                $message = "Mapeamento de host deletado com sucesso.";
                break;

            // Ações de Pontuação
            case 'update_scoring':
                $stmt = $db->prepare("INSERT INTO tb_scoring_rules (rule_type, rule_key, score) VALUES (:type, :key, :score) ON DUPLICATE KEY UPDATE score = :score");
                foreach ($_POST['scores'] as $type => $rules) {
                    foreach ($rules as $key => $score) {
                        if (trim($score) !== '') {
                             $stmt->execute(['type' => $type, 'key' => $key, 'score' => (int)$score]);
                        }
                    }
                }
                $message = "Regras de pontuação atualizadas com sucesso.";
                break;
            
            // Ações de Configurações
            case 'update_settings':
                $stmt = $db->prepare("INSERT INTO tb_general_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $_POST['settings']['enable_api_fallback'] = isset($_POST['settings']['enable_api_fallback']) ? 1 : 0;
                foreach($_POST['settings'] as $key => $value) {
                    $stmt->execute([$key, $value]);
                }
                $message = $textConfig->get('success_settings_updated');
                break;

            case 'update_texts':
                $lang_code = $_POST['language_code'];
                $stmt = $db->prepare("INSERT INTO tb_player_texts (text_key, text_value, language_code) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE text_value = VALUES(text_value)");
                foreach($_POST['texts'] as $key => $value) {
                    $stmt->execute([$key, $value, $lang_code]);
                }
                $message = $textConfig->get('success_settings_updated') . " ({$lang_code})";
                break;

            case 'add_language':
                $new_lang_code = trim($_POST['new_language_code']);
                $copy_from_lang = $_POST['copy_from_language'] ?? '';
                
                if (empty($new_lang_code)) {
                    $error = "Código do idioma não pode estar vazio.";
                    break;
                }
                
                // Validar formato do código do idioma
                if (!preg_match('/^[a-z]{2}-[A-Z]{2}$/', $new_lang_code)) {
                    $error = "Código do idioma deve seguir o formato: xx-XX (ex: pt-BR, en-US)";
                    break;
                }
                
                // Verificar se já existe
                $stmt = $db->prepare("SELECT COUNT(*) FROM tb_player_texts WHERE language_code = ?");
                $stmt->execute([$new_lang_code]);
                if ($stmt->fetchColumn() > 0) {
                    $error = "Idioma '{$new_lang_code}' já existe.";
                    break;
                }
                
                // Obter textos de um idioma existente para copiar (se especificado)
                $default_texts = [];
                if (!empty($copy_from_lang)) {
                    $stmt = $db->prepare("SELECT text_key, text_value FROM tb_player_texts WHERE language_code = ?");
                    $stmt->execute([$copy_from_lang]);
                    $default_texts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
                } else {
                    // Usar textos padrão em português
                    $default_texts = [
                        'loading_title' => 'Carregando Conteúdo',
                        'loading_subtitle' => 'Preparando a melhor experiência',
                        'loading_complete' => 'Concluído!',
                        'progress_connecting' => 'Conectando...',
                        'progress_processing' => 'Processando dados...',
                        'progress_analyzing' => 'Analisando qualidade...',
                        'error_loading_title' => 'Erro no Carregamento',
                        'error_not_found' => 'Conteúdo não encontrado.'
                    ];
                }
                
                // Inserir textos para o novo idioma
                $stmt = $db->prepare("INSERT INTO tb_player_texts (text_key, text_value, language_code) VALUES (?, ?, ?)");
                foreach ($default_texts as $key => $value) {
                    $stmt->execute([$key, $value, $new_lang_code]);
                }
                
                $message = "Idioma '{$new_lang_code}' adicionado com sucesso!";
                break;

            case 'remove_language':
                $lang_to_remove = $_POST['language_to_remove'] ?? '';
                
                if (empty($lang_to_remove)) {
                    $error = "Nenhum idioma selecionado para remoção.";
                    break;
                }
                
                // Não permitir remover idiomas básicos
                if (in_array($lang_to_remove, ['pt-BR', 'es-ES'])) {
                    $error = "Não é possível remover os idiomas padrão do sistema.";
                    break;
                }
                
                // Verificar se o idioma está em uso em algum perfil
                $stmt = $db->prepare("SELECT COUNT(*) FROM tb_site_profiles WHERE text_language = ?");
                $stmt->execute([$lang_to_remove]);
                if ($stmt->fetchColumn() > 0) {
                    $error = "Não é possível remover o idioma '{$lang_to_remove}' pois está sendo usado por um ou mais perfis.";
                    break;
                }
                
                // Remover textos do idioma
                $stmt = $db->prepare("DELETE FROM tb_player_texts WHERE language_code = ?");
                $stmt->execute([$lang_to_remove]);
                
                $message = "Idioma '{$lang_to_remove}' removido com sucesso!";
                break;
                
            case 'toggle_maintenance':
                require_once __DIR__ . '/includes/MaintenanceMode.php';
                $maintenance = MaintenanceMode::getInstance();
                
                if (isset($_POST['enable_maintenance'])) {
                    $maintenanceMessage = $_POST['maintenance_message'] ?? 'System is under maintenance. Please try again later.';
                    if ($maintenance->enable($maintenanceMessage)) {
                        $message = "Maintenance mode enabled successfully.";
                    } else {
                        $error = "Failed to enable maintenance mode.";
                    }
                } else {
                    if ($maintenance->disable()) {
                        $message = "Maintenance mode disabled successfully.";
                    } else {
                        $error = "Failed to disable maintenance mode.";
                    }
                }
                break;
                
            case 'reset_statistics':
                if (!$dbAvailable) {
                    $error = "Database connection not available for statistics reset.";
                    break;
                }
                
                $resetType = $_POST['reset_type'] ?? 'analytics';
                $confirmReset = isset($_POST['confirm_reset']) && $_POST['confirm_reset'] === 'yes';
                
                if (!$confirmReset) {
                    $error = "Reset confirmation not provided. Statistics reset cancelled for safety.";
                    break;
                }
                
                try {
                    $analytics = new AdvancedAnalytics();
                    $result = $analytics->resetStatistics($resetType);
                    
                    if ($result['success']) {
                        $message = $result['message'];
                    } else {
                        $error = $result['message'];
                    }
                } catch (Exception $e) {
                    $error = "Erro ao resetar estatísticas: " . $e->getMessage();
                }
                break;
                
            case 'get_statistics_counts':
                if (!$dbAvailable) {
                    echo json_encode(['success' => false, 'message' => 'Database not available']);
                    exit;
                }
                
                try {
                    $analytics = new AdvancedAnalytics();
                    $counts = $analytics->getStatisticsCounts();
                    
                    echo json_encode([
                        'success' => true, 
                        'counts' => $counts
                    ]);
                    exit;
                } catch (Exception $e) {
                    echo json_encode([
                        'success' => false, 
                        'message' => $e->getMessage()
                    ]);
                    exit;
                }
                break;
                
            // User Management Actions
            case 'add_user':
                if (!$auth->isAdmin()) {
                    throw new Exception("Acesso negado. Apenas administradores podem gerenciar usuários.");
                }
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                
                // Check if username or email already exists
                $stmt = $db->prepare("SELECT id FROM tb_admin_users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                if ($stmt->fetch()) {
                    throw new Exception("Nome de usuário ou email já existe.");
                }
                
                $stmt = $db->prepare("INSERT INTO tb_admin_users (username, email, password, created_at) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$username, $email, $password]);
                $message = "Usuário adicionado com sucesso!";
                break;
                
            case 'delete_user':
                if (!$auth->isAdmin()) {
                    throw new Exception("Acesso negado. Apenas administradores podem gerenciar usuários.");
                }
                $user_id = (int)$_POST['user_id'];
                
                // Prevent deleting self
                if ($user_id === $auth->getCurrentUserId()) {
                    throw new Exception("Você não pode deletar sua própria conta.");
                }
                
                $stmt = $db->prepare("DELETE FROM tb_admin_users WHERE id = ?");
                $stmt->execute([$user_id]);
                $message = "Usuário removido com sucesso!";
                break;
                
            case 'edit_user':
                if (!$auth->isAdmin()) {
                    throw new Exception("Acesso negado. Apenas administradores podem gerenciar usuários.");
                }
                $user_id = (int)$_POST['user_id'];
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                
                // Check if username or email already exists for other users
                $stmt = $db->prepare("SELECT id FROM tb_admin_users WHERE (username = ? OR email = ?) AND id != ?");
                $stmt->execute([$username, $email, $user_id]);
                if ($stmt->fetch()) {
                    throw new Exception("Nome de usuário ou email já existe para outro usuário.");
                }
                
                if (!empty($_POST['password'])) {
                    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $stmt = $db->prepare("UPDATE tb_admin_users SET username = ?, email = ?, password = ? WHERE id = ?");
                    $stmt->execute([$username, $email, $password, $user_id]);
                } else {
                    $stmt = $db->prepare("UPDATE tb_admin_users SET username = ?, email = ? WHERE id = ?");
                    $stmt->execute([$username, $email, $user_id]);
                }
                $message = "Usuário atualizado com sucesso!";
                break;

            // Ações de Cron Jobs
            case 'add_cron':
                $cronManager = new CronManager();
                $cronManager->addJob($_POST);
                $message = "Tarefa agendada adicionada com sucesso!";
                break;
            case 'update_cron':
                $cronManager = new CronManager();
                $cronManager->updateJob((int)$_POST['id'], $_POST);
                $message = "Tarefa agendada atualizada com sucesso!";
                break;
            case 'delete_cron':
                $cronManager = new CronManager();
                $cronManager->deleteJob((int)$_POST['id']);
                $message = "Tarefa agendada deletada com sucesso!";
                break;
            case 'toggle_cron':
                $cronManager = new CronManager();
                $cronManager->toggleJob((int)$_POST['id']);
                $message = "Status da tarefa alternado com sucesso!";
                break;
            case 'run_cron':
                $cronManager = new CronManager();
                $result = $cronManager->runJob((int)$_POST['id']);
                if ($result['success']) {
                    $message = "✅ Tarefa executada com sucesso! Tempo: {$result['execution_time']}ms\n\n";
                    if (!empty($result['output'])) {
                        $message .= "📄 Saída do comando:\n" . htmlspecialchars($result['output']);
                    }
                    if (!empty($result['error'])) {
                        $message .= "\n\n⚠️ Avisos/Erros:\n" . htmlspecialchars($result['error']);
                    }
                } else {
                    $error = "❌ Erro na execução: " . ($result['error'] ?? 'Erro desconhecido');
                    if (!empty($result['output'])) {
                        $error .= "\n\n📄 Saída parcial:\n" . htmlspecialchars($result['output']);
                    }
                }
                break;
        }
        $settingsManager->loadAllSettings();
    } catch (Exception $e) {
        $error = "Ocorreu um erro: " . $e->getMessage();
    }
}

// Carregar dados para a página
$site_profiles = [];
$host_mappings = [];
$apis = [];
$scoring_rules = [];
$general_settings = [];
$all_player_texts = [];

// Load data with error handling
if ($dbAvailable) {
    try {
        $site_profiles = $db->query("SELECT * FROM tb_site_profiles ORDER BY profile_name ASC")->fetchAll(PDO::FETCH_ASSOC);
        $host_mappings = $db->query("SELECT * FROM tb_host_mappings ORDER BY api_host_key ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Dashboard: Failed to load data from database - " . $e->getMessage());
        $error = "Database connection issue. Some features may not be available.";
    }
}

// These should work even without database connection
try {
    $apis = $settingsManager->getApiConfigs(); // Traz todas, a filtragem é no formulário
    $scoring_rules = $settingsManager->getScoringRules();
    $general_settings = $settingsManager->getAllGeneralSettings();
    $all_player_texts = $settingsManager->getAllPlayerTextsByLanguage();
} catch (Exception $e) {
    error_log("Dashboard: Failed to load settings - " . $e->getMessage());
    if (empty($error)) {
        $error = "Configuration loading issue. Please check your setup.";
    }
}

$text_languages = array_keys($all_player_texts);
if (empty($text_languages)) {
    $text_languages = ['pt-BR']; // Fallback
}
$current_text_lang = $_GET['text_lang'] ?? ($text_languages[0]);
$player_texts = $all_player_texts[$current_text_lang] ?? $settingsManager->getDefaultPlayerTexts();

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $textConfig->get('dashboard_title') ?></title>
    <script src="<?= $urlConfig->get('cdn.tailwind_css') ?>"></script>
    <link href="<?= $urlConfig->get('cdn.fontawesome_css') ?>" rel="stylesheet">
    <style>
        <?= $styleConfig->generateCSS('dashboard') ?>
        
        :root { 
            --main-bg: <?= $styleConfig->get('dashboard.main_background') ?>; 
            --sidebar-bg: <?= $styleConfig->get('dashboard.sidebar_background') ?>; 
            --sidebar-text: <?= $styleConfig->get('dashboard.sidebar_text') ?>; 
            --sidebar-hover: <?= $styleConfig->get('dashboard.sidebar_hover') ?>; 
            --header-bg: <?= $styleConfig->get('dashboard.header_background') ?>; 
            --card-bg: white;
            --text-primary: #1a202c;
            --text-secondary: #4a5568;
            --border-color: #e2e8f0;
        }
        
        [data-theme="dark"] {
            --main-bg: linear-gradient(135deg, #1a202c 0%, #2d3748 100%);
            --sidebar-bg: #1a202c;
            --sidebar-text: #e2e8f0;
            --sidebar-hover: rgba(237, 242, 247, 0.1);
            --header-bg: #2d3748;
            --card-bg: #2d3748;
            --text-primary: #e2e8f0;
            --text-secondary: #a0aec0;
            --border-color: #4a5568;
        }
        
        body { 
            background: var(--main-bg); 
            font-family: <?= $styleConfig->get('typography.font_family') ?>; 
            color: var(--text-primary);
            transition: all 0.3s ease;
        }
        
        .bg-white {
            background-color: var(--card-bg) !important;
        }
        
        .text-gray-800, .text-gray-900 {
            color: var(--text-primary) !important;
        }
        
        .text-gray-600, .text-gray-700 {
            color: var(--text-secondary) !important;
        }
        
        .border-gray-200, .border-gray-300 {
            border-color: var(--border-color) !important;
        }
        
        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            background: var(--card-bg);
            border: 2px solid var(--border-color);
            border-radius: 50px;
            padding: 8px 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .theme-toggle:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }
        
        .sidebar { transition: transform <?= $styleConfig->get('animation.transition_duration') ?> ease-in-out; }
        .sidebar-link { 
            transition: all 0.2s ease; 
            border-left: 3px solid transparent; 
        }
        .sidebar-link:hover { 
            background-color: var(--sidebar-hover); 
            border-left-color: <?= $styleConfig->get('colors.primary') ?>; 
        }
        .sidebar-link.active { 
            background-color: <?= $styleConfig->get('dashboard.sidebar_hover') ?>; 
            border-left-color: <?= $styleConfig->get('colors.primary') ?>; 
            color: #ffffff; 
        }
        .modal { display: none; }
        .modal.flex { display: flex; }
    </style>
    <link href="<?= $urlConfig->get('cdn.google_fonts') ?>?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="flex h-screen">

    <!-- Dark Theme Toggle -->
    <div class="theme-toggle" onclick="toggleTheme()" title="Toggle Dark Theme">
        <i id="theme-icon" class="fas fa-moon"></i>
    </div>

    <aside class="sidebar bg-sidebar-bg text-sidebar-text w-64 space-y-6 py-7 px-2 absolute inset-y-0 left-0 transform -translate-x-full md:relative md:translate-x-0">
        <a href="?page=profiles" class="text-white flex items-center space-x-2 px-4">
            <i class="fas fa-play-circle fa-2x"></i>
            <span class="text-2xl font-extrabold"><?= $textConfig->get('site_title') ?></span>
        </a>
        <nav>
            <a href="?page=profiles" class="sidebar-link block py-2.5 px-4 rounded <?= $page === 'profiles' ? 'active' : '' ?>"><i class="fas fa-sitemap fa-fw mr-2"></i><?= $textConfig->get('nav_profiles') ?></a>
            <a href="?page=apis" class="sidebar-link block py-2.5 px-4 rounded <?= $page === 'apis' ? 'active' : '' ?>"><i class="fas fa-cogs fa-fw mr-2"></i><?= $textConfig->get('nav_apis') ?></a>
            <a href="?page=hosts" class="sidebar-link block py-2.5 px-4 rounded <?= $page === 'hosts' ? 'active' : '' ?>"><i class="fas fa-server fa-fw mr-2"></i><?= $textConfig->get('nav_hosts') ?></a>
            <a href="?page=scoring" class="sidebar-link block py-2.5 px-4 rounded <?= $page === 'scoring' ? 'active' : '' ?>"><i class="fas fa-star-half-alt fa-fw mr-2"></i><?= $textConfig->get('nav_scoring') ?></a>
            <a href="?page=users" class="sidebar-link block py-2.5 px-4 rounded <?= $page === 'users' ? 'active' : '' ?>"><i class="fas fa-users fa-fw mr-2"></i>Gerenciar Usuários</a>
            <a href="?page=analytics" class="sidebar-link block py-2.5 px-4 rounded <?= $page === 'analytics' ? 'active' : '' ?>"><i class="fas fa-chart-bar fa-fw mr-2"></i>Analytics</a>
            <a href="?page=cron_manager" class="sidebar-link block py-2.5 px-4 rounded <?= $page === 'cron_manager' ? 'active' : '' ?>"><i class="fas fa-clock fa-fw mr-2"></i>Cron Jobs</a>
            <a href="?page=settings" class="sidebar-link block py-2.5 px-4 rounded <?= $page === 'settings' ? 'active' : '' ?>"><i class="fas fa-tools fa-fw mr-2"></i><?= $textConfig->get('nav_settings') ?></a>
            <a href="?page=documentation" class="sidebar-link block py-2.5 px-4 rounded <?= $page === 'documentation' ? 'active' : '' ?>"><i class="fas fa-book fa-fw mr-2"></i><?= $textConfig->get('nav_documentation') ?></a>
            
            <!-- Utilities Section -->
            <?php if (file_exists(__DIR__ . '/utils/test_enhanced_logging.php') || file_exists(__DIR__ . '/utils/test_implementation.php') || file_exists(__DIR__ . '/utils/demo_error_enhancement.php')): ?>
                <div class="border-t border-gray-600 my-3 mx-4"></div>
                <div class="px-4 py-2">
                    <h3 class="text-xs uppercase tracking-wider text-gray-400 font-semibold">Utilitários</h3>
                </div>
                <?php if (file_exists(__DIR__ . '/utils/test_enhanced_logging.php')): ?>
                    <a href="utils/test_enhanced_logging.php" target="_blank" class="sidebar-link block py-2 px-4 rounded text-sm"><i class="fas fa-bug fa-fw mr-2"></i>Test Logging</a>
                <?php endif; ?>
                <?php if (file_exists(__DIR__ . '/utils/test_implementation.php')): ?>
                    <a href="utils/test_implementation.php" target="_blank" class="sidebar-link block py-2 px-4 rounded text-sm"><i class="fas fa-vial fa-fw mr-2"></i>Test Implementation</a>
                <?php endif; ?>
                <?php if (file_exists(__DIR__ . '/utils/demo_error_enhancement.php')): ?>
                    <a href="utils/demo_error_enhancement.php" target="_blank" class="sidebar-link block py-2 px-4 rounded text-sm"><i class="fas fa-exclamation-circle fa-fw mr-2"></i>Error Demo</a>
                <?php endif; ?>
                <?php if (file_exists(__DIR__ . '/utils/config-validator.php')): ?>
                    <a href="utils/config-validator.php" target="_blank" class="sidebar-link block py-2 px-4 rounded text-sm"><i class="fas fa-check-circle fa-fw mr-2"></i>Config Validator</a>
                <?php endif; ?>
                <?php if (file_exists(__DIR__ . '/utils/gradient-generator.php')): ?>
                    <a href="utils/gradient-generator.php" target="_blank" class="sidebar-link block py-2 px-4 rounded text-sm"><i class="fas fa-palette fa-fw mr-2"></i>Gerador de Gradientes</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
        <div class="absolute bottom-5 left-0 w-full px-4">
             <a href="play4.php/embed/movie/550?site=<?= htmlspecialchars($general_settings['default_site_profile'] ?? 'default') ?>" target="_blank" class="sidebar-link block text-center py-2.5 px-4 rounded"><i class="fas fa-external-link-alt fa-fw mr-2"></i><?= $textConfig->get('btn_test_player') ?></a>
        </div>
    </aside>

    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="bg-header-bg shadow-sm p-4 flex justify-between items-center">
             <h1 class="text-2xl font-bold text-gray-800">
                <?php
                    if ($page === 'profiles') echo $textConfig->get('nav_profiles');
                    elseif ($page === 'apis') echo $textConfig->get('nav_apis');
                    elseif ($page === 'hosts') echo $textConfig->get('nav_hosts');
                    elseif ($page === 'scoring') echo $textConfig->get('nav_scoring');
                    elseif ($page === 'analytics') echo 'Analytics & Statistics';
                    elseif ($page === 'users') echo 'Gerenciar Usuários';
                    elseif ($page === 'cron_manager') echo 'Gerenciador de Cron Jobs';
                    elseif ($page === 'settings') echo $textConfig->get('nav_settings');
                    elseif ($page === 'documentation') echo $textConfig->get('nav_documentation');
                ?>
             </h1>
             <div class="flex items-center space-x-4">
                 <?php $currentUser = $auth->getCurrentUser(); ?>
                 <span class="text-sm text-gray-600">
                     <i class="fas fa-user mr-1"></i>
                     Welcome, <?= htmlspecialchars($currentUser['username']) ?>
                 </span>
                 <a href="debug.php?tmdb=550&type=movie&debug=1&site=<?= htmlspecialchars($general_settings['default_site_profile'] ?? 'default') ?>" target="_blank" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg transition duration-300"><i class="fas fa-bug mr-2"></i> <?= $textConfig->get('btn_debug_mode') ?></a>
                 <a href="?logout=1" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg transition duration-300" title="Logout"><i class="fas fa-sign-out-alt mr-2"></i>Logout</a>
             </div>
        </header>
        
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-main-bg p-6">
            <?php if ($message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert"><pre class="whitespace-pre-wrap font-sans"><?= $message ?></pre></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4" role="alert"><pre class="whitespace-pre-wrap font-sans"><?= $error ?></pre></div>
            <?php endif; ?>

            <?php
            if ($page === 'profiles') render_profiles_partial($site_profiles, $apis, $text_languages);
            elseif ($page === 'apis') render_apis_partial($apis);
            elseif ($page === 'hosts') render_hosts_partial($host_mappings);
            elseif ($page === 'scoring') render_scoring_partial($scoring_rules);
            elseif ($page === 'users') render_users_partial($db);
            elseif ($page === 'analytics') render_analytics_partial($db, $dbAvailable);
            elseif ($page === 'cron_manager') render_cron_manager_partial($db);
            elseif ($page === 'settings') render_settings_partial($general_settings, $player_texts, $text_languages, $current_text_lang);
            elseif ($page === 'documentation') include __DIR__ . '/documentation.php';
            ?>
        </main>
    </div>
    
<script>
    function openModal(id) { document.getElementById(id).style.display = 'flex'; }
    function closeModal(id) { document.getElementById(id).style.display = 'none'; }
    
    function toggleExportMenu() {
        const menu = document.getElementById('exportMenu');
        menu.classList.toggle('hidden');
    }
    
    // Close export menu when clicking outside
    document.addEventListener('click', function(event) {
        const button = event.target.closest('button');
        const menu = document.getElementById('exportMenu');
        if (menu && !button?.onclick?.toString().includes('toggleExportMenu')) {
            menu.classList.add('hidden');
        }
    });

    function openEditApiModal(api) {
        const form = document.getElementById('editApiForm');
        Object.keys(api).forEach(key => { if(form[key]) form[key].value = api[key] || ''; });
        openModal('editApiModal');
    }
    
    function openEditHostModal(host) {
        const form = document.getElementById('editHostForm');
        Object.keys(host).forEach(key => { if(form[key]) form[key].value = host[key] || ''; });
        form.is_gdplayer_compatible.checked = parseInt(host.is_gdplayer_compatible, 10) === 1;
        openModal('editHostModal');
    }
    
    function openEditProfileModal(profile) {
        const form = document.getElementById('editProfileForm');
        form.id.value = profile.id;
        form.profile_key.value = profile.profile_key;
        form.profile_name.value = profile.profile_name;
        form.tmdb_language.value = profile.tmdb_language;
        form.text_language.value = profile.text_language;

        const activeApis = JSON.parse(profile.active_apis || '[]');
        form.querySelectorAll('input[name="active_apis[]"]').forEach(checkbox => {
            checkbox.checked = activeApis.includes(checkbox.value);
        });
        
        const activeLangs = JSON.parse(profile.active_languages || '[]');
        form.querySelectorAll('input[name="active_languages[]"]').forEach(checkbox => {
            checkbox.checked = activeLangs.includes(checkbox.value);
        });

        // Handle multi-API settings
        const multiApiEnabled = profile.multi_api_enabled == 1;
        const editMultiApiCheckbox = document.getElementById('edit_multi_api_enabled');
        editMultiApiCheckbox.checked = multiApiEnabled;
        
        const editOptionsDiv = document.getElementById('edit_multi_api_options');
        if (multiApiEnabled) {
            editOptionsDiv.classList.remove('hidden');
            const multiApiVersions = JSON.parse(profile.multi_api_versions || '[]');
            form.querySelectorAll('input[name="multi_api_versions[]"]').forEach(checkbox => {
                checkbox.checked = multiApiVersions.includes(checkbox.value);
            });
            // Populate theme fields
            form.querySelector('input[name="multi_api_theme_color"]').value = profile.multi_api_theme_color || '';
            form.querySelector('input[name="multi_api_theme_text"]').value = profile.multi_api_theme_text || '';
        } else {
            editOptionsDiv.classList.add('hidden');
        }

        openModal('editProfileModal');
    }
    
    // Reset Statistics Modal Functions
    function openResetStatisticsModal() {
        // Load current statistics counts
        loadStatisticsCounts();
        openModal('resetStatisticsModal');
    }
    
    function closeResetStatisticsModal() {
        closeModal('resetStatisticsModal');
    }
    
    function loadStatisticsCounts() {
        const countsDisplay = document.getElementById('countsDisplay');
        countsDisplay.innerHTML = 'Carregando contagens...';
        
        // Use fetch to get statistics counts
        fetch('?page=analytics&action=get_statistics_counts', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=get_statistics_counts'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const counts = data.counts;
                let html = '<div class="grid grid-cols-2 gap-2 text-sm">';
                html += `<div>📊 Analytics logs: <strong>${counts.analytics_logs}</strong></div>`;
                html += `<div>🎬 Dados de vídeos: <strong>${counts.video_data}</strong></div>`;
                html += `<div>📹 Vídeos: <strong>${counts.videos}</strong></div>`;
                html += `<div>❌ Logs de erro: <strong>${counts.error_logs}</strong></div>`;
                
                if (counts.date_range && counts.date_range.oldest && counts.date_range.newest) {
                    html += `<div class="col-span-2 mt-2 pt-2 border-t">`;
                    html += `📅 Período: ${counts.date_range.oldest} até ${counts.date_range.newest}`;
                    html += `</div>`;
                }
                
                html += '</div>';
                countsDisplay.innerHTML = html;
            } else {
                countsDisplay.innerHTML = '<div class="text-red-600">Erro ao carregar contagens</div>';
            }
        })
        .catch(error => {
            console.error('Error loading statistics counts:', error);
            countsDisplay.innerHTML = '<div class="text-red-600">Erro ao carregar contagens</div>';
        });
    }

    // Error analysis expandable functions
    function toggleErrorDetails(index) {
        const preview = document.getElementById('error-preview-' + index);
        const full = document.getElementById('error-full-' + index);
        
        preview.classList.toggle('hidden');
        full.classList.toggle('hidden');
    }

    function toggleErrorJson(index) {
        const jsonDiv = document.getElementById('error-json-' + index);
        jsonDiv.classList.toggle('hidden');
    }

    function loadMoreErrors() {
        // This would ideally make an AJAX call to load more errors
        // For now, we'll just hide the button and show a message
        event.target.style.display = 'none';
        const parent = event.target.parentElement;
        parent.innerHTML = '<p class="text-gray-500 text-sm">Use os filtros de período para ver mais erros específicos</p>';
    }
    
    // Multi-API toggle functions
    function toggleMultiApiOptions(checkbox) {
        const optionsDiv = document.getElementById('multi_api_options');
        if (checkbox.checked) {
            optionsDiv.classList.remove('hidden');
        } else {
            optionsDiv.classList.add('hidden');
            // Uncheck all multi-api version checkboxes
            const versionCheckboxes = optionsDiv.querySelectorAll('input[name="multi_api_versions[]"]');
            versionCheckboxes.forEach(cb => cb.checked = false);
        }
    }
    
    function toggleEditMultiApiOptions(checkbox) {
        const optionsDiv = document.getElementById('edit_multi_api_options');
        if (checkbox.checked) {
            optionsDiv.classList.remove('hidden');
        } else {
            optionsDiv.classList.add('hidden');
            // Uncheck all multi-api version checkboxes
            const versionCheckboxes = optionsDiv.querySelectorAll('input[name="multi_api_versions[]"]');
            versionCheckboxes.forEach(cb => cb.checked = false);
        }
    }
    
    // Dark Theme Toggle
    function toggleTheme() {
        const body = document.body;
        const themeIcon = document.getElementById('theme-icon');
        const currentTheme = body.getAttribute('data-theme');
        
        if (currentTheme === 'dark') {
            body.removeAttribute('data-theme');
            themeIcon.className = 'fas fa-moon';
            localStorage.setItem('theme', 'light');
        } else {
            body.setAttribute('data-theme', 'dark');
            themeIcon.className = 'fas fa-sun';
            localStorage.setItem('theme', 'dark');
        }
    }
    
    // Load saved theme
    document.addEventListener('DOMContentLoaded', function() {
        const savedTheme = localStorage.getItem('theme');
        const themeIcon = document.getElementById('theme-icon');
        
        if (savedTheme === 'dark') {
            document.body.setAttribute('data-theme', 'dark');
            themeIcon.className = 'fas fa-sun';
        } else {
            themeIcon.className = 'fas fa-moon';
        }
    });
</script>
</body>
</html>

<?php
function render_profiles_partial($profiles, $apis, $text_languages) { 
    $available_languages = ['portugues', 'latino', 'español', 'subtitulado', 'ingles', 'japones'];
    ?>
    <div class="mb-6"><button onclick="openModal('addProfileModal')" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg"><i class="fas fa-plus mr-2"></i> Adicionar Novo Perfil</button></div>
    <div class="bg-white shadow-md rounded-lg overflow-x-auto"><table class="min-w-full">
        <thead><tr class="border-b-2 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase">
            <th class="px-5 py-3">Nome do Perfil</th><th class="px-5 py-3">Chave (para URL)</th><th class="px-5 py-3">APIs Ativas</th><th class="px-5 py-3">Multi-API</th><th class="px-5 py-3">Idiomas</th><th class="px-5 py-3">Ações</th>
        </tr></thead><tbody>
        <?php foreach ($profiles as $profile): 
            $multiApiEnabled = $profile['multi_api_enabled'] ?? 0;
            $multiApiVersions = json_decode($profile['multi_api_versions'] ?? '[]', true) ?: [];
        ?>
        <tr class="border-b hover:bg-gray-50">
            <td class="px-5 py-4 text-sm text-gray-900 font-bold"><?= htmlspecialchars($profile['profile_name']) ?></td>
            <td class="px-5 py-4 text-sm text-gray-700 font-mono">?site=<?= htmlspecialchars($profile['profile_key']) ?></td>
            <td class="px-5 py-4 text-sm text-gray-700"><?= count(json_decode($profile['active_apis'] ?: '[]')) ?></td>
            <td class="px-5 py-4 text-sm text-gray-700">
                <?php if ($multiApiEnabled): ?>
                    <span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs font-medium">
                        Ativo (<?= count($multiApiVersions) ?> APIs)
                    </span>
                <?php else: ?>
                    <span class="bg-gray-100 text-gray-800 px-2 py-1 rounded-full text-xs font-medium">Desativado</span>
                <?php endif; ?>
            </td>
            <td class="px-5 py-4 text-sm text-gray-700"><?= implode(', ', json_decode($profile['active_languages'] ?: '[]')) ?></td>
            <td class="px-5 py-4 text-sm"><div class="flex items-center space-x-3">
                <button onclick='openEditProfileModal(<?= json_encode($profile) ?>)' class="text-gray-600 hover:text-gray-900" title="Editar"><i class="fas fa-pencil-alt fa-lg"></i></button>
                <form method="POST" class="inline" onsubmit="return confirm('Tem certeza?');"><input type="hidden" name="action" value="delete_profile"><input type="hidden" name="id" value="<?= $profile['id'] ?>"><button type="submit" class="text-red-500 hover:text-red-700" title="Deletar"><i class="fas fa-trash-alt fa-lg"></i></button></form>
            </div></td></tr>
        <?php endforeach; ?>
    </tbody></table></div>
    <?php render_profile_modals($apis, $available_languages, $text_languages); ?>
<?php }

function render_apis_partial($apis) { ?>
    <div class="mb-6"><button onclick="openModal('addApiModal')" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg"><i class="fas fa-plus mr-2"></i> Adicionar Nova API</button></div>
    <div class="bg-white shadow-md rounded-lg overflow-x-auto"><table class="min-w-full">
        <thead><tr class="border-b-2 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase">
            <th class="px-5 py-3">Status</th><th class="px-5 py-3">Versão</th><th class="px-5 py-3">Nome</th><th class="px-5 py-3">Prioridade</th><th class="px-5 py-3">Tema</th><th class="px-5 py-3">Ações</th>
        </tr></thead><tbody>
        <?php foreach ($apis as $api): ?>
            <tr class="border-b hover:bg-gray-50">
                <td class="px-5 py-4"><span class="relative inline-block px-3 py-1 font-semibold leading-tight <?= $api['is_active'] ? 'text-green-900' : 'text-red-900' ?>"><span aria-hidden class="absolute inset-0 <?= $api['is_active'] ? 'bg-green-200' : 'bg-red-200' ?> opacity-50 rounded-full"></span><span class="relative"><?= $api['is_active'] ? 'Ativa' : 'Inativa' ?></span></span></td>
                <td class="px-5 py-4 text-sm text-gray-900 font-bold"><?= htmlspecialchars($api['version']) ?></td>
                <td class="px-5 py-4 text-sm text-gray-700"><?= htmlspecialchars($api['name']) ?></td>
                <td class="px-5 py-4 text-sm text-gray-700"><?= $api['priority'] ?></td>
                 <td class="px-5 py-4 text-sm text-gray-700"><span class="px-2 py-1 rounded" style="background: <?= htmlspecialchars($api['theme_color'] ?? '#ccc') ?>; color: white; text-shadow: 1px 1px 2px black;"><?= htmlspecialchars($api['theme_text'] ?? 'Padrão') ?></span></td>
                <td class="px-5 py-4 text-sm"><div class="flex items-center space-x-3">
                    <form method="POST" class="inline"><input type="hidden" name="action" value="toggle_api"><input type="hidden" name="id" value="<?= $api['id'] ?>"><button type="submit" class="text-gray-600 hover:text-gray-900" title="<?= $api['is_active'] ? 'Desativar' : 'Ativar' ?>"><i class="fas fa-<?= $api['is_active'] ? 'toggle-on' : 'toggle-off' ?> fa-lg"></i></button></form>
                    <button onclick='openEditApiModal(<?= json_encode($api) ?>)' class="text-gray-600 hover:text-gray-900" title="Editar"><i class="fas fa-pencil-alt fa-lg"></i></button>
                    <form method="POST" class="inline" onsubmit="return confirm('Tem certeza?');"><input type="hidden" name="action" value="delete_api"><input type="hidden" name="id" value="<?= $api['id'] ?>"><button type="submit" class="text-red-500 hover:text-red-700" title="Deletar"><i class="fas fa-trash-alt fa-lg"></i></button></form>
                </div></td></tr>
        <?php endforeach; ?>
    </tbody></table></div>
    <?php render_api_modals(); ?>
<?php }

function render_hosts_partial($host_mappings) { ?>
    <div class="mb-6"><button onclick="openModal('addHostModal')" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg"><i class="fas fa-plus mr-2"></i> Adicionar Host</button></div>
    <div class="bg-white shadow-md rounded-lg overflow-x-auto"><table class="min-w-full">
        <thead><tr class="border-b-2 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase">
            <th class="px-5 py-3">Chave da API</th><th class="px-5 py-3">Host GDPlayer</th><th class="px-5 py-3">Compatível</th><th class="px-5 py-3">Padrão URL</th><th class="px-5 py-3">Ações</th>
        </tr></thead><tbody>
        <?php foreach ($host_mappings as $host): ?>
        <tr class="border-b hover:bg-gray-50">
            <td class="px-5 py-4 text-sm text-gray-900 font-mono"><?= htmlspecialchars($host['api_host_key']) ?></td>
            <td class="px-5 py-4 text-sm text-gray-700 font-mono"><?= htmlspecialchars($host['gdplayer_host']) ?></td>
            <td class="px-5 py-4 text-sm"><?= $host['is_gdplayer_compatible'] ? '<i class="fas fa-check-circle text-green-500"></i>' : '<i class="fas fa-times-circle text-red-500"></i>' ?></td>
            <td class="px-5 py-4 text-sm text-gray-700 truncate" title="<?= htmlspecialchars($host['url_pattern']) ?>"><?= htmlspecialchars($host['url_pattern'] ?: 'N/A') ?></td>
            <td class="px-5 py-4 text-sm"><div class="flex items-center space-x-3">
                <button onclick='openEditHostModal(<?= json_encode($host) ?>)' class="text-gray-600 hover:text-gray-900" title="Editar"><i class="fas fa-pencil-alt fa-lg"></i></button>
                <form method="POST" class="inline" onsubmit="return confirm('Tem certeza?');"><input type="hidden" name="action" value="delete_host"><input type="hidden" name="id" value="<?= $host['id'] ?>"><button type="submit" class="text-red-500 hover:text-red-700" title="Deletar"><i class="fas fa-trash-alt fa-lg"></i></button></form>
            </div></td></tr>
        <?php endforeach; ?>
    </tbody></table></div>
    <?php render_host_modals(); ?>
<?php }

function render_scoring_partial($scoring_rules) { ?>
    <form method="POST"><input type="hidden" name="action" value="update_scoring">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <?php foreach ($scoring_rules as $type => $rules): ?>
            <?php if ($type === 'keyword') continue; // Skip keyword scoring as it's been removed ?>
        <div class="bg-white shadow-md rounded-lg p-6"><h3 class="text-xl font-bold mb-4 capitalize text-gray-700"><?= str_replace('_', ' ', $type) ?></h3><div class="space-y-3">
            <?php foreach ($rules as $key => $score): ?>
                <div class="flex items-center"><label class="w-1/3 text-sm font-medium text-gray-600" for="score_<?= $type ?>_<?= $key ?>"><?= htmlspecialchars($key) ?></label><input type="number" id="score_<?= $type ?>_<?= $key ?>" name="scores[<?= $type ?>][<?= $key ?>]" value="<?= $score ?>" class="w-2/3 p-2 border rounded-md"></div>
            <?php endforeach; ?>
        </div></div>
        <?php endforeach; ?>
    </div>
    <div class="mt-6 text-right"><button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-6 rounded-lg"><i class="fas fa-save mr-2"></i> Salvar Pontuações</button></div>
    </form>
    <div class="mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
        <p class="text-sm text-yellow-800"><i class="fas fa-info-circle mr-2"></i><strong>Nota:</strong> O sistema de pontuação por palavras-chave foi removido conforme solicitado. Apenas pontuações de API e servidor são utilizadas agora.</p>
    </div>
<?php }

function render_settings_partial($settings, $texts, $text_languages, $current_text_lang) { ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white shadow-md rounded-lg p-6"><h3 class="text-xl font-bold mb-4 text-gray-700">Configurações Gerais</h3>
            <form method="POST"><input type="hidden" name="action" value="update_settings"><div class="space-y-4">
                <div>
                    <label for="default_site_profile" class="text-sm font-medium text-gray-600">Perfil Padrão</label>
                    <input type="text" id="default_site_profile" name="settings[default_site_profile]" value="<?= htmlspecialchars($settings['default_site_profile'] ?? 'default') ?>" class="mt-1 w-full p-2 border rounded-md">
                    <p class="text-xs text-gray-500 mt-1">Chave do perfil a ser usado se nenhum <code>?site=...</code> for especificado.</p>
                </div>
                 <div class="flex items-center justify-between"><span class="text-gray-600">Ativar Fallback de APIs</span>
                    <label class="relative inline-flex items-center cursor-pointer"><input type="checkbox" name="settings[enable_api_fallback]" value="1" class="sr-only peer" <?= !empty($settings['enable_api_fallback']) ? 'checked' : '' ?>><div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div></label>
                </div>
            </div><div class="mt-6 text-right"><button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg">Salvar Configurações</button></div></form>
        </div>
        
        <!-- Maintenance Mode Section -->
        <div class="bg-white shadow-md rounded-lg p-6">
            <h3 class="text-xl font-bold mb-4 text-gray-700"><i class="fas fa-tools mr-2"></i>Modo Manutenção</h3>
            <?php 
                require_once __DIR__ . '/includes/MaintenanceMode.php';
                $maintenance = MaintenanceMode::getInstance();
                $isMaintenanceEnabled = $maintenance->isEnabled();
                $maintenanceMessage = $maintenance->getMessage();
            ?>
            
            <div class="mb-4 p-3 rounded <?= $isMaintenanceEnabled ? 'bg-yellow-100 border border-yellow-400 text-yellow-700' : 'bg-green-100 border border-green-400 text-green-700' ?>">
                <p class="font-medium">
                    Status: <?= $isMaintenanceEnabled ? 'ATIVO' : 'INATIVO' ?>
                </p>
                <?php if ($isMaintenanceEnabled): ?>
                    <p class="text-sm mt-1">Sistema em modo manutenção. Apenas administradores podem acessar.</p>
                <?php endif; ?>
            </div>
            
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="toggle_maintenance">
                
                <div>
                    <label for="maintenance_message" class="block text-sm font-medium text-gray-600 mb-1">Mensagem de Manutenção</label>
                    <textarea id="maintenance_message" name="maintenance_message" rows="3" 
                              class="w-full p-2 border rounded-md text-sm"
                              placeholder="Digite a mensagem que será exibida aos usuários..."><?= htmlspecialchars($maintenanceMessage) ?></textarea>
                </div>
                
                <div class="flex items-center space-x-4">
                    <?php if ($isMaintenanceEnabled): ?>
                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg">
                            <i class="fas fa-play mr-2"></i>Desativar Manutenção
                        </button>
                    <?php else: ?>
                        <button type="submit" name="enable_maintenance" value="1" class="bg-yellow-600 hover:bg-yellow-700 text-white font-bold py-2 px-4 rounded-lg">
                            <i class="fas fa-pause mr-2"></i>Ativar Manutenção
                        </button>
                    <?php endif; ?>
                </div>
                
                <div class="text-xs text-gray-500">
                    <p><strong>Nota:</strong> Administradores logados não são afetados pelo modo manutenção.</p>
                </div>
            </form>
        </div>
        <div class="bg-white shadow-md rounded-lg p-6 row-span-2"><h3 class="text-xl font-bold mb-4 text-gray-700">Textos do Player</h3>
            
            <!-- Language Management Section -->
            <div class="mb-6 p-4 bg-gray-50 rounded-lg border">
                <h4 class="text-lg font-semibold mb-3 text-gray-700">Gerenciar Idiomas</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Add Language Form -->
                    <div>
                        <h5 class="font-medium mb-2 text-gray-600">Adicionar Novo Idioma</h5>
                        <form method="POST" class="space-y-2">
                            <input type="hidden" name="action" value="add_language">
                            <div>
                                <input type="text" name="new_language_code" placeholder="Código (ex: en-US, fr-FR)" 
                                       pattern="[a-z]{2}-[A-Z]{2}" title="Formato: xx-XX (ex: en-US)" 
                                       class="w-full p-2 text-sm border rounded" required>
                            </div>
                            <div>
                                <select name="copy_from_language" class="w-full p-2 text-sm border rounded">
                                    <option value="">Textos padrão (vazio)</option>
                                    <?php foreach($text_languages as $lang_code): ?>
                                        <option value="<?= $lang_code ?>">Copiar de <?= $lang_code ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2 px-3 rounded">
                                <i class="fas fa-plus mr-1"></i> Adicionar
                            </button>
                        </form>
                    </div>
                    
                    <!-- Remove Language Form -->
                    <div>
                        <h5 class="font-medium mb-2 text-gray-600">Remover Idioma</h5>
                        <form method="POST" class="space-y-2" onsubmit="return confirm('Tem certeza que deseja remover este idioma? Esta ação não pode ser desfeita.')">
                            <input type="hidden" name="action" value="remove_language">
                            <div>
                                <select name="language_to_remove" class="w-full p-2 text-sm border rounded" required>
                                    <option value="">Selecione um idioma</option>
                                    <?php foreach($text_languages as $lang_code): 
                                        if (!in_array($lang_code, ['pt-BR', 'es-ES'])): ?>
                                        <option value="<?= $lang_code ?>"><?= $lang_code ?></option>
                                    <?php endif; endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white text-sm font-medium py-2 px-3 rounded">
                                <i class="fas fa-trash mr-1"></i> Remover
                            </button>
                        </form>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-500">
                    <i class="fas fa-info-circle mr-1"></i>
                    Os idiomas pt-BR e es-ES são protegidos e não podem ser removidos. 
                    Códigos devem seguir o padrão ISO (ex: en-US, fr-FR, de-DE).
                </p>
            </div>
            
            <!-- Text Editing Section -->
            <div class="mb-4">
                <label for="text_lang_switcher" class="text-sm font-medium text-gray-600">Editar textos para o idioma:</label>
                <select id="text_lang_switcher" onchange="window.location.href='?page=settings&text_lang=' + this.value" class="mt-1 w-full p-2 border rounded-md">
                    <?php foreach($text_languages as $lang_code): ?>
                        <option value="<?= $lang_code ?>" <?= $current_text_lang === $lang_code ? 'selected' : '' ?>><?= $lang_code ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <form method="POST"><input type="hidden" name="action" value="update_texts">
            <input type="hidden" name="language_code" value="<?= htmlspecialchars($current_text_lang) ?>">
            <div class="space-y-3 max-h-96 overflow-y-auto">
            <?php foreach ($texts as $key => $value): ?>
                <div><label class="text-sm font-medium text-gray-600 block mb-1"><?= ucwords(str_replace('_', ' ', $key)) ?></label><input type="text" name="texts[<?= $key ?>]" value="<?= htmlspecialchars($value) ?>" class="w-full p-2 border rounded-md"></div>
            <?php endforeach; ?>
            </div><div class="mt-6 text-right"><button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg">Salvar Textos (<?= $current_text_lang ?>)</button></div></form>
        </div>
    </div>
<?php }

function render_api_modals() { ?>
    <div id="addApiModal" class="modal fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center"><div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-2xl"><h3 class="text-2xl font-bold mb-4">Adicionar Nova API</h3><form method="POST"><input type="hidden" name="action" value="add_api">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label>Versão (ex: v6)</label><input type="text" name="version" class="w-full p-2 border rounded" required></div><div><label>Nome</label><input type="text" name="name" class="w-full p-2 border rounded" required></div>
            <div class="col-span-2"><label>URL Base</label><input type="text" name="base_url" class="w-full p-2 border rounded" required></div>
            <div><label>Endpoint Filme</label><input type="text" name="movie_endpoint" class="w-full p-2 border rounded" placeholder="/movie/{tmdb_id}" required></div><div><label>Endpoint Série</label><input type="text" name="tv_endpoint" class="w-full p-2 border rounded" placeholder="/tv/{tmdb_id}/{s}/{e}" required></div>
            <div><label>Prioridade</label><input type="number" name="priority" value="99" class="w-full p-2 border rounded"></div><div><label>Timeout (s)</label><input type="number" name="timeout" value="30" class="w-full p-2 border rounded"></div>
             <div><label>Texto do Tema</label><input type="text" name="theme_text" class="w-full p-2 border rounded" placeholder="Ex: Fonte V1"></div>
            <div><label>Cor do Tema</label><input type="text" name="theme_color" class="w-full p-2 border rounded" placeholder="Ex: gold ou um gradiente CSS"></div>
        </div><div class="mt-4"><label>Perfil do Parser (JSON)</label><textarea name="response_parser_profile" class="w-full p-2 border rounded" rows="5"></textarea></div>
        <div class="mt-6 flex justify-end space-x-3"><button type="button" onclick="closeModal('addApiModal')" class="bg-gray-300 p-2 rounded">Cancelar</button><button type="submit" class="bg-blue-600 text-white p-2 rounded">Adicionar</button></div>
    </form></div></div>
    <div id="editApiModal" class="modal fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center"><div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-2xl"><h3 class="text-2xl font-bold mb-4">Editar API</h3><form method="POST" id="editApiForm"><input type="hidden" name="action" value="update_api"><input type="hidden" name="id">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label>Versão</label><input type="text" name="version" class="w-full p-2 border rounded bg-gray-200" readonly></div><div><label>Nome</label><input type="text" name="name" class="w-full p-2 border rounded" required></div>
            <div class="col-span-2"><label>URL Base</label><input type="text" name="base_url" class="w-full p-2 border rounded" required></div>
            <div><label>Endpoint Filme</label><input type="text" name="movie_endpoint" class="w-full p-2 border rounded" required></div><div><label>Endpoint Série</label><input type="text" name="tv_endpoint" class="w-full p-2 border rounded" required></div>
            <div><label>Prioridade</label><input type="number" name="priority" class="w-full p-2 border rounded"></div><div><label>Timeout (s)</label><input type="number" name="timeout" class="w-full p-2 border rounded"></div>
            <div><label>Texto do Tema</label><input type="text" name="theme_text" class="w-full p-2 border rounded"></div>
            <div><label>Cor do Tema</label><input type="text" name="theme_color" class="w-full p-2 border rounded"></div>
        </div><div class="mt-4"><label>Perfil do Parser (JSON)</label><textarea name="response_parser_profile" class="w-full p-2 border rounded" rows="5"></textarea></div>
        <div class="mt-6 flex justify-end space-x-3"><button type="button" onclick="closeModal('editApiModal')" class="bg-gray-300 p-2 rounded">Cancelar</button><button type="submit" class="bg-blue-600 text-white p-2 rounded">Salvar</button></div>
    </form></div></div>
<?php }
function render_host_modals() { ?>
    <div id="addHostModal" class="modal fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center"><div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg"><h3 class="text-2xl font-bold mb-4">Adicionar Host</h3><form method="POST"><input type="hidden" name="action" value="add_host"><div class="space-y-4">
        <div><label>Chave da API (ex: filemoon)</label><input type="text" name="api_host_key" class="w-full p-2 border rounded" required></div>
        <div><label>Host GDPlayer (ex: filemoon)</label><input type="text" name="gdplayer_host" class="w-full p-2 border rounded" required></div>
        <div><label>Padrão URL (opcional, use %s para ID)</label><input type="text" name="url_pattern" class="w-full p-2 border rounded"></div>
        <div class="flex items-center"><input type="checkbox" name="is_gdplayer_compatible" id="add_compat" class="h-4 w-4"><label for="add_compat" class="ml-2">Compatível com GDPlayer?</label></div>
    </div><div class="mt-6 flex justify-end space-x-3"><button type="button" onclick="closeModal('addHostModal')" class="bg-gray-300 p-2 rounded">Cancelar</button><button type="submit" class="bg-blue-600 text-white p-2 rounded">Adicionar</button></div></form></div></div>
    <div id="editHostModal" class="modal fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center"><div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg"><h3 class="text-2xl font-bold mb-4">Editar Host</h3><form method="POST" id="editHostForm"><input type="hidden" name="action" value="update_host"><input type="hidden" name="id"><div class="space-y-4">
        <div><label>Chave da API</label><input type="text" name="api_host_key" class="w-full p-2 border rounded" required></div>
        <div><label>Host GDPlayer</label><input type="text" name="gdplayer_host" class="w-full p-2 border rounded" required></div>
        <div><label>Padrão URL</label><input type="text" name="url_pattern" class="w-full p-2 border rounded"></div>
        <div class="flex items-center"><input type="checkbox" name="is_gdplayer_compatible" id="edit_compat" class="h-4 w-4"><label for="edit_compat" class="ml-2">Compatível com GDPlayer?</label></div>
    </div><div class="mt-6 flex justify-end space-x-3"><button type="button" onclick="closeModal('editHostModal')" class="bg-gray-300 p-2 rounded">Cancelar</button><button type="submit" class="bg-blue-600 text-white p-2 rounded">Salvar</button></div></form></div></div>
<?php }

function render_profile_modals($apis, $available_languages, $text_languages) { ?>
    <!-- Add Profile Modal -->
    <div id="addProfileModal" class="modal fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center"><div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-3xl"><h3 class="text-2xl font-bold mb-4">Adicionar Novo Perfil de Site</h3><form method="POST"><input type="hidden" name="action" value="add_profile">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div><label class="font-bold">Nome do Perfil</label><input type="text" name="profile_name" placeholder="Ex: Peliplus" class="w-full p-2 border rounded" required></div>
            <div><label class="font-bold">Chave do Perfil (para URL)</label><input type="text" name="profile_key" placeholder="Ex: peliplus" class="w-full p-2 border rounded" required></div>
        </div>
        <hr class="my-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div><h4 class="font-bold mb-2">APIs Ativas</h4><div class="space-y-2 max-h-48 overflow-y-auto p-2 border rounded">
                <?php foreach($apis as $api): ?><div><label><input type="checkbox" name="active_apis[]" value="<?= $api['version'] ?>" checked> <?= htmlspecialchars($api['name']) ?></label></div><?php endforeach; ?>
            </div></div>
            <div><h4 class="font-bold mb-2">Idiomas Disponíveis</h4><div class="space-y-2 max-h-48 overflow-y-auto p-2 border rounded">
                <?php foreach($available_languages as $lang): ?><div><label><input type="checkbox" name="active_languages[]" value="<?= $lang ?>" checked> <?= ucfirst($lang) ?></label></div><?php endforeach; ?>
            </div></div>
        </div>
        <hr class="my-4">
        <!-- Multi-API Configuration Section -->
        <div class="bg-blue-50 p-4 rounded-lg">
            <div class="flex items-center mb-3">
                <input type="checkbox" id="multi_api_enabled" name="multi_api_enabled" class="h-4 w-4 text-blue-600" onchange="toggleMultiApiOptions(this)">
                <label for="multi_api_enabled" class="ml-2 font-bold text-blue-800">Ativar Multi-API (Extração Simultânea)</label>
            </div>
            <div id="multi_api_options" class="hidden">
                <div class="mb-3">
                    <p class="text-sm text-blue-700 mb-2">Selecione quais APIs serão usadas simultaneamente. Links serão ordenados por qualidade independente da API:</p>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                    <?php foreach($apis as $api): ?>
                    <div><label class="text-sm"><input type="checkbox" name="multi_api_versions[]" value="<?= $api['version'] ?>" class="h-3 w-3 mr-1"> <?= htmlspecialchars($api['name']) ?></label></div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="font-bold text-sm text-blue-800">Cor do Tema Multi-API</label><input type="text" name="multi_api_theme_color" placeholder="Ex: linear-gradient(135deg, #9333ea 0%, #7c3aed 100%)" class="w-full p-2 border rounded text-sm"></div>
                    <div><label class="font-bold text-sm text-blue-800">Texto do Tema Multi-API</label><input type="text" name="multi_api_theme_text" placeholder="Ex: Fonte MultiAPI" class="w-full p-2 border rounded text-sm"></div>
                </div>
                <div class="mt-2 text-xs text-blue-600">
                    <strong>Nota:</strong> Com Multi-API ativo, o link principal será sempre o de maior qualidade, independente da API de origem.
                </div>
            </div>
        </div>
        <hr class="my-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div><label class="font-bold">Idioma do TMDB</label><input type="text" name="tmdb_language" value="pt-BR" placeholder="Ex: pt-BR, es-MX" class="w-full p-2 border rounded" required></div>
            <div><label class="font-bold">Idioma dos Textos do Player</label><select name="text_language" class="w-full p-2 border rounded">
                <?php foreach($text_languages as $lang_code): ?><option value="<?= $lang_code ?>"><?= $lang_code ?></option><?php endforeach; ?>
            </select></div>
        </div>
        <div class="mt-6 flex justify-end space-x-3"><button type="button" onclick="closeModal('addProfileModal')" class="bg-gray-300 p-2 rounded">Cancelar</button><button type="submit" class="bg-blue-600 text-white p-2 rounded">Adicionar Perfil</button></div>
    </form></div></div>
    
    <!-- Edit Profile Modal -->
    <div id="editProfileModal" class="modal fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center"><div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-3xl"><h3 class="text-2xl font-bold mb-4">Editar Perfil de Site</h3><form method="POST" id="editProfileForm"><input type="hidden" name="action" value="update_profile"><input type="hidden" name="id">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div><label class="font-bold">Nome do Perfil</label><input type="text" name="profile_name" class="w-full p-2 border rounded" required></div>
            <div><label class="font-bold">Chave do Perfil (URL)</label><input type="text" name="profile_key" class="w-full p-2 border rounded bg-gray-200" readonly></div>
        </div>
        <hr class="my-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div><h4 class="font-bold mb-2">APIs Ativas</h4><div class="space-y-2 max-h-48 overflow-y-auto p-2 border rounded">
                <?php foreach($apis as $api): ?><div><label><input type="checkbox" name="active_apis[]" value="<?= $api['version'] ?>"> <?= htmlspecialchars($api['name']) ?></label></div><?php endforeach; ?>
            </div></div>
            <div><h4 class="font-bold mb-2">Idiomas Disponíveis</h4><div class="space-y-2 max-h-48 overflow-y-auto p-2 border rounded">
                <?php foreach($available_languages as $lang): ?><div><label><input type="checkbox" name="active_languages[]" value="<?= $lang ?>"> <?= ucfirst($lang) ?></label></div><?php endforeach; ?>
            </div></div>
        </div>
        <hr class="my-4">
        <!-- Multi-API Configuration Section -->
        <div class="bg-blue-50 p-4 rounded-lg">
            <div class="flex items-center mb-3">
                <input type="checkbox" id="edit_multi_api_enabled" name="multi_api_enabled" class="h-4 w-4 text-blue-600" onchange="toggleEditMultiApiOptions(this)">
                <label for="edit_multi_api_enabled" class="ml-2 font-bold text-blue-800">Ativar Multi-API (Extração Simultânea)</label>
            </div>
            <div id="edit_multi_api_options" class="hidden">
                <div class="mb-3">
                    <p class="text-sm text-blue-700 mb-2">Selecione quais APIs serão usadas simultaneamente. Links serão ordenados por qualidade independente da API:</p>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                    <?php foreach($apis as $api): ?>
                    <div><label class="text-sm"><input type="checkbox" name="multi_api_versions[]" value="<?= $api['version'] ?>" class="h-3 w-3 mr-1"> <?= htmlspecialchars($api['name']) ?></label></div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="font-bold text-sm text-blue-800">Cor do Tema Multi-API</label><input type="text" name="multi_api_theme_color" placeholder="Ex: linear-gradient(135deg, #9333ea 0%, #7c3aed 100%)" class="w-full p-2 border rounded text-sm"></div>
                    <div><label class="font-bold text-sm text-blue-800">Texto do Tema Multi-API</label><input type="text" name="multi_api_theme_text" placeholder="Ex: Fonte MultiAPI" class="w-full p-2 border rounded text-sm"></div>
                </div>
                <div class="mt-2 text-xs text-blue-600">
                    <strong>Nota:</strong> Com Multi-API ativo, o link principal será sempre o de maior qualidade, independente da API de origem.
                </div>
            </div>
        </div>
        <hr class="my-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div><label class="font-bold">Idioma do TMDB</label><input type="text" name="tmdb_language" class="w-full p-2 border rounded" required></div>
            <div><label class="font-bold">Idioma dos Textos do Player</label><select name="text_language" class="w-full p-2 border rounded">
                <?php foreach($text_languages as $lang_code): ?><option value="<?= $lang_code ?>"><?= $lang_code ?></option><?php endforeach; ?>
            </select></div>
        </div>
        <div class="mt-6 flex justify-end space-x-3"><button type="button" onclick="closeModal('editProfileModal')" class="bg-gray-300 p-2 rounded">Cancelar</button><button type="submit" class="bg-blue-600 text-white p-2 rounded">Salvar Alterações</button></div>
    </form></div></div>
<?php }

function render_analytics_partial($db, $dbAvailable = false) { 
    if (!$dbAvailable) {
        echo "<div class='bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-4'>";
        echo "<p><strong>Analytics Unavailable:</strong> Database connection is required for analytics functionality.</p>";
        echo "<p>Please check your database configuration in the .env file.</p>";
        echo "</div>";
        return;
    }
    
    try {
        $analytics = new AdvancedAnalytics();
        $timeRange = $_GET['time_range'] ?? '7';
        
        // Get all metrics
        $dashboardSummary = $analytics->getDashboardSummary();
        $systemMetrics = $analytics->getSystemMetrics();
        $apiPerformance = $analytics->getApiPerformanceMetrics($timeRange);
        $contentPopularity = $analytics->getContentPopularityMetrics(30);
        $profileMetrics = $analytics->getSiteProfileMetrics(30);
        $errorAnalysis = $analytics->getErrorAnalysis($timeRange);
        $hourlyPattern = $analytics->getHourlyActivityPattern($timeRange);
        $serverStats = $analytics->getServerStatistics();
        
    } catch (Exception $e) {
        echo "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded'>Error loading analytics: " . htmlspecialchars($e->getMessage()) . "</div>";
        return;
    }
    ?>
    
    <!-- Time Range Filter -->
    <div class="mb-6 bg-white rounded-lg shadow p-4">
        <form method="GET" class="flex items-center gap-4">
            <input type="hidden" name="page" value="analytics">
            <label class="text-sm font-medium text-gray-700">Período de Análise:</label>
            <select name="time_range" class="border rounded px-3 py-1 text-sm" onchange="this.form.submit()">
                <option value="1" <?= $timeRange == '1' ? 'selected' : '' ?>>Últimas 24h</option>
                <option value="7" <?= $timeRange == '7' ? 'selected' : '' ?>>Últimos 7 dias</option>
                <option value="30" <?= $timeRange == '30' ? 'selected' : '' ?>>Últimos 30 dias</option>
                <option value="90" <?= $timeRange == '90' ? 'selected' : '' ?>>Últimos 90 dias</option>
            </select>
            <a href="?page=analytics&export=csv&days=<?= $timeRange ?>" class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                <i class="fas fa-download mr-1"></i>Exportar CSV
            </a>
            <div class="relative inline-block text-left">
                <button type="button" class="bg-gray-600 text-white px-3 py-1 rounded text-sm hover:bg-gray-700" onclick="toggleExportMenu()">
                    <i class="fas fa-file-export mr-1"></i>Exportar Específico
                </button>
                <div id="exportMenu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg z-10">
                    <div class="py-1">
                        <a href="?page=analytics&export=csv&type=api_performance&days=<?= $timeRange ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Performance API</a>
                        <a href="?page=analytics&export=csv&type=content_popularity&days=<?= $timeRange ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Popularidade</a>
                        <a href="?page=analytics&export=csv&type=errors&days=<?= $timeRange ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Relatório de Erros</a>
                    </div>
                </div>
            </div>
            <button type="button" onclick="openResetStatisticsModal()" class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700">
                <i class="fas fa-trash-alt mr-1"></i>Reset Estatísticas
            </button>
        </form>
    </div>

    <!-- Dashboard Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-500 text-white">
                    <i class="fas fa-film text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">Total de Conteúdo</p>
                    <p class="text-2xl font-bold text-gray-900"><?= number_format($dashboardSummary['total_content']) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-500 text-white">
                    <i class="fas fa-chart-line text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">Atividade Hoje</p>
                    <p class="text-2xl font-bold text-gray-900"><?= number_format($dashboardSummary['today_activity']) ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-purple-500 text-white">
                    <i class="fas fa-server text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">APIs Ativas</p>
                    <p class="text-2xl font-bold text-gray-900"><?= $dashboardSummary['active_apis'] ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full <?= $dashboardSummary['recent_success_rate'] >= 90 ? 'bg-green-500' : ($dashboardSummary['recent_success_rate'] >= 70 ? 'bg-yellow-500' : 'bg-red-500') ?> text-white">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">Taxa de Sucesso (24h)</p>
                    <p class="text-2xl font-bold text-gray-900"><?= $dashboardSummary['recent_success_rate'] ?>%</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- System Metrics -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4 text-gray-800"><i class="fas fa-database mr-2"></i>Métricas do Sistema</h3>
            <div class="space-y-4">
                <div>
                    <h4 class="font-medium text-gray-700 mb-2">Distribuição de Conteúdo</h4>
                    <div class="space-y-2">
                        <?php foreach ($systemMetrics['content_stats'] as $stat): ?>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600 capitalize"><?= htmlspecialchars($stat['type']) ?></span>
                                <span class="font-medium"><?= number_format($stat['count']) ?> items</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="border-t pt-4">
                    <h4 class="font-medium text-gray-700 mb-2">Análise de Qualidade</h4>
                    <div class="bg-gray-50 p-3 rounded">
                        <div class="text-sm text-gray-600">Score Médio: <span class="font-bold"><?= round($systemMetrics['quality_analysis']['avg_quality_score'], 1) ?></span></div>
                        <div class="mt-2 flex gap-4 text-xs">
                            <span class="text-green-600">V5: <?= $systemMetrics['quality_analysis']['v5_count'] ?></span>
                            <span class="text-blue-600">V4: <?= $systemMetrics['quality_analysis']['v4_count'] ?></span>
                            <span class="text-gray-600">Outros: <?= $systemMetrics['quality_analysis']['other_count'] ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Language Distribution -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4 text-gray-800"><i class="fas fa-globe mr-2"></i>Distribuição de Idiomas</h3>
            <div class="space-y-3">
                <?php foreach (array_slice($systemMetrics['language_distribution'], 0, 8) as $lang): ?>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <span class="text-sm font-medium text-gray-700"><?= htmlspecialchars($lang['language']) ?></span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-24 bg-gray-200 rounded-full h-2 mr-2">
                                <div class="bg-blue-600 h-2 rounded-full" style="width: <?= $lang['percentage'] ?>%"></div>
                            </div>
                            <span class="text-sm text-gray-500"><?= $lang['percentage'] ?>%</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- API Performance -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4 text-gray-800"><i class="fas fa-chart-line mr-2"></i>Performance das APIs (<?= $timeRange ?> dias)</h3>
            <?php if (empty($apiPerformance)): ?>
                <p class="text-gray-500">Nenhum dado de API disponível</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php 
                    $apiGroups = [];
                    foreach ($apiPerformance as $api) {
                        $apiGroups[$api['api_used']][] = $api;
                    }
                    foreach ($apiGroups as $apiName => $apiData): 
                        $totalRequests = array_sum(array_column($apiData, 'total_requests'));
                        $totalSuccessful = array_sum(array_column($apiData, 'successful_requests'));
                        $avgRate = $totalRequests > 0 ? round(($totalSuccessful / $totalRequests) * 100, 2) : 0;
                    ?>
                        <div class="border border-gray-200 rounded p-3">
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-medium"><?= htmlspecialchars($apiName) ?></span>
                                <span class="font-bold <?= $avgRate >= 90 ? 'text-green-600' : ($avgRate >= 70 ? 'text-yellow-600' : 'text-red-600') ?>">
                                    <?= $avgRate ?>%
                                </span>
                            </div>
                            <div class="text-sm text-gray-500">
                                Total: <?= number_format($totalRequests) ?> requests | 
                                Sucessos: <?= number_format($totalSuccessful) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Content Popularity -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4 text-gray-800"><i class="fas fa-fire mr-2"></i>Conteúdo Mais Popular (30 dias)</h3>
            <?php if (empty($contentPopularity)): ?>
                <p class="text-gray-500">Nenhum dado de conteúdo disponível</p>
            <?php else: ?>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach ($contentPopularity as $content): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                            <div>
                                <span class="font-medium">TMDB <?= htmlspecialchars($content['tmdb_id']) ?></span>
                                <div class="text-sm text-gray-500">
                                    <span class="capitalize"><?= htmlspecialchars($content['content_type']) ?></span>
                                    <?php if ($content['language']): ?>
                                        | <?= htmlspecialchars($content['language']) ?>
                                    <?php endif; ?>
                                    <?php if ($content['source']): ?>
                                        | <?= htmlspecialchars($content['source']) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="font-bold text-blue-600"><?= $content['total_views'] ?> views</span>
                                <div class="text-xs text-gray-500"><?= $content['active_days'] ?> dias ativos</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Site Profiles & Error Analysis -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Site Profile Usage -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4 text-gray-800"><i class="fas fa-users mr-2"></i>Uso por Perfil de Site (30 dias)</h3>
            <?php if (empty($profileMetrics)): ?>
                <p class="text-gray-500">Nenhum dado de perfil disponível</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($profileMetrics as $profile): ?>
                        <div class="border border-gray-200 rounded p-3">
                            <div class="flex justify-between items-center mb-1">
                                <span class="font-medium"><?= htmlspecialchars($profile['site_profile'] ?: 'Default') ?></span>
                                <span class="text-sm text-gray-500"><?= number_format($profile['total_requests']) ?> requests</span>
                            </div>
                            <div class="text-sm text-gray-500">
                                <?= number_format($profile['unique_content']) ?> conteúdos únicos | 
                                <?= $profile['active_days'] ?> dias ativos
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-1.5 mt-2">
                                <div class="bg-blue-600 h-1.5 rounded-full" style="width: <?= $profile['total_requests'] > 0 ? min(100, ($profile['successful_requests'] / $profile['total_requests']) * 100) : 0 ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Error Analysis -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4 text-gray-800"><i class="fas fa-exclamation-triangle mr-2"></i>Análise de Erros (<?= $timeRange ?> dias)</h3>
            <?php if (empty($errorAnalysis)): ?>
                <p class="text-gray-500 text-center py-8">🎉 Nenhum erro encontrado!</p>
            <?php else: ?>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach (array_slice($errorAnalysis, 0, 10) as $index => $error): ?>
                        <div class="border border-red-200 rounded p-3 bg-red-50">
                            <div class="font-medium text-red-800 text-sm"><?= htmlspecialchars(str_replace('_', ' ', $error['event_type'])) ?></div>
                            
                            <!-- Error message with expandable content -->
                            <div class="text-xs text-red-600 mt-1 break-words">
                                <div id="error-preview-<?= $index ?>" class="<?= strlen($error['error_message']) > 100 ? '' : 'hidden' ?>">
                                    <?= htmlspecialchars(substr($error['error_message'], 0, 100)) ?>...
                                    <button onclick="toggleErrorDetails(<?= $index ?>)" class="text-blue-600 hover:text-blue-800 underline ml-1">
                                        ver mais
                                    </button>
                                </div>
                                <div id="error-full-<?= $index ?>" class="<?= strlen($error['error_message']) > 100 ? 'hidden' : '' ?>">
                                    <?= htmlspecialchars($error['error_message']) ?>
                                    <?php if (strlen($error['error_message']) > 100): ?>
                                        <button onclick="toggleErrorDetails(<?= $index ?>)" class="text-blue-600 hover:text-blue-800 underline ml-1">
                                            ver menos
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Enhanced error details if available -->
                            <?php if (!empty($error['error_details']) && !empty($error['parsed_details'])): ?>
                                <div class="mt-2 text-xs">
                                    <button onclick="toggleErrorJson(<?= $index ?>)" class="text-blue-600 hover:text-blue-800 underline">
                                        <i class="fas fa-code mr-1"></i>mostrar detalhes técnicos
                                    </button>
                                    <div id="error-json-<?= $index ?>" class="hidden mt-2 p-2 bg-gray-100 rounded text-gray-700 font-mono">
                                        <?php if (isset($error['parsed_details']['request_url'])): ?>
                                            <div><strong>URL:</strong> <?= htmlspecialchars($error['parsed_details']['request_url']) ?></div>
                                        <?php endif; ?>
                                        <?php if (isset($error['parsed_details']['http_code'])): ?>
                                            <div><strong>HTTP Code:</strong> <?= $error['parsed_details']['http_code'] ?></div>
                                        <?php endif; ?>
                                        <?php if (isset($error['parsed_details']['response_size'])): ?>
                                            <div><strong>Response Size:</strong> <?= $error['parsed_details']['response_size'] ?> bytes</div>
                                        <?php endif; ?>
                                        <?php if (isset($error['parsed_details']['timeout'])): ?>
                                            <div><strong>Timeout:</strong> <?= $error['parsed_details']['timeout'] ?>s</div>
                                        <?php endif; ?>
                                        <?php if (isset($error['parsed_details']['request_params'])): ?>
                                            <div><strong>Parâmetros:</strong> <?= htmlspecialchars(json_encode($error['parsed_details']['request_params'])) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="flex justify-between mt-2 text-xs text-red-500">
                                <span><?= $error['error_count'] ?> ocorrências</span>
                                <span><?= date('d/m H:i', strtotime($error['last_occurrence'])) ?></span>
                            </div>
                            
                            <!-- API and Site Profile info -->
                            <?php if (!empty($error['api_used']) || !empty($error['site_profile'])): ?>
                                <div class="flex justify-between mt-1 text-xs text-gray-500">
                                    <?php if (!empty($error['api_used'])): ?>
                                        <span>API: <?= htmlspecialchars($error['api_used']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($error['site_profile'])): ?>
                                        <span>Perfil: <?= htmlspecialchars($error['site_profile']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Show more errors link if there are more than 10 -->
                <?php if (count($errorAnalysis) > 10): ?>
                    <div class="mt-4 text-center">
                        <button onclick="loadMoreErrors()" class="text-blue-600 hover:text-blue-800 underline text-sm">
                            <i class="fas fa-chevron-down mr-1"></i>Mostrar mais erros (<?= count($errorAnalysis) - 10 ?> restantes)
                        </button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Hourly Activity & Server Stats -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Hourly Activity Pattern -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4 text-gray-800"><i class="fas fa-clock mr-2"></i>Padrão de Atividade (por hora)</h3>
            <?php if (empty($hourlyPattern)): ?>
                <p class="text-gray-500">Nenhum dado de atividade disponível</p>
            <?php else: ?>
                <div class="space-y-2">
                    <?php 
                    $maxActivity = max(array_column($hourlyPattern, 'activity_count'));
                    foreach ($hourlyPattern as $hour): 
                        $percentage = $maxActivity > 0 ? ($hour['activity_count'] / $maxActivity) * 100 : 0;
                    ?>
                        <div class="flex items-center gap-3">
                            <span class="text-sm text-gray-500 w-8"><?= sprintf('%02d:00', $hour['hour']) ?></span>
                            <div class="flex-1 bg-gray-200 rounded-full h-4 relative">
                                <div class="bg-blue-500 h-4 rounded-full flex items-center justify-end pr-2" style="width: <?= max(10, $percentage) ?>%">
                                    <span class="text-xs text-white font-medium"><?= $hour['activity_count'] ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Server Statistics -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-4 text-gray-800"><i class="fas fa-hdd mr-2"></i>Estatísticas de Servidores</h3>
            <?php if (empty($serverStats)): ?>
                <p class="text-gray-500">Nenhum dado de servidor disponível</p>
            <?php else: ?>
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php foreach ($serverStats as $server): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                            <div>
                                <span class="font-medium"><?= htmlspecialchars($server['host']) ?></span>
                                <div class="text-sm text-gray-500"><?= number_format($server['unique_ids']) ?> IDs únicos</div>
                            </div>
                            <div class="text-right">
                                <span class="font-bold text-green-600"><?= number_format($server['content_count']) ?></span>
                                <div class="text-xs text-gray-500"><?= $server['last_updated'] ? date('d/m/Y', strtotime($server['last_updated'])) : 'N/A' ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>


    
    <!-- Reset Statistics Modal -->
    <div id="resetStatisticsModal" class="modal fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg">
            <h3 class="text-2xl font-bold mb-4 text-red-600">
                <i class="fas fa-exclamation-triangle mr-2"></i>Reset de Estatísticas
            </h3>
            
            <div class="mb-6">
                <p class="text-gray-700 mb-4">
                    <strong>Atenção!</strong> Esta ação é irreversível. Selecione o tipo de dados que deseja resetar:
                </p>
                
                <div id="statisticsCounts" class="bg-gray-100 p-4 rounded-lg mb-4">
                    <h4 class="font-bold mb-2">Dados atuais no sistema:</h4>
                    <div class="text-sm text-gray-600" id="countsDisplay">
                        Carregando contagens...
                    </div>
                </div>
            </div>
            
            <form method="POST" id="resetStatisticsForm">
                <input type="hidden" name="action" value="reset_statistics">
                <input type="hidden" name="confirm_reset" value="yes">
                
                <div class="space-y-3 mb-6">
                    <label class="block">
                        <input type="radio" name="reset_type" value="analytics" checked class="mr-2">
                        <span class="font-medium">Analytics apenas</span>
                        <div class="text-sm text-gray-600 ml-6">Remove apenas logs de analytics (mantém dados de vídeos)</div>
                    </label>
                    
                    <label class="block">
                        <input type="radio" name="reset_type" value="errors" class="mr-2">
                        <span class="font-medium">Logs de erros apenas</span>
                        <div class="text-sm text-gray-600 ml-6">Remove apenas logs de erros (mantém sucessos e dados de vídeos)</div>
                    </label>
                    
                    <label class="block">
                        <input type="radio" name="reset_type" value="videos" class="mr-2">
                        <span class="font-medium">Dados de vídeos apenas</span>
                        <div class="text-sm text-gray-600 ml-6">Remove dados de vídeos processados (mantém logs de analytics)</div>
                    </label>
                    
                    <label class="block">
                        <input type="radio" name="reset_type" value="all" class="mr-2">
                        <span class="font-medium text-red-600">Todos os dados</span>
                        <div class="text-sm text-red-500 ml-6">Remove TODOS os dados (analytics + vídeos)</div>
                    </label>
                </div>
                
                <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-4">
                    <p class="text-sm">
                        <i class="fas fa-info-circle mr-1"></i>
                        <strong>Importante:</strong> Esta ação não pode ser desfeita. Certifique-se de ter backups se necessário.
                    </p>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeResetStatisticsModal()" class="bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400">
                        Cancelar
                    </button>
                    <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700" onclick="return confirm('Tem certeza? Esta ação é irreversível!')">
                        <i class="fas fa-trash-alt mr-1"></i>Confirmar Reset
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php } 

function render_users_partial($db) {
    // Get all users
    $stmt = $db->query("SELECT id, username, email, created_at, last_login FROM tb_admin_users ORDER BY created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <div class="mb-6">
        <button onclick="openModal('addUserModal')" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg">
            <i class="fas fa-user-plus mr-2"></i> Adicionar Novo Usuário
        </button>
    </div>
    
    <div class="bg-white shadow-md rounded-lg overflow-x-auto">
        <table class="min-w-full">
            <thead>
                <tr class="border-b-2 bg-gray-100 text-left text-xs font-semibold text-gray-600 uppercase">
                    <th class="px-5 py-3">ID</th>
                    <th class="px-5 py-3">Nome de Usuário</th>
                    <th class="px-5 py-3">Email</th>
                    <th class="px-5 py-3">Criado em</th>
                    <th class="px-5 py-3">Último Login</th>
                    <th class="px-5 py-3">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="px-5 py-4 text-sm text-gray-900 font-mono"><?= htmlspecialchars($user['id']) ?></td>
                    <td class="px-5 py-4 text-sm text-gray-900 font-bold"><?= htmlspecialchars($user['username']) ?></td>
                    <td class="px-5 py-4 text-sm text-gray-700"><?= htmlspecialchars($user['email']) ?></td>
                    <td class="px-5 py-4 text-sm text-gray-700"><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                    <td class="px-5 py-4 text-sm text-gray-700">
                        <?= $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'Nunca' ?>
                    </td>
                    <td class="px-5 py-4 text-sm">
                        <div class="flex items-center space-x-3">
                            <button onclick='openEditUserModal(<?= json_encode($user) ?>)' class="text-gray-600 hover:text-gray-900" title="Editar">
                                <i class="fas fa-pencil-alt fa-lg"></i>
                            </button>
                            <form method="POST" class="inline" onsubmit="return confirm('Tem certeza que deseja deletar este usuário?');">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <button type="submit" class="text-red-500 hover:text-red-700" title="Deletar">
                                    <i class="fas fa-trash-alt fa-lg"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                <tr>
                    <td colspan="6" class="px-5 py-8 text-center text-gray-500">
                        <i class="fas fa-users fa-3x mb-3 text-gray-300"></i>
                        <p>Nenhum usuário encontrado.</p>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div id="addUserModal" class="modal fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg">
            <h3 class="text-2xl font-bold mb-4 text-gray-800">
                <i class="fas fa-user-plus mr-2"></i>Adicionar Novo Usuário
            </h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_user">
                <div class="space-y-4">
                    <div>
                        <label class="font-bold">Nome de Usuário</label>
                        <input type="text" name="username" class="w-full p-2 border rounded" required>
                    </div>
                    <div>
                        <label class="font-bold">Email</label>
                        <input type="email" name="email" class="w-full p-2 border rounded" required>
                    </div>
                    <div>
                        <label class="font-bold">Senha</label>
                        <input type="password" name="password" class="w-full p-2 border rounded" required>
                    </div>
                </div>
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" onclick="closeModal('addUserModal')" class="bg-gray-300 p-2 rounded">Cancelar</button>
                    <button type="submit" class="bg-blue-600 text-white p-2 rounded">Adicionar Usuário</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
        <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg">
            <h3 class="text-2xl font-bold mb-4 text-gray-800">
                <i class="fas fa-user-edit mr-2"></i>Editar Usuário
            </h3>
            <form method="POST">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="space-y-4">
                    <div>
                        <label class="font-bold">Nome de Usuário</label>
                        <input type="text" name="username" id="edit_username" class="w-full p-2 border rounded" required>
                    </div>
                    <div>
                        <label class="font-bold">Email</label>
                        <input type="email" name="email" id="edit_email" class="w-full p-2 border rounded" required>
                    </div>
                    <div>
                        <label class="font-bold">Nova Senha (deixe em branco para manter a atual)</label>
                        <input type="password" name="password" id="edit_password" class="w-full p-2 border rounded">
                    </div>
                </div>
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" onclick="closeModal('editUserModal')" class="bg-gray-300 p-2 rounded">Cancelar</button>
                    <button type="submit" class="bg-green-600 text-white p-2 rounded">Atualizar Usuário</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php
}
?>

<script>
function openEditUserModal(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_password').value = '';
    openModal('editUserModal');
}
</script>

<?php
function render_cron_manager_partial($db) {
    $cronManager = new CronManager();
    $jobs = $cronManager->getAllJobs();
?>
    <div class="mb-6">
        <button onclick="openModal('addCronModal')" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
            <i class="fas fa-plus mr-2"></i>Nova Tarefa Agendada
        </button>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nome</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Comando</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Última Execução</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Última Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tempo (ms)</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Próxima Execução</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($jobs as $job): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="relative inline-block px-3 py-1 font-semibold leading-tight <?= $job['is_active'] ? 'text-green-900' : 'text-gray-900' ?>">
                            <span aria-hidden class="absolute inset-0 <?= $job['is_active'] ? 'bg-green-200' : 'bg-gray-200' ?> opacity-50 rounded-full"></span>
                            <span class="relative"><?= $job['is_active'] ? 'Ativa' : 'Inativa' ?></span>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($job['name']) ?></div>
                        <?php if ($job['description']): ?>
                        <div class="text-sm text-gray-500"><?= htmlspecialchars($job['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4">
                        <code class="text-xs bg-gray-100 px-2 py-1 rounded"><?= htmlspecialchars(substr($job['command'], 0, 50)) ?><?= strlen($job['command']) > 50 ? '...' : '' ?></code>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?= $job['last_run'] ? date('d/m/Y H:i:s', strtotime($job['last_run'])) : 'Nunca' ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <?php if ($job['last_status']): ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $job['last_status'] === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                            <?= $job['last_status'] === 'success' ? 'Sucesso' : 'Erro' ?>
                        </span>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?= $job['last_execution_time'] ? number_format($job['last_execution_time'], 2) : '-' ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?= $cronManager->getNextRunTime($job['schedule']) ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <button onclick="runCronJob(<?= $job['id'] ?>)" class="text-green-600 hover:text-green-900 mr-3" title="Executar Agora">
                            <i class="fas fa-play-circle fa-lg"></i>
                        </button>
                        <button onclick="viewCronLogs(<?= $job['id'] ?>)" class="text-blue-600 hover:text-blue-900 mr-3" title="Ver Logs">
                            <i class="fas fa-file-alt fa-lg"></i>
                        </button>
                        <button onclick="editCronJob(<?= $job['id'] ?>)" class="text-indigo-600 hover:text-indigo-900 mr-3" title="Editar">
                            <i class="fas fa-edit fa-lg"></i>
                        </button>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Deseja alternar o status desta tarefa?')">
                            <input type="hidden" name="action" value="toggle_cron">
                            <input type="hidden" name="id" value="<?= $job['id'] ?>">
                            <button type="submit" class="text-yellow-600 hover:text-yellow-900 mr-3" title="Ativar/Desativar">
                                <i class="fas fa-power-off fa-lg"></i>
                            </button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Tem certeza que deseja deletar esta tarefa?')">
                            <input type="hidden" name="action" value="delete_cron">
                            <input type="hidden" name="id" value="<?= $job['id'] ?>">
                            <button type="submit" class="text-red-600 hover:text-red-900" title="Deletar">
                                <i class="fas fa-trash fa-lg"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($jobs)): ?>
                <tr>
                    <td colspan="8" class="px-6 py-4 text-center text-gray-500">
                        Nenhuma tarefa agendada encontrada. Clique em "Nova Tarefa Agendada" para adicionar.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Add Cron Job Modal -->
    <div id="addCronModal" class="modal" style="display:none;">
        <div class="modal-content bg-white p-6 rounded-lg max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <h2 class="text-2xl font-bold mb-4">Nova Tarefa Agendada</h2>
            <form method="POST">
                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label class="font-bold">Nome da Tarefa</label>
                        <input type="text" name="name" class="w-full p-2 border rounded" placeholder="Ex: Atualizar Cache" required>
                    </div>
                    <div>
                        <label class="font-bold">Descrição</label>
                        <textarea name="description" class="w-full p-2 border rounded" rows="2" placeholder="Descrição opcional da tarefa"></textarea>
                    </div>
                    <div>
                        <label class="font-bold">Comando (Shell/PHP/Curl/Root - qualquer comando)</label>
                        <textarea name="command" class="w-full p-2 border rounded font-mono text-sm" rows="4" placeholder="Ex: curl -X GET https://api.exemplo.com/update
php /var/www/html/scripts/cleanup.php
rm -rf /tmp/cache/*
ls -la /home/user
cd /var/www && php artisan cache:clear" required></textarea>
                        <p class="text-xs text-gray-500 mt-1">Você pode usar qualquer comando shell: curl, php, rm, ls, cd, etc.</p>
                        <button type="button" onclick="testCronCommand('addCronModal')" class="mt-2 bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded text-sm">
                            <i class="fas fa-flask mr-1"></i>Testar Comando (Antes de Salvar)
                        </button>
                        <div id="testResultAdd" style="display:none;" class="mt-3"></div>
                    </div>
                    <div>
                        <label class="font-bold">Agendamento</label>
                        <input type="hidden" name="schedule" id="add_cron_schedule_hidden" value="* * * * *">
                        
                        <!-- Presets de Agendamento -->
                        <div class="mb-3 p-3 bg-blue-50 border border-blue-200 rounded">
                            <p class="text-sm font-semibold text-blue-800 mb-2">⚡ Configurações Pré-definidas:</p>
                            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2">
                                <button type="button" onclick="applyCronPreset('add', 'every_minute')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-clock mr-1"></i>A cada 1 minuto
                                </button>
                                <button type="button" onclick="applyCronPreset('add', 'every_5_minutes')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-hourglass-half mr-1"></i>A cada 5 minutos
                                </button>
                                <button type="button" onclick="applyCronPreset('add', 'hourly')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-history mr-1"></i>A cada hora
                                </button>
                                <button type="button" onclick="applyCronPreset('add', 'daily')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-calendar-day mr-1"></i>1x por dia (00:00)
                                </button>
                                <button type="button" onclick="applyCronPreset('add', 'daily_custom')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-clock mr-1"></i>1x/dia (horário)
                                </button>
                                <button type="button" onclick="applyCronPreset('add', 'weekly_custom')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-calendar-week mr-1"></i>1x/semana (dia)
                                </button>
                                <button type="button" onclick="applyCronPreset('add', 'monthly')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-calendar-alt mr-1"></i>1x/mês (Dia 1)
                                </button>
                                <button type="button" onclick="applyCronPreset('add', 'monthly_custom')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-calendar-alt mr-1"></i>1x/mês (dia)
                                </button>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mt-2">
                            <div>
                                <label class="text-xs text-gray-600">Minuto</label>
                                <select id="add_cron_minute" class="w-full p-2 border rounded text-sm" onchange="updateCronSchedule('add')">
                                    <option value="*">Todos (*)</option>
                                    <option value="0">0</option>
                                    <option value="15">15</option>
                                    <option value="30">30</option>
                                    <option value="45">45</option>
                                    <?php for($i=1; $i<=59; $i++): ?><option value="<?=$i?>"><?=$i?></option><?php endfor; ?>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Hora</label>
                                <select id="add_cron_hour" class="w-full p-2 border rounded text-sm" onchange="updateCronSchedule('add')">
                                    <option value="*">Todas (*)</option>
                                    <?php for($i=0; $i<=23; $i++): ?><option value="<?=$i?>"><?=sprintf('%02d', $i)?>:00</option><?php endfor; ?>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Dia do Mês</label>
                                <select id="add_cron_day" class="w-full p-2 border rounded text-sm" onchange="updateCronSchedule('add')">
                                    <option value="*">Todos (*)</option>
                                    <?php for($i=1; $i<=31; $i++): ?><option value="<?=$i?>"><?=$i?></option><?php endfor; ?>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Mês</label>
                                <select id="add_cron_month" class="w-full p-2 border rounded text-sm" onchange="updateCronSchedule('add')">
                                    <option value="*">Todos (*)</option>
                                    <option value="1">Janeiro</option>
                                    <option value="2">Fevereiro</option>
                                    <option value="3">Março</option>
                                    <option value="4">Abril</option>
                                    <option value="5">Maio</option>
                                    <option value="6">Junho</option>
                                    <option value="7">Julho</option>
                                    <option value="8">Agosto</option>
                                    <option value="9">Setembro</option>
                                    <option value="10">Outubro</option>
                                    <option value="11">Novembro</option>
                                    <option value="12">Dezembro</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Dia da Semana</label>
                                <select id="add_cron_weekday" class="w-full p-2 border rounded text-sm" onchange="updateCronSchedule('add')">
                                    <option value="*">Todos (*)</option>
                                    <option value="0">Domingo</option>
                                    <option value="1">Segunda</option>
                                    <option value="2">Terça</option>
                                    <option value="3">Quarta</option>
                                    <option value="4">Quinta</option>
                                    <option value="5">Sexta</option>
                                    <option value="6">Sábado</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-2 p-2 bg-gray-100 rounded">
                            <p class="text-xs text-gray-600">Formato Cron: <span id="add_cron_preview" class="font-mono font-bold">* * * * *</span></p>
                        </div>
                    </div>
                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" name="is_active" checked class="mr-2">
                            <span class="font-bold">Tarefa Ativa</span>
                        </label>
                    </div>
                </div>
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" onclick="closeModal('addCronModal')" class="bg-gray-300 p-2 rounded">Cancelar</button>
                    <button type="submit" name="action" value="add_cron" class="bg-blue-600 text-white p-2 rounded">Adicionar Tarefa</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Cron Job Modal -->
    <div id="editCronModal" class="modal" style="display:none;">
        <div class="modal-content bg-white p-6 rounded-lg max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <h2 class="text-2xl font-bold mb-4">Editar Tarefa Agendada</h2>
            <form method="POST">
                <input type="hidden" name="id" id="edit_cron_id">
                <div class="grid grid-cols-1 gap-4">
                    <div>
                        <label class="font-bold">Nome da Tarefa</label>
                        <input type="text" name="name" id="edit_cron_name" class="w-full p-2 border rounded" required>
                    </div>
                    <div>
                        <label class="font-bold">Descrição</label>
                        <textarea name="description" id="edit_cron_description" class="w-full p-2 border rounded" rows="2"></textarea>
                    </div>
                    <div>
                        <label class="font-bold">Comando (Shell/PHP/Curl/Root - qualquer comando)</label>
                        <textarea name="command" id="edit_cron_command" class="w-full p-2 border rounded font-mono text-sm" rows="4" required></textarea>
                        <p class="text-xs text-gray-500 mt-1">Você pode usar qualquer comando shell: curl, php, rm, ls, cd, etc.</p>
                        <button type="button" onclick="testCronCommand('editCronModal')" class="mt-2 bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded text-sm">
                            <i class="fas fa-flask mr-1"></i>Testar Comando (Antes de Salvar)
                        </button>
                        <div id="testResultEdit" style="display:none;" class="mt-3"></div>
                    </div>
                    <div>
                        <label class="font-bold">Agendamento</label>
                        <input type="hidden" name="schedule" id="edit_cron_schedule_hidden">
                        
                        <!-- Presets de Agendamento -->
                        <div class="mb-3 p-3 bg-blue-50 border border-blue-200 rounded">
                            <p class="text-sm font-semibold text-blue-800 mb-2">⚡ Configurações Pré-definidas:</p>
                            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2">
                                <button type="button" onclick="applyCronPreset('edit', 'every_minute')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-clock mr-1"></i>A cada 1 minuto
                                </button>
                                <button type="button" onclick="applyCronPreset('edit', 'every_5_minutes')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-hourglass-half mr-1"></i>A cada 5 minutos
                                </button>
                                <button type="button" onclick="applyCronPreset('edit', 'hourly')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-history mr-1"></i>A cada hora
                                </button>
                                <button type="button" onclick="applyCronPreset('edit', 'daily')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-calendar-day mr-1"></i>1x por dia (00:00)
                                </button>
                                <button type="button" onclick="applyCronPreset('edit', 'daily_custom')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-clock mr-1"></i>1x/dia (horário)
                                </button>
                                <button type="button" onclick="applyCronPreset('edit', 'weekly_custom')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-calendar-week mr-1"></i>1x/semana (dia)
                                </button>
                                <button type="button" onclick="applyCronPreset('edit', 'monthly')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-calendar-alt mr-1"></i>1x/mês (Dia 1)
                                </button>
                                <button type="button" onclick="applyCronPreset('edit', 'monthly_custom')" class="bg-white hover:bg-blue-100 border border-blue-300 text-blue-700 px-3 py-2 rounded text-xs font-medium transition">
                                    <i class="fas fa-calendar-alt mr-1"></i>1x/mês (dia)
                                </button>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mt-2">
                            <div>
                                <label class="text-xs text-gray-600">Minuto</label>
                                <select id="edit_cron_minute" class="w-full p-2 border rounded text-sm" onchange="updateCronSchedule('edit')">
                                    <option value="*">Todos (*)</option>
                                    <option value="0">0</option>
                                    <option value="15">15</option>
                                    <option value="30">30</option>
                                    <option value="45">45</option>
                                    <?php for($i=1; $i<=59; $i++): ?><option value="<?=$i?>"><?=$i?></option><?php endfor; ?>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Hora</label>
                                <select id="edit_cron_hour" class="w-full p-2 border rounded text-sm" onchange="updateCronSchedule('edit')">
                                    <option value="*">Todas (*)</option>
                                    <?php for($i=0; $i<=23; $i++): ?><option value="<?=$i?>"><?=sprintf('%02d', $i)?>:00</option><?php endfor; ?>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Dia do Mês</label>
                                <select id="edit_cron_day" class="w-full p-2 border rounded text-sm" onchange="updateCronSchedule('edit')">
                                    <option value="*">Todos (*)</option>
                                    <?php for($i=1; $i<=31; $i++): ?><option value="<?=$i?>"><?=$i?></option><?php endfor; ?>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Mês</label>
                                <select id="edit_cron_month" class="w-full p-2 border rounded text-sm" onchange="updateCronSchedule('edit')">
                                    <option value="*">Todos (*)</option>
                                    <option value="1">Janeiro</option>
                                    <option value="2">Fevereiro</option>
                                    <option value="3">Março</option>
                                    <option value="4">Abril</option>
                                    <option value="5">Maio</option>
                                    <option value="6">Junho</option>
                                    <option value="7">Julho</option>
                                    <option value="8">Agosto</option>
                                    <option value="9">Setembro</option>
                                    <option value="10">Outubro</option>
                                    <option value="11">Novembro</option>
                                    <option value="12">Dezembro</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Dia da Semana</label>
                                <select id="edit_cron_weekday" class="w-full p-2 border rounded text-sm" onchange="updateCronSchedule('edit')">
                                    <option value="*">Todos (*)</option>
                                    <option value="0">Domingo</option>
                                    <option value="1">Segunda</option>
                                    <option value="2">Terça</option>
                                    <option value="3">Quarta</option>
                                    <option value="4">Quinta</option>
                                    <option value="5">Sexta</option>
                                    <option value="6">Sábado</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-2 p-2 bg-gray-100 rounded">
                            <p class="text-xs text-gray-600">Formato Cron: <span id="edit_cron_preview" class="font-mono font-bold">* * * * *</span></p>
                        </div>
                    </div>
                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" name="is_active" id="edit_cron_active" class="mr-2">
                            <span class="font-bold">Tarefa Ativa</span>
                        </label>
                    </div>
                </div>
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" onclick="closeModal('editCronModal')" class="bg-gray-300 p-2 rounded">Cancelar</button>
                    <button type="submit" name="action" value="update_cron" class="bg-blue-600 text-white p-2 rounded">Atualizar Tarefa</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Logs Modal -->
    <div id="viewLogsModal" class="modal" style="display:none;">
        <div class="modal-content bg-white p-6 rounded-lg max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <h2 class="text-2xl font-bold mb-4">Logs de Execução</h2>
            <div id="logsContent" class="space-y-4">
                <!-- Logs will be loaded here -->
            </div>
            <div class="mt-6 flex justify-end">
                <button type="button" onclick="closeModal('viewLogsModal')" class="bg-gray-300 p-2 rounded">Fechar</button>
            </div>
        </div>
    </div>

    <script>
    function runCronJob(id) {
        if (!confirm('Deseja executar esta tarefa agora?')) return;
        
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="run_cron">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }

    function editCronJob(id) {
        fetch(`?page=cron_manager&action=get_job&id=${id}`)
            .then(response => response.json())
            .then(job => {
                document.getElementById('edit_cron_id').value = job.id;
                document.getElementById('edit_cron_name').value = job.name;
                document.getElementById('edit_cron_description').value = job.description || '';
                document.getElementById('edit_cron_command').value = job.command;
                document.getElementById('edit_cron_active').checked = job.is_active == 1;
                
                // Parse cron schedule and populate visual fields
                parseCronToFields(job.schedule, 'edit');
                
                openModal('editCronModal');
            })
            .catch(error => {
                console.error('Error loading job:', error);
                alert('Erro ao carregar tarefa');
            });
    }

    // Function to parse cron format and populate visual fields
    function parseCronToFields(cronStr, prefix) {
        const parts = cronStr.split(' ');
        if (parts.length === 5) {
            document.getElementById(`${prefix}_cron_minute`).value = parts[0];
            document.getElementById(`${prefix}_cron_hour`).value = parts[1];
            document.getElementById(`${prefix}_cron_day`).value = parts[2];
            document.getElementById(`${prefix}_cron_month`).value = parts[3];
            document.getElementById(`${prefix}_cron_weekday`).value = parts[4];
            document.getElementById(`${prefix}_cron_schedule_hidden`).value = cronStr;
            document.getElementById(`${prefix}_cron_preview`).textContent = cronStr;
        }
    }

    // Function to build cron format from visual fields
    function updateCronSchedule(prefix) {
        const minute = document.getElementById(`${prefix}_cron_minute`).value;
        const hour = document.getElementById(`${prefix}_cron_hour`).value;
        const day = document.getElementById(`${prefix}_cron_day`).value;
        const month = document.getElementById(`${prefix}_cron_month`).value;
        const weekday = document.getElementById(`${prefix}_cron_weekday`).value;
        
        const cronStr = `${minute} ${hour} ${day} ${month} ${weekday}`;
        document.getElementById(`${prefix}_cron_schedule_hidden`).value = cronStr;
        document.getElementById(`${prefix}_cron_preview`).textContent = cronStr;
    }

    function viewCronLogs(jobId) {
        fetch(`?page=cron_manager&action=get_logs&job_id=${jobId}`)
            .then(response => response.json())
            .then(logs => {
                const logsContent = document.getElementById('logsContent');
                
                // Check if response is an error object
                if (logs && logs.error) {
                    logsContent.innerHTML = `<p class="text-red-500">Erro ao carregar logs: ${logs.error}</p>`;
                    openModal('viewLogsModal');
                    return;
                }
                
                // Check if logs is an array
                if (!Array.isArray(logs)) {
                    logsContent.innerHTML = '<p class="text-red-500">Erro: resposta inválida do servidor.</p>';
                    openModal('viewLogsModal');
                    return;
                }
                
                if (logs.length === 0) {
                    logsContent.innerHTML = '<p class="text-gray-500">Nenhum log encontrado.</p>';
                } else {
                    logsContent.innerHTML = logs.map(log => `
                        <div class="border rounded-lg p-4 ${log.status === 'success' ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'}">
                            <div class="flex justify-between items-start mb-2">
                                <span class="font-bold ${log.status === 'success' ? 'text-green-700' : 'text-red-700'}">
                                    ${log.status === 'success' ? 'Sucesso' : 'Erro'} - ${log.executed_at}
                                </span>
                                <span class="text-sm text-gray-600">Tempo: ${log.execution_time}ms | Exit Code: ${log.exit_code}</span>
                            </div>
                            ${log.output ? `
                                <div class="mt-2">
                                    <strong class="text-sm">Output:</strong>
                                    <pre class="bg-gray-100 p-2 rounded text-xs overflow-x-auto mt-1">${log.output}</pre>
                                </div>
                            ` : ''}
                            ${log.error ? `
                                <div class="mt-2">
                                    <strong class="text-sm text-red-700">Erro:</strong>
                                    <pre class="bg-red-100 p-2 rounded text-xs overflow-x-auto mt-1">${log.error}</pre>
                                </div>
                            ` : ''}
                        </div>
                    `).join('');
                }
                openModal('viewLogsModal');
            })
            .catch(error => {
                console.error('Error loading logs:', error);
                alert('Erro ao carregar logs');
            });
    }

    function testCronCommand(modalId) {
        const commandField = modalId === 'addCronModal' ? 
            document.querySelector('#addCronModal textarea[name="command"]') :
            document.getElementById('edit_cron_command');
        
        const command = commandField.value.trim();
        
        if (!command) {
            alert('Por favor, digite um comando para testar.');
            return;
        }

        const resultDiv = modalId === 'addCronModal' ? 
            document.getElementById('testResultAdd') :
            document.getElementById('testResultEdit');

        resultDiv.innerHTML = '<div class="bg-blue-50 border border-blue-200 rounded p-3"><i class="fas fa-spinner fa-spin mr-2"></i>Testando comando...</div>';
        resultDiv.style.display = 'block';

        const formData = new FormData();
        formData.append('command', command);

        fetch('?page=cron_manager&action=test_command', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            const bgColor = result.success ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200';
            const textColor = result.success ? 'text-green-700' : 'text-red-700';
            const icon = result.success ? 'fa-check-circle' : 'fa-exclamation-circle';
            
            let html = `
                <div class="${bgColor} border rounded p-3">
                    <div class="flex justify-between items-start mb-2">
                        <span class="font-bold ${textColor}">
                            <i class="fas ${icon} mr-2"></i>${result.success ? 'Teste realizado com sucesso!' : 'Erro no teste'}
                        </span>
                        <span class="text-sm text-gray-600">Tempo: ${result.execution_time}ms</span>
                    </div>
                    ${result.exit_code !== undefined ? `<div class="text-sm text-gray-600 mb-2">Exit Code: ${result.exit_code}</div>` : ''}
                    ${result.output ? `
                        <div class="mt-2">
                            <strong class="text-sm">Saída do comando:</strong>
                            <pre class="bg-gray-100 p-2 rounded text-xs overflow-x-auto mt-1 max-h-40">${escapeHtml(result.output)}</pre>
                        </div>
                    ` : ''}
                    ${result.error ? `
                        <div class="mt-2">
                            <strong class="text-sm ${textColor}">Erro/Avisos:</strong>
                            <pre class="bg-red-100 p-2 rounded text-xs overflow-x-auto mt-1 max-h-40">${escapeHtml(result.error)}</pre>
                        </div>
                    ` : ''}
                </div>
            `;
            resultDiv.innerHTML = html;
        })
        .catch(error => {
            resultDiv.innerHTML = `
                <div class="bg-red-50 border border-red-200 rounded p-3">
                    <span class="font-bold text-red-700"><i class="fas fa-exclamation-circle mr-2"></i>Erro na comunicação</span>
                    <p class="text-sm text-red-600 mt-1">${error.message}</p>
                </div>
            `;
        });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Função para aplicar presets de agendamento cron
    function applyCronPreset(prefix, preset) {
        let minute = '*', hour = '*', day = '*', month = '*', weekday = '*';
        
        switch(preset) {
            case 'every_minute':
                // A cada 1 minuto: * * * * *
                minute = '*';
                hour = '*';
                day = '*';
                month = '*';
                weekday = '*';
                break;
            
            case 'every_5_minutes':
                // A cada 5 minutos: */5 * * * *
                minute = '*/5';
                hour = '*';
                day = '*';
                month = '*';
                weekday = '*';
                break;
            
            case 'hourly':
                // A cada hora: 0 * * * *
                minute = '0';
                hour = '*';
                day = '*';
                month = '*';
                weekday = '*';
                break;
                
            case 'daily':
                // 1 vez por dia às 00:00: 0 0 * * *
                minute = '0';
                hour = '0';
                day = '*';
                month = '*';
                weekday = '*';
                break;
            
            case 'daily_custom':
                // Mostra um prompt para o usuário escolher o horário para execução diária
                const dailyHour = prompt('Digite a hora (0-23) para executar diariamente:', '8');
                const dailyMinute = prompt('Digite o minuto (0-59):', '0');
                
                if (dailyHour !== null && dailyMinute !== null) {
                    minute = dailyMinute.trim();
                    hour = dailyHour.trim();
                    day = '*';
                    month = '*';
                    weekday = '*';
                } else {
                    return; // Cancelou
                }
                break;
            
            case 'weekly_custom':
                // Mostra um prompt para o usuário escolher o dia da semana
                const weekdayNames = ['Domingo (0)', 'Segunda (1)', 'Terça (2)', 'Quarta (3)', 'Quinta (4)', 'Sexta (5)', 'Sábado (6)'];
                const weekdayChoice = prompt('Digite o dia da semana (0=Domingo, 1=Segunda, ..., 6=Sábado):\n' + weekdayNames.join('\n'), '1');
                const weeklyHour = prompt('Digite a hora (0-23):', '0');
                const weeklyMinute = prompt('Digite o minuto (0-59):', '0');
                
                if (weekdayChoice !== null && weeklyHour !== null && weeklyMinute !== null) {
                    minute = weeklyMinute.trim();
                    hour = weeklyHour.trim();
                    day = '*';
                    month = '*';
                    weekday = weekdayChoice.trim();
                } else {
                    return; // Cancelou
                }
                break;
                
            case 'monthly':
                // 1 vez por mês no dia 1 às 00:00: 0 0 1 * *
                minute = '0';
                hour = '0';
                day = '1';
                month = '*';
                weekday = '*';
                break;
            
            case 'monthly_custom':
                // Mostra um prompt para o usuário escolher o dia do mês
                const monthDay = prompt('Digite o dia do mês (1-31) para executar mensalmente:', '1');
                const monthlyHour = prompt('Digite a hora (0-23):', '0');
                const monthlyMinute = prompt('Digite o minuto (0-59):', '0');
                
                if (monthDay !== null && monthlyHour !== null && monthlyMinute !== null) {
                    minute = monthlyMinute.trim();
                    hour = monthlyHour.trim();
                    day = monthDay.trim();
                    month = '*';
                    weekday = '*';
                } else {
                    return; // Cancelou
                }
                break;
        }
        
        // Atualiza os campos select
        document.getElementById(`${prefix}_cron_minute`).value = minute;
        document.getElementById(`${prefix}_cron_hour`).value = hour;
        document.getElementById(`${prefix}_cron_day`).value = day;
        document.getElementById(`${prefix}_cron_month`).value = month;
        document.getElementById(`${prefix}_cron_weekday`).value = weekday;
        
        // Atualiza o schedule hidden e preview
        updateCronSchedule(prefix);
        
        // Feedback visual
        const previewElement = document.getElementById(`${prefix}_cron_preview`);
        previewElement.classList.add('text-green-600');
        setTimeout(() => {
            previewElement.classList.remove('text-green-600');
        }, 1000);
    }
    </script>
<?php
}
?>
