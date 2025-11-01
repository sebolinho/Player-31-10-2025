<?php
/**
 * Documentação Completa do Sistema CineHax Play
 * Guia completo com todas as funcionalidades, links e explicações claras
 */

// Este arquivo é incluído no dashboard.php quando page=documentation
?>

<div class="documentation-container">
    <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white rounded-lg p-6 mb-8">
        <h1 class="text-3xl font-bold mb-2"><?= $textConfig->get('doc_title') ?></h1>
        <p class="text-blue-100"><?= $textConfig->get('doc_subtitle') ?></p>
    </div>

    <!-- Índice de Navegação -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800">📖 Índice</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <a href="#overview" class="block p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors">
                <i class="fas fa-eye text-blue-600 mr-2"></i>
                <strong><?= $textConfig->get('doc_overview') ?></strong>
            </a>
            <a href="#installation" class="block p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors">
                <i class="fas fa-download text-green-600 mr-2"></i>
                <strong><?= $textConfig->get('doc_installation') ?></strong>
            </a>
            <a href="#dashboard" class="block p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors">
                <i class="fas fa-tachometer-alt text-purple-600 mr-2"></i>
                <strong><?= $textConfig->get('doc_dashboard') ?></strong>
            </a>
            <a href="#api-management" class="block p-4 bg-yellow-50 rounded-lg hover:bg-yellow-100 transition-colors">
                <i class="fas fa-cogs text-yellow-600 mr-2"></i>
                <strong><?= $textConfig->get('doc_api_management') ?></strong>
            </a>
            <a href="#profiles" class="block p-4 bg-red-50 rounded-lg hover:bg-red-100 transition-colors">
                <i class="fas fa-sitemap text-red-600 mr-2"></i>
                <strong><?= $textConfig->get('doc_profiles') ?></strong>
            </a>
            <a href="#player" class="block p-4 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors">
                <i class="fas fa-play text-indigo-600 mr-2"></i>
                <strong><?= $textConfig->get('doc_player') ?></strong>
            </a>
            <a href="#url-combinations" class="block p-4 bg-emerald-50 rounded-lg hover:bg-emerald-100 transition-colors">
                <i class="fas fa-link text-emerald-600 mr-2"></i>
                <strong>Combinações de URL</strong>
            </a>
            <a href="#configuration" class="block p-4 bg-pink-50 rounded-lg hover:bg-pink-100 transition-colors">
                <i class="fas fa-file-code text-pink-600 mr-2"></i>
                <strong><?= $textConfig->get('doc_configuration') ?></strong>
            </a>
            <a href="#utilities" class="block p-4 bg-cyan-50 rounded-lg hover:bg-cyan-100 transition-colors">
                <i class="fas fa-tools text-cyan-600 mr-2"></i>
                <strong>Sistema de Utilitários</strong>
            </a>
            <a href="#development" class="block p-4 bg-teal-50 rounded-lg hover:bg-teal-100 transition-colors">
                <i class="fas fa-code text-teal-600 mr-2"></i>
                <strong><?= $textConfig->get('doc_development') ?></strong>
            </a>
            <a href="#examples" class="block p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors">
                <i class="fas fa-lightbulb text-orange-600 mr-2"></i>
                <strong><?= $textConfig->get('doc_examples') ?></strong>
            </a>
        </div>
    </div>

    <!-- Seção: Visão Geral do Sistema -->
    <section id="overview" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-eye text-blue-600 mr-2"></i>
            <?= $textConfig->get('doc_overview') ?>
        </h2>
        <div class="space-y-4">
            <p class="text-gray-700">
                O <strong>CineHax Play</strong> é um sistema moderno de streaming de filmes e séries com arquitetura configurável e extensível. 
                Ele oferece uma experiência completa de administração e reprodução de conteúdo.
            </p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <h3 class="font-bold text-blue-800 mb-2">🎯 Principais Recursos</h3>
                    <ul class="list-disc list-inside text-blue-700 space-y-1">
                        <li>Sistema de perfis multi-site</li>
                        <li>Gerenciamento dinâmico de APIs</li>
                        <li>Player moderno e responsivo</li>
                        <li>Sistema de pontuação inteligente</li>
                        <li>Interface multilíngue</li>
                        <li>Configuração via variáveis de ambiente</li>
                    </ul>
                </div>
                
                <div class="bg-green-50 p-4 rounded-lg">
                    <h3 class="font-bold text-green-800 mb-2">🏗️ Arquitetura</h3>
                    <ul class="list-disc list-inside text-green-700 space-y-1">
                        <li>PHP moderno com PDO</li>
                        <li>MySQL/MariaDB</li>
                        <li>Configuração centralizada</li>
                        <li>API RESTful</li>
                        <li>Design responsivo</li>
                        <li>Integração com TMDB</li>
                    </ul>
                </div>
            </div>
            
            <div class="bg-amber-50 border-l-4 border-amber-400 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-amber-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-amber-700">
                            <strong>Importante:</strong> Este sistema requer configuração adequada do servidor web, 
                            banco de dados MySQL e chave de API do TMDB para funcionamento completo.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Seção: Instalação e Configuração -->
    <section id="installation" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-download text-green-600 mr-2"></i>
            <?= $textConfig->get('doc_installation') ?>
        </h2>
        
        <div class="space-y-6">
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="font-bold text-gray-800 mb-3">📋 Pré-requisitos</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-semibold text-gray-700 mb-2">Servidor</h4>
                        <ul class="list-disc list-inside text-gray-600 space-y-1">
                            <li>PHP 7.4+ (recomendado 8.1+)</li>
                            <li>MySQL 5.7+ ou MariaDB 10.3+</li>
                            <li>Apache ou Nginx</li>
                            <li>mod_rewrite habilitado</li>
                            <li>Extensões: PDO, JSON, cURL</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-700 mb-2">APIs Externas</h4>
                        <ul class="list-disc list-inside text-gray-600 space-y-1">
                            <li>Chave API do TMDB (obrigatória)</li>
                            <li>APIs de streaming (opcionais)</li>
                            <li>CDNs configuradas</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="bg-blue-50 p-4 rounded-lg">
                <h3 class="font-bold text-blue-800 mb-3">🚀 Passo a Passo da Instalação</h3>
                <ol class="list-decimal list-inside text-blue-700 space-y-2">
                    <li><strong>Clone ou baixe</strong> os arquivos do sistema para seu servidor</li>
                    <li><strong>Configure o arquivo .env:</strong>
                        <div class="bg-white p-3 mt-2 rounded border font-mono text-sm">
                            cp .env.example .env<br>
                            # Edite o .env com suas configurações
                        </div>
                    </li>
                    <li><strong>Execute o instalador:</strong>
                        <div class="bg-white p-3 mt-2 rounded border">
                            Acesse: <strong>http://seusite.com/Setup.php</strong>
                        </div>
                    </li>
                    <li><strong>Delete o arquivo Setup.php</strong> após a instalação</li>
                    <li><strong>Acesse o dashboard:</strong>
                        <div class="bg-white p-3 mt-2 rounded border">
                            Acesse: <strong><a href="?page=profiles" class="text-blue-600 hover:underline">Dashboard</a></strong>
                        </div>
                    </li>
                </ol>
            </div>
            
            <div class="bg-yellow-50 p-4 rounded-lg">
                <h3 class="font-bold text-yellow-800 mb-3">⚙️ Configuração do .env</h3>
                <div class="bg-white p-4 rounded border font-mono text-sm overflow-x-auto">
