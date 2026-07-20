<?php
require_once 'includes/db.php';
require_once 'includes/routes.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Preencha todos os campos.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            redirect('');
        } else {
            $error = 'Username ou senha inválidos.';
        }
    }
}

// Se já estiver logado, redireciona para o feed
if (isLoggedIn()) {
    redirect('');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - DevNetwork</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-gray-800 rounded-lg shadow-xl p-8">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-blue-400">&lt;DevNetwork/&gt;</h1>
            <p class="text-gray-400 mt-2">Login de desenvolvedores</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-900 border border-red-700 text-red-200 px-4 py-3 rounded mb-4">
                <?php echo e($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-gray-300 mb-2">Username</label>
                <input type="text" name="username" required 
                       class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500"
                       placeholder="seu-username">
            </div>

            <div>
                <label class="block text-gray-300 mb-2">Senha</label>
                <input type="password" name="password" required 
                       class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500"
                       placeholder="******">
            </div>

            <button type="submit" 
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition duration-200">
                Entrar
            </button>
        </form>

        <p class="text-center text-gray-400 mt-6">
            Não tem uma conta? 
            <a href="<?php echo registerUrl(); ?>" class="text-blue-400 hover:text-blue-300">Criar Conta</a>
        </p>
    </div>
</body>
</html>
