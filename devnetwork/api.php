<?php
require_once 'includes/db.php';
require_once 'includes/routes.php';

header('Content-Type: application/json');

// Verify CSRF token for POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $csrfToken = $input['csrf_token'] ?? $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Token CSRF inválido']);
        exit;
    }
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$user = getCurrentUser();

try {
    $db = getDB();
    
    switch ($action) {
        case 'like':
            if (!isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Faça login para curtir']);
                exit;
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $postId = $data['post_id'] ?? 0;
            
            // Check if already liked
            if (hasLiked($postId, $user['id'])) {
                // Unlike
                $stmt = $db->prepare("DELETE FROM likes WHERE post_id = ? AND user_id = ?");
                $stmt->execute([$postId, $user['id']]);
                $liked = false;
            } else {
                // Like
                $stmt = $db->prepare("INSERT INTO likes (post_id, user_id) VALUES (?, ?)");
                $stmt->execute([$postId, $user['id']]);
                
                // Get post owner to create notification
                $post = $db->prepare("SELECT user_id FROM posts WHERE id = ?");
                $post->execute([$postId]);
                $postOwner = $post->fetch(PDO::FETCH_ASSOC);
                
                if ($postOwner) {
                    createNotification($postOwner['user_id'], $user['id'], 'like', $postId);
                }
                
                $liked = true;
            }
            
            // Get new like count
            $stmt = $db->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
            $stmt->execute([$postId]);
            $likeCount = $stmt->fetchColumn();
            
            echo json_encode([
                'success' => true,
                'liked' => $liked,
                'like_count' => $likeCount
            ]);
            break;
            
        case 'add_comment':
            if (!isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Faça login para comentar']);
                exit;
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $postId = $data['post_id'] ?? 0;
            $content = sanitize($data['content'] ?? '');
            
            if (empty($content)) {
                echo json_encode(['success' => false, 'error' => 'Conteúdo vazio']);
                exit;
            }
            
            $stmt = $db->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
            $stmt->execute([$postId, $user['id'], $content]);
            $commentId = $db->lastInsertId();
            
            // Get post owner to create notification
            $post = $db->prepare("SELECT user_id FROM posts WHERE id = ?");
            $post->execute([$postId]);
            $postOwner = $post->fetch(PDO::FETCH_ASSOC);
            
            if ($postOwner && $postOwner['user_id'] != $user['id']) {
                createNotification($postOwner['user_id'], $user['id'], 'comment', $postId);
            }
            
            // Get the new comment
            $stmt = $db->prepare("
                SELECT c.*, u.username, u.avatar 
                FROM comments c
                JOIN users u ON c.user_id = u.id
                WHERE c.id = ?
            ");
            $stmt->execute([$commentId]);
            $comment = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Get new comment count
            $stmt = $db->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
            $stmt->execute([$postId]);
            $commentCount = $stmt->fetchColumn();
            
            echo json_encode([
                'success' => true,
                'comment' => [
                    'id' => $comment['id'],
                    'content' => e($comment['content']),
                    'username' => $comment['username'],
                    'avatar' => $comment['avatar'],
                    'created_at' => timeAgo($comment['created_at'])
                ],
                'comment_count' => $commentCount
            ]);
            break;
            
        case 'get_comments':
            $postId = $_GET['post_id'] ?? 0;
            $comments = getComments($postId);
            echo json_encode(['comments' => $comments]);
            break;
            
        case 'follow':
            if (!isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Faça login para seguir']);
                exit;
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $targetUserId = $data['user_id'] ?? 0;
            
            if (isFollowing($user['id'], $targetUserId)) {
                // Unfollow
                $stmt = $db->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
                $stmt->execute([$user['id'], $targetUserId]);
                $following = false;
            } else {
                // Follow
                $stmt = $db->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
                $stmt->execute([$user['id'], $targetUserId]);
                
                // Create notification
                createNotification($targetUserId, $user['id'], 'follow');
                
                $following = true;
            }
            
            // Get follower count
            $stmt = $db->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?");
            $stmt->execute([$targetUserId]);
            $followersCount = $stmt->fetchColumn();
            
            echo json_encode([
                'success' => true,
                'following' => $following,
                'followers_count' => $followersCount
            ]);
            break;
            
        case 'bookmark':
            if (!isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Faça login para salvar']);
                exit;
            }
            
            $data = json_decode(file_get_contents('php://input'), true);
            $postId = $data['post_id'] ?? 0;
            
            if (hasBookmarked($postId, $user['id'])) {
                // Remove bookmark
                $stmt = $db->prepare("DELETE FROM bookmarks WHERE post_id = ? AND user_id = ?");
                $stmt->execute([$postId, $user['id']]);
                $bookmarked = false;
            } else {
                // Add bookmark
                $stmt = $db->prepare("INSERT INTO bookmarks (post_id, user_id) VALUES (?, ?)");
                $stmt->execute([$postId, $user['id']]);
                $bookmarked = true;
            }
            
            echo json_encode([
                'success' => true,
                'bookmarked' => $bookmarked
            ]);
            break;
            
        case 'mark_read_notifications':
            if (!isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Faça login']);
                exit;
            }
            
            markAllNotificationsAsRead($user['id']);
            
            echo json_encode([
                'success' => true,
                'unread_count' => 0
            ]);
            break;
            
        case 'search':
            $keyword = sanitize($_GET['q'] ?? '');
            $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
            
            if (empty($keyword)) {
                echo json_encode(['success' => false, 'error' => 'Digite algo para buscar']);
                exit;
            }
            
            $posts = searchPosts($keyword, $page);
            
            echo json_encode([
                'success' => true,
                'posts' => $posts
            ]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Ação inválida']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