<pre># Banco de dados
DB_HOST=localhost
DB_NAME=seu_banco
DB_USER=seu_usuario
DB_PASS=sua_senha

# API do TMDB (obrigatória)
TMDB_API_KEY=sua_chave_tmdb_aqui

# URLs de APIs externas
PRIMARY_API_BASE_URL=https://sua-api.com/api

# Configurações opcionais
DEBUG_MODE=false
DEFAULT_SITE_TITLE=Seu Site de Filmes</pre>
                </div>
            </div>
        </div>
    </section>

    <!-- Seção: Painel de Administração -->
    <section id="dashboard" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-tachometer-alt text-purple-600 mr-2"></i>
            <?= $textConfig->get('doc_dashboard') ?>
        </h2>
        
        <div class="space-y-6">
            <p class="text-gray-700">
                O dashboard é o centro de controle do sistema, onde você pode gerenciar todas as configurações,
                APIs, perfis de site e muito mais.
            </p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="bg-purple-50 p-4 rounded-lg">
                    <h3 class="font-bold text-purple-800 mb-2">
                        <i class="fas fa-sitemap mr-2"></i>
                        <a href="?page=profiles" class="hover:underline">Perfis de Site</a>
                    </h3>
                    <p class="text-purple-700 text-sm">
                        Configure diferentes comportamentos para múltiplos sites ou domínios.
                        Defina APIs ativas, idiomas e configurações específicas.
                    </p>
                </div>
                
                <div class="bg-blue-50 p-4 rounded-lg">
                    <h3 class="font-bold text-blue-800 mb-2">
                        <i class="fas fa-cogs mr-2"></i>
                        <a href="?page=apis" class="hover:underline">Gerenciar APIs</a>
                    </h3>
                    <p class="text-blue-700 text-sm">
                        Adicione, edite e configure APIs de streaming. Defina prioridades,
                        temas visuais e configurações específicas de cada API.
                    </p>
                </div>
                
                <div class="bg-green-50 p-4 rounded-lg">
                    <h3 class="font-bold text-green-800 mb-2">
                        <i class="fas fa-server mr-2"></i>
                        <a href="?page=hosts" class="hover:underline">Gerenciar Hosts</a>
                    </h3>
                    <p class="text-green-700 text-sm">
                        Configure mapeamentos de hosts, URLs personalizadas e 
                        compatibilidade com diferentes players.
                    </p>
                </div>
                
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <h3 class="font-bold text-yellow-800 mb-2">
                        <i class="fas fa-star-half-alt mr-2"></i>
                        <a href="?page=scoring" class="hover:underline">Regras de Pontuação</a>
                    </h3>
                    <p class="text-yellow-700 text-sm">
                        Configure o sistema de pontuação que determina a prioridade
                        e qualidade das fontes de conteúdo.
                    </p>
                </div>
                
                <div class="bg-red-50 p-4 rounded-lg">
                    <h3 class="font-bold text-red-800 mb-2">
                        <i class="fas fa-tools mr-2"></i>
                        <a href="?page=settings" class="hover:underline">Configurações</a>
                    </h3>
                    <p class="text-red-700 text-sm">
                        Configurações gerais do sistema, textos da interface
                        e configurações multilíngue.
                    </p>
                </div>
                
                <div class="bg-indigo-50 p-4 rounded-lg">
                    <h3 class="font-bold text-indigo-800 mb-2">
                        <i class="fas fa-book mr-2"></i>
                        Documentação
                    </h3>
                    <p class="text-indigo-700 text-sm">
                        Acesso completo à documentação do sistema,
                        exemplos e guias de desenvolvimento.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Seção: Gerenciamento de APIs -->
    <section id="api-management" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-cogs text-yellow-600 mr-2"></i>
            <?= $textConfig->get('doc_api_management') ?>
        </h2>
        
        <div class="space-y-6">
            <p class="text-gray-700">
                O sistema de gerenciamento de APIs permite adicionar, configurar e priorizar diferentes fontes de conteúdo.
                Cada API pode ter configurações específicas de tema, prioridade e funcionalidade.
            </p>
            
            <div class="bg-blue-50 p-4 rounded-lg">
                <h3 class="font-bold text-blue-800 mb-3">🔧 Configuração de APIs</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-semibold text-blue-700 mb-2">Campos Obrigatórios</h4>
                        <ul class="list-disc list-inside text-blue-600 space-y-1">
                            <li><strong>Versão:</strong> Identificador único da API</li>
                            <li><strong>Nome:</strong> Nome amigável para exibição</li>
                            <li><strong>URL Base:</strong> Endpoint principal da API</li>
                            <li><strong>Prioridade:</strong> Ordem de execução (1-100)</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-blue-700 mb-2">Configurações Opcionais</h4>
                        <ul class="list-disc list-inside text-blue-600 space-y-1">
                            <li><strong>Tema Color:</strong> Cor do tema visual</li>
                            <li><strong>Tema Text:</strong> Texto de identificação</li>
                            <li><strong>Headers:</strong> Cabeçalhos HTTP personalizados</li>
                            <li><strong>Status:</strong> Ativo/Inativo</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="bg-green-50 p-4 rounded-lg">
                <h3 class="font-bold text-green-800 mb-3">📝 Exemplo de Configuração de API</h3>
                <div class="bg-white p-4 rounded border font-mono text-sm">
