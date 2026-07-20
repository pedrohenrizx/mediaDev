// DevNetwork Main JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // CSRF Token
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    
    // Toast notification system
    window.showToast = function(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;
        document.body.appendChild(toast);
        
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    };
    
    // Like functionality
    document.querySelectorAll('.like-btn').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            e.preventDefault();
            
            const postId = this.dataset.postId;
            const likeCountEl = this.querySelector('.like-count');
            const icon = this.querySelector('svg');
            
            try {
                const response = await fetch('/api?action=like', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        post_id: postId,
                        csrf_token: csrfToken
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    likeCountEl.textContent = data.like_count;
                    
                    if (data.liked) {
                        icon.classList.remove('text-gray-400');
                        icon.classList.add('text-red-500');
                        icon.innerHTML = '<path fill="currentColor" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>';
                    } else {
                        icon.classList.add('text-gray-400');
                        icon.classList.remove('text-red-500');
                        icon.innerHTML = '<path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>';
                    }
                }
            } catch (error) {
                showToast('Erro ao curtir o post', 'error');
            }
        });
    });
    
    // Comment functionality
    document.querySelectorAll('.comment-form').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const postId = this.dataset.postId;
            const input = this.querySelector('input[type="text"]');
            const content = input.value.trim();
            const commentsList = document.getElementById(`comments-${postId}`);
            const commentCountEl = document.querySelector(`[data-post-id="${postId}"] .comment-count`);
            
            if (!content) return;
            
            try {
                const response = await fetch('/api?action=add_comment', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        post_id: postId,
                        content: content,
                        csrf_token: csrfToken
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    input.value = '';
                    
                    const commentHtml = `
                        <div class="flex items-start space-x-3 py-3 border-b border-gray-700 last:border-0">
                            <img src="/uploads/avatars/${data.comment.avatar}" 
                                 onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(data.comment.username)}&background=6366f1&color=fff'"
                                 class="w-8 h-8 rounded-full">
                            <div class="flex-1">
                                <div class="flex items-center space-x-2">
                                    <span class="font-semibold text-sm">${escapeHtml(data.comment.username)}</span>
                                    <span class="text-xs text-gray-500">${data.comment.created_at}</span>
                                </div>
                                <p class="text-gray-300 text-sm mt-1">${escapeHtml(data.comment.content)}</p>
                            </div>
                        </div>
                    `;
                    
                    commentsList.insertAdjacentHTML('beforeend', commentHtml);
                    
                    if (commentCountEl) {
                        commentCountEl.textContent = data.comment_count;
                    }
                    
                    showToast('Comentário adicionado!');
                }
            } catch (error) {
                showToast('Erro ao adicionar comentário', 'error');
            }
        });
    });
    
    // Follow functionality
    document.querySelectorAll('.follow-btn').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            e.preventDefault();
            
            const userId = this.dataset.userId;
            const followersCountEl = this.querySelector('.followers-count');
            
            try {
                const response = await fetch('/api?action=follow', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        user_id: userId,
                        csrf_token: csrfToken
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    if (data.following) {
                        btn.classList.add('following');
                        btn.textContent = 'Seguindo';
                    } else {
                        btn.classList.remove('following');
                        btn.textContent = 'Seguir';
                    }
                    
                    if (followersCountEl) {
                        followersCountEl.textContent = data.followers_count;
                    }
                    
                    showToast(data.following ? 'Usuário seguido!' : 'Deixou de seguir');
                }
            } catch (error) {
                showToast('Erro ao seguir usuário', 'error');
            }
        });
    });
    
    // Bookmark functionality
    document.querySelectorAll('.bookmark-btn').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            e.preventDefault();
            
            const postId = this.dataset.postId;
            const icon = this.querySelector('svg');
            
            try {
                const response = await fetch('/api?action=bookmark', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        post_id: postId,
                        csrf_token: csrfToken
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    if (data.bookmarked) {
                        icon.classList.remove('text-gray-400');
                        icon.classList.add('text-yellow-500');
                        showToast('Post salvo!');
                    } else {
                        icon.classList.add('text-gray-400');
                        icon.classList.remove('text-yellow-500');
                        showToast('Post removido dos salvos');
                    }
                }
            } catch (error) {
                showToast('Erro ao salvar post', 'error');
            }
        });
    });
    
    // Toggle comments section
    document.querySelectorAll('.toggle-comments').forEach(btn => {
        btn.addEventListener('click', function() {
            const postId = this.dataset.postId;
            const commentsSection = document.getElementById(`comments-section-${postId}`);
            
            if (commentsSection && commentsSection.classList.contains('hidden')) {
                commentsSection.classList.remove('hidden');
                this.textContent = 'Ocultar comentários';
            } else if (commentsSection) {
                commentsSection.classList.add('hidden');
                this.textContent = 'Ver comentários';
            }
        });
    });
    
    // Global toggleComments function for inline onclick handlers
    window.toggleComments = function(postId) {
        const commentsSection = document.getElementById(`comments-${postId}`);
        const toggleBtn = document.querySelector(`.comment-toggle[data-post-id=\"${postId}\"]`);
        
        if (commentsSection && commentsSection.classList.contains('hidden')) {
            commentsSection.classList.remove('hidden');
            if (toggleBtn) toggleBtn.textContent = 'Ocultar comentários';
        } else if (commentsSection) {
            commentsSection.classList.add('hidden');
            if (toggleBtn) toggleBtn.textContent = 'Ver comentários';
        }
    };
    
    // Mark notifications as read
    const notificationsBtn = document.getElementById('notifications-btn');
    if (notificationsBtn) {
        notificationsBtn.addEventListener('click', async function() {
            try {
                await fetch('/api?action=mark_read_notifications', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        csrf_token: csrfToken
                    })
                });
                
                const badge = document.getElementById('notification-badge');
                if (badge) {
                    badge.style.display = 'none';
                }
            } catch (error) {
                console.error('Erro ao marcar notificações como lidas');
            }
        });
    }
    
    // Search functionality with debounce
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const query = this.value.trim();
                if (query.length >= 2) {
                    // Live search could be implemented here
                }
            }, 300);
        });
    }
    
    // Auto-dismiss alerts
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
    
    // Confirm delete actions
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Tem certeza que deseja excluir?')) {
                e.preventDefault();
            }
        });
    });
    
    // Helper function to escape HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});

// Syntax highlighting initialization
if (typeof hljs !== 'undefined') {
    hljs.highlightAll();
}
