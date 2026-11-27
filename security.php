<?php
// Security helpers, loaded first by every page of pages/.

session_start();

// CSRF: every form sends back a secret token that another website cannot know.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit("Formulaire expiré ou invalide : revenez en arrière, rechargez la page et recommencez.");
    }
}

// Hidden field to put inside every <form method="post">.
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">';
}

// Pages that change data only accept forms (POST): a simple link cannot trigger them.
function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit("Cette action se fait uniquement avec les boutons du site.");
    }
}
