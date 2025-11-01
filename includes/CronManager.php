<?php
/**
 * CronManager - Gerenciador de Tarefas Agendadas (Cron Jobs)
 * Permite criar, editar, executar e monitorar tarefas agendadas
 */

require_once __DIR__ . '/../config/database.php';

class CronManager
{
    private $db;

    public function __construct()
    {
        $this->db = DatabaseConfig::getInstance()->getConnection();
    }

    /**
     * Lista todas as tarefas agendadas
     */
    public function getAllJobs()
    {
        $stmt = $this->db->query("SELECT * FROM tb_cron_jobs ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtém uma tarefa específica
     */
    public function getJob($id)
    {
        $stmt = $this->db->prepare("SELECT * FROM tb_cron_jobs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Adiciona uma nova tarefa
     */
    public function addJob($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO tb_cron_jobs (name, description, command, schedule, is_active) 
             VALUES (?, ?, ?, ?, ?)"
        );
        return $stmt->execute([
            $data['name'],
            $data['description'] ?? '',
            $data['command'],
            $data['schedule'] ?? '* * * * *',
            isset($data['is_active']) ? 1 : 0
        ]);
    }

    /**
     * Atualiza uma tarefa existente
     */
    public function updateJob($id, $data)
    {
        $stmt = $this->db->prepare(
            "UPDATE tb_cron_jobs 
             SET name = ?, description = ?, command = ?, schedule = ?, is_active = ? 
             WHERE id = ?"
        );
        return $stmt->execute([
            $data['name'],
            $data['description'] ?? '',
            $data['command'],
            $data['schedule'] ?? '* * * * *',
            isset($data['is_active']) ? 1 : 0,
            $id
        ]);
    }

    /**
     * Deleta uma tarefa
     */
    public function deleteJob($id)
    {
        $stmt = $this->db->prepare("DELETE FROM tb_cron_jobs WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Ativa/Desativa uma tarefa
     */
    public function toggleJob($id)
    {
        $stmt = $this->db->prepare("UPDATE tb_cron_jobs SET is_active = NOT is_active WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Testa um comando sem salvar no banco de dados
     */
    public function testCommand($command)
    {
        if (empty($command)) {
            return ['success' => false, 'error' => 'Comando vazio'];
        }

        $startTime = microtime(true);
        $output = '';
        $error = '';
        $exitCode = 0;

        try {
            // Executa o comando
            $descriptorspec = [
                0 => ['pipe', 'r'],  // stdin
                1 => ['pipe', 'w'],  // stdout
                2 => ['pipe', 'w']   // stderr
            ];

            $process = proc_open($command, $descriptorspec, $pipes);

            if (is_resource($process)) {
                fclose($pipes[0]);
                $output = stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                $error = stream_get_contents($pipes[2]);
                fclose($pipes[2]);
                $exitCode = proc_close($process);
            } else {
                throw new Exception("Falha ao iniciar o processo");
            }

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            $success = ($exitCode === 0);

            return [
                'success' => $success,
                'output' => $output,
                'error' => $error,
                'execution_time' => $executionTime,
                'exit_code' => $exitCode
            ];

        } catch (Exception $e) {
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'execution_time' => $executionTime
            ];
        }
    }

    /**
     * Executa uma tarefa manualmente
     */
    public function runJob($id)
    {
        $job = $this->getJob($id);
        if (!$job) {
            return ['success' => false, 'error' => 'Tarefa não encontrada'];
        }

        $startTime = microtime(true);
        $output = '';
        $error = '';
        $exitCode = 0;

        try {
            // Executa o comando
            $descriptorspec = [
                0 => ['pipe', 'r'],  // stdin
                1 => ['pipe', 'w'],  // stdout
                2 => ['pipe', 'w']   // stderr
            ];

            $process = proc_open($job['command'], $descriptorspec, $pipes);

            if (is_resource($process)) {
                fclose($pipes[0]);
                $output = stream_get_contents($pipes[1]);
                fclose($pipes[1]);
                $error = stream_get_contents($pipes[2]);
                fclose($pipes[2]);
                $exitCode = proc_close($process);
            } else {
                throw new Exception("Falha ao iniciar o processo");
            }

            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            $success = ($exitCode === 0);

            // Atualiza o registro da tarefa
            $stmt = $this->db->prepare(
                "UPDATE tb_cron_jobs 
                 SET last_run = NOW(), 
                     last_status = ?, 
                     last_output = ?, 
                     last_error = ?,
                     last_execution_time = ?,
                     run_count = run_count + 1
                 WHERE id = ?"
            );
            $stmt->execute([
                $success ? 'success' : 'error',
                substr($output, 0, 5000), // Limita o tamanho do output
                substr($error, 0, 5000),  // Limita o tamanho do erro
                $executionTime,
                $id
            ]);

            // Registra no log
            $this->logExecution($id, $success, $output, $error, $executionTime, $exitCode);

            return [
                'success' => $success,
                'output' => $output,
                'error' => $error,
                'execution_time' => $executionTime,
                'exit_code' => $exitCode
            ];

        } catch (Exception $e) {
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            $error = $e->getMessage();
            
            // Atualiza o registro com erro
            $stmt = $this->db->prepare(
                "UPDATE tb_cron_jobs 
                 SET last_run = NOW(), 
                     last_status = 'error', 
                     last_error = ?,
                     last_execution_time = ?
                 WHERE id = ?"
            );
            $stmt->execute([substr($error, 0, 5000), $executionTime, $id]);

            $this->logExecution($id, false, '', $error, $executionTime, -1);

            return [
                'success' => false,
                'error' => $error,
                'execution_time' => $executionTime
            ];
        }
    }

    /**
     * Registra a execução no log
     */
    private function logExecution($jobId, $success, $output, $error, $executionTime, $exitCode)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO tb_cron_logs (job_id, status, output, error, execution_time, exit_code) 
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $jobId,
            $success ? 'success' : 'error',
            substr($output, 0, 5000),
            substr($error, 0, 5000),
            $executionTime,
            $exitCode
        ]);
    }

    /**
     * Obtém os logs de execução de uma tarefa
     */
    public function getJobLogs($jobId, $limit = 50)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM tb_cron_logs 
             WHERE job_id = ? 
             ORDER BY executed_at DESC 
             LIMIT ?"
        );
        // *** CORREÇÃO APLICADA AQUI ***
        // Força os parâmetros a serem tratados como inteiros (INT) para evitar erros de sintaxe SQL.
        $stmt->bindValue(1, $jobId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Calcula a próxima execução baseada no schedule cron
     */
    public function getNextRunTime($schedule)
    {
        // Implementação simplificada - apenas retorna próximos minutos
        // Para produção, considere usar uma biblioteca como cron-expression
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
}
