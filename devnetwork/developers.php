<?php
require_once 'includes/db.php';
require_once 'includes/routes.php';

if (!isLoggedIn()) {
    redirect('login');
}

$user = getCurrentUser();
$developers = getAllUsers($user['id']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Developers - DevNetwork</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-gray-800 border-b border-gray-700">
        <div class="max-w-6xl mx-auto px-4">
            <div class="flex justify-between items-center h-16">
                <a href="<?php echo feedUrl(); ?>" class="text-xl font-bold text-blue-400">&lt;DevNetwork/&gt;</a>
                <div class="flex items-center space-x-4">
                    <a href="<?php echo feedUrl(); ?>" class="text-gray-300 hover:text-white">Feed</a>
                    <a href="<?php echo developersUrl(); ?>" class="text-white font-semibold">Developers</a>
                    <a href="<?php echo profileUrl(); ?>" class="text-gray-300 hover:text-white">Perfil</a>
                    <span class="text-gray-400">|</span>
                    <span class="text-gray-300"><?php echo e($user['username']); ?></span>
                    <a href="<?php echo logoutUrl(); ?>" class="text-red-400 hover:text-red-300">Sair</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold text-white mb-6">Comunidade de Developers</h1>

        <?php if (empty($developers)): ?>
            <div class="text-center text-gray-400 py-12">
                <p>Nenhum developer encontrado além de você.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($developers as $dev): ?>
                    <div class="bg-gray-800 rounded-lg p-6 hover:border-blue-500 border border-transparent transition duration-200">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 bg-blue-600 rounded-full flex items-center justify-center text-white font-bold text-lg mr-3">
                                <?php echo strtoupper(substr($dev['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <a href="<?php echo profileViewUrl($dev['username']); ?>" class="text-white font-semibold hover:text-blue-400">
                                    <?php echo e($dev['username']); ?>
                                </a>
                            </div>
                        </div>
                        
                        <?php if ($dev['bio']): ?>
                            <p class="text-gray-400 text-sm mb-3 line-clamp-2"><?php echo e($dev['bio']); ?></p>
                        <?php endif; ?>
                        
                        <?php if ($dev['skills']): ?>
                            <div class="flex flex-wrap gap-2">
                                <?php 
                                $skills = explode(',', $dev['skills']);
                                foreach (array_slice($skills, 0, 5) as $skill): 
                                ?>
                                    <span class="bg-gray-700 text-blue-400 text-xs px-2 py-1 rounded">
                                        <?php echo e(trim($skill)); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <a href="<?php echo profileViewUrl($dev['username']); ?>" 
                           class="mt-4 block text-center bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold py-2 px-4 rounded-lg transition duration-200">
                            Ver Perfil
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
