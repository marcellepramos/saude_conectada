<?php
/**
 * LOGIN DO PROFISSIONAL
 * Protegido por: limite de tentativas (bloqueio temporário), senha com hash,
 * token CSRF e mensagem de erro genérica (não revela se o usuário existe).
 */
require_once __DIR__ . '/app/layout.php';
iniciar_sessao();

if (profissional_logado()) {
    header('Location: painel.php');
    exit;
}

$erro = '';
$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');
if (!destino_valido($next)) {
    $next = '';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $r = verificar_login((string)($_POST['usuario'] ?? ''), (string)($_POST['senha'] ?? ''));
    if ($r['ok']) {
        entrar($r['profissional']);
        header('Location: ' . ($next !== '' ? $next : 'painel.php'));
        exit;
    }
    $erro = $r['mensagem'];
}

pagina_inicio('Área do profissional', 'profissional');
?>
<h1>Área do profissional</h1>
<p class="subtitulo">Acesso restrito à equipe de saúde da unidade.</p>

<?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= h($erro) ?></div><?php endif; ?>

<form method="post" class="cartao formulario formulario-estreito">
  <?= csrf_campo() ?>
  <input type="hidden" name="next" value="<?= h($next) ?>">
  <label for="usuario">Usuário</label>
  <input id="usuario" name="usuario" type="text" maxlength="50" autocomplete="username" required>
  <label for="senha">Senha</label>
  <input id="senha" name="senha" type="password" maxlength="100" autocomplete="current-password" required>
  <button class="botao" type="submit">Entrar</button>
  <p class="pequeno">Após <?= MAX_TENTATIVAS ?> erros seguidos, o acesso fica bloqueado por <?= BLOQUEIO_MINUTOS ?> minutos.</p>
</form>
<?php pagina_fim();