<pre>Versão: v5_premium
Nome: API Premium V5
URL Base: https://api-premium.exemplo.com/v5
Prioridade: 10
Tema Color: #ffd700
Tema Text: Premium V5
Headers: {"Authorization": "Bearer TOKEN", "Content-Type": "application/json"}
Status: Ativo</pre>
                </div>
            </div>
            
            <div class="bg-yellow-50 p-4 rounded-lg">
                <h3 class="font-bold text-yellow-800 mb-3">🎯 Sistema de Prioridades</h3>
                <p class="text-yellow-700 mb-2">As APIs são executadas em ordem de prioridade (menor número = maior prioridade):</p>
                <ul class="list-disc list-inside text-yellow-700 space-y-1">
                    <li><strong>1-10:</strong> APIs Premium (execução prioritária)</li>
                    <li><strong>11-50:</strong> APIs Padrão (execução normal)</li>
                    <li><strong>51-100:</strong> APIs Backup (execução final)</li>
                </ul>
            </div>
            
            <div class="bg-red-50 p-4 rounded-lg">
                <h3 class="font-bold text-red-800 mb-3">⚠️ Troubleshooting de APIs</h3>
                <div class="space-y-2">
                    <div>
                        <strong class="text-red-700">API não responde:</strong>
                        <p class="text-red-600 text-sm">Verifique a URL base, conectividade de rede e headers de autenticação.</p>
                    </div>
                    <div>
                        <strong class="text-red-700">Conteúdo não encontrado:</strong>
                        <p class="text-red-600 text-sm">Verifique se a API suporta o formato de requisição esperado pelo sistema.</p>
                    </div>
                    <div>
                        <strong class="text-red-700">Erro de autenticação:</strong>
                        <p class="text-red-600 text-sm">Confirme se os headers e tokens de API estão corretos e válidos.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Seção: Perfis de Site -->
    <section id="profiles" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-sitemap text-red-600 mr-2"></i>
            <?= $textConfig->get('doc_profiles') ?>
        </h2>
        
        <div class="space-y-6">
            <p class="text-gray-700">
                Os perfis de site permitem configurar diferentes comportamentos para múltiplos domínios ou contextos.
                Cada perfil pode ter suas próprias APIs ativas, idiomas e configurações específicas.
            </p>
            
            <div class="bg-red-50 p-4 rounded-lg">
                <h3 class="font-bold text-red-800 mb-3">🏷️ Estrutura de Perfis</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-semibold text-red-700 mb-2">Configuração Básica</h4>
                        <ul class="list-disc list-inside text-red-600 space-y-1">
                            <li><strong>Chave do Perfil:</strong> Identificador único (URL)</li>
                            <li><strong>Nome do Perfil:</strong> Nome descritivo</li>
                            <li><strong>APIs Ativas:</strong> Quais APIs usar</li>
                            <li><strong>Idiomas Ativos:</strong> Idiomas disponíveis</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-red-700 mb-2">Configuração Avançada</h4>
                        <ul class="list-disc list-inside text-red-600 space-y-1">
                            <li><strong>Idioma TMDB:</strong> Idioma para metadados</li>
                            <li><strong>Idioma de Texto:</strong> Idioma da interface</li>
                            <li><strong>Configurações Específicas:</strong> Personalizações</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="bg-blue-50 p-4 rounded-lg">
                <h3 class="font-bold text-blue-800 mb-3">🔗 URLs e Acesso</h3>
                <div class="space-y-3">
                    <div>
                        <strong class="text-blue-700">URL com perfil específico:</strong>
                        <div class="bg-white p-2 mt-1 rounded border font-mono text-sm">
                            https://seusite.com/play4.php/embed/movie/550?site=perfil_premium
                        </div>
                    </div>
                    <div>
                        <strong class="text-blue-700">URL sem perfil (usa padrão):</strong>
                        <div class="bg-white p-2 mt-1 rounded border font-mono text-sm">
                            https://seusite.com/play4.php/embed/movie/550
                        </div>
                    </div>
                    <div>
                        <strong class="text-blue-700">API com perfil específico:</strong>
                        <div class="bg-white p-2 mt-1 rounded border font-mono text-sm">
                            https://seusite.com/play4.php?api=1&type=movie&id=550&site=perfil_premium
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-green-50 p-4 rounded-lg">
                <h3 class="font-bold text-green-800 mb-3">💡 Casos de Uso</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-semibold text-green-700 mb-2">Multi-idioma</h4>
                        <ul class="list-disc list-inside text-green-600 space-y-1">
                            <li>Site em português: <code>?site=br</code></li>
                            <li>Site em inglês: <code>?site=en</code></li>
                            <li>Site em espanhol: <code>?site=es</code></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-green-700 mb-2">Múltiplos Domínios</h4>
                        <ul class="list-disc list-inside text-green-600 space-y-1">
                            <li>Domínio premium: <code>?site=premium</code></li>
                            <li>Domínio gratuito: <code>?site=free</code></li>
                            <li>Domínio específico: <code>?site=especial</code></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Seção: Player de Vídeo -->
    <section id="player" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-play text-indigo-600 mr-2"></i>
            <?= $textConfig->get('doc_player') ?>
        </h2>
        
        <div class="space-y-6">
            <p class="text-gray-700">
                O player é a interface principal para reprodução de conteúdo. Ele oferece uma experiência moderna,
                responsiva e altamente configurável para filmes e séries.
            </p>
            
            <div class="bg-indigo-50 p-4 rounded-lg">
                <h3 class="font-bold text-indigo-800 mb-3">🎬 URLs de Acesso</h3>
                <div class="space-y-3">
                    <div>
                        <strong class="text-indigo-700">Filme:</strong>
                        <div class="bg-white p-2 mt-1 rounded border font-mono text-sm">
                            /play4.php/embed/movie/[TMDB_ID]?site=[PERFIL]
                        </div>
                    </div>
                    <div>
                        <strong class="text-indigo-700">Série (episódio específico):</strong>
                        <div class="bg-white p-2 mt-1 rounded border font-mono text-sm">
                            /play4.php/embed/tv/[TMDB_ID]/[TEMPORADA]/[EPISODIO]?site=[PERFIL]
                        </div>
                    </div>
                    <div>
                        <strong class="text-indigo-700">API JSON:</strong>
                        <div class="bg-white p-2 mt-1 rounded border font-mono text-sm">
                            /play4.php?api=1&type=movie&id=[TMDB_ID]&site=[PERFIL]
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-purple-50 p-4 rounded-lg">
                <h3 class="font-bold text-purple-800 mb-3">🎨 Recursos Visuais</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-semibold text-purple-700 mb-2">Interface</h4>
                        <ul class="list-disc list-inside text-purple-600 space-y-1">
                            <li>Design responsivo</li>
                            <li>Gradientes dinâmicos</li>
                            <li>Animações suaves</li>
                            <li>Temas por API</li>
                            <li>Backdrop automático</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-purple-700 mb-2">Funcionalidades</h4>
                        <ul class="list-disc list-inside text-purple-600 space-y-1">
                            <li>Player integrado</li>
                            <li>Múltiplas fontes</li>
                            <li>Qualidade automática</li>
                            <li>Fallback inteligente</li>
                            <li>Cache de metadados</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="bg-green-50 p-4 rounded-lg">
                <h3 class="font-bold text-green-800 mb-3">🔗 Combinações de Parâmetros URL</h3>
                
                <div class="mb-4">
                    <h4 class="font-semibold text-green-700 mb-2">Parâmetros Disponíveis:</h4>
                    <div class="bg-white p-3 rounded border text-sm">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div><code class="text-blue-600">?site=perfil</code> - Perfil de configuração</div>
                            <div><code class="text-blue-600">&lang=xx-XX</code> - Idioma da interface</div>
                            <div><code class="text-blue-600">?api</code> - Retorna JSON (integração)</div>
                            <div><code class="text-blue-600">&langs=pt,es</code> - Idiomas preferidos (API)</div>
                            <div><code class="text-blue-600">&debug=1</code> - Modo debug detalhado</div>
                            <div><code class="text-blue-600">&language=xx-XX</code> - Alias para lang</div>
                        </div>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <div>
                        <h4 class="font-semibold text-green-700 mb-2">✅ Combinações Suportadas (Interface):</h4>
                        <div class="bg-white p-3 rounded border font-mono text-xs overflow-x-auto">
