<?php
require_once 'includes/db.php';
require_once 'includes/routes.php';

if (!isLoggedIn()) {
    redirect('login');
}

$user = getCurrentUser();
$message = '';
$messageType = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bio = trim($_POST['bio'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    $github_url = trim($_POST['github_url'] ?? '');
    
    $db = getDB();
    $stmt = $db->prepare("UPDATE users SET bio = ?, skills = ?, github_url = ? WHERE id = ?");
    $stmt->execute([$bio, $skills, $github_url, $user['id']]);
    
    $message = 'Perfil atualizado com sucesso!';
    $messageType = 'success';
    
    // Refresh user data
    $user = getCurrentUser();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - DevNetwork</title>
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
                    <a href="<?php echo developersUrl(); ?>" class="text-gray-300 hover:text-white">Developers</a>
                    <span class="text-gray-400">|</span>
                    <span class="text-gray-300"><?php echo e($user['username']); ?></span>
                    <a href="<?php echo logoutUrl(); ?>" class="text-red-400 hover:text-red-300">Sair</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-3xl mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold text-white mb-6">Editar Perfil</h1>

        <?php if ($message): ?>
            <div class="<?php echo $messageType === 'success' ? 'bg-green-900 border-green-700 text-green-200' : 'bg-red-900 border-red-700 text-red-200'; ?> border px-4 py-3 rounded mb-6">
                <?php echo e($message); ?>
            </div>
        <?php endif; ?>

        <div class="bg-gray-800 rounded-lg p-6">
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-gray-300 mb-2">Username</label>
                    <input type="text" value="<?php echo e($user['username']); ?>" disabled
                           class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-gray-400">
                    <p class="text-gray-500 text-sm mt-1">Username não pode ser alterado</p>
                </div>

                <div>
                    <label class="block text-gray-300 mb-2">Email</label>
                    <input type="email" value="<?php echo e($user['email']); ?>" disabled
                           class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-gray-400">
                    <p class="text-gray-500 text-sm mt-1">Email não pode ser alterado</p>
                </div>

                <div>
                    <label class="block text-gray-300 mb-2">Bio</label>
                    <textarea name="bio" rows="3" 
                              class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500"
                              placeholder="Conte um pouco sobre você..."><?php echo e($user['bio']); ?></textarea>
                </div>

                <div>
                    <label class="block text-gray-300 mb-2">Skills (separadas por vírgula)</label>
                    <input type="text" name="skills" 
                           class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500"
                           placeholder="JavaScript, PHP, Python, React..."
                           value="<?php echo e($user['skills']); ?>">
                </div>

                <div>
                    <label class="block text-gray-300 mb-2">GitHub URL</label>
                    <input type="url" name="github_url" 
                           class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500"
                           placeholder="https://github.com/seu-username"
                           value="<?php echo e($user['github_url']); ?>">
                </div>

                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition duration-200">
                    Salvar Alterações
                </button>
            </form>
        </div>
    </div>
</body>
</html>
