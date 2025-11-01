<?php
/**
 * Configuração de Textos e Interface do Sistema
 * Centraliza todos os textos exibidos na interface
 */

require_once __DIR__ . '/EnvironmentConfig.php';

class TextConfig
{
    private static $instance = null;
    private $texts = [];
    private $currentLanguage;

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->loadTexts();
    }

    private function loadTexts()
    {
        $env = EnvironmentConfig::getInstance();
        $defaultLanguage = $env->get('DEFAULT_UI_LANGUAGE', 'pt-BR');

        // Textos do sistema por idioma
        $this->texts = [
            'pt-BR' => [
                // Títulos e cabeçalhos
                'site_title' => $env->get('SITE_TITLE_PT', 'CineHax Play'),
                'dashboard_title' => 'Dashboard de Administração Dinâmico',
                'setup_title' => 'Instalador e Migrador do Sistema Dinâmico',

                // Navegação do Dashboard
                'nav_profiles' => 'Perfis de Site',
                'nav_apis' => 'Gerenciar APIs',
                'nav_hosts' => 'Gerenciar Hosts',
                'nav_scoring' => 'Regras de Pontuação',
                'nav_settings' => 'Configurações',
                'nav_documentation' => 'Documentação',

                // Player
                'loading_title' => 'Carregando Conteúdo',
                'loading_subtitle' => 'Preparando a melhor experiência',
                'loading_complete' => 'Concluído!',
                'progress_connecting' => 'Conectando...',
                'progress_processing' => 'Processando dados...',
                'progress_analyzing' => 'Analisando qualidade...',
                'error_loading_title' => 'Erro no Carregamento',
                'error_not_found' => 'Conteúdo não encontrado.',

                // Formulários e ações
                'btn_add' => 'Adicionar',
                'btn_edit' => 'Editar',
                'btn_delete' => 'Deletar',
                'btn_save' => 'Salvar',
                'btn_cancel' => 'Cancelar',
                'btn_test_player' => 'Testar Player',
                'btn_debug_mode' => 'Modo Debug',

                // Mensagens de status
                'success_api_added' => 'API adicionada com sucesso.',
                'success_api_updated' => 'API atualizada com sucesso.',
                'success_api_deleted' => 'API deletada com sucesso.',
                'success_profile_added' => 'Perfil de site adicionado com sucesso.',
                'success_profile_updated' => 'Perfil de site atualizado com sucesso.',
                'success_profile_deleted' => 'Perfil de site deletado com sucesso.',
                'success_settings_updated' => 'Configurações atualizadas com sucesso.',

                // Documentação
                'doc_title' => 'Documentação Completa do Sistema',
                'doc_subtitle' => 'Guia completo com todas as funcionalidades e possibilidades',
                'doc_overview' => 'Visão Geral do Sistema',
                'doc_installation' => 'Instalação e Configuração',
                'doc_dashboard' => 'Painel de Administração',
                'doc_api_management' => 'Gerenciamento de APIs',
                'doc_profiles' => 'Perfis de Site',
                'doc_player' => 'Player de Vídeo',
                'doc_configuration' => 'Arquivos de Configuração',
                'doc_development' => 'Desenvolvimento',
                'doc_troubleshooting' => 'Solução de Problemas',
                'doc_examples' => 'Exemplos Práticos',
                'confirm_delete' => 'Tem certeza que deseja deletar?',

                // Configurações
                'setting_default_profile' => 'Perfil Padrão',
                'setting_api_fallback' => 'Ativar Fallback de APIs',
                'setting_debug_mode' => 'Modo de Desenvolvimento',

                // Idiomas
                'lang_portuguese' => 'Português',
                'lang_spanish' => 'Español',
                'lang_english' => 'English',
                'lang_latino' => 'Latino',
                'lang_subtitled' => 'Subtitulado',
                'lang_japanese' => 'Japonês',

                // Qualidade e servidores
                'quality_4k' => '4K',
                'quality_1080p' => '1080p',
                'quality_hd' => 'HD',
                'quality_cam' => 'CAM',

                // Avisos e instruções
                'setup_warning_title' => 'AÇÃO REQUERIDA - SEGURANÇA MÁXIMA',
                'setup_warning_text' => 'DELETE ESTE ARQUIVO (Setup.php) DO SEU SERVIDOR IMEDIATAMENTE!',
                'setup_security_notice' => 'Manter este arquivo online representa um grave risco de segurança.',

                // Status
                'status_active' => 'Ativa',
                'status_inactive' => 'Inativa',
                'status_enable' => 'Ativar',
                'status_disable' => 'Desativar',
            ],

            'es-ES' => [
                // Títulos e cabeçalhos
                'site_title' => $env->get('SITE_TITLE_ES', 'CineHax Play'),
                'dashboard_title' => 'Panel de Administración Dinámico',
                'setup_title' => 'Instalador y Migrador del Sistema Dinámico',

                // Navegação do Dashboard
                'nav_profiles' => 'Perfiles de Sitio',
                'nav_apis' => 'Gestionar APIs',
                'nav_hosts' => 'Gestionar Hosts',
                'nav_scoring' => 'Reglas de Puntuación',
                'nav_settings' => 'Configuraciones',
                'nav_documentation' => 'Documentación',

                // Player
                'loading_title' => 'Cargando Contenido',
                'loading_subtitle' => 'Preparando la mejor experiencia',
                'loading_complete' => '¡Completado!',
                'progress_connecting' => 'Conectando...',
                'progress_processing' => 'Procesando datos...',
                'progress_analyzing' => 'Analizando calidad...',
                'error_loading_title' => 'Error al Cargar',
                'error_not_found' => 'Contenido no encontrado.',

                // Formulários e ações
                'btn_add' => 'Agregar',
                'btn_edit' => 'Editar',
                'btn_delete' => 'Eliminar',
                'btn_save' => 'Guardar',
                'btn_cancel' => 'Cancelar',
                'btn_test_player' => 'Probar Reproductor',
                'btn_debug_mode' => 'Modo Debug',

                // Mensagens de status
                'success_api_added' => 'API agregada con éxito.',
                'success_api_updated' => 'API actualizada con éxito.',
                'success_api_deleted' => 'API eliminada con éxito.',
                'success_profile_added' => 'Perfil de sitio agregado con éxito.',
                'success_profile_updated' => 'Perfil de sitio actualizado con éxito.',
                'success_profile_deleted' => 'Perfil de sitio eliminado con éxito.',
                'success_settings_updated' => 'Configuraciones actualizadas con éxito.',

                // Documentación
                'doc_title' => 'Documentación Completa del Sistema',
                'doc_subtitle' => 'Guía completa con todas las funcionalidades y posibilidades',
                'doc_overview' => 'Vista General del Sistema',
                'doc_installation' => 'Instalación y Configuración',
                'doc_dashboard' => 'Panel de Administración',
                'doc_api_management' => 'Gestión de APIs',
                'doc_profiles' => 'Perfiles de Sitio',
                'doc_player' => 'Reproductor de Video',
                'doc_configuration' => 'Archivos de Configuración',
                'doc_development' => 'Desarrollo',
                'doc_troubleshooting' => 'Solución de Problemas',
                'doc_examples' => 'Ejemplos Prácticos',
                'confirm_delete' => '¿Está seguro de que desea eliminar?',

                // Configurações
                'setting_default_profile' => 'Perfil Predeterminado',
                'setting_api_fallback' => 'Activar Respaldo de APIs',
                'setting_debug_mode' => 'Modo de Desarrollo',

                // Idiomas
                'lang_portuguese' => 'Português',
                'lang_spanish' => 'Español',
                'lang_english' => 'English',
                'lang_latino' => 'Latino',
                'lang_subtitled' => 'Subtitulado',
                'lang_japanese' => 'Japonés',

                // Status
                'status_active' => 'Activa',
                'status_inactive' => 'Inactiva',
                'status_enable' => 'Activar',
                'status_disable' => 'Desactivar',
            ],

            'en-US' => [
                // Títulos e cabeçalhos
                'site_title' => $env->get('SITE_TITLE_EN', 'CineHax Play'),
                'dashboard_title' => 'Dynamic Administration Dashboard',
                'setup_title' => 'Dynamic System Installer and Migrator',

                // Navegação do Dashboard
                'nav_profiles' => 'Site Profiles',
                'nav_apis' => 'Manage APIs',
                'nav_hosts' => 'Manage Hosts',
                'nav_scoring' => 'Scoring Rules',
                'nav_settings' => 'Settings',
                'nav_documentation' => 'Documentation',

                // Player
                'loading_title' => 'Loading Content',
                'loading_subtitle' => 'Preparing the best experience',
                'loading_complete' => 'Complete!',
                'progress_connecting' => 'Connecting...',
                'progress_processing' => 'Processing data...',
                'progress_analyzing' => 'Analyzing quality...',
                'error_loading_title' => 'Loading Error',
                'error_not_found' => 'Content not found.',

                // Forms and actions
                'btn_add' => 'Add',
                'btn_edit' => 'Edit',
                'btn_save' => 'Save',
                'btn_delete' => 'Delete',
                'btn_cancel' => 'Cancel',
                'btn_close' => 'Close',
                'btn_debug_mode' => 'Debug Mode',

                // Success Messages
                'success_api_added' => 'API added successfully.',
                'success_api_updated' => 'API updated successfully.',
                'success_api_deleted' => 'API deleted successfully.',
                'success_profile_added' => 'Site profile added successfully.',
                'success_profile_updated' => 'Site profile updated successfully.',
                'success_profile_deleted' => 'Site profile deleted successfully.',
                'success_settings_updated' => 'Settings updated successfully.',

                // Documentation
                'doc_title' => 'Complete System Documentation',
                'doc_subtitle' => 'Complete guide with all features and possibilities',
                'doc_overview' => 'System Overview',
                'doc_installation' => 'Installation and Configuration',
                'doc_dashboard' => 'Administration Panel',
                'doc_api_management' => 'API Management',
                'doc_profiles' => 'Site Profiles',
                'doc_player' => 'Video Player',
                'doc_configuration' => 'Configuration Files',
                'doc_development' => 'Development',
                'doc_troubleshooting' => 'Troubleshooting',
                'doc_examples' => 'Practical Examples',

                // Formulários e ações
                'btn_add' => 'Add',
                'btn_edit' => 'Edit',
                'btn_delete' => 'Delete',
                'btn_save' => 'Save',
                'btn_cancel' => 'Cancel',
                'btn_test_player' => 'Test Player',
                'btn_debug_mode' => 'Debug Mode',

                // Status
                'status_active' => 'Active',
                'status_inactive' => 'Inactive',
                'status_enable' => 'Enable',
                'status_disable' => 'Disable',
            ]
        ];

        // Define o idioma atual baseado na configuração
        $this->currentLanguage = $defaultLanguage;
    }

    /**
     * Obtém um texto por chave
     */
    public function get($key, $language = null, $default = null)
    {
        $lang = $language ?: $this->currentLanguage ?: 'pt-BR';
        
        // Tenta primeiro no idioma especificado
        if (isset($this->texts[$lang][$key])) {
            return $this->texts[$lang][$key];
        }

        // Fallback para português
        if ($lang !== 'pt-BR' && isset($this->texts['pt-BR'][$key])) {
            return $this->texts['pt-BR'][$key];
        }

        // Fallback para o primeiro idioma disponível
        foreach ($this->texts as $langTexts) {
            if (isset($langTexts[$key])) {
                return $langTexts[$key];
            }
        }

        return $default ?: $key;
    }

    /**
     * Obtém todos os textos de um idioma
     */
    public function getLanguageTexts($language)
    {
        return $this->texts[$language] ?? $this->texts['pt-BR'] ?? [];
    }

    /**
     * Define o idioma atual
     */
    public function setLanguage($language)
    {
        if (isset($this->texts[$language])) {
            $this->currentLanguage = $language;
        }
    }

    /**
     * Obtém idiomas disponíveis
     */
    public function getAvailableLanguages()
    {
        return array_keys($this->texts);
    }

    /**
     * Obtém todos os textos
     */
    public function getAll()
    {
        return $this->texts;
    }
}