<pre># Básico com perfil específico
/play4.php/embed/movie/550?site=default

# Perfil + idioma específico
/play4.php/embed/movie/550?site=peliplus&lang=es-ES

# Com debug para troubleshooting
/play4.php/embed/movie/550?site=default&lang=pt-BR&debug=1

# Usando alias 'language'
/play4.php/embed/tv/1399/1/1?site=peliplus&language=es-ES</pre>
                        </div>
                    </div>
                    
                    <div>
                        <h4 class="font-semibold text-green-700 mb-2">🔧 Combinações API (JSON):</h4>
                        <div class="bg-white p-3 rounded border font-mono text-xs overflow-x-auto">
<pre># API básica com perfil
/play4.php/embed/movie/550?api&site=default

# API com idiomas preferidos
/play4.php/embed/movie/550?api&site=default&langs=pt,es,en

# API com debug
/play4.php/embed/movie/550?api&site=peliplus&langs=es&debug=1</pre>
                        </div>
                    </div>
                    
                    <div>
                        <h4 class="font-semibold text-red-700 mb-2">❌ Combinações NÃO Suportadas:</h4>
                        <div class="bg-red-50 p-3 rounded border font-mono text-xs">
<pre># ERRO: langs só funciona com API
/play4.php/embed/movie/550?site=default&langs=pt,es

# ERRO: redundante usar ambos
/play4.php/embed/movie/550?lang=pt-BR&language=es-ES

# ERRO: parâmetros incorretos
/play4.php/embed/movie/550?perfil=default&idioma=pt-BR</pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Seção: Combinações de URL -->
    <section id="url-combinations" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-link text-emerald-600 mr-2"></i>
            Guia de Combinações de Parâmetros URL
        </h2>
        
        <div class="space-y-6">
            <p class="text-gray-700">
                O sistema suporta várias combinações de parâmetros URL para personalizar o comportamento.
                Esta seção documenta <strong>apenas as combinações existentes e suportadas</strong>.
            </p>
            
            <div class="bg-emerald-50 p-4 rounded-lg">
                <h3 class="font-bold text-emerald-800 mb-3">📋 Parâmetros Disponíveis</h3>
                <div class="overflow-x-auto">
                    <table class="w-full bg-white rounded border">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-sm font-semibold">Parâmetro</th>
                                <th class="px-4 py-2 text-left text-sm font-semibold">Descrição</th>
                                <th class="px-4 py-2 text-left text-sm font-semibold">Exemplo</th>
                                <th class="px-4 py-2 text-left text-sm font-semibold">Modo</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm">
                            <tr class="border-t">
                                <td class="px-4 py-2 font-mono text-blue-600">?site=</td>
                                <td class="px-4 py-2">Define perfil de configuração</td>
                                <td class="px-4 py-2 font-mono">?site=default</td>
                                <td class="px-4 py-2">Ambos</td>
                            </tr>
                            <tr class="border-t">
                                <td class="px-4 py-2 font-mono text-blue-600">&lang=</td>
                                <td class="px-4 py-2">Override idioma interface</td>
                                <td class="px-4 py-2 font-mono">&lang=pt-BR</td>
                                <td class="px-4 py-2">Interface</td>
                            </tr>
                            <tr class="border-t">
                                <td class="px-4 py-2 font-mono text-blue-600">&language=</td>
                                <td class="px-4 py-2">Alias para lang</td>
                                <td class="px-4 py-2 font-mono">&language=es-ES</td>
                                <td class="px-4 py-2">Interface</td>
                            </tr>
                            <tr class="border-t">
                                <td class="px-4 py-2 font-mono text-blue-600">?api</td>
                                <td class="px-4 py-2">Retorna resposta JSON</td>
                                <td class="px-4 py-2 font-mono">?api</td>
                                <td class="px-4 py-2">API</td>
                            </tr>
                            <tr class="border-t">
                                <td class="px-4 py-2 font-mono text-blue-600">&langs=</td>
                                <td class="px-4 py-2">Idiomas preferidos (lista)</td>
                                <td class="px-4 py-2 font-mono">&langs=pt,es,en</td>
                                <td class="px-4 py-2">API</td>
                            </tr>
                            <tr class="border-t">
                                <td class="px-4 py-2 font-mono text-blue-600">&debug=1</td>
                                <td class="px-4 py-2">Ativa modo debug</td>
                                <td class="px-4 py-2 font-mono">&debug=1</td>
                                <td class="px-4 py-2">Ambos</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <h3 class="font-bold text-blue-800 mb-3">✅ Interface do Player (HTML)</h3>
                    <div class="space-y-3">
                        <div>
                            <h4 class="font-semibold text-blue-700 text-sm mb-1">Básico:</h4>
                            <div class="bg-white p-2 rounded border font-mono text-xs break-all">
                                ?site=default
                            </div>
                        </div>
                        <div>
                            <h4 class="font-semibold text-blue-700 text-sm mb-1">Com idioma:</h4>
                            <div class="bg-white p-2 rounded border font-mono text-xs break-all">
                                ?site=peliplus&lang=es-ES
                            </div>
                        </div>
                        <div>
                            <h4 class="font-semibold text-blue-700 text-sm mb-1">Com debug:</h4>
                            <div class="bg-white p-2 rounded border font-mono text-xs break-all">
                                ?site=default&lang=pt-BR&debug=1
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-purple-50 p-4 rounded-lg">
                    <h3 class="font-bold text-purple-800 mb-3">🔧 Modo API (JSON)</h3>
                    <div class="space-y-3">
                        <div>
                            <h4 class="font-semibold text-purple-700 text-sm mb-1">API básica:</h4>
                            <div class="bg-white p-2 rounded border font-mono text-xs break-all">
                                ?api&site=default
                            </div>
                        </div>
                        <div>
                            <h4 class="font-semibold text-purple-700 text-sm mb-1">Com idiomas:</h4>
                            <div class="bg-white p-2 rounded border font-mono text-xs break-all">
                                ?api&site=default&langs=pt,es
                            </div>
                        </div>
                        <div>
                            <h4 class="font-semibold text-purple-700 text-sm mb-1">Com debug:</h4>
                            <div class="bg-white p-2 rounded border font-mono text-xs break-all">
                                ?api&site=peliplus&langs=es&debug=1
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-red-50 p-4 rounded-lg">
                <h3 class="font-bold text-red-800 mb-3">❌ Combinações NÃO Suportadas</h3>
                <div class="bg-white p-3 rounded border">
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center">
                            <i class="fas fa-times text-red-500 mr-2"></i>
                            <code class="text-red-600">?site=default&langs=pt,es</code>
                            <span class="ml-2 text-gray-600">- langs só funciona com API</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-times text-red-500 mr-2"></i>
                            <code class="text-red-600">?lang=pt-BR&language=es-ES</code>
                            <span class="ml-2 text-gray-600">- redundante, use apenas um</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-times text-red-500 mr-2"></i>
                            <code class="text-red-600">?perfil=default&idioma=pt-BR</code>
                            <span class="ml-2 text-gray-600">- nomes incorretos dos parâmetros</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-times text-red-500 mr-2"></i>
                            <code class="text-red-600">?api&site=default&lang=pt-BR</code>
                            <span class="ml-2 text-gray-600">- lang não funciona com API, use langs</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-yellow-50 p-4 rounded-lg">
                <h3 class="font-bold text-yellow-800 mb-3">💡 Dicas Importantes</h3>
                <ul class="space-y-2 text-yellow-700 text-sm">
                    <li><i class="fas fa-info-circle mr-2"></i>A ordem dos parâmetros não importa</li>
                    <li><i class="fas fa-info-circle mr-2"></i>Parâmetros inválidos são ignorados silenciosamente</li>
                    <li><i class="fas fa-info-circle mr-2"></i>Sistema faz fallback automático para configurações padrão</li>
                    <li><i class="fas fa-info-circle mr-2"></i>Use <code>&debug=1</code> para investigar problemas</li>
                    <li><i class="fas fa-info-circle mr-2"></i>Modo API retorna apenas dados JSON, sem interface</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Seção: Arquivos de Configuração -->
    <section id="configuration" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-file-code text-pink-600 mr-2"></i>
            <?= $textConfig->get('doc_configuration') ?>
        </h2>
        
        <div class="space-y-6">
            <p class="text-gray-700">
                O sistema utiliza uma arquitetura de configuração modular que separa responsabilidades
                e mantém o código organizado e fácil de manter.
            </p>
            
            <div class="bg-pink-50 p-4 rounded-lg">
                <h3 class="font-bold text-pink-800 mb-3">📁 Estrutura de Arquivos</h3>
                <div class="bg-white p-4 rounded border font-mono text-sm">
