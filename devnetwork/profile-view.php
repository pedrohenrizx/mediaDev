<?php
require_once 'includes/db.php';
require_once 'includes/routes.php';

if (!isLoggedIn()) {
    redirect('login');
}

$user = getCurrentUser();

// Suporta tanto ID quanto username na URL
$profileUsername = $_GET['username'] ?? null;
$profileUserId = $_GET['id'] ?? null;

// Se tiver username, busca o ID do usuário
if ($profileUsername) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$profileUsername]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        $profileUserId = $result['id'];
    }
}

// Se não tiver nenhum parâmetro, usa o próprio usuário
if (!$profileUserId) {
    $profileUserId = $user['id'];
}

$profileUser = getUserById($profileUserId);

if (!$profileUser) {
    redirect('developers');
}

// Get user's posts
$db = getDB();
$stmt = $db->prepare("
    SELECT p.*, u.username,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$profileUserId]);
$userPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if current user is viewing their own profile
$isOwnProfile = ($profileUserId == $user['id']);

// Check if following
$isFollowing = false;
if (!$isOwnProfile) {
    $isFollowing = isFollowing($user['id'], $profileUserId);
}

// Get follower/following counts
$followerStmt = $db->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
$followerStmt->execute([$profileUserId]);
$followerCount = $followerStmt->fetchColumn();

