<?php
/**
 * Validador de Configuração do CineHax Play
 * Execute este script para verificar se sua configuração está correta
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html><html><head><title>Validador de Configuração CineHax Play</title>";
echo "<meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<link href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css' rel='stylesheet'>";
echo "<style>
    * { box-sizing: border-box; }
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        max-width: 1000px;
        margin: 0 auto;
        padding: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        min-height: 100vh;
        line-height: 1.6;
    }
    .container {
        background: white;
        border-radius: 20px;
        padding: 40px;
        box-shadow: 0 25px 80px rgba(0, 0, 0, 0.15);
        animation: slideIn 0.8s ease-out;
    }
    @keyframes slideIn {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    h1 {
        color: #2d3748;
        text-align: center;
        margin-bottom: 40px;
        font-size: 2.5rem;
        font-weight: 800;
        background: linear-gradient(135deg, #667eea, #764ba2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    h1::after {
        content: '';
        display: block;
        width: 80px;
        height: 4px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        margin: 20px auto;
        border-radius: 2px;
    }
    .success { 
        color: #38a169; 
        font-weight: 600; 
        background: linear-gradient(135deg, #f0fff4 0%, #e6fffa 100%);
        padding: 12px 18px;
        border-radius: 10px;
        border-left: 4px solid #38a169;
        margin: 8px 0;
        box-shadow: 0 4px 15px rgba(56, 161, 105, 0.1);
    }
    .error { 
        color: #e53e3e; 
        font-weight: 600;
        background: linear-gradient(135deg, #fef5e7 0%, #fed7d7 100%);
        padding: 12px 18px;
        border-radius: 10px;
        border-left: 4px solid #e53e3e;
        margin: 8px 0;
        box-shadow: 0 4px 15px rgba(229, 62, 62, 0.1);
    }
    .warning { 
        color: #d69e2e; 
        font-weight: 600;
        background: linear-gradient(135deg, #fffaf0 0%, #ffeaa7 100%);
        padding: 12px 18px;
        border-radius: 10px;
        border-left: 4px solid #d69e2e;
        margin: 8px 0;
        box-shadow: 0 4px 15px rgba(214, 158, 46, 0.1);
    }
    .info { 
        color: #3182ce; 
        background: linear-gradient(135deg, #ebf8ff 0%, #bee3f8 100%);
        padding: 12px 18px;
        border-radius: 10px;
        border-left: 4px solid #3182ce;
        margin: 8px 0;
        box-shadow: 0 4px 15px rgba(49, 130, 206, 0.1);
    }
    .section {
        background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
        padding: 30px;
        margin: 25px 0;
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        border: 1px solid #e2e8f0;
    }
    h2 {
        color: #4a5568;
        border-bottom: 3px solid #667eea;
        padding-bottom: 15px;
        margin-bottom: 25px;
        font-size: 1.5rem;
        font-weight: 700;
        display: flex;
        align-items: center;
    }
    h2 i {
        margin-right: 15px;
        color: #667eea;
        font-size: 1.3em;
    }
    ul { 
        margin: 15px 0; 
        padding: 0;
        list-style: none;
    }
    li { 
        margin: 10px 0; 
        padding: 12px 0;
        display: flex;
        align-items: center;
    }
    li i {
        margin-right: 10px;
        width: 20px;
        text-align: center;
    }
    .summary-box {
        text-align: center;
        padding: 30px;
        background: linear-gradient(135deg, #f7fafc 0%, #e6fffa 100%);
        border-radius: 15px;
        margin: 30px 0;
        border: 2px solid #38a169;
        box-shadow: 0 8px 25px rgba(56, 161, 105, 0.1);
    }
    .summary-box.error {
        background: linear-gradient(135deg, #fef5e7 0%, #fed7d7 100%);
        border-color: #e53e3e;
        box-shadow: 0 8px 25px rgba(229, 62, 62, 0.1);
    }
    .summary-box.warning {
        background: linear-gradient(135deg, #fffaf0 0%, #ffeaa7 100%);
        border-color: #d69e2e;
        box-shadow: 0 8px 25px rgba(214, 158, 46, 0.1);
    }
    .summary-icon {
        font-size: 3rem;
        margin-bottom: 15px;
    }
</style></head><body><div class='container'>";

echo "<h1><i class='fas fa-cogs'></i> Validador de Configuração CineHax Play</h1>";

$errors = [];
$warnings = [];
$successes = [];

// Verifica se os arquivos de configuração existem
echo "<div class='section'><h2><i class='fas fa-folder-open'></i> Verificação de Arquivos</h2><ul>";

$requiredFiles = [
    'config/EnvironmentConfig.php' => 'Carregador de variáveis de ambiente',
    'config/UrlConfig.php' => 'Configuração de URLs',
    'config/TextConfig.php' => 'Configuração de textos',
    'config/StyleConfig.php' => 'Configuração de estilos',
    'config/database.php' => 'Configuração do banco de dados',
    'config/settings.php' => 'Configurações iniciais',
    '.env.example' => 'Arquivo de exemplo de ambiente'
];

foreach ($requiredFiles as $file => $description) {
    if (file_exists(__DIR__ . '/../' . $file)) {
        echo "<li class='success'><i class='fas fa-check-circle'></i> {$file} - {$description}</li>";
        $successes[] = "Arquivo {$file} encontrado";
    } else {
        echo "<li class='error'><i class='fas fa-times-circle'></i> {$file} - {$description} (AUSENTE)</li>";
        $errors[] = "Arquivo obrigatório {$file} não encontrado";
    }
}

echo "</ul></div>";

// Verifica configuração de ambiente
echo "<div class='section'><h2>🌍 Verificação de Ambiente</h2><ul>";

try {
    require_once __DIR__ . '/../config/EnvironmentConfig.php';
    $env = EnvironmentConfig::getInstance();
    echo "<li class='success'>✅ EnvironmentConfig carregado com sucesso</li>";
    
    // Verifica .env
    if (file_exists(__DIR__ . '/../.env')) {
        echo "<li class='success'>✅ Arquivo .env encontrado</li>";
        $successes[] = "Arquivo .env configurado";
    } else {
        echo "<li class='warning'>⚠️ Arquivo .env não encontrado - usando variáveis do sistema</li>";
        $warnings[] = "Arquivo .env não encontrado, certifique-se de que as variáveis estejam configuradas no sistema";
    }
    
    // Verifica variáveis obrigatórias
    $requiredVars = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'TMDB_API_KEY'];
    foreach ($requiredVars as $var) {
        if ($env->has($var) && !empty($env->get($var))) {
            echo "<li class='success'>✅ {$var} configurado</li>";
        } else {
            echo "<li class='error'>❌ {$var} não configurado ou vazio</li>";
            $errors[] = "Variável obrigatória {$var} não configurada";
        }
    }
    
} catch (Exception $e) {
    echo "<li class='error'>❌ Erro ao carregar EnvironmentConfig: " . htmlspecialchars($e->getMessage()) . "</li>";
    $errors[] = "Erro crítico no EnvironmentConfig: " . $e->getMessage();
}

echo "</ul></div>";

// Verifica conexão com banco de dados
echo "<div class='section'><h2>🗄️ Verificação do Banco de Dados</h2><ul>";

try {
    require_once __DIR__ . '/../config/database.php';
    $db = DatabaseConfig::getInstance();
    $connection = $db->getConnection();
    echo "<li class='success'>✅ Conexão com banco de dados estabelecida</li>";
    
    $info = $db->getConnectionInfo();
    echo "<li class='info'>ℹ️ Host: " . htmlspecialchars($info['host']) . "</li>";
    echo "<li class='info'>ℹ️ Database: " . htmlspecialchars($info['database']) . "</li>";
    echo "<li class='info'>ℹ️ Charset: " . htmlspecialchars($info['charset']) . "</li>";
    
    // Verifica se as tabelas existem
    $tables = ['tb_api_config', 'tb_site_profiles', 'tb_host_mappings', 'tb_scoring_rules', 'tb_scoring_config', 'tb_general_settings', 'tb_player_texts', 'tb_admin_users', 'tb_admin_activity_log', 'tb_analytics_log', 'tb_videos', 'tb_video_id', 'tb_videos_alternatives'];
    foreach ($tables as $table) {
        $stmt = $connection->query("SHOW TABLES LIKE '{$table}'");
        if ($stmt->rowCount() > 0) {
            echo "<li class='success'>✅ Tabela {$table} existe</li>";
        } else {
            echo "<li class='warning'>⚠️ Tabela {$table} não encontrada - execute Setup.php</li>";
            $warnings[] = "Tabela {$table} não encontrada";
        }
    }
    
} catch (Exception $e) {
    echo "<li class='error'>❌ Erro de conexão com banco: " . htmlspecialchars($e->getMessage()) . "</li>";
    $errors[] = "Erro de banco de dados: " . $e->getMessage();
}

echo "</ul></div>";

// Verifica configurações adicionais
echo "<div class='section'><h2>⚙️ Verificação de Configurações</h2><ul>";

try {
    require_once __DIR__ . '/../config/UrlConfig.php';
    require_once __DIR__ . '/../config/TextConfig.php';
    require_once __DIR__ . '/../config/StyleConfig.php';
    
    $urlConfig = UrlConfig::getInstance();
    $textConfig = TextConfig::getInstance();
    $styleConfig = StyleConfig::getInstance();
    
    echo "<li class='success'>✅ UrlConfig carregado</li>";
    echo "<li class='success'>✅ TextConfig carregado</li>";
    echo "<li class='success'>✅ StyleConfig carregado</li>";
    
    // Verifica TMDB API
    $tmdbKey = $urlConfig->get('tmdb.api_key');
    if (!empty($tmdbKey)) {
        echo "<li class='success'>✅ Chave TMDB configurada</li>";
    } else {
        echo "<li class='error'>❌ Chave TMDB não configurada</li>";
        $errors[] = "Chave da API do TMDB não configurada";
    }
    
    // Verifica idiomas disponíveis
    $languages = $textConfig->getAvailableLanguages();
    echo "<li class='info'>ℹ️ Idiomas disponíveis: " . implode(', ', $languages) . "</li>";
    
} catch (Exception $e) {
    echo "<li class='error'>❌ Erro ao carregar configurações: " . htmlspecialchars($e->getMessage()) . "</li>";
    $errors[] = "Erro nas configurações: " . $e->getMessage();
}

echo "</ul></div>";

// Resumo final
echo "<div class='section'><h2>📊 Resumo</h2>";

if (empty($errors)) {
    if (empty($warnings)) {
        echo "<p class='success'>🎉 <strong>Configuração perfeita!</strong> Seu sistema está pronto para uso.</p>";
    } else {
        echo "<p class='warning'>⚠️ <strong>Configuração quase perfeita!</strong> Existem alguns avisos, mas o sistema deve funcionar.</p>";
        echo "<p><strong>Avisos:</strong></p><ul>";
        foreach ($warnings as $warning) {
            echo "<li class='warning'>{$warning}</li>";
        }
        echo "</ul>";
    }
} else {
    echo "<p class='error'>❌ <strong>Configuração incompleta!</strong> Corrija os erros abaixo antes de usar o sistema.</p>";
    echo "<p><strong>Erros:</strong></p><ul>";
    foreach ($errors as $error) {
        echo "<li class='error'>{$error}</li>";
    }
    echo "</ul>";
}

echo "<h3>🔗 Próximos Passos</h3><ul>";
if (!empty($errors)) {
    echo "<li>1. Corrija os erros listados acima</li>";
    echo "<li>2. Configure o arquivo .env com suas credenciais</li>";
    echo "<li>3. Execute o Setup.php se as tabelas não existirem</li>";
    echo "<li>4. Execute este validador novamente</li>";
} else {
    echo "<li>✅ Acesse o <a href='dashboard.php'>Dashboard</a> para gerenciar o sistema</li>";
    echo "<li>✅ Teste o <a href='play4.php/embed/movie/550'>Player</a> com um filme de exemplo</li>";
    echo "<li>⚠️ Delete o arquivo Setup.php se ainda existir</li>";
    echo "<li>⚠️ Delete este arquivo (config-validator.php) em produção</li>";
}
echo "</ul>";

echo "</div>";

echo "<div class='section'><h2>📚 Documentação</h2>";
echo "<p>Para mais informações, consulte o arquivo <strong>README.md</strong> na raiz do projeto.</p>";
echo "<p>Em caso de problemas, verifique os logs do servidor e as configurações de ambiente.</p>";
echo "</div>";

echo "</div></body></html>";
?>