<pre>config/
├── EnvironmentConfig.php    # Carregador de variáveis .env
├── UrlConfig.php           # URLs e endpoints externos
├── TextConfig.php          # Textos multilíngue
├── StyleConfig.php         # Estilos e temas
├── SettingsManager.php     # Gerenciador de configurações
└── database.php            # Configuração do banco</pre>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <h3 class="font-bold text-blue-800 mb-3">🌐 EnvironmentConfig.php</h3>
                    <p class="text-blue-700 text-sm mb-2">Carrega e gerencia variáveis de ambiente do arquivo .env</p>
                    <div class="bg-white p-3 rounded border font-mono text-xs">
<pre>$env = EnvironmentConfig::getInstance();
$apiKey = $env->get('TMDB_API_KEY');
$dbHost = $env->get('DB_HOST', 'localhost');</pre>
                    </div>
                </div>
                
                <div class="bg-green-50 p-4 rounded-lg">
                    <h3 class="font-bold text-green-800 mb-3">🔗 UrlConfig.php</h3>
                    <p class="text-green-700 text-sm mb-2">Centraliza URLs externas e endpoints de APIs</p>
                    <div class="bg-white p-3 rounded border font-mono text-xs">
<pre>$urlConfig = UrlConfig::getInstance();
$tmdbUrl = $urlConfig->get('tmdb.base_url');
$cdnUrl = $urlConfig->get('cdn.tailwind_css');</pre>
                    </div>
                </div>
                
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <h3 class="font-bold text-yellow-800 mb-3">💬 TextConfig.php</h3>
                    <p class="text-yellow-700 text-sm mb-2">Gerencia textos da interface em múltiplos idiomas</p>
                    <div class="bg-white p-3 rounded border font-mono text-xs">
<pre>$textConfig = TextConfig::getInstance();
$title = $textConfig->get('site_title');
$button = $textConfig->get('btn_save', 'pt-BR');</pre>
                    </div>
                </div>
                
                <div class="bg-purple-50 p-4 rounded-lg">
                    <h3 class="font-bold text-purple-800 mb-3">🎨 StyleConfig.php</h3>
                    <p class="text-purple-700 text-sm mb-2">Define estilos, cores e temas do sistema</p>
                    <div class="bg-white p-3 rounded border font-mono text-xs">
