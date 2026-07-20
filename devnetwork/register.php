<?php
require_once 'includes/db.php';
require_once 'includes/routes.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Todos os campos são obrigatórios.';
    } elseif ($password !== $confirmPassword) {
        $error = 'As senhas não coincidem.';
    } elseif (strlen($password) < 6) {
        $error = 'A senha deve ter pelo menos 6 caracteres.';
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt->execute([$username, $email, $hashedPassword]);
            
            $_SESSION['user_id'] = $db->lastInsertId();
            redirect('');
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
                $error = 'Username ou email já cadastrado.';
            } else {
                $error = 'Erro ao criar conta. Tente novamente.';
            }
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
    <title>Criar Conta - DevNetwork</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-gray-800 rounded-lg shadow-xl p-8">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-blue-400">&lt;DevNetwork/&gt;</h1>
            <p class="text-gray-400 mt-2">Crie sua conta para desenvolvedores</p>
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
                <label class="block text-gray-300 mb-2">Email</label>
                <input type="email" name="email" required 
                       class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500"
                       placeholder="voce@exemplo.com">
            </div>

            <div>
                <label class="block text-gray-300 mb-2">Senha</label>
                <input type="password" name="password" required minlength="6"
                       class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500"
                       placeholder="******">
            </div>

            <div>
                <label class="block text-gray-300 mb-2">Confirmar Senha</label>
                <input type="password" name="confirm_password" required minlength="6"
                       class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500"
                       placeholder="******">
            </div>

            <button type="submit" 
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition duration-200">
                Criar Conta
            </button>
        </form>

        <p class="text-center text-gray-400 mt-6">
            Já tem uma conta? 
            <a href="<?php echo loginUrl(); ?>" class="text-blue-400 hover:text-blue-300">Fazer Login</a>
        </p>
    </div>
</body>
</html>
