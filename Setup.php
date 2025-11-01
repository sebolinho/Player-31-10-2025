<?php
/**
 * Setup.php - Instalador e Migrador Automático para a Nova Estrutura com Perfis e Temas
 * Executar UMA SÓ VEZ para configurar o banco de dados.
 * Após a execução, RECOMENDA-SE FORTEMENTE DELETAR este arquivo do servidor.
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/EnvironmentConfig.php';
require_once __DIR__ . '/config/TextConfig.php';
require_once __DIR__ . '/config/StyleConfig.php';

/**
 * Helper function to check if a column exists in a table.
 * @param PDO $pdo The PDO database connection object.
 * @param string $table The name of the table.
 * @param string $column The name of the column.
 * @return bool True if the column exists, false otherwise.
 */
function columnExists($pdo, $table, $column) {
    try {
        $stmt = $pdo->prepare(
            "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS 
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
        );
        $stmt->execute([$table, $column]);
        return $stmt->fetchColumn() !== false;
    } catch (Exception $e) {
        try {
            $result = $pdo->query("SELECT {$column} FROM {$table} LIMIT 1");
            return $result !== false;
        } catch (Exception $e) {
            return false;
        }
    }
}

// Inicializa configurações
$env = EnvironmentConfig::getInstance();
$textConfig = TextConfig::getInstance();
$styleConfig = StyleConfig::getInstance();

// Carrega as configurações iniciais do arquivo settings.php
$initial_settings = require __DIR__ . '/config/settings.php';

