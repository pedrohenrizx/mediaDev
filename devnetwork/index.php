<?php
require_once 'includes/db.php';
require_once 'includes/routes.php';

if (!isLoggedIn()) {
    redirect('login');
}

$user = getCurrentUser();
$message = '';
$messageType = '';

// Handle new post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = trim($_POST['content'] ?? '');
    $code_snippet = trim($_POST['code_snippet'] ?? '');
    $language = $_POST['language'] ?? 'plaintext';
    
    if (!empty($content) || !empty($code_snippet)) {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO posts (user_id, content, code_snippet, language) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user['id'], $content, $code_snippet, $language]);
        
        $message = 'Post criado com sucesso!';
        $messageType = 'success';
    } else {
        $message = 'Preencha o conteúdo ou código.';
        $messageType = 'error';
    }
}

$posts = getPosts();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevNetwork - Feed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
    <style>
        .post-content { white-space: pre-wrap; word-wrap: break-word; }
    </style>
</head>
<body class="bg-gray-900 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-gray-800 border-b border-gray-700 sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-4">
            <div class="flex justify-between items-center h-16">
                <a href="<?php echo feedUrl(); ?>" class="text-xl font-bold text-blue-400">&lt;DevNetwork/&gt;</a>
                <div class="flex items-center space-x-4">
                    <a href="<?php echo feedUrl(); ?>" class="text-white font-semibold">Feed</a>
                    <a href="<?php echo developersUrl(); ?>" class="text-gray-300 hover:text-white">Developers</a>
                    <a href="<?php echo profileUrl(); ?>" class="text-gray-300 hover:text-white">Perfil</a>
                    <span class="text-gray-400">|</span>
                    <span class="text-gray-300"><?php echo e($user['username']); ?></span>
                    <a href="<?php echo logoutUrl(); ?>" class="text-red-400 hover:text-red-300">Sair</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-3xl mx-auto px-4 py-8">
        <?php if ($message): ?>
            <div class="<?php echo $messageType === 'success' ? 'bg-green-900 border-green-700 text-green-200' : 'bg-red-900 border-red-700 text-red-200'; ?> border px-4 py-3 rounded mb-6">
                <?php echo e($message); ?>
            </div>
        <?php endif; ?>

        <!-- Create Post -->
        <div class="bg-gray-800 rounded-lg p-6 mb-8">
            <h2 class="text-xl font-bold text-white mb-4">Criar Novo Post</h2>
            <form method="POST" id="postForm">
                <div class="mb-4">
                    <textarea name="content" rows="3" 
                              class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500"
                              placeholder="Compartilhe algo com a comunidade..."></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Código (opcional)</label>
                    <textarea name="code_snippet" rows="6" 
                              class="w-full px-4 py-2 bg-gray-900 border border-gray-600 rounded-lg text-green-400 font-mono text-sm focus:outline-none focus:border-blue-500"
                              placeholder="// Cole seu código aqui"></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="block text-gray-300 mb-2">Linguagem</label>
                    <select name="language" 
                            class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500">
                        <option value="plaintext">Texto</option>
                        <option value="javascript">JavaScript</option>
                        <option value="typescript">TypeScript</option>
                        <option value="python">Python</option>
                        <option value="php">PHP</option>
                        <option value="java">Java</option>
                        <option value="cpp">C++</option>
                        <option value="csharp">C#</option>
                        <option value="go">Go</option>
                        <option value="rust">Rust</option>
                        <option value="ruby">Ruby</option>
                        <option value="sql">SQL</option>
                        <option value="html">HTML</option>
                        <option value="css">CSS</option>
                        <option value="bash">Bash</option>
                    </select>
                </div>
                
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg transition duration-200">
                    Publicar
                </button>
            </form>
        </div>

        <!-- Posts Feed -->
        <div class="space-y-6">
            <?php if (empty($posts)): ?>
                <div class="text-center text-gray-400 py-12">
                    <p>Nenhum post ainda. Seja o primeiro a compartilhar!</p>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <?php $isLiked = hasLiked($post['id'], $user['id']); ?>
                    <div class="bg-gray-800 rounded-lg p-6" data-post-id="<?php echo $post['id']; ?>">
                        <div class="flex items-center mb-4">
                            <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center text-white font-bold mr-3">
                                <?php echo strtoupper(substr($post['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <a href="<?php echo profileViewUrl($post['username']); ?>" class="text-white font-semibold hover:text-blue-400">
                                    <?php echo e($post['username']); ?>
                                </a>
                                <p class="text-gray-400 text-sm"><?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></p>
                            </div>
                        </div>
                        
                        <?php if ($post['content']): ?>
                            <p class="text-gray-200 mb-4 post-content"><?php echo e($post['content']); ?></p>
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
                        
                        <!-- Comments Section -->
                        <div id="comments-<?php echo $post['id']; ?>" class="hidden mt-4 pt-4 border-t border-gray-700">
                            <div class="comments-list space-y-3 mb-4 max-h-60 overflow-y-auto">
                                <!-- Comments will be loaded here -->
                            </div>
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
            <?php endif; ?>
        </div>
    </div>

    <script src="js/main.js"></script>
    <script>
        hljs.highlightAll();
    </script>
</body>
</html>
