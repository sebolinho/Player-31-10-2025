<?php
/**
 * Operações de Base de Dados - Refatorado para usar QualityValidator dinâmico
 * CINE HAX Play - Database Operations System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/QualityValidator.php';
require_once __DIR__ . '/../config/SettingsManager.php';

class DatabaseOperations {
    private $db;
    private $qualityValidator;
    private $dbAvailable = null;
    
    public function __construct() {
        // Don't initialize database connection immediately
        // Use lazy loading to handle cases where DB is not available
        $this->qualityValidator = new QualityValidator();
    }
    
    /**
     * Check if database is available and initialize connection if needed
     * 
     * @return bool
     */
    private function initializeDatabase() {
        if ($this->dbAvailable !== null) {
            return $this->dbAvailable;
        }
        
        try {
            if (!$this->db) {
                $this->db = DatabaseConfig::getInstance()->getConnection();
            }
            $this->dbAvailable = true;
            return true;
        } catch (Exception $e) {
            error_log("Database initialization failed in DatabaseOperations: " . $e->getMessage());
            $this->dbAvailable = false;
            return false;
        }
    }
    
    /**
     * Verifica a existência de conteúdo no banco de dados.
     */
    public function checkExistingContent($tmdbId, $type, $season = null, $episode = null) {
        // If database is not available, return empty array
        if (!$this->initializeDatabase()) {
            return [];
        }
        
        if ($type === 'movie') {
            $sql = "SELECT * FROM tb_video_id WHERE tmdb_id = ? AND type = 'movie'";
            $params = [$tmdbId];
        } else {
            $sql = "SELECT * FROM tb_video_id WHERE tmdb_id = ? AND type = 'tv' AND season = ? AND episode = ?";
            $params = [$tmdbId, $season, $episode];
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
        return $this->formatExistingContent($results);
    }
    
    /**
     * Formata o conteúdo existente para a resposta da API.
     */
    public function formatExistingContent($content) {
        $formatted = [];
        foreach ($content as $item) {
             $formatted[] = [
                'tmdb_id' => $item['tmdb_id'],
                'imdb_id' => $item['imdb_id'] ?? null,
                'type' => $item['type'],
                'language' => $item['language'],
                'embed_url' => "https://theembed.site/embed/" . $item['slug'],
                'source' => $item['fuente'] ?? 'database',
                'season' => $item['season'],
                'episode' => $item['episode']
            ];
        }
        return $formatted;
    }
    
    /**
     * Deleta todo o conteúdo associado a um TMDB ID para permitir a atualização.
     */
    public function deleteAllContent($tmdbId, $type, $season = null, $episode = null) {
        // If database is not available, return false
        if (!$this->initializeDatabase()) {
            return false;
        }
        
        if ($type === 'movie') {
            $sql = "SELECT id FROM tb_video_id WHERE tmdb_id = ? AND type = 'movie'";
            $params = [$tmdbId];
        } else {
            $sql = "SELECT id FROM tb_video_id WHERE tmdb_id = ? AND type = 'tv' AND season = ? AND episode = ?";
            $params = [$tmdbId, $season, $episode];
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $videoIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($videoIds)) return true;
        
        try {
            $this->db->beginTransaction();
            $placeholders = str_repeat('?,', count($videoIds) - 1) . '?';
            
            $this->db->prepare("DELETE FROM tb_videos_alternatives WHERE vid IN ($placeholders)")->execute($videoIds);
            $this->db->prepare("DELETE FROM tb_videos WHERE id IN ($placeholders)")->execute($videoIds);
            $this->db->prepare("DELETE FROM tb_video_id WHERE id IN ($placeholders)")->execute($videoIds);
            
            $this->db->commit();
            error_log("Conteúdo antigo deletado para TMDB $tmdbId. Registros afetados: " . count($videoIds));
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Erro ao deletar conteúdo antigo para TMDB $tmdbId: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Insere o conteúdo obtido da API no banco de dados.
     */
    public function insertContentFromAPI($tmdbId, $type, $apiVersion, $apiData, $season, $episode) {
        $debugId = uniqid('DB_');
        
        // If database is not available, return false  
        if (!$this->initializeDatabase()) {
            error_log("[$debugId] Database não disponível para inserção de conteúdo");
            return ['success' => false, 'error' => 'Database não disponível', 'debug_id' => $debugId];
        }
        
        error_log("[$debugId] Iniciando inserção de conteúdo: TMDB=$tmdbId, API=$apiVersion, idiomas=" . implode(',', array_keys($apiData)));
        
        try {
            $this->db->beginTransaction();
            
            $settingsManager = SettingsManager::getInstance();
            $tmdbInfo = $this->fetchTmdbInfo($tmdbId, $type, $season, $episode, $settingsManager->getTmdbLanguage());
            
            if (empty($apiData)) {
                throw new Exception("Nenhum idioma com servidores compatíveis encontrado na API $apiVersion.");
            }
            
            $results = [];
            foreach ($apiData as $language => $servers) {
                if (empty($servers)) {
                    error_log("[$debugId] Ignorando idioma '$language' - nenhum servidor disponível");
                    continue;
                }

                error_log("[$debugId] Inserindo idioma '$language' com " . count($servers) . " servidores");
                
                $slug = bin2hex(random_bytes(6));
                $videoId = $this->insertMainVideo($tmdbInfo, $language, $servers, $slug, $apiVersion);
                $this->insertVideoIdLink($videoId, $tmdbInfo, $language, $slug, $apiVersion, $type, $season, $episode);
                $this->insertAlternativeServers($videoId, $servers);
                
                $embedUrl = "https://theembed.site/embed/" . $slug;
                error_log("[$debugId] Idioma '$language' inserido com sucesso - embed: $embedUrl");
                
                $results[] = [
                    'tmdb_id' => $tmdbId,
                    'language' => $language,
                    'embed_url' => $embedUrl,
                    'source' => $apiVersion,
                    'type' => $type,
                    'season' => $season,
                    'episode' => $episode
                ];
            }

            $this->db->commit();
            error_log("[$debugId] Inserção concluída com sucesso: " . count($results) . " idiomas inseridos");
            return ['success' => true, 'data' => $results, 'debug_id' => $debugId];
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("[$debugId] ERRO na inserção: " . $e->getMessage());
            error_log("[$debugId] Stack trace: " . $e->getTraceAsString());
            return ['success' => false, 'error' => $e->getMessage(), 'debug_id' => $debugId];
        }
    }

    private function insertMainVideo($tmdbInfo, $language, $servers, $slug, $apiVersion) {
        $firstServerKey = array_keys($servers)[0];
        $firstServerUrl = array_values($servers)[0];
        
        $host = $this->qualityValidator->mapHostForGDPlayer($firstServerKey);
        $hostId = $this->qualityValidator->extractHostId($firstServerUrl, $host);
        
        $videoTitle = $tmdbInfo['title'] . " ($language)";
        if ($tmdbInfo['type'] === 'tv') {
            $videoTitle .= " S{$tmdbInfo['season']}E{$tmdbInfo['episode']}";
        }

        $sql = "INSERT INTO tb_videos (title, host, host_id, uid, created, updated, poster, status, slug) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $currentTime = time();
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$videoTitle, $host, $hostId, 1, $currentTime, $currentTime, $tmdbInfo['backdrop'], 1, $slug]);
        
        return $this->db->lastInsertId();
    }

    private function insertVideoIdLink($videoId, $tmdbInfo, $language, $slug, $apiVersion, $type, $season, $episode) {
        $sql = "INSERT INTO tb_video_id (id, tmdb_id, imdb_id, type, language, slug, season, episode, fuente) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$videoId, $tmdbInfo['id'], $tmdbInfo['imdb_id'], $type, $language, $slug, $season, $episode, $apiVersion]);
    }
    
    private function insertAlternativeServers($videoId, $servers) {
        if (count($servers) <= 1) return;
        
        $alternatives = array_slice($servers, 1, null, true);
        $sql = "INSERT INTO tb_videos_alternatives (vid, host, host_id, `order`) VALUES (?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        
        $order = 1;
        foreach ($alternatives as $hostKey => $url) {
            $host = $this->qualityValidator->mapHostForGDPlayer($hostKey);
            $hostId = $this->qualityValidator->extractHostId($url, $host);
            $stmt->execute([$videoId, $host, $hostId, $order++]);
        }
    }

    private function fetchTmdbInfo($tmdbId, $type, $season = null, $episode = null, $tmdbLanguage = 'pt-BR') {
        $tmdbApiKey = "294226c0daee2293abd7f6df5a88c7bb";
        $info = ['id' => $tmdbId, 'type' => $type, 'season' => $season, 'episode' => $episode];
        
        if ($type === 'movie') {
            $url = "https://api.themoviedb.org/3/movie/{$tmdbId}?api_key={$tmdbApiKey}&language={$tmdbLanguage}";
            $data = @json_decode(@file_get_contents($url), true);
            $info['title'] = $data['title'] ?? 'Filme Desconhecido';
            $info['imdb_id'] = $data['imdb_id'] ?? null;
            $info['backdrop'] = isset($data['backdrop_path']) ? "https://image.tmdb.org/t/p/original" . $data['backdrop_path'] : null;
        } else {
            $url = "https://api.themoviedb.org/3/tv/{$tmdbId}?api_key={$tmdbApiKey}&language={$tmdbLanguage}&append_to_response=external_ids";
            $data = @json_decode(@file_get_contents($url), true);
            $info['title'] = $data['name'] ?? 'Série Desconhecida';
            $info['imdb_id'] = $data['external_ids']['imdb_id'] ?? null;
            
            $episodeUrl = "https://api.themoviedb.org/3/tv/{$tmdbId}/season/{$season}/episode/{$episode}?api_key={$tmdbApiKey}&language={$tmdbLanguage}";
            $episodeData = @json_decode(@file_get_contents($episodeUrl), true);
            $info['backdrop'] = isset($episodeData['still_path']) ? "https://image.tmdb.org/t/p/original" . $episodeData['still_path'] : ($data['backdrop_path'] ? "https://image.tmdb.org/t/p/original" . $data['backdrop_path'] : null);
        }
        return $info;
    }

    /**
     * Ordena uma lista de conteúdos pela prioridade de idioma.
     */
    public function sortLanguagesByPriority($content, $preferredLanguages = [], $defaultLanguage = 'portugues') {
        $languageScores = [
            'portugues' => 10,
            'latino' => 9,
            'español' => 8,
            'subtitulado' => 7,
            'ingles' => 6,
            'japones' => 5
        ];

        usort($content, function ($a, $b) use ($languageScores, $preferredLanguages, $defaultLanguage) {
            $langA = strtolower($a['language']);
            $langB = strtolower($b['language']);

            // Prioridade máxima para idiomas preferenciais da URL
            $isAPreferred = !empty($preferredLanguages) && in_array($langA, $preferredLanguages);
            $isBPreferred = !empty($preferredLanguages) && in_array($langB, $preferredLanguages);

            if ($isAPreferred && !$isBPreferred) return -1;
            if (!$isAPreferred && $isBPreferred) return 1;
            if ($isAPreferred && $isBPreferred) {
                // Se ambos são preferenciais, ordena pela ordem que aparecem na URL
                return array_search($langA, $preferredLanguages) <=> array_search($langB, $preferredLanguages);
            }

            // Prioridade para o idioma padrão do perfil (se não houver preferência na URL)
            if (empty($preferredLanguages)) {
                if ($langA === $defaultLanguage && $langB !== $defaultLanguage) return -1;
                if ($langA !== $defaultLanguage && $langB === $defaultLanguage) return 1;
            }

            // Ordem de qualidade padrão
            $scoreA = $languageScores[$langA] ?? 0;
            $scoreB = $languageScores[$langB] ?? 0;
            
            return $scoreB <=> $scoreA;
        });

        return $content;
    }
}

