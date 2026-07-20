<?php
// Configuração de rotas e URLs amigáveis

// Define a base URL do projeto
define('BASE_URL', '/devnetwork');

// Função para gerar URLs amigáveis
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

// Função para redirecionar
function redirect($path) {
    header('Location: ' . url($path));
    exit;
}

// URLs específicas da aplicação
function loginUrl() {
    return url('login');
}

function registerUrl() {
    return url('register');
}

function logoutUrl() {
    return url('logout');
}

function feedUrl() {
    return url('');
}

function profileUrl() {
    return url('profile');
}

function profileViewUrl($username) {
    return url('perfil/' . urlencode($username));
}

function developersUrl() {
    return url('developers');
}

function developerUrl($username) {
    return url('developer/' . urlencode($username));
}

function postUrl($postId) {
    return url('post/' . $postId);
}

function apiUrl($action = '') {
    return url('api' . ($action ? '/' . $action : ''));
}
