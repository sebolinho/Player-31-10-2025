<?php
/**
 * Standalone Test Script for Cron Presets Functionality
 * This script tests the getNextRunTime method without requiring a database connection
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🧪 Teste Standalone de Configurações Pré-definidas do Cron</h1>\n";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    .test-case { margin: 15px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; background: white; }
    .pass { background: #d4edda; border-color: #c3e6cb; }
    .fail { background: #f8d7da; border-color: #f5c6cb; }
    .schedule { font-family: monospace; font-weight: bold; background: #f8f9fa; padding: 2px 5px; border-radius: 3px; }
    .description { color: #28a745; font-weight: bold; }
    table { background: white; }
</style>\n\n";

// Standalone version of getNextRunTime (copied from CronManager)
function getNextRunTime($schedule)
{
    try {
        $parts = explode(' ', $schedule);
        if (count($parts) !== 5) {
            return 'Formato inválido';
        }

        $minute = $parts[0];
        $hour = $parts[1];
        $day = $parts[2];
        $month = $parts[3];
        $weekday = $parts[4];

        // Presets comuns
        if ($schedule === '* * * * *') {
            return 'A cada minuto';
        }
        
        if ($schedule === '*/5 * * * *') {
            return 'A cada 5 minutos';
        }
        
        if ($schedule === '0 * * * *') {
            return 'A cada hora (no minuto 0)';
        }
        
        if ($schedule === '0 0 * * *') {
            return 'Diariamente à meia-noite (00:00)';
        }
        
        if ($schedule === '0 0 * * 1') {
            return 'Toda segunda-feira à meia-noite';
        }
        
        if ($schedule === '0 0 1 * *') {
            return 'No dia 1 de cada mês à meia-noite';
        }

        // Casos específicos
        if ($day !== '*' && $month === '*' && $weekday === '*' && $hour !== '*' && $minute !== '*') {
            return sprintf('No dia %s de cada mês às %s:%s', $day, str_pad($hour, 2, '0', STR_PAD_LEFT), str_pad($minute, 2, '0', STR_PAD_LEFT));
        }
        
        if ($day === '*' && $month === '*' && $weekday !== '*' && $hour !== '*' && $minute !== '*') {
            $weekdayNames = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
            $weekdayName = $weekdayNames[$weekday] ?? "Dia $weekday";
            return sprintf('Toda %s às %s:%s', $weekdayName, str_pad($hour, 2, '0', STR_PAD_LEFT), str_pad($minute, 2, '0', STR_PAD_LEFT));
        }
        
        if ($day === '*' && $month === '*' && $weekday === '*' && $hour !== '*' && $minute !== '*') {
            return sprintf('Diariamente às %s:%s', str_pad($hour, 2, '0', STR_PAD_LEFT), str_pad($minute, 2, '0', STR_PAD_LEFT));
        }
        
        if ($day === '*' && $month === '*' && $weekday === '*' && $hour !== '*' && $minute === '*') {
            return sprintf('A cada hora às %s:00', str_pad($hour, 2, '0', STR_PAD_LEFT));
        }
        
        if ($day === '*' && $month === '*' && $weekday === '*' && $hour === '*' && $minute !== '*') {
            return sprintf('A cada hora no minuto %s', str_pad($minute, 2, '0', STR_PAD_LEFT));
        }

        return 'Conforme agendado';
    } catch (Exception $e) {
        return 'Não calculado';
    }
}

try {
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
        $description = getNextRunTime($schedule);
        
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
        $description = getNextRunTime($schedule);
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
echo "<p><strong>Nota:</strong> Este é um teste standalone que não requer conexão com banco de dados.</p>\n";
?>
