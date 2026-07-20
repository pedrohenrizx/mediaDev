<?php
/**
 * Router.php - Sistema de Rotas com URLs Amigáveis
 * 
 * Mapeia URLs amigáveis para os arquivos PHP correspondentes
 */

// Inicia a sessão
session_start();

// Obtém a URL solicitada
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remove a pasta base se estiver em um subdiretório
$basePath = '/devnetwork';
if (strpos($requestUri, $basePath) === 0) {
    $requestUri = substr($requestUri, strlen($basePath));
}

// Remove barras extras e normaliza
$requestUri = trim($requestUri, '/');

// Define rotas
$routes = [
    // Rota padrão (feed)
    '' => 'index.php',
    '/' => 'index.php',
    
    // Autenticação
    'login' => 'login.php',
    'register' => 'register.php',
    'logout' => 'logout.php',
    
    // Perfil
    'profile' => 'profile.php',
    'profile-view' => 'profile-view.php',
    
    // Desenvolvedores
    'developers' => 'developers.php',
    
    // API
    'api' => 'api.php',
];

// Rotas dinâmicas com parâmetros
$dynamicRoutes = [
    // Perfil de usuário por username: /perfil/username
    '^perfil/([a-zA-Z0-9_-]+)$' => ['file' => 'profile-view.php', 'param' => 'username'],
    
    // Post específico: /post/id
    '^post/([0-9]+)$' => ['file' => 'index.php', 'param' => 'post_id'],
    
    // Developer específico: /developer/username
    '^developer/([a-zA-Z0-9_-]+)$' => ['file' => 'profile-view.php', 'param' => 'username'],
];

// Verifica se é uma rota estática
if (array_key_exists($requestUri, $routes)) {
    $file = $routes[$requestUri];
    if (file_exists($file)) {
        include $file;
        exit;
    }
}

// Verifica rotas dinâmicas
foreach ($dynamicRoutes as $pattern => $route) {
    if (preg_match('#' . $pattern . '#', $requestUri, $matches)) {
        $file = $route['file'];
        $paramName = $route['param'];
        $paramValue = isset($matches[1]) ? $matches[1] : null;
        
        // Define o parâmetro na variável GET para o arquivo usar
        $_GET[$paramName] = $paramValue;
        
        if (file_exists($file)) {
            include $file;
            exit;
        }
    }
}

// Se nenhuma rota foi encontrada, retorna 404
http_response_code(404);
include 'includes/header.php';
?>

<div class="min-h-screen bg-gray-900 flex items-center justify-center px-4">
    <div class="text-center">
        <h1 class="text-6xl font-bold text-blue-500 mb-4">404</h1>
        <h2 class="text-2xl text-white mb-4">Página não encontrada</h2>
        <p class="text-gray-400 mb-8">A página que você está procurando não existe.</p>
        <a href="/" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-lg transition duration-300">
            Voltar ao Feed
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
