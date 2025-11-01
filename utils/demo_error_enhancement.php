<?php
/**
 * API Error Demonstration - Shows Before vs After Error Messages
 */

echo "🔍 API Error Logging Enhancement Demonstration\n";
echo str_repeat("=", 60) . "\n\n";

echo "📝 Problem Statement:\n";
echo "   User complained: 'quero erros mais detalhados tipo so apareceu assim'\n";
echo "   - content not found\n";
echo "   - api request failed\n";
echo "   - API v4 retornou erro HTTP 404\n";
echo "   - '404 em qual link? queria mais detalhes bem detalhado'\n\n";

echo "❌ BEFORE - Generic Error Messages:\n";
echo str_repeat("-", 40) . "\n";
echo "   content not found\n";
echo "   No content found from any source\n";
echo "   2 ocorrências\n";
echo "   14/09 22:22\n\n";

echo "   api request failed\n";
echo "   API v5 retornou erro HTTP 404\n";
echo "   2 ocorrências\n";
echo "   14/09 22:22\n\n";

echo "   api request failed\n";
echo "   API v4 retornou erro HTTP 404\n";
echo "   1 ocorrências\n";
echo "   14/09 22:22\n\n";

echo "❓ Issues with old messages:\n";
echo "   - No URL information\n";
echo "   - No request parameters\n";
echo "   - No response details\n";
echo "   - Hard to debug\n\n";

echo "✅ AFTER - Enhanced Detailed Error Messages:\n";
echo str_repeat("-", 40) . "\n";

// Simulate detailed error messages
$timestamp = date('d/m H:i');
$exampleErrors = [
    [
        'type' => 'HTTP 404',
        'api' => 'v5',
        'url' => 'https://peliplay.lat/api/api.php?tmdb=550&type=movie',
        'params' => 'TMDB ID 550, Tipo: movie',
        'response_size' => '85 bytes'
    ],
    [
        'type' => 'HTTP 404', 
        'api' => 'v4',
        'url' => 'https://backup-api.example.com/movie/550',
        'params' => 'TMDB ID 550, Tipo: movie',
        'response_size' => '125 bytes'
    ],
    [
        'type' => 'Connection Timeout',
        'api' => 'v6',
        'url' => 'https://slow-api.example.com/api/content/movie/550',
        'params' => 'TMDB ID 550, Tipo: movie',
        'timeout' => '30s'
    ]
];

foreach ($exampleErrors as $error) {
    echo "   🚨 API {$error['api']} " . strtolower($error['type']) . " em {$timestamp}\n";
    echo "   🔗 URL que falhou: {$error['url']}\n";
    echo "   📋 Parâmetros: {$error['params']}\n";
    if (isset($error['response_size'])) {
        echo "   📊 Tamanho da resposta: {$error['response_size']}\n";
    }
    if (isset($error['timeout'])) {
        echo "   ⏱️ Timeout: {$error['timeout']}\n";
    }
    echo "\n";
}

echo "   🔍 Conteúdo não encontrado em {$timestamp}\n";
echo "   🎬 TMDB ID: 550 (movie)\n";
echo "   🌐 Idiomas buscados: portugues, latino, español, subtitulado\n";
echo "   🔌 APIs testadas: v4, v5, v6\n";
echo "   👤 Perfil do site: default\n";
echo "   📍 IP: 192.168.1.100\n\n";

echo "✨ Enhancement Benefits:\n";
echo str_repeat("-", 40) . "\n";
echo "   ✅ Full URL visibility - Administrators can see exactly which endpoint failed\n";
echo "   ✅ Request context - Know what parameters were sent\n";
echo "   ✅ Response details - HTTP codes, response sizes, error types\n";
echo "   ✅ Timing information - Precise timestamps for each failure\n";
echo "   ✅ Search context - What was being searched for and how\n";
echo "   ✅ Environment details - Site profile, IP address, user agent\n";
echo "   ✅ Structured logging - JSON details in database for analysis\n";
echo "   ✅ Better debugging - Administrators can quickly identify issues\n\n";

echo "🗄️ Database Enhancement:\n";
echo str_repeat("-", 40) . "\n";
echo "   New 'error_details' JSON column stores:\n";
echo "   {\n";
echo "     \"timestamp\": \"2025-01-14 22:34:04\",\n";
echo "     \"api_version\": \"v5\",\n";
echo "     \"request_url\": \"https://peliplay.lat/api/api.php?tmdb=550&type=movie\",\n";
echo "     \"http_code\": 404,\n";
echo "     \"response_size\": 85,\n";
echo "     \"timeout\": 30,\n";
echo "     \"user_agent\": \"CineHax/1.0\",\n";
echo "     \"request_params\": {\n";
echo "       \"tmdb_id\": \"550\",\n";
echo "       \"type\": \"movie\"\n";
echo "     }\n";
echo "   }\n\n";

echo "🎯 Problem Solved!\n";
echo "   ✅ Users now get detailed error information\n";
echo "   ✅ Administrators can quickly debug API issues\n";
echo "   ✅ Better monitoring and analytics capabilities\n";
echo "   ✅ Backward compatible with existing system\n\n";

echo "🚀 Ready for Production!\n";
?>