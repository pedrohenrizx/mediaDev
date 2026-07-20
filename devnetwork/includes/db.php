<?php
// Database configuration
define('DB_PATH', __DIR__ . '/database.sqlite');

// Create database connection
function getDB() {
    try {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $db;
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

// Initialize database tables
function initDB() {
    $db = getDB();
    
    // Users table
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        email TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        bio TEXT,
        skills TEXT,
        github_url TEXT,
        avatar TEXT DEFAULT 'default.png',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Posts table
    $db->exec("CREATE TABLE IF NOT EXISTS posts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        content TEXT NOT NULL,
        code_snippet TEXT,
        language TEXT DEFAULT 'plaintext',
        image_path TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    
    // Comments table
    $db->exec("CREATE TABLE IF NOT EXISTS comments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        post_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL,
        content TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (post_id) REFERENCES posts(id),
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
    
    // Likes table
    $db->exec("CREATE TABLE IF NOT EXISTS likes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        post_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (post_id) REFERENCES posts(id),
        FOREIGN KEY (user_id) REFERENCES users(id),
        UNIQUE(post_id, user_id)
    )");
    
    // Follows table
    $db->exec("CREATE TABLE IF NOT EXISTS follows (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        follower_id INTEGER NOT NULL,
        following_id INTEGER NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (follower_id) REFERENCES users(id),
        FOREIGN KEY (following_id) REFERENCES users(id),
        UNIQUE(follower_id, following_id)
    )");
    
    // Notifications table
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        from_user_id INTEGER,
        type TEXT NOT NULL,
        post_id INTEGER,
        is_read INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (from_user_id) REFERENCES users(id),
        FOREIGN KEY (post_id) REFERENCES posts(id)
    )");
    
    // Bookmarks table
    $db->exec("CREATE TABLE IF NOT EXISTS bookmarks (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        post_id INTEGER NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (post_id) REFERENCES posts(id),
        UNIQUE(user_id, post_id)
    )");
    
    // Tags table
    $db->exec("CREATE TABLE IF NOT EXISTS tags (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT UNIQUE NOT NULL
    )");
    
    // Post-Tags relationship table
    $db->exec("CREATE TABLE IF NOT EXISTS post_tags (
        post_id INTEGER NOT NULL,
        tag_id INTEGER NOT NULL,
        FOREIGN KEY (post_id) REFERENCES posts(id),
        FOREIGN KEY (tag_id) REFERENCES tags(id),
        PRIMARY KEY (post_id, tag_id)
    )");
    
    // Search index for better performance
    $db->exec("CREATE INDEX IF NOT EXISTS idx_posts_created ON posts(created_at DESC)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_posts_user ON posts(user_id)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_comments_post ON comments(post_id)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_likes_post ON likes(post_id)");
    $db->exec("CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id, is_read)");
}

// Start session
session_start();

// Initialize database
initDB();

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper function to get current user
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, email, bio, skills, github_url, avatar FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Helper function to escape HTML
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Get all posts with user info and like counts (with pagination)
function getPosts($page = 1, $limit = 10, $userId = null) {
    $db = getDB();
    $offset = ($page - 1) * $limit;
    
    $where = '';
    $params = [];
    
    if ($userId) {
        $where = 'WHERE p.user_id = ?';
        $params = [$userId];
    }
    
    $stmt = $db->prepare("
        SELECT p.*, u.username, u.avatar,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
               (SELECT COUNT(*) FROM bookmarks WHERE post_id = p.id) as bookmark_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        $where
        ORDER BY p.created_at DESC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get total post count
function getTotalPosts($userId = null) {
    $db = getDB();
    if ($userId) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ?");
        $stmt->execute([$userId]);
    } else {
        $stmt = $db->query("SELECT COUNT(*) FROM posts");
    }
    return $stmt->fetchColumn();
}

// Get user by ID
function getUserById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, bio, skills, github_url, avatar, created_at FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get user by username
function getUserByUsername($username) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, bio, skills, github_url, avatar, created_at FROM users WHERE username = ?");
    $stmt->execute([$username]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all users except current
function getAllUsers($excludeId = null) {
    $db = getDB();
    if ($excludeId) {
        $stmt = $db->prepare("SELECT id, username, bio, skills, avatar FROM users WHERE id != ?");
        $stmt->execute([$excludeId]);
    } else {
        $stmt = $db->query("SELECT id, username, bio, skills, avatar FROM users");
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Check if user liked a post
function hasLiked($postId, $userId) {
    if (!$userId) return false;
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$postId, $userId]);
    return $stmt->fetchColumn() > 0;
}

// Check if user bookmarked a post
function hasBookmarked($postId, $userId) {
    if (!$userId) return false;
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM bookmarks WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$postId, $userId]);
    return $stmt->fetchColumn() > 0;
}

// Check if user follows another user
function isFollowing($followerId, $followingId) {
    if (!$followerId || !$followingId) return false;
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$followerId, $followingId]);
    return $stmt->fetchColumn() > 0;
}

// Get comments for a post
function getComments($postId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT c.*, u.username, u.avatar
        FROM comments c
        JOIN users u ON c.user_id = u.id
        WHERE c.post_id = ?
        ORDER BY c.created_at ASC
    ");
    $stmt->execute([$postId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get unread notification count
function getUnreadNotificationCount($userId) {
    if (!$userId) return 0;
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

// Get notifications for a user
function getNotifications($userId, $limit = 20) {
    if (!$userId) return [];
    $db = getDB();
    $stmt = $db->prepare("
        SELECT n.*, u.username as from_username, p.content as post_content
        FROM notifications n
        LEFT JOIN users u ON n.from_user_id = u.id
        LEFT JOIN posts p ON n.post_id = p.id
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Mark notification as read
function markNotificationAsRead($notificationId, $userId) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    return $stmt->execute([$notificationId, $userId]);
}

// Mark all notifications as read
function markAllNotificationsAsRead($userId) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    return $stmt->execute([$userId]);
}

// Create notification
function createNotification($userId, $fromUserId, $type, $postId = null) {
    if ($userId == $fromUserId) return; // Don't notify yourself
    
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO notifications (user_id, from_user_id, type, post_id) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$userId, $fromUserId, $type, $postId]);
}

// Get user's bookmarks
function getUserBookmarks($userId, $page = 1, $limit = 10) {
    $db = getDB();
    $offset = ($page - 1) * $limit;
    $stmt = $db->prepare("
        SELECT p.*, u.username, u.avatar,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
        FROM bookmarks b
        JOIN posts p ON b.post_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$userId, $limit, $offset]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get trending tags
function getTrendingTags($limit = 10) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT t.name, COUNT(pt.post_id) as usage_count
        FROM tags t
        JOIN post_tags pt ON t.id = pt.tag_id
        GROUP BY t.id
        ORDER BY usage_count DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Search posts by keyword
function searchPosts($keyword, $page = 1, $limit = 10) {
    $db = getDB();
    $offset = ($page - 1) * $limit;
    $searchTerm = '%' . $keyword . '%';
    
    $stmt = $db->prepare("
        SELECT DISTINCT p.*, u.username, u.avatar,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        LEFT JOIN post_tags pt ON p.id = pt.post_id
        LEFT JOIN tags t ON pt.tag_id = t.id
        WHERE p.content LIKE ? OR p.code_snippet LIKE ? OR t.name LIKE ?
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $limit, $offset]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Format time ago
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'agora mesmo';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return "$mins min atrás";
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "$hours h atrás";
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return "$days d atrás";
    } else {
        return date('d/m/Y', $timestamp);
    }
}

// Sanitize input
function sanitize($input) {
    return trim(strip_tags($input));
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Generate CSRF token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
