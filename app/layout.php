<?php
/**
 * LAYOUT COMUM: cabeçalho e rodapé de todas as páginas.
 * Cada página chama pagina_inicio() no começo e pagina_fim() no final.
 */
require_once __DIR__ . '/seguranca.php';
require_once __DIR__ . '/informativos.php';

function dt(?string $data): string
{
    return $data ? date('d/m/Y H:i', strtotime($data)) : '-';
}

/** Endereço do arquivo com a data de modificação (ex.: assets/estilo.css?v=1766250000).
 *  Quando o arquivo muda, o endereço muda, e o celular baixa a versão nova em vez de usar a antiga guardada. */
function asset(string $caminho): string
{
    $arq = dirname(__DIR__) . '/' . $caminho;
    return $caminho . (is_file($arq) ? '?v=' . filemtime($arq) : '');
}

function pagina_inicio(string $titulo, string $ativo = '', int $recarregar_seg = 0): void
{
    cabecalhos_seguranca();
    $prof = profissional_logado();
    $nav = [
        'inicio'   => ['index.php', 'Início'],
        'paciente' => ['triagem.php', 'Sou paciente'],
        'sobre'    => ['sobre.php', 'Sobre o projeto'],
    ];
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if ($recarregar_seg > 0): ?><meta http-equiv="refresh" content="<?= (int)$recarregar_seg ?>"><?php endif; ?>
<title><?= h($titulo) ?> · Saúde Conectada</title>
<link rel="stylesheet" href="<?= h(asset('assets/estilo.css')) ?>">
</head>
<body>
<div class="faixa-demo">PROTÓTIPO DO HACKATHON · todos os dados são <strong>fictícios</strong> · não é um serviço oficial do SUS</div>
<header class="topo">
  <a class="marca" href="index.php"><span class="marca-icone" aria-hidden="true">+</span> Saúde Conectada</a>
  <nav aria-label="Principal">
    <?php foreach ($nav as $k => [$url, $rotulo]): ?>
      <a href="<?= $url ?>"<?= $ativo === $k ? ' class="ativo" aria-current="page"' : '' ?>><?= $rotulo ?></a>
    <?php endforeach; ?>
    <?php if ($prof): ?>
      <a href="painel.php"<?= $ativo === 'painel' ? ' class="ativo" aria-current="page"' : '' ?>>Painel</a>
      <form method="post" action="logout.php" class="form-inline">
        <?= csrf_campo() ?>
        <button class="link-botao" type="submit">Sair (<?= h($prof['usuario']) ?>)</button>
      </form>
    <?php else: ?>
      <a href="login.php"<?= $ativo === 'profissional' ? ' class="ativo" aria-current="page"' : '' ?>>Área do profissional</a>
    <?php endif; ?>
  </nav>
</header>
<main class="conteudo">
<?php foreach (flash_pegar() as [$tipo, $texto]): ?>
  <div class="aviso aviso-<?= h($tipo) ?>" role="status"><?= h($texto) ?></div>
<?php endforeach;
}

function pagina_fim(): void
{
    ?>
</main>
<footer class="rodape">
  <p><strong>Este sistema não substitui a avaliação de um profissional de saúde.</strong>
     Em caso de emergência, ligue <strong>192 (SAMU)</strong>.</p>
  <p>Saúde Conectada é uma proposta conceitual criada para o 1º Hackathon Tech Girls. Não representa serviço oficial do SUS
     nem integração aprovada com RNDS, SAMU, Bombeiros ou hospitais. Dados 100% fictícios.</p>
</footer>
</body>
</html>
<?php
}
