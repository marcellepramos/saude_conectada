<?php
/**
 * INSTALADOR (rode UMA vez, depois APAGUE este arquivo)
 *
 * O que faz: cria o banco SQLite, as tabelas, 3 pacientes fictícios e UM usuário
 * de demonstração com senha ALEATÓRIA, mostrada uma única vez na tela.
 * (Nenhuma senha fica escrita no código, porque o GitHub é público.)
 * Se o banco já existir, não faz nada: nunca sobrescreve dados.
 */
require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/schema.php';
cabecalhos_seguranca();
header('Content-Type: text/html; charset=utf-8');

$ja_instalado = file_exists(DB_PATH) && filesize(DB_PATH) > 0;
$senha = null;

if (!$ja_instalado && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // senha aleatória de 12 caracteres, sem letras/números ambíguos
    $senha = gerar_codigo(12);
    $pdo = db();
    criar_tabelas($pdo);
    semear_pacientes($pdo);
    $pdo->prepare('INSERT INTO profissionais (usuario, nome, senha_hash) VALUES (?,?,?)')
        ->execute(['enfermagem', 'Profissional de Demonstração', password_hash($senha, PASSWORD_DEFAULT)]);
    @chmod(DB_PATH, 0600);
}
?>
<!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalação · Saúde Conectada</title><link rel="stylesheet" href="assets/estilo.css"></head>
<body><main class="conteudo">
<h1>Instalação do Saúde Conectada</h1>
<?php if ($senha): ?>
  <div class="aviso aviso-ok">
    <p><strong>Instalado com sucesso!</strong> Anote agora, esta senha <strong>não será mostrada de novo</strong>:</p>
    <p>Usuário: <code>enfermagem</code><br>Senha: <code><?= h($senha) ?></code></p>
  </div>
  <div class="aviso aviso-atencao"><strong>Próximo passo obrigatório:</strong> apague o arquivo <code>instalar.php</code> do servidor.</div>
  <p><a class="botao" href="index.php">Ir para o sistema</a></p>
<?php elseif ($ja_instalado): ?>
  <div class="aviso aviso-atencao">O sistema já está instalado. Por segurança, <strong>apague o arquivo <code>instalar.php</code></strong> do servidor.</div>
  <p><a class="botao" href="index.php">Ir para o sistema</a></p>
<?php else: ?>
  <p>Este passo cria o banco de dados com os dados fictícios de demonstração.</p>
  <form method="post"><button class="botao" type="submit">Instalar agora</button></form>
<?php endif; ?>
</main></body></html>
