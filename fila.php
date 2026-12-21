<?php
/**
 * TELA 2 - ACOMPANHAMENTO DA FILA (paciente)
 * O paciente vê só a PRÓPRIA situação (nada de nomes de outras pessoas).
 * A página se atualiza sozinha a cada 20 segundos.
 */
require_once __DIR__ . '/app/layout.php';

$codigo = strtoupper(trim((string)($_GET['c'] ?? '')));
$atend = null;

if (preg_match('/^[A-Z2-9]{8}$/', $codigo)) {
    $s = db()->prepare(
        'SELECT a.*, p.codigo_id, p.nome FROM atendimentos a JOIN pacientes p ON p.id = a.paciente_id
          WHERE a.codigo_fila = ?'
    );
    $s->execute([$codigo]);
    $atend = $s->fetch() ?: null;
}

if (!$atend) {
    pagina_inicio('Acompanhar fila', 'paciente');
    ?>
    <h1>Acompanhar minha posição</h1>
    <form method="get" class="cartao formulario">
      <label for="c">Digite seu código de acompanhamento (8 caracteres)</label>
      <input id="c" name="c" type="text" maxlength="8" autocomplete="off" value="<?= h($codigo) ?>">
      <button class="botao" type="submit">Ver minha posição</button>
    </form>
    <?php if ($codigo !== ''): ?>
      <div class="aviso aviso-erro" role="alert">Código não encontrado. Confira e tente de novo.</div>
    <?php endif;
    pagina_fim();
    exit;
}

$status = $atend['status'];
pagina_inicio('Minha posição', 'paciente', $status === 'atendido' ? 0 : 20);

if (isset($_GET['novo'])): ?>
  <div class="aviso aviso-ok">Pré-triagem recebida! Guarde seu código de acompanhamento abaixo.</div>
<?php endif; ?>

<h1>Minha posição</h1>
<p class="subtitulo">Código de acompanhamento:
  <strong class="codigo"><?= h($atend['codigo_fila']) ?></strong>
  · Identificação de emergência: <strong><?= h($atend['codigo_id']) ?></strong></p>

<?php if ($status === 'aguardando'):
    $pos = posicao_na_fila($atend['codigo_fila']);
    $total = count(fila_aguardando()); ?>
  <section class="cartao destaque" aria-live="polite">
    <p class="pequeno">Sua posição na fila</p>
    <p class="numero-grande"><?= (int)$pos ?>º <span class="de">de <?= (int)$total ?></span></p>
    <p>Esta página se atualiza sozinha a cada 20 segundos.</p>
  </section>
  <ol class="etapas">
    <li class="feita">Pré-triagem enviada</li>
    <li class="<?= $atend['risco'] ? 'feita' : 'atual' ?>">
      Avaliação da enfermagem: <?= $atend['risco'] ? 'realizada' : 'pendente' ?></li>
    <li>Chamada para o consultório</li>
  </ol>
  <p class="nota">A ordem pode mudar: quem tem a classificação de risco mais urgente é chamado antes,
     e novas avaliações podem reorganizar a fila. Isso é decidido por um profissional de saúde.</p>

<?php elseif ($status === 'chamado'): ?>
  <section class="cartao chamado" aria-live="assertive">
    <p class="numero-grande">Você foi chamado(a)!</p>
    <p>Dirija-se ao <strong>consultório <?= (int)$atend['consultorio'] ?></strong>.</p>
    <p class="pequeno">Chamado às <?= h(dt($atend['chamado_em'])) ?></p>
  </section>

<?php else: ?>
  <section class="cartao">
    <p>Seu atendimento foi registrado como concluído. Obrigada por usar o protótipo!</p>
  </section>
<?php endif; ?>

<?= informativos_html() ?>

<section class="cartao cartao-emergencia">
  <h2>Cartão de identificação de emergência</h2>
  <div class="cartao-emergencia-corpo">
    <div id="qr-cartao" class="qr-cartao" data-codigo="<?= h($atend['codigo_id']) ?>" role="img"
         aria-label="QR Code do cartão de emergência"></div>
    <div>
      <p><strong><?= h($atend['nome']) ?></strong><br>Código: <strong><?= h($atend['codigo_id']) ?></strong></p>
      <p class="pequeno">Salve uma captura de tela ou imprima. Em uma emergência, o profissional escaneia o QR (ou digita o código)
         para localizar seu resumo clínico. <strong>O QR contém apenas este código</strong>: para ver qualquer dado, o profissional
         precisa estar autenticado e informar o motivo do acesso, que fica registrado.</p>
    </div>
  </div>
</section>
<script src="<?= h(asset('assets/qrcode.js')) ?>"></script>
<script src="<?= h(asset('assets/cartao.js')) ?>"></script>

<p class="nota"><strong>Este sistema não substitui a avaliação de um profissional de saúde.</strong>
   Se seus sintomas piorarem, avise imediatamente a equipe da unidade ou ligue 192.</p>
<?php pagina_fim();
