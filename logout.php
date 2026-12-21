<?php
/** Sair do sistema (só aceita POST com token CSRF). */
require_once __DIR__ . '/app/seguranca.php';
iniciar_sessao();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    sair();
}
header('Location: index.php');
exit;
