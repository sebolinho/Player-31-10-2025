<?php
/**
 * Test Script for Cron Presets Functionality
 * This script tests the enhanced getNextRunTime method
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/CronManager.php';

echo "<h1>🧪 Teste de Configurações Pré-definidas do Cron</h1>\n";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 20px; }
    .test-case { margin: 15px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .pass { background: #d4edda; border-color: #c3e6cb; }
    .fail { background: #f8d7da; border-color: #f5c6cb; }
    .schedule { font-family: monospace; font-weight: bold; background: #f8f9fa; padding: 2px 5px; border-radius: 3px; }
    .description { color: #28a745; font-weight: bold; }
</style>\n\n";

try {
    $cronManager = new CronManager();
    
    echo "<h2>📊 Testando Descrições de Agendamentos</h2>\n";
    
    // Test cases: [schedule, expected_description_pattern]
    $testCases = [
        ['* * * * *', 'A cada minuto'],
        ['*/5 * * * *', 'A cada 5 minutos'],
        ['0 * * * *', 'A cada hora'],
        ['0 0 * * *', 'Diariamente à meia-noite'],
        ['0 0 * * 1', 'segunda-feira'],
        ['0 0 1 * *', 'dia 1'],
        ['30 8 * * *', '08:30'],
        ['0 14 15 * *', '15'],
        ['45 23 * * 5', 'Sexta'],
    ];
    
    $passed = 0;
    $failed = 0;
    
    foreach ($testCases as $index => $testCase) {
        list($schedule, $expectedPattern) = $testCase;
        $description = $cronManager->getNextRunTime($schedule);
        
        // Check if description contains expected pattern (case-insensitive)
        $contains = stripos($description, $expectedPattern) !== false;
        $status = $contains ? 'pass' : 'fail';
        
        if ($contains) {
            $passed++;
        } else {
            $failed++;
        }
        
        echo "<div class='test-case $status'>\n";
        echo "  <strong>Teste " . ($index + 1) . ":</strong> ";
        echo $contains ? "✅ PASSOU" : "❌ FALHOU";
        echo "<br>\n";
        echo "  <strong>Schedule:</strong> <span class='schedule'>$schedule</span><br>\n";
        echo "  <strong>Esperado conter:</strong> \"$expectedPattern\"<br>\n";
        echo "  <strong>Descrição obtida:</strong> <span class='description'>$description</span><br>\n";
        echo "</div>\n";
    }
    
    echo "\n<h2>📈 Resumo dos Testes</h2>\n";
    echo "<div class='test-case " . ($failed === 0 ? 'pass' : 'fail') . "'>\n";
    echo "  <strong>Total de testes:</strong> " . count($testCases) . "<br>\n";
    echo "  <strong>Passou:</strong> ✅ $passed<br>\n";
    echo "  <strong>Falhou:</strong> " . ($failed > 0 ? "❌" : "✅") . " $failed<br>\n";
    echo "  <strong>Taxa de sucesso:</strong> " . round(($passed / count($testCases)) * 100, 2) . "%\n";
    echo "</div>\n";
    
    echo "\n<h2>🎯 Teste de Presets Comuns</h2>\n";
    echo "<p>Verificando os presets mais utilizados:</p>\n";
    
    $commonPresets = [
        'A cada minuto' => '* * * * *',
        'A cada 5 minutos' => '*/5 * * * *',
        'A cada hora' => '0 * * * *',
        'Diariamente à meia-noite' => '0 0 * * *',
        'Diariamente às 8:30' => '30 8 * * *',
        'Segunda às 9:00' => '0 9 * * 1',
        'Dia 1 do mês' => '0 0 1 * *',
        'Dia 15 às 14:00' => '0 14 15 * *',
    ];
    
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<tr style='background: #007bff; color: white;'>";
    echo "<th>Descrição Comum</th><th>Schedule Cron</th><th>Descrição Gerada</th>";
    echo "</tr>\n";
    
    foreach ($commonPresets as $name => $schedule) {
        $description = $cronManager->getNextRunTime($schedule);
        echo "<tr>\n";
        echo "  <td><strong>$name</strong></td>\n";
        echo "  <td><code style='background: #f8f9fa; padding: 5px;'>$schedule</code></td>\n";
        echo "  <td style='color: #28a745;'><strong>$description</strong></td>\n";
        echo "</tr>\n";
    }
    
    echo "</table>\n";
    
    if ($failed === 0) {
        echo "\n<div style='background: #d4edda; border: 2px solid #28a745; padding: 20px; margin-top: 20px; border-radius: 5px;'>\n";
        echo "  <h2 style='color: #155724; margin-top: 0;'>✅ Todos os testes passaram!</h2>\n";
        echo "  <p style='color: #155724;'>As configurações pré-definidas estão funcionando corretamente.</p>\n";
        echo "</div>\n";
    } else {
        echo "\n<div style='background: #f8d7da; border: 2px solid #dc3545; padding: 20px; margin-top: 20px; border-radius: 5px;'>\n";
        echo "  <h2 style='color: #721c24; margin-top: 0;'>⚠️ Alguns testes falharam</h2>\n";
        echo "  <p style='color: #721c24;'>Revise os casos de teste acima para identificar os problemas.</p>\n";
        echo "</div>\n";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; border: 2px solid #dc3545; padding: 20px; border-radius: 5px;'>\n";
    echo "  <h2 style='color: #721c24; margin-top: 0;'>❌ Erro durante os testes</h2>\n";
    echo "  <p style='color: #721c24;'><strong>Mensagem:</strong> " . htmlspecialchars($e->getMessage()) . "</p>\n";
    echo "  <p style='color: #721c24;'><strong>Arquivo:</strong> " . htmlspecialchars($e->getFile()) . ":" . $e->getLine() . "</p>\n";
    echo "</div>\n";
}

echo "\n<hr>\n";
echo "<p><em>Teste executado em: " . date('Y-m-d H:i:s') . "</em></p>\n";
?>
