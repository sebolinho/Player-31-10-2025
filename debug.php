<?php
/**
 * Enhanced Debug Mode - Advanced Multi-API Debugging Interface
 * CINE HAX Play - Complete Debug System with API Selection, Tabbed Results, and Quality Analysis
 * 
 * Features:
 * - Individual API selection with auto-detection
 * - Tabbed results interface (Summary, Individual APIs, Database Simulation)
 * - Quality analysis and link prioritization
 * - JSON syntax highlighting
 * - Comprehensive error handling
 * - Database insertion simulation
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/ContentProcessor.php';
require_once __DIR__ . '/includes/ApiManager.php';
require_once __DIR__ . '/includes/QualityValidator.php';
require_once __DIR__ . '/includes/QualityScoreSystem.php';
require_once __DIR__ . '/config/SettingsManager.php';

// Initialize configurations
$settingsManager = SettingsManager::getInstance();

// Get parameters
$tmdbId = $_GET['tmdb'] ?? '';
$type = $_GET['type'] ?? 'movie';
$site = $_GET['site'] ?? 'default';
$season = $_GET['season'] ?? null;
$episode = $_GET['episode'] ?? null;
$selectedApis = $_GET['apis'] ?? [];

// Get all available APIs dynamically from the database
$allApis = $settingsManager->getApiConfigs();
$availableApiVersions = array_column($allApis, 'version');

// Get scoring rules for display
$scoringRules = $settingsManager->getScoringRules();

// Process API requests if parameters are provided
$apiResults = [];
$shouldRun = !empty($tmdbId) && !empty($selectedApis);

if ($shouldRun) {
    $apiManager = new ApiManager($site);
    $qualityValidator = new QualityValidator();
    $qualityScoreSystem = new QualityScoreSystem();
    
    foreach ($selectedApis as $apiVersion) {
        $startTime = microtime(true);
        $result = $apiManager->fetchFromApi($apiVersion, $type, $tmdbId, $season, $episode);
        $endTime = microtime(true);
        $responseTime = round(($endTime - $startTime) * 1000, 2);
        
        $apiResults[$apiVersion] = [
            'result' => $result,
            'response_time' => $responseTime,
            'success' => $result['success'] ?? false,
            'http_code' => $result['response_details']['http_code'] ?? 'N/A',
            'size' => $result['response_details']['response_size'] ?? 0,
            'extracted_languages' => [],
            'error_message' => $result['error'] ?? null,
            'error_details' => $result['error_details'] ?? []
        ];
        
        // Extract languages if successful
        if ($result['success'] && !empty($result['data'])) {
            $extracted = $qualityValidator->extractLanguagesFromApiData($result['data'], $apiVersion);
            if ($extracted !== 'COMING_SOON' && is_array($extracted)) {
                $apiResults[$apiVersion]['extracted_languages'] = $extracted;
            } elseif ($extracted === 'COMING_SOON') {
                $apiResults[$apiVersion]['coming_soon'] = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🐛 Enhanced Multi-API Debug - CINE HAX Play</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            font-family: 'JetBrains Mono', 'Fira Code', 'Monaco', 'Courier New', monospace;
            color: #e2e8f0;
            min-height: 100vh;
        }
        
        .debug-container {
            background: linear-gradient(145deg, rgba(30, 41, 59, 0.95), rgba(15, 23, 42, 0.95));
            backdrop-filter: blur(15px);
            border: 1px solid rgba(148, 163, 184, 0.1);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
        }
        
        .header-gradient {
            background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
        }
        
        .tab-button {
            padding: 0.875rem 1.75rem;
            background: rgba(51, 65, 85, 0.6);
            border-bottom: 3px solid transparent;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            font-weight: 500;
            font-size: 0.875rem;
            border-radius: 0.5rem 0.5rem 0 0;
            margin-right: 0.25rem;
        }
        
        .tab-button:hover {
            background: rgba(51, 65, 85, 0.9);
            transform: translateY(-2px);
        }
        
        .tab-button.active {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.4), rgba(139, 92, 246, 0.4));
            border-bottom-color: #3b82f6;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.4s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { 
                opacity: 0; 
                transform: translateY(15px);
            }
            to { 
                opacity: 1; 
                transform: translateY(0);
            }
        }
        
        .json-viewer {
            background: #0f172a;
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 0.5rem;
            padding: 1.25rem;
            overflow-x: auto;
            font-size: 0.8125rem;
            line-height: 1.6;
            max-height: 600px;
        }
        
        .json-viewer pre {
            margin: 0;
            font-family: 'JetBrains Mono', monospace;
        }
        
        .json-key { color: #60a5fa; font-weight: 600; }
        .json-string { color: #34d399; }
        .json-number { color: #fbbf24; }
        .json-boolean { color: #f472b6; }
        .json-null { color: #9ca3af; font-style: italic; }
        
        .quality-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.875rem;
        }
        
        .quality-table th {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.25), rgba(139, 92, 246, 0.25));
            padding: 1rem 0.75rem;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #3b82f6;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }
        
        .quality-table th:first-child {
            border-top-left-radius: 0.5rem;
        }
        
        .quality-table th:last-child {
            border-top-right-radius: 0.5rem;
        }
        
        .quality-table td {
            padding: 0.875rem 0.75rem;
            border-bottom: 1px solid rgba(148, 163, 184, 0.1);
        }
        
        .quality-table tbody tr {
            transition: all 0.2s;
        }
        
        .quality-table tbody tr:hover {
            background: rgba(59, 130, 246, 0.15);
            transform: scale(1.01);
        }
        
        .primary-link {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.25), rgba(16, 185, 129, 0.25));
            border-left: 4px solid #22c55e;
            box-shadow: 0 0 15px rgba(34, 197, 94, 0.2);
        }
        
        .primary-link:hover {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.35), rgba(16, 185, 129, 0.35));
        }
        
        .metric-card {
            background: linear-gradient(145deg, rgba(59, 130, 246, 0.15), rgba(139, 92, 246, 0.15));
            border: 1px solid rgba(59, 130, 246, 0.3);
            border-radius: 0.75rem;
            padding: 1.25rem;
            transition: all 0.3s;
        }
        
        .metric-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(59, 130, 246, 0.2);
        }
        
        .status-success { color: #22c55e; }
        .status-error { color: #ef4444; }
        .status-warning { color: #f59e0b; }
        
        .api-checkbox {
            background: linear-gradient(145deg, rgba(51, 65, 85, 0.8), rgba(30, 41, 59, 0.8));
            transition: all 0.2s;
        }
        
        .api-checkbox:hover {
            background: linear-gradient(145deg, rgba(51, 65, 85, 1), rgba(30, 41, 59, 1));
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }
        
        .api-checkbox input:checked + label {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.3), rgba(16, 185, 129, 0.3));
        }
        
        .error-box {
            background: linear-gradient(145deg, rgba(239, 68, 68, 0.15), rgba(185, 28, 28, 0.15));
            border: 1px solid rgba(239, 68, 68, 0.4);
        }
        
        .coming-soon-box {
            background: linear-gradient(145deg, rgba(245, 158, 11, 0.15), rgba(217, 119, 6, 0.15));
            border: 1px solid rgba(245, 158, 11, 0.4);
        }
        
        .pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .scroll-smooth {
            scroll-behavior: smooth;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }
        
        ::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.5);
        }
        
        ::-webkit-scrollbar-thumb {
            background: rgba(59, 130, 246, 0.5);
            border-radius: 5px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(59, 130, 246, 0.7);
        }
    </style>
</head>
<body class="scroll-smooth">
    <div class="container mx-auto px-4 py-8 max-w-7xl">
        <!-- Header -->
        <div class="debug-container rounded-2xl overflow-hidden mb-6 shadow-2xl">
            <div class="header-gradient p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="bg-white bg-opacity-20 p-3 rounded-xl backdrop-blur-sm">
                            <i class="fas fa-bug text-3xl text-white"></i>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold text-white mb-1">Multi-API Debug Console</h1>
                            <p class="text-blue-100 text-sm">Advanced debugging & quality analysis system</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-3">
                        <a href="dashboard.php?page=scoring" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-4 py-2 rounded-lg transition-all backdrop-blur-sm">
                            <i class="fas fa-star-half-alt mr-2"></i>Scoring
                        </a>
                        <a href="dashboard.php?page=documentation" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-4 py-2 rounded-lg transition-all backdrop-blur-sm">
                            <i class="fas fa-book mr-2"></i>Docs
                        </a>
                        <a href="dashboard.php" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-4 py-2 rounded-lg transition-all backdrop-blur-sm">
                            <i class="fas fa-arrow-left mr-2"></i>Dashboard
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Info Banner -->
            <div class="bg-gradient-to-r from-blue-900 to-purple-900 bg-opacity-50 px-6 py-3 border-t border-white border-opacity-10">
                <div class="flex items-center justify-between text-sm">
                    <div class="flex items-center space-x-6">
                        <div class="flex items-center space-x-2">
                            <i class="fas fa-check-circle text-green-400"></i>
                            <span class="text-gray-300"><?= count($availableApiVersions) ?> APIs Disponíveis</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            <i class="fas fa-server text-blue-400"></i>
                            <span class="text-gray-300">Site: <strong class="text-white"><?= htmlspecialchars($site) ?></strong></span>
                        </div>
                        <?php if ($shouldRun): ?>
                        <div class="flex items-center space-x-2">
                            <i class="fas fa-clock text-yellow-400"></i>
                            <span class="text-gray-300">Testando <?= count($selectedApis) ?> API(s)</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="text-gray-400 text-xs">
                        <i class="far fa-clock mr-1"></i><?= date('d/m/Y H:i:s') ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Debug Controls -->
        <div class="debug-container rounded-2xl p-6 mb-6 shadow-xl">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-sliders-h mr-3 text-blue-400"></i>
                    <span class="bg-gradient-to-r from-blue-400 to-purple-400 bg-clip-text text-transparent">Debug Controls</span>
                </h2>
                <div class="text-sm text-gray-400">
                    Configure your debug session
                </div>
            </div>
            
            <form method="GET" id="debugForm" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2 flex items-center">
                            <i class="fas fa-hashtag mr-2 text-blue-400"></i>TMDB ID
                        </label>
                        <input type="text" name="tmdb" value="<?= htmlspecialchars($tmdbId) ?>" 
                               placeholder="e.g., 550 (Fight Club)"
                               class="w-full px-4 py-2.5 bg-gray-800 border border-gray-600 rounded-lg text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2 flex items-center">
                            <i class="fas fa-film mr-2 text-purple-400"></i>Content Type
                        </label>
                        <select name="type" id="typeSelect" class="w-full px-4 py-2.5 bg-gray-800 border border-gray-600 rounded-lg text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
                                onchange="toggleTVFields()">
                            <option value="movie" <?= $type === 'movie' ? 'selected' : '' ?>>🎬 Movie</option>
                            <option value="tv" <?= $type === 'tv' ? 'selected' : '' ?>>📺 TV Series</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-300 mb-2 flex items-center">
                            <i class="fas fa-globe mr-2 text-green-400"></i>Site Profile
                        </label>
                        <input type="text" name="site" value="<?= htmlspecialchars($site) ?>" 
                               placeholder="default"
                               class="w-full px-4 py-2.5 bg-gray-800 border border-gray-600 rounded-lg text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="w-full bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white px-4 py-2.5 rounded-lg transition-all font-semibold shadow-lg hover:shadow-xl transform hover:scale-105">
                            <i class="fas fa-play mr-2"></i>Run Debug
                        </button>
                    </div>
                    
                    <div id="tvFields" style="display: <?= $type === 'tv' ? 'contents' : 'none' ?>;">
                        <div>
                            <label class="block text-sm font-semibold text-gray-300 mb-2 flex items-center">
                                <i class="fas fa-list-ol mr-2 text-yellow-400"></i>Season
                            </label>
                            <input type="number" name="season" value="<?= htmlspecialchars($season) ?>" min="1"
                                   placeholder="1"
                                   class="w-full px-4 py-2.5 bg-gray-800 border border-gray-600 rounded-lg text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-300 mb-2 flex items-center">
                                <i class="fas fa-list-ol mr-2 text-yellow-400"></i>Episode
                            </label>
                            <input type="number" name="episode" value="<?= htmlspecialchars($episode) ?>" min="1"
                                   placeholder="1"
                                   class="w-full px-4 py-2.5 bg-gray-800 border border-gray-600 rounded-lg text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                        </div>
                    </div>
                </div>
                
                <!-- API Selection Panel -->
                <div class="border-t border-gray-700 pt-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xl font-bold text-white flex items-center">
                            <i class="fas fa-server mr-3 text-blue-400"></i>
                            <span class="bg-gradient-to-r from-blue-400 to-cyan-400 bg-clip-text text-transparent">API Selection Panel</span>
                        </h3>
                        <div class="flex gap-2">
                            <button type="button" onclick="selectAllApis()" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-4 py-2 rounded-lg text-sm transition-all shadow-md hover:shadow-lg transform hover:scale-105">
                                <i class="fas fa-check-double mr-2"></i>Testar Todas
                            </button>
                            <button type="button" onclick="clearAllApis()" class="bg-gray-700 hover:bg-gray-600 text-white px-4 py-2 rounded-lg text-sm transition-all shadow-md">
                                <i class="fas fa-times mr-2"></i>Limpar Seleção
                            </button>
                        </div>
                    </div>
                    <div class="bg-gray-800 bg-opacity-50 rounded-lg p-4 mb-4">
                        <p class="text-sm text-gray-400">
                            <i class="fas fa-info-circle mr-2 text-blue-400"></i>
                            Selecione uma ou mais APIs para testar. O sistema detecta automaticamente todas as APIs disponíveis no banco de dados.
                        </p>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3">
                        <?php foreach ($availableApiVersions as $apiVer): 
                            $isChecked = in_array($apiVer, $selectedApis);
                            $apiConfig = array_filter($allApis, fn($a) => $a['version'] === $apiVer)[0] ?? null;
                        ?>
                        <label class="api-checkbox px-4 py-3 rounded-lg cursor-pointer transition-all shadow-sm hover:shadow-md">
                            <div class="flex items-center space-x-3">
                                <input type="checkbox" name="apis[]" value="<?= htmlspecialchars($apiVer) ?>" 
                                       <?= $isChecked ? 'checked' : '' ?>
                                       class="form-checkbox h-5 w-5 text-blue-600 rounded border-gray-500 focus:ring-2 focus:ring-blue-500">
                                <div class="flex-1">
                                    <div class="text-white font-mono text-sm font-bold"><?= htmlspecialchars($apiVer) ?></div>
                                    <?php if ($apiConfig): ?>
                                    <div class="text-xs text-gray-400 truncate"><?= htmlspecialchars($apiConfig['name']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                        
                        <?php if (empty($availableApiVersions)): ?>
                        <div class="col-span-full text-center py-8">
                            <i class="fas fa-exclamation-triangle text-yellow-400 text-3xl mb-2"></i>
                            <p class="text-gray-400">Nenhuma API encontrada no sistema</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- Results Section with Tabs -->
        <?php if ($shouldRun && !empty($apiResults)): ?>
        <div class="debug-container rounded-2xl overflow-hidden mb-6 shadow-2xl">
            <div class="bg-gradient-to-r from-blue-900 to-purple-900 px-6 py-4">
                <h2 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-chart-line mr-3"></i>
                    Debug Results
                    <span class="ml-auto text-sm font-normal text-blue-200">
                        <?= count($apiResults) ?> API(s) testadas
                    </span>
                </h2>
            </div>
            
            <!-- Tab Navigation -->
            <div class="flex flex-wrap gap-1 p-4 bg-gray-900 bg-opacity-50 border-b border-gray-700">
                <button class="tab-button active" onclick="switchTab('summary', event)">
                    <i class="fas fa-chart-pie mr-2"></i>Resumo Final & Priorização
                </button>
                <?php foreach ($apiResults as $apiVersion => $data): ?>
                <button class="tab-button <?= $data['success'] ? 'text-green-300' : 'text-red-300' ?>" 
                        onclick="switchTab('api-<?= htmlspecialchars($apiVersion) ?>', event)">
                    <i class="fas fa-<?= $data['success'] ? 'check-circle' : ($data['coming_soon'] ?? false ? 'clock' : 'times-circle') ?> mr-1"></i>
                    API <?= htmlspecialchars($apiVersion) ?>
                    <span class="text-xs ml-1 opacity-75">(<?= $data['response_time'] ?>ms)</span>
                </button>
                <?php endforeach; ?>
                <button class="tab-button" onclick="switchTab('database', event)">
                    <i class="fas fa-database mr-2"></i>Simulação de Banco
                </button>
            </div>
            
            <div class="p-6">
            
            <!-- Summary Tab -->
            <div id="tab-summary" class="tab-content active">
                <div class="mb-6">
                    <h3 class="text-2xl font-bold mb-2 text-white flex items-center">
                        <i class="fas fa-trophy mr-3 text-yellow-400"></i>
                        <span class="bg-gradient-to-r from-yellow-400 to-orange-400 bg-clip-text text-transparent">Resumo Final & Análise de Qualidade</span>
                    </h3>
                    <p class="text-gray-400 text-sm">Visão consolidada de todas as APIs testadas e análise de priorização</p>
                </div>
                
                <!-- API Performance Metrics -->
                <div class="mb-8">
                    <h4 class="text-lg font-semibold mb-4 text-white flex items-center">
                        <i class="fas fa-tachometer-alt mr-2 text-blue-400"></i>Performance das APIs
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-<?= min(count($apiResults), 4) ?> gap-4">
                        <?php foreach ($apiResults as $apiVersion => $data): ?>
                        <div class="metric-card hover:scale-105 transition-transform">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center space-x-2">
                                    <span class="font-bold text-lg text-white"><?= htmlspecialchars($apiVersion) ?></span>
                                    <?php if ($data['success']): ?>
                                    <span class="bg-green-500 bg-opacity-20 text-green-400 px-2 py-0.5 rounded text-xs font-semibold">OK</span>
                                    <?php elseif ($data['coming_soon'] ?? false): ?>
                                    <span class="bg-yellow-500 bg-opacity-20 text-yellow-400 px-2 py-0.5 rounded text-xs font-semibold">COMING SOON</span>
                                    <?php else: ?>
                                    <span class="bg-red-500 bg-opacity-20 text-red-400 px-2 py-0.5 rounded text-xs font-semibold">ERRO</span>
                                    <?php endif; ?>
                                </div>
                                <i class="fas fa-<?= $data['success'] ? 'check-circle status-success' : ($data['coming_soon'] ?? false ? 'clock status-warning' : 'times-circle status-error') ?> text-xl"></i>
                            </div>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-400 flex items-center"><i class="fas fa-clock mr-2 w-4"></i>Tempo:</span>
                                    <span class="text-white font-mono font-semibold"><?= $data['response_time'] ?>ms</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-400 flex items-center"><i class="fas fa-signal mr-2 w-4"></i>HTTP:</span>
                                    <span class="text-white font-mono font-semibold"><?= $data['http_code'] ?></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-400 flex items-center"><i class="fas fa-file-archive mr-2 w-4"></i>Tamanho:</span>
                                    <span class="text-white font-mono font-semibold"><?= number_format($data['size']) ?>b</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-400 flex items-center"><i class="fas fa-language mr-2 w-4"></i>Idiomas:</span>
                                    <span class="text-white font-mono font-semibold"><?= count($data['extracted_languages']) ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Quality Analysis Table -->
                <?php 
                    // Collect all links from all APIs
                    $allLinks = [];
                    $hostMappings = $settingsManager->getHostMappings();
                    
                    foreach ($apiResults as $apiVersion => $data) {
                        if (!empty($data['extracted_languages'])) {
                            foreach ($data['extracted_languages'] as $lang => $servers) {
                                foreach ($servers as $hostKey => $url) {
                                    // Map the host key using host mappings (consistent with QualityScoreSystem)
                                    $mappedHost = $hostMappings[$hostKey] ?? $hostKey;
                                    
                                    // Get server score using mapped host key
                                    $serverScore = $settingsManager->getScore('server', $mappedHost, 50);
                                    
                                    // Get API score
                                    $apiScore = $settingsManager->getScore('api', $apiVersion, 50);
                                    
                                    // Get language bonus from scoring rules
                                    $langBonus = $settingsManager->getScore('language', $lang, 10);
                                    
                                    $allLinks[] = [
                                        'url' => $url,
                                        'api' => $apiVersion,
                                        'host' => $hostKey,
                                        'mapped_host' => $mappedHost,
                                        'language' => $lang,
                                        'host_score' => $serverScore,
                                        'api_score' => $apiScore,
                                        'lang_bonus' => $langBonus
                                    ];
                                }
                            }
                        }
                    }
                    
                    // Calculate total scores and sort
                    foreach ($allLinks as &$link) {
                        $link['total_score'] = $link['host_score'] + $link['api_score'] + $link['lang_bonus'];
                    }
                    usort($allLinks, function($a, $b) {
                        return $b['total_score'] - $a['total_score'];
                    });
                ?>
                
                <div class="mb-6">
                    <h4 class="text-lg font-semibold mb-2 text-white flex items-center">
                        <i class="fas fa-sort-amount-down mr-2 text-purple-400"></i>
                        <span class="bg-gradient-to-r from-purple-400 to-pink-400 bg-clip-text text-transparent">
                            Análise de Qualidade e Priorização de Links
                        </span>
                    </h4>
                    <div class="bg-purple-900 bg-opacity-20 rounded-lg p-4 mb-4 border border-purple-500 border-opacity-30">
                        <p class="text-sm text-gray-300 flex items-start">
                            <i class="fas fa-info-circle mr-2 text-purple-400 mt-0.5"></i>
                            <span>Os links são classificados por pontuação de qualidade. O link com maior pontuação torna-se a fonte principal. 
                            A pontuação é calculada com base no servidor (host), API de origem e idioma. 
                            Você pode ajustar essas pontuações no <a href="dashboard.php?page=scoring" class="text-blue-400 hover:text-blue-300 underline">painel de scoring</a>.</span>
                        </p>
                    </div>
                </div>
                
                <div class="overflow-x-auto rounded-xl border border-gray-700">
                    <table class="quality-table">
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th>Link (URL)</th>
                                <th>API Origem</th>
                                <th>Servidor (Host)</th>
                                <th>Idioma</th>
                                <th class="text-center">Score Host</th>
                                <th class="text-center">Score API</th>
                                <th class="text-center">Bônus Idioma</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($allLinks)): ?>
                            <tr>
                                <td colspan="10" class="text-center text-gray-400 py-12">
                                    <div class="flex flex-col items-center space-y-3">
                                        <i class="fas fa-info-circle text-4xl text-gray-600"></i>
                                        <p class="text-lg">Nenhum link encontrado nas respostas das APIs</p>
                                        <p class="text-sm">As APIs podem não ter retornado dados ou não ter conteúdo disponível</p>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($allLinks as $index => $link): 
                                $isPrimary = $index === 0;
                            ?>
                            <tr class="<?= $isPrimary ? 'primary-link' : '' ?> hover:bg-opacity-20">
                                <td class="text-center font-mono text-sm font-bold"><?= $index + 1 ?></td>
                                <td class="font-mono text-xs">
                                    <div class="max-w-sm truncate text-blue-400 hover:text-blue-300" title="<?= htmlspecialchars($link['url']) ?>">
                                        <i class="fas fa-link mr-1"></i><?= htmlspecialchars($link['url']) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="font-mono text-sm font-semibold text-cyan-400"><?= htmlspecialchars($link['api']) ?></span>
                                </td>
                                <td>
                                    <span class="font-mono text-sm text-green-400"><?= htmlspecialchars($link['host']) ?></span>
                                </td>
                                <td>
                                    <span class="font-mono text-sm text-yellow-400"><?= htmlspecialchars($link['language']) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="font-mono font-bold text-yellow-400"><?= $link['host_score'] ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="font-mono font-bold text-blue-400"><?= $link['api_score'] ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="font-mono font-bold text-green-400">+<?= $link['lang_bonus'] ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="font-mono font-bold text-lg text-purple-400"><?= $link['total_score'] ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if ($isPrimary): ?>
                                    <span class="inline-flex items-center bg-green-600 text-white px-3 py-1.5 rounded-full text-xs font-bold shadow-lg">
                                        <i class="fas fa-crown mr-1"></i>PRINCIPAL
                                    </span>
                                    <?php else: ?>
                                    <span class="inline-flex items-center bg-gray-600 text-gray-200 px-3 py-1.5 rounded-full text-xs">
                                        Alternativo #<?= $index ?>
                                    </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (!empty($allLinks)): ?>
                <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-green-900 bg-opacity-20 rounded-lg p-4 border border-green-500 border-opacity-30">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-sm text-gray-400">Link Principal</div>
                                <div class="text-2xl font-bold text-green-400">1</div>
                            </div>
                            <i class="fas fa-crown text-3xl text-green-400 opacity-50"></i>
                        </div>
                    </div>
                    <div class="bg-blue-900 bg-opacity-20 rounded-lg p-4 border border-blue-500 border-opacity-30">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-sm text-gray-400">Links Alternativos</div>
                                <div class="text-2xl font-bold text-blue-400"><?= count($allLinks) - 1 ?></div>
                            </div>
                            <i class="fas fa-list text-3xl text-blue-400 opacity-50"></i>
                        </div>
                    </div>
                    <div class="bg-purple-900 bg-opacity-20 rounded-lg p-4 border border-purple-500 border-opacity-30">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-sm text-gray-400">Total de Links</div>
                                <div class="text-2xl font-bold text-purple-400"><?= count($allLinks) ?></div>
                            </div>
                            <i class="fas fa-link text-3xl text-purple-400 opacity-50"></i>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Individual API Tabs -->
            <?php foreach ($apiResults as $apiVersion => $data): ?>
            <div id="tab-api-<?= htmlspecialchars($apiVersion) ?>" class="tab-content">
                <div class="mb-6">
                    <h3 class="text-2xl font-bold mb-2 text-white flex items-center">
                        <i class="fas fa-server mr-3 text-cyan-400"></i>
                        <span class="bg-gradient-to-r from-cyan-400 to-blue-400 bg-clip-text text-transparent">API <?= htmlspecialchars($apiVersion) ?></span>
                        <span class="ml-3 text-sm font-normal text-gray-400">Detalhes da Resposta</span>
                    </h3>
                </div>
                
                <?php if ($data['success']): ?>
                <!-- Success Response -->
                <div class="space-y-6">
                    <div class="bg-green-900 bg-opacity-20 border border-green-500 border-opacity-30 rounded-xl p-4">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-check-circle status-success text-2xl"></i>
                            <div>
                                <div class="text-green-400 font-semibold text-lg">Requisição Bem-Sucedida</div>
                                <div class="text-gray-400 text-sm">A API respondeu com sucesso e retornou dados válidos</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Metrics Grid -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="metric-card">
                            <div class="flex items-center justify-between mb-2">
                                <div class="text-gray-400 text-sm font-semibold">Tempo de Resposta</div>
                                <i class="fas fa-clock text-blue-400"></i>
                            </div>
                            <div class="text-white font-mono font-bold text-2xl"><?= $data['response_time'] ?><span class="text-sm text-gray-400">ms</span></div>
                        </div>
                        <div class="metric-card">
                            <div class="flex items-center justify-between mb-2">
                                <div class="text-gray-400 text-sm font-semibold">Status HTTP</div>
                                <i class="fas fa-signal text-green-400"></i>
                            </div>
                            <div class="text-white font-mono font-bold text-2xl"><?= $data['http_code'] ?></div>
                        </div>
                        <div class="metric-card">
                            <div class="flex items-center justify-between mb-2">
                                <div class="text-gray-400 text-sm font-semibold">Tamanho</div>
                                <i class="fas fa-file-archive text-purple-400"></i>
                            </div>
                            <div class="text-white font-mono font-bold text-xl"><?= number_format($data['size']) ?><span class="text-sm text-gray-400">b</span></div>
                        </div>
                        <div class="metric-card">
                            <div class="flex items-center justify-between mb-2">
                                <div class="text-gray-400 text-sm font-semibold">Idiomas</div>
                                <i class="fas fa-language text-yellow-400"></i>
                            </div>
                            <div class="text-white font-mono font-bold text-2xl"><?= count($data['extracted_languages']) ?></div>
                        </div>
                    </div>
                    
                    <!-- Extracted Languages -->
                    <?php if (!empty($data['extracted_languages'])): ?>
                    <div>
                        <h4 class="text-lg font-semibold mb-4 text-white flex items-center">
                            <i class="fas fa-language mr-2 text-yellow-400"></i>
                            Idiomas & Servidores Extraídos
                        </h4>
                        <div class="space-y-3">
                            <?php foreach ($data['extracted_languages'] as $lang => $servers): ?>
                            <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-4 border border-gray-700 hover:border-gray-600 transition-all">
                                <div class="font-bold text-blue-400 mb-3 flex items-center justify-between">
                                    <span>
                                        <i class="fas fa-globe mr-2"></i><?= htmlspecialchars(ucfirst($lang)) ?>
                                    </span>
                                    <span class="bg-blue-500 bg-opacity-20 text-blue-300 px-3 py-1 rounded-full text-xs font-semibold">
                                        <?= count($servers) ?> servidor(es)
                                    </span>
                                </div>
                                <div class="space-y-2">
                                    <?php foreach ($servers as $hostKey => $url): ?>
                                    <div class="flex items-start space-x-3 text-sm bg-gray-900 bg-opacity-50 rounded-lg p-2">
                                        <span class="text-gray-400 font-mono font-semibold min-w-[100px]"><?= htmlspecialchars($hostKey) ?>:</span>
                                        <span class="text-green-400 font-mono flex-1 break-all"><?= htmlspecialchars($url) ?></span>
                                        <button onclick="navigator.clipboard.writeText('<?= htmlspecialchars($url, ENT_QUOTES) ?>')" 
                                                class="text-gray-500 hover:text-blue-400 transition-colors" 
                                                title="Copiar URL">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- JSON Response -->
                    <div>
                        <h4 class="text-lg font-semibold mb-4 text-white flex items-center justify-between">
                            <span><i class="fas fa-code mr-2 text-purple-400"></i>Resposta JSON Completa</span>
                            <button onclick="copyJSON('json-<?= htmlspecialchars($apiVersion) ?>')" 
                                    class="bg-gray-700 hover:bg-gray-600 text-white px-3 py-1.5 rounded-lg text-sm transition-all">
                                <i class="fas fa-copy mr-1"></i>Copiar JSON
                            </button>
                        </h4>
                        <div class="json-viewer" id="json-<?= htmlspecialchars($apiVersion) ?>">
                            <pre class="text-sm"><?= htmlspecialchars(json_encode($data['result']['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
                        </div>
                    </div>
                </div>
                <?php elseif ($data['coming_soon'] ?? false): ?>
                <!-- Coming Soon Response -->
                <div class="coming-soon-box rounded-xl p-6">
                    <div class="flex items-center space-x-3 mb-4">
                        <i class="fas fa-clock status-warning text-3xl"></i>
                        <div>
                            <div class="text-yellow-400 font-semibold text-xl">Conteúdo em Breve</div>
                            <div class="text-gray-300 text-sm">Esta API indicou que o conteúdo estará disponível em breve</div>
                        </div>
                    </div>
                    <div class="bg-yellow-900 bg-opacity-30 rounded-lg p-4 border border-yellow-600 border-opacity-30">
                        <p class="text-gray-300 text-sm">
                            <i class="fas fa-info-circle mr-2"></i>
                            O conteúdo foi encontrado mas ainda não está disponível para streaming. Tente novamente mais tarde.
                        </p>
                    </div>
                </div>
                <?php else: ?>
                <!-- Error Response -->
                <div class="error-box rounded-xl p-6">
                    <div class="flex items-center space-x-3 mb-4">
                        <i class="fas fa-times-circle status-error text-3xl"></i>
                        <div>
                            <div class="text-red-400 font-semibold text-xl">Falha na Requisição</div>
                            <div class="text-gray-300 text-sm">A API não conseguiu processar a requisição</div>
                        </div>
                    </div>
                    <div class="bg-red-900 bg-opacity-30 rounded-lg p-4 border border-red-600 border-opacity-30 mb-4">
                        <div class="font-semibold text-red-300 mb-2">Mensagem de Erro:</div>
                        <div class="text-gray-300 font-mono text-sm"><?= htmlspecialchars($data['error_message'] ?? 'Erro desconhecido') ?></div>
                    </div>
                    <?php if (!empty($data['error_details'])): ?>
                    <div>
                        <div class="font-semibold text-gray-400 mb-2">Detalhes Técnicos:</div>
                        <div class="json-viewer">
                            <pre class="text-sm"><?= htmlspecialchars(json_encode($data['error_details'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Troubleshooting Tips -->
                    <div class="mt-4 bg-gray-800 bg-opacity-50 rounded-lg p-4">
                        <div class="font-semibold text-gray-300 mb-2"><i class="fas fa-lightbulb mr-2 text-yellow-400"></i>Dicas de Resolução:</div>
                        <ul class="text-sm text-gray-400 space-y-1 list-disc list-inside">
                            <li>Verifique se o TMDB ID está correto</li>
                            <li>Confirme se a API está configurada corretamente no dashboard</li>
                            <li>Verifique a conectividade com o servidor da API</li>
                            <li>Revise o timeout configurado para a API</li>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            
            <!-- Database Simulation Tab -->
            <div id="tab-database" class="tab-content">
                <div class="mb-6">
                    <h3 class="text-2xl font-bold mb-2 text-white flex items-center">
                        <i class="fas fa-database mr-3 text-green-400"></i>
                        <span class="bg-gradient-to-r from-green-400 to-emerald-400 bg-clip-text text-transparent">Simulação de Inserção no Banco de Dados</span>
                    </h3>
                    <div class="bg-green-900 bg-opacity-20 rounded-lg p-4 border border-green-500 border-opacity-30">
                        <p class="text-sm text-gray-300 flex items-start">
                            <i class="fas fa-info-circle mr-2 text-green-400 mt-0.5"></i>
                            <span>Esta seção mostra exatamente o que seria salvo no banco de dados se este conteúdo fosse processado. 
                            O sistema utiliza 3 tabelas principais: <strong>tb_videos</strong> (entrada principal), 
                            <strong>tb_video_id</strong> (link com TMDB) e <strong>tb_videos_alternatives</strong> (servidores alternativos).</span>
                        </p>
                    </div>
                </div>
                
                <?php if (!empty($allLinks)): 
                    $primaryLink = $allLinks[0];
                    $alternatives = array_slice($allLinks, 1);
                ?>
                <div class="space-y-6">
                    <!-- tb_videos -->
                    <div class="bg-gradient-to-br from-blue-900 to-blue-800 bg-opacity-30 rounded-xl p-6 border border-blue-500 border-opacity-30 hover:border-opacity-50 transition-all">
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="font-bold text-xl text-blue-300 flex items-center">
                                <i class="fas fa-table mr-3"></i>tb_videos
                            </h4>
                            <span class="bg-blue-500 bg-opacity-20 text-blue-300 px-3 py-1 rounded-full text-xs font-semibold">
                                Tabela Principal
                            </span>
                        </div>
                        <p class="text-sm text-gray-400 mb-4">Entrada principal do vídeo no sistema</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-3">
                                <span class="text-gray-400 block mb-1">title:</span> 
                                <span class="text-white font-mono font-semibold">TMDB <?= htmlspecialchars($tmdbId) ?> (<?= htmlspecialchars(ucfirst($primaryLink['language'])) ?>)</span>
                            </div>
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-3">
                                <span class="text-gray-400 block mb-1">host:</span> 
                                <span class="text-green-400 font-mono font-semibold"><?= htmlspecialchars($primaryLink['host']) ?></span>
                            </div>
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-3 md:col-span-2">
                                <span class="text-gray-400 block mb-1">host_id (Link Completo):</span> 
                                <span class="text-blue-400 font-mono text-xs break-all"><?= htmlspecialchars($primaryLink['url']) ?></span>
                            </div>
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-3">
                                <span class="text-gray-400 block mb-1">slug:</span> 
                                <span class="text-purple-400 font-mono font-semibold">[auto-generated]</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- tb_video_id -->
                    <div class="bg-gradient-to-br from-purple-900 to-purple-800 bg-opacity-30 rounded-xl p-6 border border-purple-500 border-opacity-30 hover:border-opacity-50 transition-all">
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="font-bold text-xl text-purple-300 flex items-center">
                                <i class="fas fa-table mr-3"></i>tb_video_id
                            </h4>
                            <span class="bg-purple-500 bg-opacity-20 text-purple-300 px-3 py-1 rounded-full text-xs font-semibold">
                                Relação TMDB
                            </span>
                        </div>
                        <p class="text-sm text-gray-400 mb-4">Vincula o vídeo ao ID do TMDB e define metadados</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-3">
                                <span class="text-gray-400 block mb-1">tmdb_id:</span> 
                                <span class="text-white font-mono font-bold"><?= htmlspecialchars($tmdbId) ?></span>
                            </div>
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-3">
                                <span class="text-gray-400 block mb-1">type:</span> 
                                <span class="text-white font-mono font-bold"><?= htmlspecialchars($type) ?></span>
                            </div>
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-3">
                                <span class="text-gray-400 block mb-1">language:</span> 
                                <span class="text-yellow-400 font-mono font-bold"><?= htmlspecialchars(ucfirst($primaryLink['language'])) ?></span>
                            </div>
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-3">
                                <span class="text-gray-400 block mb-1">fuente:</span> 
                                <span class="text-cyan-400 font-mono font-bold">
                                    <?= count($selectedApis) > 1 ? 'Fonte MultiAPI' : htmlspecialchars($primaryLink['api']) ?>
                                </span>
                            </div>
                            <?php if ($type === 'tv'): ?>
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-3">
                                <span class="text-gray-400 block mb-1">season:</span> 
                                <span class="text-white font-mono font-bold"><?= htmlspecialchars($season ?? 'N/A') ?></span>
                            </div>
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-3">
                                <span class="text-gray-400 block mb-1">episode:</span> 
                                <span class="text-white font-mono font-bold"><?= htmlspecialchars($episode ?? 'N/A') ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- tb_videos_alternatives -->
                    <?php if (!empty($alternatives)): ?>
                    <div class="bg-gradient-to-br from-orange-900 to-orange-800 bg-opacity-30 rounded-xl p-6 border border-orange-500 border-opacity-30 hover:border-opacity-50 transition-all">
                        <div class="flex items-center justify-between mb-4">
                            <h4 class="font-bold text-xl text-orange-300 flex items-center">
                                <i class="fas fa-table mr-3"></i>tb_videos_alternatives
                            </h4>
                            <span class="bg-orange-500 bg-opacity-20 text-orange-300 px-3 py-1 rounded-full text-xs font-semibold">
                                <?= count($alternatives) ?> Servidor(es) Alternativo(s)
                            </span>
                        </div>
                        <p class="text-sm text-gray-400 mb-4">Servidores alternativos ordenados por pontuação de qualidade</p>
                        <div class="space-y-3 text-sm max-h-96 overflow-y-auto pr-2">
                            <?php foreach (array_slice($alternatives, 0, 20) as $index => $alt): ?>
                            <div class="bg-gray-900 bg-opacity-50 rounded-lg p-4 hover:bg-opacity-70 transition-all border border-gray-700 hover:border-gray-600">
                                <div class="flex items-start justify-between mb-2">
                                    <span class="text-orange-400 font-bold">Alternativo #<?= $index + 1 ?></span>
                                    <span class="text-xs text-gray-500">Score: <?= $alt['total_score'] ?></span>
                                </div>
                                <div class="space-y-2">
                                    <div>
                                        <span class="text-gray-400 text-xs">host:</span> 
                                        <span class="text-green-400 font-mono ml-2"><?= htmlspecialchars($alt['host']) ?></span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 text-xs">language:</span> 
                                        <span class="text-yellow-400 font-mono ml-2"><?= htmlspecialchars($alt['language']) ?></span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 text-xs">host_id:</span> 
                                        <div class="text-blue-400 font-mono text-xs break-all mt-1 bg-gray-800 rounded p-2">
                                            <?= htmlspecialchars($alt['url']) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if (count($alternatives) > 20): ?>
                            <div class="text-center text-gray-400 text-sm py-4 bg-gray-900 bg-opacity-50 rounded-lg">
                                <i class="fas fa-ellipsis-h mr-2"></i>
                                ... e mais <?= count($alternatives) - 20 ?> servidores alternativos
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="bg-gray-800 bg-opacity-50 rounded-xl p-6 border border-gray-700 text-center">
                        <i class="fas fa-info-circle text-gray-500 text-2xl mb-2"></i>
                        <p class="text-gray-400">Nenhum servidor alternativo encontrado</p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Summary -->
                    <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-xl p-6 border border-gray-700">
                        <h4 class="font-bold text-lg text-white mb-4 flex items-center">
                            <i class="fas fa-chart-bar mr-2 text-blue-400"></i>
                            Resumo da Inserção
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                            <div class="text-center">
                                <div class="text-3xl font-bold text-blue-400 mb-1">1</div>
                                <div class="text-gray-400">Entrada Principal</div>
                            </div>
                            <div class="text-center">
                                <div class="text-3xl font-bold text-purple-400 mb-1">1</div>
                                <div class="text-gray-400">Link TMDB</div>
                            </div>
                            <div class="text-center">
                                <div class="text-3xl font-bold text-orange-400 mb-1"><?= count($alternatives) ?></div>
                                <div class="text-gray-400">Servidores Alternativos</div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="text-center py-16">
                    <i class="fas fa-database text-gray-600 text-6xl mb-4"></i>
                    <p class="text-xl text-gray-400 mb-2">Nenhum dado disponível para simulação</p>
                    <p class="text-sm text-gray-500">Execute o debug com APIs selecionadas para ver a simulação do banco de dados</p>
                </div>
                <?php endif; ?>
            </div>
            </div>
        </div>
        <?php elseif ($shouldRun && empty($apiResults)): ?>
        <div class="debug-container rounded-2xl p-12 mb-6 text-center shadow-xl">
            <div class="max-w-md mx-auto">
                <i class="fas fa-exclamation-triangle text-yellow-400 text-6xl mb-4 pulse"></i>
                <h3 class="text-2xl font-bold text-white mb-2">Nenhuma API Selecionada</h3>
                <p class="text-gray-300 text-lg mb-6">Por favor, selecione pelo menos uma API para testar</p>
                <button onclick="window.scrollTo({top: 0, behavior: 'smooth'}); selectAllApis();" 
                        class="bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white px-6 py-3 rounded-lg transition-all shadow-lg hover:shadow-xl transform hover:scale-105">
                    <i class="fas fa-check-double mr-2"></i>Selecionar Todas as APIs
                </button>
            </div>
        </div>
        <?php elseif (!$shouldRun): ?>
        <!-- Initial State -->
        <div class="debug-container rounded-2xl p-12 mb-6 text-center shadow-xl">
            <div class="max-w-2xl mx-auto">
                <div class="mb-8">
                    <i class="fas fa-rocket text-blue-400 text-6xl mb-4"></i>
                    <h3 class="text-3xl font-bold text-white mb-3">Bem-vindo ao Debug Console</h3>
                    <p class="text-gray-300 text-lg">Configure os parâmetros acima e selecione as APIs para começar o debug</p>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-left">
                    <div class="bg-gray-800 bg-opacity-50 rounded-xl p-6 border border-gray-700">
                        <i class="fas fa-server text-blue-400 text-3xl mb-3"></i>
                        <h4 class="font-bold text-white mb-2">Multi-API Testing</h4>
                        <p class="text-sm text-gray-400">Teste múltiplas APIs simultaneamente e compare resultados</p>
                    </div>
                    <div class="bg-gray-800 bg-opacity-50 rounded-xl p-6 border border-gray-700">
                        <i class="fas fa-chart-line text-purple-400 text-3xl mb-3"></i>
                        <h4 class="font-bold text-white mb-2">Quality Analysis</h4>
                        <p class="text-sm text-gray-400">Análise detalhada de qualidade e priorização de links</p>
                    </div>
                    <div class="bg-gray-800 bg-opacity-50 rounded-xl p-6 border border-gray-700">
                        <i class="fas fa-database text-green-400 text-3xl mb-3"></i>
                        <h4 class="font-bold text-white mb-2">Database Preview</h4>
                        <p class="text-sm text-gray-400">Visualize como os dados serão inseridos no banco</p>
                    </div>
                </div>
                
                <div class="mt-8">
                    <p class="text-sm text-gray-500 mb-2">
                        <i class="fas fa-lightbulb mr-2"></i>Dica: Use o TMDB ID 550 (Fight Club) para testar
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function switchTab(tabId, event) {
            // Prevent default if event exists
            if (event) {
                event.preventDefault();
            }
            
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            const selectedTab = document.getElementById('tab-' + tabId);
            if (selectedTab) {
                selectedTab.classList.add('active');
            }
            
            // Add active class to clicked button
            if (event && event.target) {
                event.target.classList.add('active');
            } else {
                // Find button by onclick attribute or data
                document.querySelectorAll('.tab-button').forEach(btn => {
                    if (btn.getAttribute('onclick')?.includes(tabId)) {
                        btn.classList.add('active');
                    }
                });
            }
        }
        
        function selectAllApis() {
            document.querySelectorAll('input[name="apis[]"]').forEach(cb => {
                cb.checked = true;
            });
            // Show visual feedback
            showToast('Todas as APIs selecionadas!', 'success');
        }
        
        function clearAllApis() {
            document.querySelectorAll('input[name="apis[]"]').forEach(cb => {
                cb.checked = false;
            });
            // Show visual feedback
            showToast('Seleção limpa', 'info');
        }
        
        function toggleTVFields() {
            const type = document.getElementById('typeSelect').value;
            const tvFields = document.getElementById('tvFields');
            tvFields.style.display = type === 'tv' ? 'contents' : 'none';
        }
        
        function copyJSON(elementId) {
            const element = document.getElementById(elementId);
            const text = element.querySelector('pre').textContent;
            navigator.clipboard.writeText(text).then(() => {
                showToast('JSON copiado para a área de transferência!', 'success');
            }).catch(err => {
                showToast('Erro ao copiar JSON', 'error');
            });
        }
        
        function showToast(message, type = 'info') {
            // Create toast element
            const toast = document.createElement('div');
            toast.className = `fixed bottom-4 right-4 px-6 py-3 rounded-lg shadow-xl text-white font-semibold transform transition-all duration-300 z-50 ${
                type === 'success' ? 'bg-green-600' : 
                type === 'error' ? 'bg-red-600' : 
                'bg-blue-600'
            }`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle'} mr-2"></i>
                ${message}
            `;
            
            document.body.appendChild(toast);
            
            // Animate in
            setTimeout(() => toast.style.transform = 'translateY(0)', 10);
            
            // Remove after 3 seconds
            setTimeout(() => {
                toast.style.transform = 'translateY(100px)';
                toast.style.opacity = '0';
                setTimeout(() => document.body.removeChild(toast), 300);
            }, 3000);
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Highlight active tab on reload
            const activeTab = document.querySelector('.tab-button.active');
            if (activeTab) {
                const tabId = activeTab.getAttribute('onclick').match(/'([^']+)'/)[1];
                switchTab(tabId);
            }
        });
    </script>
</body>
</html>