$followingStmt = $db->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?");
$followingStmt->execute([$profileUserId]);
$followingCount = $followingStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($profileUser['username']); ?> - DevNetwork</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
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
                    <a href="<?php echo profileUrl(); ?>" class="text-gray-300 hover:text-white">Perfil</a>
                    <span class="text-gray-400">|</span>
                    <span class="text-gray-300"><?php echo e($user['username']); ?></span>
                    <a href="<?php echo logoutUrl(); ?>" class="text-red-400 hover:text-red-300">Sair</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto px-4 py-8">
        <!-- Profile Header -->
        <div class="bg-gray-800 rounded-lg p-6 mb-8">
            <div class="flex items-start justify-between">
                <div class="flex items-center">
                    <div class="w-20 h-20 bg-blue-600 rounded-full flex items-center justify-center text-white font-bold text-2xl mr-4">
                        <?php echo strtoupper(substr($profileUser['username'], 0, 1)); ?>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-white"><?php echo e($profileUser['username']); ?></h1>
                        <p class="text-gray-400 text-sm">Membro desde <?php echo date('m/Y', strtotime($profileUser['created_at'])); ?></p>
                        
                        <div class="flex items-center space-x-4 mt-2">
                            <span class="text-gray-400 text-sm">
                                <strong class="text-white"><?php echo $followerCount; ?></strong> seguidores
                            </span>
                            <span class="text-gray-400 text-sm">
                                <strong class="text-white"><?php echo $followingCount; ?></strong> seguindo
                            </span>
                        </div>
                    </div>
                </div>
                
                <?php if (!$isOwnProfile): ?>
                    <button id="followBtn" 
                            class="<?php echo $isFollowing ? 'bg-gray-700 hover:bg-gray-600' : 'bg-blue-600 hover:bg-blue-700'; ?> text-white font-semibold py-2 px-6 rounded-lg transition duration-200"
                            data-user-id="<?php echo $profileUserId; ?>">
                        <?php echo $isFollowing ? 'Seguindo' : 'Seguir'; ?>
                    </button>
                <?php else: ?>
                    <a href="<?php echo profileUrl(); ?>" class="bg-gray-700 hover:bg-gray-600 text-white font-semibold py-2 px-6 rounded-lg transition duration-200">
                        Editar Perfil
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if ($profileUser['bio']): ?>
                <div class="mt-6 pt-6 border-t border-gray-700">
                    <h3 class="text-white font-semibold mb-2">Sobre</h3>
                    <p class="text-gray-300"><?php echo e($profileUser['bio']); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($profileUser['skills']): ?>
                <div class="mt-4">
                    <h3 class="text-white font-semibold mb-2">Skills</h3>
                    <div class="flex flex-wrap gap-2">
                        <?php 
                        $skills = explode(',', $profileUser['skills']);
                        foreach ($skills as $skill): 
                        ?>
                            <span class="bg-gray-700 text-blue-400 text-sm px-3 py-1 rounded">
                                <?php echo e(trim($skill)); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($profileUser['github_url']): ?>
                <div class="mt-4">
                    <a href="<?php echo e($profileUser['github_url']); ?>" target="_blank" 
                       class="text-gray-400 hover:text-white flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.24-.601-1.024-3.011.221-6.276 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23 1.246 3.265.463 5.675.222 6.277.771.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
                        </svg>
                        GitHub
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- User Posts -->
        <h2 class="text-xl font-bold text-white mb-4">Posts de <?php echo e($profileUser['username']); ?></h2>
        
        <?php if (empty($userPosts)): ?>
            <div class="text-center text-gray-400 py-12 bg-gray-800 rounded-lg">
                <p>Nenhum post ainda.</p>
            </div>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($userPosts as $post): ?>
                    <?php $isLiked = hasLiked($post['id'], $user['id']); ?>
                    <div class="bg-gray-800 rounded-lg p-6">
                        <div class="flex items-center mb-4">
                            <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center text-white font-bold mr-3">
                                <?php echo strtoupper(substr($post['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <span class="text-white font-semibold"><?php echo e($post['username']); ?></span>
                                <p class="text-gray-400 text-sm"><?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></p>
                            </div>
                        </div>
                        
                        <?php if ($post['content']): ?>
                            <p class="text-gray-200 mb-4"><?php echo e($post['content']); ?></p>
                        <?php endif; ?>
                        
                        <?php if ($post['code_snippet']): ?>
                            <pre class="bg-gray-900 rounded-lg p-4 overflow-x-auto mb-4"><code class="language-<?php echo e($post['language']); ?>"><?php echo e($post['code_snippet']); ?></code></pre>
                        <?php endif; ?>
                        
                        <div class="flex items-center space-x-6 pt-4 border-t border-gray-700">
                            <button class="like-btn flex items-center space-x-2 <?php echo $isLiked ? 'text-red-400' : 'text-gray-400'; ?> hover:text-red-400 transition"
                                    data-post-id="<?php echo $post['id']; ?>">
                                <svg class="w-5 h-5" fill="<?php echo $isLiked ? 'currentColor' : 'none'; ?>" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                                <span class="like-count"><?php echo $post['like_count']; ?></span>
                            </button>
                            
                            <button class="comment-toggle flex items-center space-x-2 text-gray-400 hover:text-blue-400 transition"
                                    onclick="toggleComments(<?php echo $post['id']; ?>)">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                </svg>
                                <span><?php echo $post['comment_count']; ?></span>
                            </button>
                        </div>
                        
                        <div id="comments-<?php echo $post['id']; ?>" class="hidden mt-4 pt-4 border-t border-gray-700">
                            <div class="comments-list space-y-3 mb-4 max-h-60 overflow-y-auto"></div>
                            <form class="comment-form flex space-x-2" data-post-id="<?php echo $post['id']; ?>">
                                <input type="text" name="content" 
                                       class="flex-1 px-3 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white text-sm focus:outline-none focus:border-blue-500"
                                       placeholder="Adicionar comentário...">
                                <button type="submit" 
                                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold py-2 px-4 rounded-lg transition">
                                    Enviar
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="js/main.js"></script>
    <script>
        hljs.highlightAll();
        
        // Follow/Unfollow functionality
        const followBtn = document.getElementById('followBtn');
        if (followBtn) {
            followBtn.addEventListener('click', function() {
                const userId = this.dataset.userId;
                
                fetch('/api?action=follow', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        if (data.following) {
                            this.textContent = 'Seguindo';
                            this.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                            this.classList.add('bg-gray-700', 'hover:bg-gray-600');
                        } else {
                            this.textContent = 'Seguir';
                            this.classList.remove('bg-gray-700', 'hover:bg-gray-600');
                            this.classList.add('bg-blue-600', 'hover:bg-blue-700');
                        }
                    }
                });
            });
        }
    </script>
</body>
</html>
