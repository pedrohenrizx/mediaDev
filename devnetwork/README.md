# DevNetwork - Rede Social para Desenvolvedores

Uma rede social moderna para desenvolvedores compartilharem código, ideias e se conectarem.

## Tecnologias

- **HTML5** - Estrutura semântica
- **Tailwind CSS** - Estilização via CDN
- **JavaScript** - Interatividade (likes, comentários, follow)
- **PHP** - Backend e lógica do servidor
- **SQLite** - Banco de dados leve e portátil
- **Apache mod_rewrite** - URLs amigáveis

## Funcionalidades

- ✅ Registro e login de usuários
- ✅ Criação de posts com texto e snippets de código
- ✅ Syntax highlighting para múltiplas linguagens
- ✅ Sistema de likes em posts
- ✅ Comentários em posts
- ✅ Perfil de usuário editável
- ✅ Sistema de follow/unfollow
- ✅ Lista de developers da comunidade
- ✅ Design responsivo e moderno (dark theme)
- ✅ **URLs Amigáveis** - Navegação limpa e intuitiva

## Instalação

1. Certifique-se de ter PHP instalado (versão 7.4 ou superior recomendada)

2. Clone ou copie os arquivos para seu servidor web

3. **Importante**: Certifique-se de que o módulo `mod_rewrite` do Apache está habilitado:
   ```bash
   sudo a2enmod rewrite
   sudo systemctl restart apache2
   ```

4. Acesse a aplicação pelo navegador:
   ```
   http://localhost/devnetwork/
   ```

5. O banco de dados SQLite será criado automaticamente na primeira execução

## Estrutura de Arquivos

```
devnetwork/
├── index.php          # Feed principal
├── login.php          # Página de login
├── register.php       # Página de registro
├── logout.php         # Logout
├── profile.php        # Editar perfil
├── profile-view.php   # Ver perfil de usuário
├── developers.php     # Lista de developers
├── api.php            # API para ações AJAX
├── router.php         # Sistema de rotas
├── .htaccess          # Configuração de rewrite
├── includes/
│   ├── db.php         # Configuração do banco de dados
│   └── routes.php     # Funções helper de rotas
├── js/
│   └── main.js        # JavaScript principal
└── database.sqlite    # Banco de dados (criado automaticamente)
```

## URLs Amigáveis

O sistema agora utiliza URLs limpas e intuitivas:

| URL Antiga | Nova URL |
|------------|----------|
| `index.php` | `/` |
| `login.php` | `/login` |
| `register.php` | `/register` |
| `profile.php` | `/profile` |
| `developers.php` | `/developers` |
| `profile-view.php?id=1` | `/perfil/username` |
| `api.php?action=like` | `/api?action=like` |

## Uso

1. **Registrar**: Crie uma conta em `/register`
2. **Login**: Acesse com suas credenciais em `/login`
3. **Postar**: Compartilhe pensamentos e códigos no feed (`/`)
4. **Interagir**: Curta e comente posts de outros developers
5. **Conectar**: Siga outros desenvolvedores da plataforma
6. **Perfis**: Visite perfis usando `/perfil/username`

## Licença

Projeto educacional - uso livre.