<pre>$styleConfig = StyleConfig::getInstance();
$primaryColor = $styleConfig->get('colors.primary');
$css = $styleConfig->generateCSS('dashboard');</pre>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Seção: Desenvolvimento -->
    <section id="development" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-code text-teal-600 mr-2"></i>
            <?= $textConfig->get('doc_development') ?>
        </h2>
        
        <div class="space-y-6">
            <p class="text-gray-700">
                Guia para desenvolvedores que desejam estender, modificar ou contribuir com o sistema.
            </p>
            
            <div class="bg-teal-50 p-4 rounded-lg">
                <h3 class="font-bold text-teal-800 mb-3">🛠️ Ambiente de Desenvolvimento</h3>
                <div class="space-y-3">
                    <div>
                        <strong class="text-teal-700">Configuração de Debug:</strong>
                        <div class="bg-white p-3 mt-1 rounded border font-mono text-sm">
                            DEBUG_MODE=true<br>
                            error_reporting(E_ALL);<br>
                            ini_set('display_errors', 1);
                        </div>
                    </div>
                    <div>
                        <strong class="text-teal-700">Logs e Monitoramento:</strong>
                        <div class="bg-white p-3 mt-1 rounded border">
                            • error_log() para registrar eventos<br>
                            • Logs no diretório /logs/<br>
                            • Monitoramento de performance
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-blue-50 p-4 rounded-lg">
                <h3 class="font-bold text-blue-800 mb-3">📚 Padrões de Código</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-semibold text-blue-700 mb-2">Classes e Arquivos</h4>
                        <ul class="list-disc list-inside text-blue-600 space-y-1">
                            <li>PascalCase para classes</li>
                            <li>camelCase para métodos</li>
                            <li>snake_case para variáveis de config</li>
                            <li>Namespaces para organização</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-blue-700 mb-2">Banco de Dados</h4>
                        <ul class="list-disc list-inside text-blue-600 space-y-1">
                            <li>Prefixo 'tb_' para tabelas</li>
                            <li>Snake_case para colunas</li>
                            <li>PDO para queries</li>
                            <li>Prepared statements sempre</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="bg-green-50 p-4 rounded-lg">
                <h3 class="font-bold text-green-800 mb-3">🔌 Adicionando Nova API</h3>
                <ol class="list-decimal list-inside text-green-700 space-y-2">
                    <li><strong>Adicione no banco:</strong> Use o dashboard ou SQL direto</li>
                    <li><strong>Configure endpoint:</strong> URL base e headers necessários</li>
                    <li><strong>Teste conectividade:</strong> Use modo debug para verificar</li>
                    <li><strong>Defina prioridade:</strong> Baseado na qualidade esperada</li>
                    <li><strong>Configure tema:</strong> Cor e texto de identificação</li>
                </ol>
            </div>
            
            <div class="bg-yellow-50 p-4 rounded-lg">
                <h3 class="font-bold text-yellow-800 mb-3">🌍 Adicionando Novo Idioma</h3>
                <ol class="list-decimal list-inside text-yellow-700 space-y-2">
                    <li><strong>TextConfig.php:</strong> Adicione array com traduções</li>
                    <li><strong>Banco de dados:</strong> Insira textos específicos</li>
                    <li><strong>Variáveis .env:</strong> Configure textos personalizados</li>
                    <li><strong>Teste interface:</strong> Verifique todos os elementos</li>
                </ol>
            </div>
        </div>
    </section>

    <!-- Seção: Sistema de Utilitários -->
    <section id="utilities" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-tools text-cyan-600 mr-2"></i>
            Sistema de Utilitários Modernizado
        </h2>
        
        <div class="space-y-6">
            <p class="text-gray-700">
                O sistema de utilitários foi completamente modernizado, oferecendo uma interface web moderna 
                para execução de diagnósticos, validações e testes do sistema.
            </p>
            
            <div class="bg-cyan-50 border-l-4 border-cyan-400 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-rocket text-cyan-500"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-cyan-700">
                            <strong>Nova Interface Moderna:</strong> Substitui completamente os utilitários baseados em echo por uma aplicação web avançada com execução em tempo real.
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <h3 class="font-bold text-blue-800 mb-3">🚀 Principais Melhorias</h3>
                    <ul class="list-disc list-inside text-blue-700 space-y-1">
                        <li>Execução em tempo real via AJAX</li>
                        <li>Indicadores de status visuais</li>
                        <li>Barras de progresso interativas</li>
                        <li>Formatação avançada de output</li>
                        <li>Dashboard de métricas do sistema</li>
                        <li>Operações em lote</li>
                        <li>Atalhos de teclado (Ctrl+1-4)</li>
                        <li>Design responsivo</li>
                    </ul>
                </div>
                
                <div class="bg-green-50 p-4 rounded-lg">
                    <h3 class="font-bold text-green-800 mb-3">🔧 Utilitários Disponíveis</h3>
                    <ul class="list-disc list-inside text-green-700 space-y-1">
                        <li><strong>Sistema de Logging:</strong> Testa logs aprimorados</li>
                        <li><strong>Validador de Config:</strong> Verifica configurações</li>
                        <li><strong>Teste de Implementação:</strong> Segurança e performance</li>
                        <li><strong>Demo de Melhorias:</strong> Mostra melhorias de erro</li>
                    </ul>
                </div>
            </div>
            
            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="font-bold text-gray-800 mb-3">🎯 Como Acessar</h3>
                <div class="space-y-3">
                    <div>
                        <strong class="text-gray-700">Via Dashboard:</strong>
                        <p class="text-gray-600 text-sm">Clique em "Utilitários" na barra lateral do dashboard</p>
                    </div>
                    <div>
                        <strong class="text-gray-700">Acesso Direto:</strong>
                        <div class="bg-white p-3 mt-1 rounded border font-mono text-sm">
                            https://seusite.com/utils/index.php
                        </div>
                    </div>
                    <div>
                        <strong class="text-gray-700">Validação Rápida:</strong>
                        <div class="bg-white p-3 mt-1 rounded border font-mono text-sm">
                            https://seusite.com/utils/config-validator.php
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-purple-50 p-4 rounded-lg text-center">
                    <i class="fas fa-bolt text-purple-600 text-2xl mb-2"></i>
                    <h4 class="font-bold text-purple-800">Validação Rápida</h4>
                    <p class="text-purple-600 text-sm">Verificações essenciais em segundos</p>
                </div>
                <div class="bg-orange-50 p-4 rounded-lg text-center">
                    <i class="fas fa-microscope text-orange-600 text-2xl mb-2"></i>
                    <h4 class="font-bold text-orange-800">Validação Profunda</h4>
                    <p class="text-orange-600 text-sm">Análise completa com score de qualidade</p>
                </div>
                <div class="bg-pink-50 p-4 rounded-lg text-center">
                    <i class="fas fa-chart-line text-pink-600 text-2xl mb-2"></i>
                    <h4 class="font-bold text-pink-800">Analytics de Logs</h4>
                    <p class="text-pink-600 text-sm">Dashboard em tempo real</p>
                </div>
            </div>
            
            <div class="bg-indigo-50 p-4 rounded-lg">
                <h3 class="font-bold text-indigo-800 mb-2">💡 Dica Pro</h3>
                <p class="text-indigo-700 text-sm">
                    Use as operações em lote para executar múltiplos utilitários de uma vez, ou os atalhos de teclado Ctrl+1-4 para execução rápida individual.
                </p>
            </div>
        </div>

    <!-- Seção: Exemplos Práticos -->
    <section id="examples" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-lightbulb text-orange-600 mr-2"></i>
            <?= $textConfig->get('doc_examples') ?>
        </h2>
        
        <div class="space-y-6">
            <p class="text-gray-700">
                Exemplos práticos de uso, integração e personalização do sistema.
            </p>
            
            <div class="bg-orange-50 p-4 rounded-lg">
                <h3 class="font-bold text-orange-800 mb-3">🎯 Exemplos de URLs</h3>
                <div class="space-y-4">
                    <div>
                        <strong class="text-orange-700">Incorporar filme específico:</strong>
                        <div class="bg-white p-3 mt-1 rounded border font-mono text-sm">
                            &lt;iframe src="https://seusite.com/play4.php/embed/movie/550?site=premium" width="100%" height="500"&gt;&lt;/iframe&gt;
                        </div>
                    </div>
                    <div>
                        <strong class="text-orange-700">Incorporar episódio de série:</strong>
                        <div class="bg-white p-3 mt-1 rounded border font-mono text-sm">
                            &lt;iframe src="https://seusite.com/play4.php/embed/tv/1399/1/1?site=default" width="100%" height="500"&gt;&lt;/iframe&gt;
                        </div>
                    </div>
                    <div>
                        <strong class="text-orange-700">API JSON para integração:</strong>
                        <div class="bg-white p-3 mt-1 rounded border font-mono text-sm">
                            https://seusite.com/play4.php?api=1&type=movie&id=550&site=premium&debug=1
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-purple-50 p-4 rounded-lg">
                <h3 class="font-bold text-purple-800 mb-3">🔧 Exemplos de Configuração</h3>
                
                <div class="mb-4">
                    <h4 class="font-semibold text-purple-700 mb-2">Configuração de API Premium:</h4>
                    <div class="bg-white p-3 rounded border font-mono text-sm">