echo "<h1>🚀 " . $textConfig->get('setup_title') . "</h1>";
echo "<style>
    * { box-sizing: border-box; }
    body {
        font-family: " . $styleConfig->get('typography.font_family') . "; 
        line-height: " . $styleConfig->get('typography.line_height') . "; 
        margin: 0; padding: 0;
        background: linear-gradient(145deg, #1a1a2e 0%, #16213e 25%, #0f3460 50%, #533483 75%, #7209b7 100%);
        min-height: 100vh;
        position: relative;
        overflow-x: hidden;
    }
    
    body::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: radial-gradient(ellipse at 20% 50%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                    radial-gradient(ellipse at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                    radial-gradient(ellipse at 40% 80%, rgba(120, 255, 198, 0.3) 0%, transparent 50%);
        pointer-events: none;
    }
    
    .setup-container { 
        max-width: 900px;
        margin: 0 auto;
        padding: 20px;
        position: relative;
        z-index: 1;
    }
    
    .setup-card { 
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        padding: 50px; 
        border-radius: 30px; 
        box-shadow: 0 30px 100px rgba(0, 0, 0, 0.2), 
                    0 10px 40px rgba(0, 0, 0, 0.1),
                    inset 0 1px 0 rgba(255, 255, 255, 0.6);
        animation: setupFadeIn 1.2s ease-out;
        position: relative;
        margin: 40px auto;
        overflow: hidden;
    }
    
    .setup-card::before {
        content: '';
        position: absolute;
        top: -2px;
        left: -2px;
        right: -2px;
        bottom: -2px;
        background: linear-gradient(45deg, #7209b7, #533483, #0f3460, #16213e, #7209b7);
        border-radius: 32px;
        z-index: -1;
        animation: borderRotate 4s linear infinite;
    }
    
    @keyframes setupFadeIn {
        from { 
            opacity: 0; 
            transform: translateY(40px) scale(0.95); 
        }
        to { 
            opacity: 1; 
            transform: translateY(0) scale(1); 
        }
    }
    
    @keyframes borderRotate {
        0% { filter: hue-rotate(0deg); }
        100% { filter: hue-rotate(360deg); }
    }
    
    h1 { 
        color: #1a1a2e; 
        text-align: center; 
        margin-bottom: 50px; 
        font-size: 3.5rem; 
        font-weight: 900;
        background: linear-gradient(135deg, #7209b7, #533483, #0f3460);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        position: relative;
        text-shadow: 0 5px 15px rgba(114, 9, 183, 0.2);
        letter-spacing: -1px;
    }
    
    h1::after {
        content: '';
        display: block;
        width: 120px;
        height: 6px;
        background: linear-gradient(135deg, #7209b7, #533483);
        margin: 20px auto;
        border-radius: 3px;
        animation: glowPulse 2s ease-in-out infinite alternate;
    }
    
    @keyframes glowPulse {
        from { 
            box-shadow: 0 0 20px rgba(114, 9, 183, 0.4); 
        }
        to { 
            box-shadow: 0 0 40px rgba(114, 9, 183, 0.8); 
        }
    }
        margin: 20px auto;
        border-radius: 2px;
    }
    h2 { 
        color: #4a5568; 
        border-left: 5px solid #667eea; 
        padding: 20px 0 20px 25px; 
        margin: 40px 0 25px 0;
        background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
        border-radius: 12px;
        font-weight: 600;
        font-size: 1.4rem;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.1);
        position: relative;
    }
    h2::before {
        content: '⚙️';
        margin-right: 10px;
        font-size: 1.2em;
    }
    h3 {
        color: #2d3748;
        margin: 25px 0 15px 0;
        font-weight: 600;
        font-size: 1.2rem;
    }
    p { margin: 15px 0; padding: 10px 0; }
    .success { 
        color: " . $styleConfig->get('colors.success') . "; 
        font-weight: 600; 
        background: linear-gradient(135deg, #f0fff4 0%, #e6fffa 100%);
        padding: 15px 20px;
        border-radius: 12px;
        border-left: 5px solid #48bb78;
        margin: 12px 0;
        box-shadow: 0 4px 15px rgba(72, 187, 120, 0.1);
        position: relative;
    }
    .success::before {
        content: '✅';
        margin-right: 8px;
    }
    .error { 
        color: " . $styleConfig->get('colors.error') . "; 
        font-weight: 600;
        background: linear-gradient(135deg, #fef5e7 0%, #fed7d7 100%);
        padding: 15px 20px;
        border-radius: 12px;
        border-left: 5px solid #f56565;
        margin: 12px 0;
        box-shadow: 0 4px 15px rgba(245, 101, 101, 0.1);
    }
    .error::before {
        content: '❌';
        margin-right: 8px;
    }
    .info { 
        color: " . $styleConfig->get('colors.info') . ";
        background: linear-gradient(135deg, #ebf8ff 0%, #bee3f8 100%);
        padding: 15px 20px;
        border-radius: 12px;
        border-left: 5px solid #4299e1;
        margin: 12px 0;
        box-shadow: 0 4px 15px rgba(66, 153, 225, 0.1);
    }
    .info::before {
        content: 'ℹ️';
        margin-right: 8px;
    }
    .warning { 
        background: linear-gradient(135deg, #fffaf0 0%, #ffeaa7 100%); 
        color: #b7791f; 
        padding: 25px; 
        border: 2px solid #fbd38d; 
        border-radius: 15px; 
        margin: 30px 0;
        box-shadow: 0 8px 25px rgba(247, 162, 24, 0.15);
        position: relative;
    }
    .warning::before {
        content: '⚠️';
        font-size: 1.5em;
        margin-right: 10px;
    }
    .warning h3 {
        margin-top: 0;
        color: #b7791f;
        font-size: 1.3rem;
    }
    code { 
        background: linear-gradient(135deg, #edf2f7 0%, #e2e8f0 100%); 
        padding: 6px 12px; 
        border-radius: 8px; 
        font-family: 'Monaco', 'Menlo', 'Courier New', monospace;
        color: #2d3748;
        font-size: 0.9em;
        border: 1px solid #cbd5e0;
    }
    ul {
        background: #f7fafc;
        padding: 20px;
        border-radius: 12px;
        margin: 15px 0;
    }
    ul li {
        margin: 10px 0;
        padding: 8px 0;
    }
    ul li a {
        color: #667eea;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.3s ease;
    }
    ul li a:hover {
        color: #764ba2;
        text-decoration: underline;
    }
    .progress {
        background: #e2e8f0;
        height: 8px;
        border-radius: 4px;
        margin: 20px 0;
        overflow: hidden;
    }
    .progress-bar {
        background: linear-gradient(90deg, #667eea, #764ba2);
        height: 100%;
        transition: width 0.3s ease;
        animation: pulse 2s ease-in-out infinite alternate;
    }
    @keyframes pulse {
        from { opacity: 0.8; }
        to { opacity: 1; }
    }
    .completion-banner {
        background: linear-gradient(135deg, #48bb78, #38a169);
        color: white;
        padding: 25px;
        border-radius: 15px;
        text-align: center;
        margin: 30px 0;
        box-shadow: 0 10px 30px rgba(72, 187, 120, 0.2);
    }
    .completion-banner h2 {
        color: white;
        background: none;
        border: none;
        margin: 0 0 15px 0;
        padding: 0;
    }
</style>";

echo "<div class='setup-container'><div class='setup-card'>";

try {
    $db = DatabaseConfig::getInstance()->getConnection();
    echo "<p class='success'>✅ Conexão com o banco de dados estabelecida com sucesso!</p>";
    
    // --- PASSO 1: Tabela de APIs ---
    echo "<h2>1. Configurando Tabela de APIs (`tb_api_config`)</h2>";
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_api_config` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `version` VARCHAR(20) NOT NULL UNIQUE,
        `name` VARCHAR(100) NOT NULL,
        `base_url` VARCHAR(500) NOT NULL,
        `movie_endpoint` VARCHAR(255) NOT NULL,
        `tv_endpoint` VARCHAR(255) NOT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `priority` INT DEFAULT 999,
        `timeout` INT DEFAULT 30,
        `user_agent` VARCHAR(255) DEFAULT 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
        `response_parser_profile` TEXT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "<p class='success'>- Tabela `tb_api_config` verificada/criada.</p>";

    if (!columnExists($db, 'tb_api_config', 'is_active')) {
        echo "<p class='info'>- Adicionando coluna `is_active` à tabela `tb_api_config`...</p>";
        $db->exec("ALTER TABLE `tb_api_config` ADD COLUMN `is_active` TINYINT(1) DEFAULT 1 AFTER `tv_endpoint`;");
        echo "<p class='success'>- Coluna `is_active` adicionada com sucesso.</p>";
    }

    if (!columnExists($db, 'tb_api_config', 'theme_color')) {
        echo "<p class='info'>- Adicionando colunas de tema à tabela `tb_api_config`...</p>";
        $db->exec("ALTER TABLE `tb_api_config` 
            ADD COLUMN `theme_color` VARCHAR(255) NULL COMMENT 'Cor ou gradiente CSS para o tema do player' AFTER `response_parser_profile`,
            ADD COLUMN `theme_text` VARCHAR(100) NULL COMMENT 'Texto que aparece no tema do player' AFTER `theme_color`;
        ");
        echo "<p class='success'>- Colunas `theme_color` e `theme_text` adicionadas com sucesso.</p>";
    }
    
    // --- PASSO 2: Tabela de Mapeamento de Hosts ---
    echo "<h2>2. Criando Tabela de Hosts (`tb_host_mappings`)</h2>";
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_host_mappings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `api_host_key` VARCHAR(100) NOT NULL UNIQUE KEY,
        `gdplayer_host` VARCHAR(100) NOT NULL,
        `is_gdplayer_compatible` TINYINT(1) DEFAULT 0,
        `url_pattern` VARCHAR(255) NULL,
        KEY `idx_gdplayer_host` (`gdplayer_host`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela `tb_host_mappings` criada com sucesso.</p>";

    // --- PASSO 3: Tabelas do Sistema de Pontuação (Scoring) ---
    echo "<h2>3. Configurando Sistema de Pontuação</h2>";
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_scoring_rules` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `rule_type` ENUM('keyword', 'server', 'api', 'language') NOT NULL,
        `rule_key` VARCHAR(100) NOT NULL,
        `score` INT NOT NULL,
        UNIQUE KEY `unique_rule` (`rule_type`, `rule_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela `tb_scoring_rules` criada com sucesso.</p>";
    
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_scoring_config` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `config_name` VARCHAR(50) NOT NULL DEFAULT 'default',
        `api_scores` TEXT NOT NULL,
        `server_scores` TEXT NOT NULL,
        `quality_keywords` TEXT NOT NULL,
        `language_priorities` TEXT NOT NULL,
        `host_id_patterns` TEXT NOT NULL,
        `bonuses_config` TEXT NOT NULL,
        `penalties_config` TEXT NOT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;");
    echo "<p class='success'>- Tabela `tb_scoring_config` criada com sucesso.</p>";
    
    if (!columnExists($db, 'tb_scoring_config', 'is_active')) {
        echo "<p class='info'>- Adicionando coluna `is_active` à tabela `tb_scoring_config`...</p>";
        $db->exec("ALTER TABLE `tb_scoring_config` ADD COLUMN `is_active` TINYINT(1) DEFAULT 1 AFTER `penalties_config`;");
        echo "<p class='success'>- Coluna `is_active` adicionada com sucesso.</p>";
    }

    // --- PASSO 4: Tabelas de Configurações Gerais e Perfis ---
    echo "<h2>4. Configurando Tabelas de Configurações, Textos e Perfis</h2>";
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_general_settings` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `setting_key` VARCHAR(100) NOT NULL UNIQUE,
      `setting_value` TEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela `tb_general_settings` criada com sucesso.</p>";
    
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_player_texts` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `text_key` VARCHAR(100) NOT NULL,
      `text_value` TEXT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
     echo "<p class='success'>- Tabela `tb_player_texts` verificada/criada.</p>";

    if (!columnExists($db, 'tb_player_texts', 'language_code')) {
        echo "<p class='info'>- Detectada versão antiga da tabela `tb_player_texts`. Atualizando para formato multilíngue...</p>";
        $db->exec("ALTER TABLE `tb_player_texts` ADD COLUMN `language_code` VARCHAR(10) NOT NULL DEFAULT 'pt-BR' AFTER `text_value`;");
        $stmt = $db->query("SHOW INDEX FROM `tb_player_texts` WHERE `Column_name` = 'text_key' AND `Non_unique` = 0");
        $unique_index = $stmt->fetch();
        if ($unique_index && $unique_index['Key_name'] !== 'PRIMARY') {
            $db->exec("ALTER TABLE `tb_player_texts` DROP INDEX `{$unique_index['Key_name']}`;");
            echo "<p class='info'>- Índice único antigo (`{$unique_index['Key_name']}`) removido.</p>";
        }
        $db->exec("ALTER TABLE `tb_player_texts` ADD UNIQUE KEY `unique_text_lang` (`text_key`, `language_code`);");
        echo "<p class='success'>- Tabela `tb_player_texts` atualizada com sucesso.</p>";
    }

    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_site_profiles` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `profile_key` VARCHAR(50) NOT NULL UNIQUE,
        `profile_name` VARCHAR(100) NOT NULL,
        `active_apis` TEXT NULL,
        `active_languages` TEXT NULL,
        `tmdb_language` VARCHAR(10) DEFAULT 'pt-BR',
        `text_language` VARCHAR(10) DEFAULT 'pt-BR'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela de Perfis de Site `tb_site_profiles` criada com sucesso.</p>";

    if (!columnExists($db, 'tb_site_profiles', 'multi_api_enabled')) {
        $db->exec("ALTER TABLE `tb_site_profiles` 
                   ADD COLUMN `multi_api_enabled` TINYINT(1) DEFAULT 0 AFTER `text_language`,
                   ADD COLUMN `multi_api_versions` TEXT NULL AFTER `multi_api_enabled`");
        echo "<p class='success'>- Colunas multi-API adicionadas à tabela `tb_site_profiles`.</p>";
    }
    
    if (!columnExists($db, 'tb_site_profiles', 'multi_api_theme_color')) {
        $db->exec("ALTER TABLE `tb_site_profiles` 
                   ADD COLUMN `multi_api_theme_color` VARCHAR(255) NULL COMMENT 'Cor ou gradiente CSS para o tema Multi-API' AFTER `multi_api_versions`,
                   ADD COLUMN `multi_api_theme_text` VARCHAR(100) NULL COMMENT 'Texto que aparece no tema Multi-API' AFTER `multi_api_theme_color`");
        echo "<p class='success'>- Colunas de tema Multi-API adicionadas à tabela `tb_site_profiles`.</p>";
    }

    // --- PASSO 5: Tabelas de Segurança e Analytics ---
    echo "<h2>5. Configurando Tabelas de Segurança e Analytics</h2>";
    
    // Admin Users Table
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_admin_users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL,
        `email` VARCHAR(100) DEFAULT '',
        `is_active` TINYINT(1) DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `last_login` TIMESTAMP NULL DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela de Usuários Admin `tb_admin_users` criada com sucesso.</p>";

    // Admin Activity Log Table
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_admin_activity_log` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `action` VARCHAR(100) NOT NULL,
        `details` JSON DEFAULT NULL,
        `ip_address` VARCHAR(45) DEFAULT NULL,
        `user_agent` TEXT DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_action` (`action`),
        INDEX `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela de Log de Atividades Admin `tb_admin_activity_log` criada com sucesso.</p>";

    // Analytics Log Table
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_analytics_log` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `event_type` VARCHAR(50) NOT NULL,
        `tmdb_id` VARCHAR(20) DEFAULT NULL,
        `content_type` ENUM('movie', 'tv') DEFAULT NULL,
        `season` INT DEFAULT NULL,
        `episode` INT DEFAULT NULL,
        `api_used` VARCHAR(20) DEFAULT NULL,
        `language` VARCHAR(10) DEFAULT NULL,
        `site_profile` VARCHAR(50) DEFAULT NULL,
        `success` TINYINT(1) DEFAULT 1,
        `error_message` TEXT DEFAULT NULL,
        `error_details` JSON DEFAULT NULL,
        `ip_address` VARCHAR(45) DEFAULT NULL,
        `user_agent` TEXT DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_event_type` (`event_type`),
        INDEX `idx_tmdb_id` (`tmdb_id`),
        INDEX `idx_api_used` (`api_used`),
        INDEX `idx_created_at` (`created_at`),
        INDEX `idx_success` (`success`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela de Analytics `tb_analytics_log` criada com sucesso.</p>";

    // --- PASSO 6: Tabelas de Vídeos ---
    echo "<h2>6. Criando Tabelas de Vídeos</h2>";
    
    // Main Videos Table
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_videos` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(255) NOT NULL,
        `host` VARCHAR(100) NOT NULL,
        `host_id` VARCHAR(255) NOT NULL,
        `uid` INT DEFAULT 1,
        `created` INT NOT NULL,
        `updated` INT NOT NULL,
        `poster` VARCHAR(500) DEFAULT NULL,
        `status` TINYINT(1) DEFAULT 1,
        `slug` VARCHAR(255) NOT NULL,
        INDEX `idx_host` (`host`),
        INDEX `idx_status` (`status`),
        INDEX `idx_slug` (`slug`),
        INDEX `idx_created` (`created`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela `tb_videos` criada com sucesso.</p>";

    // Video ID Mapping Table
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_video_id` (
        `id` INT PRIMARY KEY,
        `tmdb_id` VARCHAR(20) NOT NULL,
        `imdb_id` VARCHAR(20) DEFAULT NULL,
        `type` ENUM('movie', 'tv') NOT NULL,
        `language` VARCHAR(10) NOT NULL,
        `slug` VARCHAR(255) NOT NULL,
        `season` INT DEFAULT NULL,
        `episode` INT DEFAULT NULL,
        `fuente` VARCHAR(20) DEFAULT NULL,
        INDEX `idx_tmdb_id` (`tmdb_id`),
        INDEX `idx_imdb_id` (`imdb_id`),
        INDEX `idx_type` (`type`),
        INDEX `idx_language` (`language`),
        INDEX `idx_slug` (`slug`),
        INDEX `idx_season_episode` (`season`, `episode`),
        FOREIGN KEY (`id`) REFERENCES `tb_videos`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela `tb_video_id` criada com sucesso.</p>";

    // Alternative Servers Table
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_videos_alternatives` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `vid` INT NOT NULL,
        `host` VARCHAR(100) NOT NULL,
        `host_id` VARCHAR(255) NOT NULL,
        `order` INT DEFAULT 1,
        INDEX `idx_vid` (`vid`),
        INDEX `idx_host` (`host`),
        INDEX `idx_order` (`order`),
        FOREIGN KEY (`vid`) REFERENCES `tb_videos`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela `tb_videos_alternatives` criada com sucesso.</p>";

    // --- PASSO 7: Tabelas do Agendador de Tarefas (Cron Jobs) ---
    echo "<h2>7. Configurando Agendador de Tarefas (Cron Jobs)</h2>";
    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_cron_jobs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(255) NOT NULL,
        `description` TEXT NULL,
        `command` TEXT NOT NULL,
        `schedule` VARCHAR(100) DEFAULT '* * * * *' COMMENT 'Formato Cron: minuto hora dia mês dia_da_semana',
        `is_active` TINYINT(1) DEFAULT 1,
        `last_run` DATETIME NULL,
        `last_status` ENUM('success', 'error', 'running') NULL,
        `last_output` TEXT NULL,
        `last_error` TEXT NULL,
        `last_execution_time` DECIMAL(10,2) NULL COMMENT 'Tempo em milissegundos',
        `run_count` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_active` (`is_active`),
        INDEX `idx_last_run` (`last_run`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela `tb_cron_jobs` verificada/criada com a estrutura mais recente.</p>";

    // *** INÍCIO DA MIGRAÇÃO ROBUSTA PARA tb_cron_jobs ***
    echo "<p class='info'>- Iniciando migração robusta para a tabela `tb_cron_jobs`...</p>";

    // 1. Handle legacy 'job_name' column
    if (columnExists($db, 'tb_cron_jobs', 'job_name')) {
        if (!columnExists($db, 'tb_cron_jobs', 'name')) {
            $db->exec("ALTER TABLE `tb_cron_jobs` CHANGE `job_name` `name` VARCHAR(255) NOT NULL;");
            echo "<p class='success'>- Coluna legada 'job_name' foi renomeada para 'name'.</p>";
        } else {
            $db->exec("ALTER TABLE `tb_cron_jobs` DROP COLUMN `job_name`;");
            echo "<p class='success'>- Coluna legada e duplicada 'job_name' foi removida.</p>";
        }
    }

    // 2. Handle legacy 'job_script' column
    if (columnExists($db, 'tb_cron_jobs', 'job_script')) {
        $db->exec("ALTER TABLE `tb_cron_jobs` DROP COLUMN `job_script`;");
        echo "<p class='success'>- Coluna legada 'job_script' foi removida.</p>";
    }

    // 3. Add all other columns if they are missing
    $columnsToAdd = [
        'name' => ['type' => 'VARCHAR(255) NOT NULL', 'after' => 'id'],
        'description' => ['type' => 'TEXT NULL', 'after' => 'name'],
        'command' => ['type' => 'TEXT NOT NULL', 'after' => 'description'],
        'schedule' => ['type' => "VARCHAR(100) DEFAULT '* * * * *'", 'after' => 'command'],
        'is_active' => ['type' => 'TINYINT(1) DEFAULT 1', 'after' => 'schedule'],
        'last_run' => ['type' => 'DATETIME NULL', 'after' => 'is_active'],
        'last_status' => ['type' => "ENUM('success', 'error', 'running') NULL", 'after' => 'last_run'],
        'last_output' => ['type' => 'TEXT NULL', 'after' => 'last_status'],
        'last_error' => ['type' => 'TEXT NULL', 'after' => 'last_output'],
        'last_execution_time' => ['type' => "DECIMAL(10,2) NULL", 'after' => 'last_error'],
        'run_count' => ['type' => 'INT DEFAULT 0', 'after' => 'last_execution_time'],
        'created_at' => ['type' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP', 'after' => 'run_count'],
        'updated_at' => ['type' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP', 'after' => 'created_at'],
    ];

    foreach ($columnsToAdd as $column => $details) {
        if (!columnExists($db, 'tb_cron_jobs', $column)) {
            $db->exec("ALTER TABLE `tb_cron_jobs` ADD COLUMN `{$column}` {$details['type']} AFTER `{$details['after']}`;");
            echo "<p class='success'>- Coluna '{$column}' adicionada com sucesso.</p>";
        }
    }
    echo "<p class='success'>- Migração da tabela `tb_cron_jobs` finalizada com sucesso.</p>";
    // *** FIM DA MIGRAÇÃO ROBUSTA ***

    $db->exec("
    CREATE TABLE IF NOT EXISTS `tb_cron_logs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `job_id` INT NOT NULL,
        `status` ENUM('success', 'error') NOT NULL,
        `output` TEXT NULL,
        `error` TEXT NULL,
        `execution_time` DECIMAL(10,2) NULL COMMENT 'Tempo em milissegundos',
        `exit_code` INT NULL,
        `executed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_job_id` (`job_id`),
        INDEX `idx_status` (`status`),
        INDEX `idx_executed_at` (`executed_at`),
        FOREIGN KEY (`job_id`) REFERENCES `tb_cron_jobs`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "<p class='success'>- Tabela `tb_cron_logs` criada com sucesso.</p>";

    // --- PASSO 8: Populando as tabelas com os dados iniciais ---
    echo "<h2>8. Populando as tabelas com as configurações iniciais</h2>";

    // Populando APIs
    $stmt = $db->prepare("INSERT INTO `tb_api_config` (version, name, base_url, movie_endpoint, tv_endpoint, is_active, priority, timeout, response_parser_profile, theme_color, theme_text) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), base_url=VALUES(base_url), priority=VALUES(priority), response_parser_profile=VALUES(response_parser_profile), theme_color=VALUES(theme_color), theme_text=VALUES(theme_text)");
    foreach ($initial_settings['initial_apis'] as $api) {
        $stmt->execute([$api['version'], $api['name'], $api['base_url'], $api['movie_endpoint'], $api['tv_endpoint'], $api['is_active'], $api['priority'], $api['timeout'], $api['parser_profile'], $api['theme_color'], $api['theme_text']]);
    }
    echo "<p class='success'>- " . count($initial_settings['initial_apis']) . " APIs foram inseridas/atualizadas.</p>";
    
    // Populando Mapeamento de Hosts
    $comprehensive_host_mappings = [
        ['firevideoplayer', 'firevideoplayer', 1, '%s'],
        ['servidor_premium', 'firevideoplayer', 1, '%s'],
        ['superflix', 'firevideoplayer', 1, '%s'],
        ['dood', 'dood', 1, 'https://dood.to/e/%s'],
        ['filemoon', 'filemoon', 1, 'https://filemoon.to/d/%s'],
        ['mixdrop', 'mixdrop', 1, 'https://mixdrop.ag/f/%s'],
        ['streamtape', 'streamtape', 1, 'https://stapadblockuser.xyz/e/%s'],
        ['streamhg', 'streamhg', 1, 'https://hglink.to/%s'],
        ['streamwish', 'streamhg', 1, 'https://hglink.to/%s'],
        ['playerwish', 'streamhg', 1, 'https://hglink.to/%s'],
        ['earnvids', 'earnvids', 1, 'https://movearnpre.com/file/%s'],
        ['vidhide', 'earnvids', 1, 'https://movearnpre.com/file/%s'],
        ['playhide', 'earnvids', 1, 'https://movearnpre.com/file/%s'],
        ['voe', 'voe', 1, 'https://voe.sx/%s'],
        ['supervideo', 'supervideo', 1, 'https://supervideo.cc/%s'],
        ['vidguard', 'vidguard', 1, 'https://listeamed.net/v/%s'],
        ['bembed', 'vidguard', 1, 'https://listeamed.net/v/%s'],
        ['vidmoly', 'vidmoly', 1, 'https://vidmoly.me/w/%s'],
        ['vidoza', 'vidoza', 1, 'https://videzz.net/%s'],
        ['mp4upload', 'mp4upload', 1, 'https://www.mp4upload.com/%s'],
        ['goodstream', 'goodstream', 1, 'https://goodstream.one/%s'],
        ['streamvid', 'streamvid', 1, 'https://streamvid.net/%s'],
        ['fembed', 'fembed', 0, ''],
        ['youtube', 'youtube', 0, ''],
        ['netu', 'netu', 1, 'https://waaw.to/f/%s'],
        ['acteia', 'direct', 1, '%s'],
        ['direct', 'direct', 1, '%s'],
        ['gocine', 'direct', 1, '%s'],
        ['playcine', 'direct', 1, '%s']
    ];
    
    $stmt = $db->prepare("INSERT INTO `tb_host_mappings` (api_host_key, gdplayer_host, is_gdplayer_compatible, url_pattern) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE gdplayer_host=VALUES(gdplayer_host), is_gdplayer_compatible=VALUES(is_gdplayer_compatible), url_pattern=VALUES(url_pattern)");
    foreach ($comprehensive_host_mappings as $mapping) {
        $stmt->execute($mapping);
    }
    echo "<p class='success'>- " . count($comprehensive_host_mappings) . " mapeamentos de hosts foram inseridos/atualizados.</p>";

    // Populando Regras de Pontuação
    $comprehensive_scoring_rules = [
        ['api', 'v11', 45], ['api', 'v10', 32], ['api', 'v9', 28], ['api', 'v8', 30], ['api', 'v7', 40], ['api', 'v6', 20], ['api', 'v5', 35], ['api', 'v4', 25], ['api', 'v3', 8], ['api', 'v2', 10], ['api', 'v1', 12],
        ['language', 'latino', 10], ['language', 'español', 8], ['language', 'portugues', 9], ['language', 'subtitulado', 6], ['language', 'legendado', 6], ['language', 'en', 4], ['language', 'ingles', 4], ['language', 'japones', 3],
        ['server', 'gocine', 40], ['server', 'playcine', 35], ['server', 'direct', 35], ['server', 'firevideoplayer', 30], ['server', 'filemoon', 15], ['server', 'earnvids', 14], ['server', 'playhide', 14], ['server', 'streamhg', 13], ['server', 'playerwish', 13], ['server', 'supervideo', 12], ['server', 'bembed', 12], ['server', 'vidguard', 9], ['server', 'mixdrop', 10], ['server', 'voe', 8], ['server', 'streamtape', 7], ['server', 'vidmoly', 7], ['server', 'mp4upload', 6], ['server', 'goodstream', 6], ['server', 'dood', 5], ['server', 'vidoza', 5], ['server', 'streamvid', 5], ['server', 'netu', 2], ['server', 'fembed', 0], ['server', 'youtube', 0],
        ['keyword', '4k', 30], ['keyword', 'uhd', 30], ['keyword', '2160p', 30], ['keyword', 'remux', 28], ['keyword', '1080p', 25], ['keyword', 'bluray', 23], ['keyword', 'internal', 20], ['keyword', 'web-dl', 18], ['keyword', 'hd', 15], ['keyword', '720p', 12], ['keyword', 'webrip', 10], ['keyword', 'hdtv', 8], ['keyword', 'proper', 7], ['keyword', 'dvdrip', 5], ['keyword', 'xvid', 3], ['keyword', 'repack', 2],
        ['keyword', 'workprint', -30], ['keyword', 'cam', -25], ['keyword', 'ts', -20], ['keyword', 'telesync', -20], ['keyword', 'tc', -18], ['keyword', 'screener', -15], ['keyword', 'r5', -10]
    ];
    
    $stmt = $db->prepare("INSERT INTO `tb_scoring_rules` (rule_type, rule_key, score) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE score=VALUES(score)");
    foreach ($comprehensive_scoring_rules as $rule) {
        $stmt->execute($rule);
    }
    echo "<p class='success'>- " . count($comprehensive_scoring_rules) . " regras de pontuação foram inseridas/atualizadas.</p>";
    
    // Populando Configurações Gerais
    $stmt = $db->prepare("INSERT INTO `tb_general_settings` (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
    foreach ($initial_settings['initial_general_settings'] as $key => $value) {
        $stmt->execute([$key, $value]);
    }
    echo "<p class='success'>- " . count($initial_settings['initial_general_settings']) . " configurações gerais foram inseridas/atualizadas.</p>";

    // Populando Textos do Player (Multilíngue)
    $stmt = $db->prepare("INSERT INTO `tb_player_texts` (text_key, text_value, language_code) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE text_value=VALUES(text_value)");
    $text_count = 0;
    foreach ($initial_settings['initial_player_texts'] as $lang_code => $texts) {
        foreach ($texts as $key => $value) {
            $stmt->execute([$key, $value, $lang_code]);
            $text_count++;
        }
    }
    echo "<p class='success'>- " . $text_count . " textos do player (em " . count($initial_settings['initial_player_texts']) . " idiomas) foram inseridos/atualizados.</p>";
    
    // Populando Perfis de Site
    $stmt = $db->prepare("INSERT INTO `tb_site_profiles` (profile_key, profile_name, active_apis, active_languages, tmdb_language, text_language, multi_api_enabled, multi_api_versions, multi_api_theme_color, multi_api_theme_text) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE profile_name=VALUES(profile_name), multi_api_enabled=VALUES(multi_api_enabled), multi_api_versions=VALUES(multi_api_versions), multi_api_theme_color=VALUES(multi_api_theme_color), multi_api_theme_text=VALUES(multi_api_theme_text)");
    foreach ($initial_settings['initial_site_profiles'] as $profile) {
        $stmt->execute([
            $profile['profile_key'], $profile['profile_name'], 
            json_encode($profile['active_apis']), json_encode($profile['active_languages']),
            $profile['tmdb_language'], $profile['text_language'],
            $profile['multi_api_enabled'] ? 1 : 0, json_encode($profile['multi_api_versions']),
            $profile['multi_api_theme_color'] ?? null, $profile['multi_api_theme_text'] ?? null
        ]);
    }
    echo "<p class='success'>- " . count($initial_settings['initial_site_profiles']) . " perfis de site iniciais foram inseridos/atualizados.</p>";
    
    // Populando Configuração de Pontuação (tb_scoring_config)
    $default_scoring_config = [
        'config_name' => 'default',
        'api_scores' => json_encode(['v11' => 45, 'v10' => 32, 'v9' => 28, 'v8' => 30, 'v7' => 40, 'v6' => 35, 'v5' => 30, 'v4' => 25, 'v3' => 15, 'v2' => 10, 'v1' => 5]),
        'server_scores' => json_encode(['gocine' => 40, 'playcine' => 35, 'ultraplayer' => 35, 'ultrastream' => 35, 'direct' => 35, 'v7player' => 30, 'v6player' => 25, 'v6embed' => 25, 'firevideoplayer' => 30, 'servidor_premium' => 30, 'filemoon' => 15, 'earnvids' => 14, 'playhide' => 14, 'streamhg' => 13, 'playerwish' => 13, 'supervideo' => 12, 'bembed' => 12, 'mixdrop' => 10, 'vidguard' => 9, 'voe' => 8, 'streamtape' => 7, 'vidmoly' => 7, 'dood' => 5, 'vidoza' => 5, 'mp4upload' => 6, 'goodstream' => 6, 'streamvid' => 5, 'netu' => 2, 'fembed' => 0, 'youtube' => 0]),
        'quality_keywords' => json_encode(['8k' => 40, 'uhd+' => 35, '4k+' => 35, '4k' => 30, 'uhd' => 30, '2160p' => 30, 'remux' => 28, '1080p' => 25, 'bluray' => 23, 'blu-ray' => 23, 'internal' => 20, 'web-dl' => 18, 'webdl' => 18, 'hd' => 15, '720p' => 12, 'webrip' => 10, 'hdtv' => 8, 'proper' => 7, 'dvdrip' => 5, 'xvid' => 3, 'repack' => 2, 'cam' => -25, 'ts' => -20, 'telesync' => -20, 'screener' => -15, 'workprint' => -30, 'r5' => -10, 'tc' => -18, 'telecine' => -18]),
        'language_priorities' => json_encode(['latino' => 12, 'español' => 10, 'portugues' => 11, 'legendado' => 8, 'subtitulado' => 8, 'en' => 6, 'japones' => 4, 'fr' => 3, 'it' => 3, 'de' => 2]),
        'host_id_patterns' => json_encode(['v11' => '{id}', 'v10' => '{id}', 'v9' => '{id}', 'v8' => '{id}', 'v7' => 'https://ultra-player.com/stream/{id}', 'v6' => 'https://player-v6.com/embed/{id}', 'v5' => 'https://llanfairpwllgwyngyll.com/video/{id}', 'v4' => '{id}', 'v3' => '{id}', 'v2' => '{id}', 'v1' => '{id}']),
        'bonuses_config' => json_encode(['v11_gocine_bonus' => 30, 'v10_peliplay_bonus' => 22, 'v9_megafrix_bonus' => 18, 'v8_playcine_bonus' => 20, 'v7_ultra_bonus' => 25, 'v6_next_gen_bonus' => 20, 'v5_superflix_bonus' => 20, 'v4_gnula_hd_bonus' => 15, 'multi_language_bonus' => 10, 'premium_server_bonus' => 12, 'ultra_server_bonus' => 15]),
        'penalties_config' => json_encode(['cam_quality_penalty' => -30, 'poor_server_penalty' => -10, 'timeout_penalty' => -5, 'missing_language_penalty' => -8]),
        'is_active' => 1
    ];
    
    $stmt = $db->prepare("INSERT INTO `tb_scoring_config` (config_name, api_scores, server_scores, quality_keywords, language_priorities, host_id_patterns, bonuses_config, penalties_config, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE api_scores=VALUES(api_scores), server_scores=VALUES(server_scores), quality_keywords=VALUES(quality_keywords), language_priorities=VALUES(language_priorities), host_id_patterns=VALUES(host_id_patterns), bonuses_config=VALUES(bonuses_config), penalties_config=VALUES(penalties_config)");
    $stmt->execute(array_values($default_scoring_config));
    echo "<p class='success'>- Configuração de pontuação padrão (tb_scoring_config) foi inserida/atualizada.</p>";

    // --- PASSO 9: Configurando Sistema de Log de Erros Aprimorado ---
    echo "<h2>9. Configurando Sistema de Log de Erros Aprimorado</h2>";
    
    if (!columnExists($db, 'tb_analytics_log', 'error_details')) {
        $db->exec("ALTER TABLE `tb_analytics_log` ADD COLUMN `error_details` JSON DEFAULT NULL AFTER `error_message`");
        echo "<p class='success'>✅ Coluna `error_details` adicionada à tabela `tb_analytics_log`.</p>";
    } else {
        echo "<p class='info'>ℹ️ Coluna `error_details` já existe na tabela `tb_analytics_log`.</p>";
    }
    
    echo "<p class='success'><strong>🎉 Sistema de log de erros aprimorado configurado!</strong></p>";

    // --- Finalização ---
    echo "<div class='completion-banner'>";
    echo "<h2>🎉 Instalação e Migração Concluídas!</h2>";
    echo "<p><strong>O sistema agora está configurado para operar com Perfis de Site e Temas.</strong></p>";
    echo "</div>";
    
    echo "<ul>";
    echo "<li>🎛️ <strong><a href='dashboard.php' target='_blank'>Acessar o novo Dashboard de Administração</a></strong> para gerenciar tudo.</li>";
    echo "<li>🎬 <a href='play4.php/embed/movie/550?site=default' target='_blank'>Testar o Player com o Perfil Padrão</a></li>";
    echo "</ul>";
    
    echo "<h3>🔧 Utilitários de Teste e Diagnóstico</h3>";
    echo "<div class='info'>";
    echo "<p>Acesse o sistema unificado de utilitários para teste e diagnóstico:</p>";
    echo "<ul>";
    echo "<li>🛠️ <a href='utils/index.php' target='_blank'><strong>Sistema de Utilitários</strong></a> - Interface unificada para todas as ferramentas de diagnóstico</li>";
    echo "</ul>";
    echo "<p><strong>Note:</strong> Estes utilitários devem ser removidos em produção por razões de segurança.</p>";
    echo "</div>";
    
    echo "<div class='warning'>";
    echo "<h3>⚠️ " . $textConfig->get('setup_warning_title') . " ⚠️</h3>";
    echo "<p><strong>" . $textConfig->get('setup_warning_text') . "</strong></p>";
    echo "<p>" . $textConfig->get('setup_security_notice') . "</p>";
    echo "</div>";

} catch (Exception $e) {
    echo "<h2>❌ Erro Crítico Durante a Instalação</h2>";
    echo "<p class='error'>A instalação falhou: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p class='info'>Por favor, verifique suas credenciais de banco de dados em <code>config/database.php</code> e tente novamente.</p>";
}

echo "</div></div>";
