<?php
/**
 * SEGURANÇA E SESSÃO
 *  - cookie de sessão protegido (HttpOnly, SameSite, Secure em HTTPS)
 *  - token CSRF: impede que outro site envie formulários em nome do usuário
 *  - cabeçalhos de segurança do navegador
 *  - h(): escapa texto antes de mostrar (impede XSS)
 */
require_once __DIR__ . '/regras.php';

function h(?string $texto): string
{
    return htmlspecialchars((string)$texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cabecalhos_seguranca(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'");
    header('Cache-Control: no-store');
}

function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $https,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_name('scsess');
    session_start();
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    iniciar_sessao();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_verificar(): void
{
    iniciar_sessao();
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    if (!$ok) {
        http_response_code(400);
        exit('Requisição inválida. Volte à página anterior e tente de novo.');
    }
}

/* ---------------- Login do profissional ---------------- */

function profissional_logado(): ?array
{
    iniciar_sessao();
    if (empty($_SESSION['prof'])) {
        return null;
    }
    // expira por inatividade
    if (time() - ($_SESSION['ultimo_acesso'] ?? 0) > SESSAO_MINUTOS * 60) {
        sair();
        return null;
    }
    $_SESSION['ultimo_acesso'] = time();
    return $_SESSION['prof'];
}

/** Páginas para onde o login pode devolver o profissional (lista fechada: evita redirecionamento malicioso). */
function destino_valido(string $next): bool
{
    return preg_match('/^resumo\.php\?cod=SC-\d{4}$/', $next) === 1;
}

function exigir_login(?string $voltar_para = null): array
{
    $p = profissional_logado();
    if (!$p) {
        $url = 'login.php';
        if ($voltar_para !== null && destino_valido($voltar_para)) {
            $url .= '?next=' . urlencode($voltar_para);
        }
        header('Location: ' . $url);
        exit;
    }
    return $p;
}

function entrar(array $prof): void
{
    iniciar_sessao();
    session_regenerate_id(true);   // novo ID de sessão ao logar (evita fixação de sessão)
    $_SESSION['prof'] = ['id' => (int)$prof['id'], 'nome' => $prof['nome'], 'usuario' => $prof['usuario']];
    $_SESSION['ultimo_acesso'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function sair(): void
{
    iniciar_sessao();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
    }
    session_destroy();
}

/* ---------------- Mensagens rápidas (flash) ---------------- */

function flash(string $tipo, string $texto): void
{
    iniciar_sessao();
    $_SESSION['flash'][] = [$tipo, $texto];
}

function flash_pegar(): array
{
    iniciar_sessao();
    $m = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $m;
}