<pre>Versão: premium_v1
Nome: API Premium V1
URL Base: https://api-premium.exemplo.com/v1
Prioridade: 5
Tema Color: #ffd700
Tema Text: ⭐ Premium
Headers: {"X-API-Key": "sua_chave_premium", "User-Agent": "CineHax/1.0"}</pre>
                    </div>
                </div>
                
                <div class="mb-4">
                    <h4 class="font-semibold text-purple-700 mb-2">Perfil Multi-idioma:</h4>
                    <div class="bg-white p-3 rounded border font-mono text-sm">
<pre>Chave: internacional
Nome: Perfil Internacional
APIs Ativas: ["premium_v1", "backup_v2"]
Idiomas Ativos: ["pt-BR", "en-US", "es-ES"]
Idioma TMDB: en-US
Idioma Interface: pt-BR</pre>
                    </div>
                </div>
            </div>
            
            <div class="bg-blue-50 p-4 rounded-lg">
                <h3 class="font-bold text-blue-800 mb-3">📱 Integração Mobile</h3>
                <div class="space-y-3">
                    <div>
                        <strong class="text-blue-700">WebView Android:</strong>
                        <div class="bg-white p-3 mt-1 rounded border font-mono text-sm">
<pre>WebView webView = findViewById(R.id.webview);
webView.loadUrl("https://seusite.com/play4.php/embed/movie/550");
webView.getSettings().setJavaScriptEnabled(true);</pre>
                        </div>
                    </div>
                    <div>
                        <strong class="text-blue-700">WKWebView iOS:</strong>
                        <div class="bg-white p-3 mt-1 rounded border font-mono text-sm">
<pre>let url = URL(string: "https://seusite.com/play4.php/embed/movie/550")!
let request = URLRequest(url: url)
webView.load(request)</pre>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-green-50 p-4 rounded-lg">
                <h3 class="font-bold text-green-800 mb-3">🌐 Integração Web</h3>
                <div class="space-y-3">
                    <div>
                        <strong class="text-green-700">JavaScript Fetch API:</strong>
                        <div class="bg-white p-3 mt-1 rounded border font-mono text-sm">
<pre>fetch('https://seusite.com/play4.php?api=1&type=movie&id=550')
  .then(response => response.json())
  .then(data => console.log(data))
  .catch(error => console.error('Error:', error));</pre>
                        </div>
                    </div>
                    <div>
                        <strong class="text-green-700">jQuery AJAX:</strong>
                        <div class="bg-white p-3 mt-1 rounded border font-mono text-sm">
<pre>$.getJSON('https://seusite.com/play4.php?api=1&type=tv&id=1399&season=1&episode=1')
  .done(function(data) {
    console.log('Success:', data);
  });</pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Seção: Solução de Problemas -->
    <section id="troubleshooting" class="bg-white shadow-md rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 text-gray-800 border-b pb-2">
            <i class="fas fa-tools text-gray-600 mr-2"></i>
            <?= $textConfig->get('doc_troubleshooting') ?>
        </h2>
        
        <div class="space-y-6">
            <p class="text-gray-700">
                Soluções para problemas comuns e guias de diagnóstico.
            </p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-red-50 p-4 rounded-lg">
                    <h3 class="font-bold text-red-800 mb-3">🚨 Problemas Comuns</h3>
                    <div class="space-y-3">
                        <div>
                            <strong class="text-red-700">Erro 500 - Internal Server Error</strong>
                            <ul class="list-disc list-inside text-red-600 text-sm mt-1 space-y-1">
                                <li>Verifique logs do servidor PHP</li>
                                <li>Confirme permissões de arquivos</li>
                                <li>Valide arquivo .env</li>
                                <li>Teste conexão com banco</li>
                            </ul>
                        </div>
                        <div>
                            <strong class="text-red-700">Conteúdo não carrega</strong>
                            <ul class="list-disc list-inside text-red-600 text-sm mt-1 space-y-1">
                                <li>Verifique APIs ativas</li>
                                <li>Confirme conectividade</li>
                                <li>Teste com ?debug=1</li>
                                <li>Valide TMDB ID</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div class="bg-blue-50 p-4 rounded-lg">
                    <h3 class="font-bold text-blue-800 mb-3">🔍 Ferramentas de Debug</h3>
                    <div class="space-y-3">
                        <div>
                            <strong class="text-blue-700">Modo Debug</strong>
                            <div class="bg-white p-2 mt-1 rounded border font-mono text-xs">
                                ?debug=1 - Informações detalhadas
                            </div>
                        </div>
                        <div>
                            <strong class="text-blue-700">Logs do Sistema</strong>
                            <div class="bg-white p-2 mt-1 rounded border text-xs">
                                • error_log() nos arquivos PHP<br>
                                • Logs do servidor web<br>
                                • Logs do banco de dados
                            </div>
                        </div>
                        <div>
                            <strong class="text-blue-700">Dashboard Debug</strong>
                            <div class="bg-white p-2 mt-1 rounded border">
                                <a href="debug.php?tmdb=550&type=movie&debug=1" class="text-blue-600 hover:underline text-xs">
                                    Testar Player Debug
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="bg-yellow-50 p-4 rounded-lg">
                <h3 class="font-bold text-yellow-800 mb-3">📋 Checklist de Diagnóstico</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-semibold text-yellow-700 mb-2">Configuração Básica</h4>
                        <ul class="list-disc list-inside text-yellow-600 space-y-1">
                            <li>✅ Arquivo .env configurado</li>
                            <li>✅ Banco de dados acessível</li>
                            <li>✅ Setup.php executado</li>
                            <li>✅ Permissões de arquivo</li>
                            <li>✅ Módulos PHP ativos</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-yellow-700 mb-2">APIs e Conectividade</h4>
                        <ul class="list-disc list-inside text-yellow-600 space-y-1">
                            <li>✅ TMDB API Key válida</li>
                            <li>✅ APIs configuradas</li>
                            <li>✅ Perfis de site ativos</li>
                            <li>✅ Conectividade externa</li>
                            <li>✅ Firewall/proxy</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Links Úteis e Recursos -->
    <section class="bg-gradient-to-r from-gray-800 to-gray-900 text-white rounded-lg p-6 mb-8">
        <h2 class="text-2xl font-bold mb-4 border-b border-gray-600 pb-2">
            <i class="fas fa-link text-blue-400 mr-2"></i>
            Links Úteis e Recursos
        </h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div>
                <h3 class="font-bold text-blue-300 mb-3">🌐 Dashboard</h3>
                <ul class="space-y-2">
                    <li><a href="?page=profiles" class="text-blue-200 hover:text-white hover:underline"><i class="fas fa-sitemap mr-2"></i>Perfis de Site</a></li>
                    <li><a href="?page=apis" class="text-blue-200 hover:text-white hover:underline"><i class="fas fa-cogs mr-2"></i>Gerenciar APIs</a></li>
                    <li><a href="?page=hosts" class="text-blue-200 hover:text-white hover:underline"><i class="fas fa-server mr-2"></i>Gerenciar Hosts</a></li>
                    <li><a href="?page=scoring" class="text-blue-200 hover:text-white hover:underline"><i class="fas fa-star-half-alt mr-2"></i>Regras de Pontuação</a></li>
                    <li><a href="?page=settings" class="text-blue-200 hover:text-white hover:underline"><i class="fas fa-tools mr-2"></i>Configurações</a></li>
                </ul>
            </div>
            
            <div>
                <h3 class="font-bold text-green-300 mb-3">🔗 Links Externos</h3>
                <ul class="space-y-2">
                    <li><a href="https://www.themoviedb.org/settings/api" target="_blank" class="text-green-200 hover:text-white hover:underline"><i class="fas fa-external-link-alt mr-2"></i>TMDB API Key</a></li>
                    <li><a href="https://tailwindcss.com/docs" target="_blank" class="text-green-200 hover:text-white hover:underline"><i class="fas fa-external-link-alt mr-2"></i>TailwindCSS Docs</a></li>
                    <li><a href="https://fontawesome.com/icons" target="_blank" class="text-green-200 hover:text-white hover:underline"><i class="fas fa-external-link-alt mr-2"></i>FontAwesome Icons</a></li>
                    <li><a href="https://www.php.net/docs.php" target="_blank" class="text-green-200 hover:text-white hover:underline"><i class="fas fa-external-link-alt mr-2"></i>PHP Documentation</a></li>
                </ul>
            </div>
            
            <div>
                <h3 class="font-bold text-purple-300 mb-3">🎬 Testes</h3>
                <ul class="space-y-2">
                    <li><a href="play4.php/embed/movie/550" target="_blank" class="text-purple-200 hover:text-white hover:underline"><i class="fas fa-play mr-2"></i>Teste Fight Club</a></li>
                    <li><a href="play4.php/embed/tv/1399/1/1" target="_blank" class="text-purple-200 hover:text-white hover:underline"><i class="fas fa-tv mr-2"></i>Teste Game of Thrones</a></li>
                    <li><a href="play4.php?api=1&type=movie&id=550&debug=1" target="_blank" class="text-purple-200 hover:text-white hover:underline"><i class="fas fa-bug mr-2"></i>API Debug</a></li>
                </ul>
            </div>
        </div>
    </section>

    <!-- Rodapé -->
    <div class="text-center py-8 border-t">
        <div class="inline-block bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-3 rounded-lg">
            <i class="fas fa-heart mr-2"></i>
            Documentação criada com ❤️ para o CineHax Play
        </div>
        <p class="text-gray-600 mt-4 text-sm">
            Sistema desenvolvido com foco em configurabilidade, performance e experiência do usuário.
        </p>
    </div>
</div>

<style>
.documentation-container {
    max-width: none;
}

.documentation-container h2 {
    scroll-margin-top: 100px;
}

.documentation-container pre {
    white-space: pre-wrap;
    word-wrap: break-word;
}

/* Smooth scrolling for anchor links */
html {
    scroll-behavior: smooth;
}

/* Responsive improvements */
@media (max-width: 768px) {
    .documentation-container .grid {
        grid-template-columns: 1fr;
    }
    
    .documentation-container pre {
        font-size: 12px;
    }
}
</style>

<script>
// Add click handlers for smooth scrolling
document.addEventListener('DOMContentLoaded', function() {
    // Handle anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // Add copy to clipboard for code blocks
    document.querySelectorAll('pre').forEach(block => {
        const button = document.createElement('button');
        button.innerHTML = '<i class="fas fa-copy"></i>';
        button.className = 'absolute top-2 right-2 bg-gray-700 text-white p-2 rounded hover:bg-gray-600 text-xs';
        button.style.display = 'none';
        
        const wrapper = document.createElement('div');
        wrapper.className = 'relative';
        wrapper.style.position = 'relative';
        
        block.parentNode.insertBefore(wrapper, block);
        wrapper.appendChild(block);
        wrapper.appendChild(button);
        
        wrapper.addEventListener('mouseenter', () => button.style.display = 'block');
        wrapper.addEventListener('mouseleave', () => button.style.display = 'none');
        
        button.addEventListener('click', () => {
            navigator.clipboard.writeText(block.textContent).then(() => {
                button.innerHTML = '<i class="fas fa-check"></i>';
                setTimeout(() => button.innerHTML = '<i class="fas fa-copy"></i>', 2000);
            });
        });
    });
});
</script>
