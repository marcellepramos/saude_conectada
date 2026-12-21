<?php
/**
 * TELA 4 - RESUMO CLÍNICO DE EMERGÊNCIA (precisa de login + justificativa)
 *
 * Inspirado no "break glass" do projeto: o profissional pode consultar o resumo
 * numa emergência, MAS precisa dizer o motivo, e todo acesso fica registrado
 * na auditoria. O resumo mostra origem e data de cada informação.
 */
require_once __DIR__ . '/app/layout.php';
$cod = strtoupper(trim((string)($_GET['cod'] ?? $_POST['cod'] ?? '')));
$prof = exigir_login('resumo.php?cod=' . $cod);   // se não estiver logado, volta aqui depois do login

$paciente = $cod !== '' ? buscar_paciente_por_codigo($cod) : null;
$mostrar = false;
$erro = '';

$motivos = [
    'Paciente inconsciente ou sem condições de informar',
    'Paciente confuso ou desorientado',
    'Confirmação de alergias antes de medicação',
    'Revisão de histórico durante o atendimento',
    'Outro (descrever abaixo)',
];

if ($paciente && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $motivo = (string)($_POST['motivo'] ?? '');
    $detalhe = mb_substr(trim((string)($_POST['detalhe'] ?? '')), 0, 200);
    if (!in_array($motivo, $motivos, true)) {
        $erro = 'Selecione o motivo do acesso.';
    } elseif ($motivo === end($motivos) && mb_strlen($detalhe) < 10) {
        $erro = 'Descreva o motivo do acesso (mínimo 10 caracteres).';
    } else {
        $just = $detalhe !== '' ? "$motivo: $detalhe" : $motivo;
        registrar_acesso($prof['id'], (int)$paciente['id'], $just);   // <- fica na auditoria
        $mostrar = true;
    }
}

pagina_inicio('Resumo clínico', 'painel');
?>
<p><a href="painel.php">← Voltar ao painel</a></p>
<h1>Resumo clínico de emergência</h1>

<?php if (!$paciente): ?>
  <div class="aviso aviso-erro" role="alert">Nenhum paciente encontrado com esse código de identificação.</div>

<?php elseif (!$mostrar): ?>
  <section class="cartao formulario formulario-estreito">
    <p>Paciente com identificação <strong><?= h($paciente['codigo_id']) ?></strong>.
       Os dados clínicos só serão exibidos após você informar o motivo do acesso.</p>
    <p class="nota"><strong>Este acesso será registrado</strong> na auditoria (profissional, data/hora e motivo).</p>
    <?php if ($erro): ?><div class="aviso aviso-erro" role="alert"><?= h($erro) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_campo() ?>
      <input type="hidden" name="cod" value="<?= h($paciente['codigo_id']) ?>">
      <label for="motivo">Motivo do acesso</label>
      <select id="motivo" name="motivo" required>
        <option value="">- selecione -</option>
        <?php foreach ($motivos as $m): ?><option><?= h($m) ?></option><?php endforeach; ?>
      </select>
      <label for="detalhe">Detalhes (obrigatório se escolher "Outro")</label>
      <input id="detalhe" name="detalhe" type="text" maxlength="200">
      <button class="botao" type="submit">Registrar acesso e abrir resumo</button>
    </form>
  </section>

<?php else: ?>
  <div class="aviso aviso-atencao">
    Informações de apoio à equipe. <strong>Não recomendam medicamentos nem definem condutas</strong>;
    a avaliação clínica é do profissional habilitado. Confirme os dados com o paciente quando possível.
  </div>

  <section class="cartao resumo">
    <h2><?= h($paciente['nome']) ?> <span class="pequeno">(<?= idade($paciente['nascimento']) ?> anos · nascimento <?= h(date('d/m/Y', strtotime($paciente['nascimento']))) ?> · <?= h($paciente['codigo_id']) ?>)</span></h2>
    <p class="pequeno">Mãe: <?= h($paciente['nome_mae'] ?: 'não informada') ?> · CPF: ***.***.***-<?= h($paciente['cpf_final'] ?: '--') ?></p>
    <p class="pequeno">Confira esses dados com o paciente, o acompanhante ou um documento antes de usar as informações.</p>
    <dl>
      <dt>Alergias</dt><dd><?= h($paciente['alergias']) ?></dd>
      <dt>Doenças / condições</dt><dd><?= h($paciente['condicoes']) ?></dd>
      <dt>Medicamentos de uso contínuo</dt><dd><?= h($paciente['medicamentos']) ?></dd>
      <dt>Contato de emergência</dt><dd><?= h($paciente['contato_emergencia']) ?></dd>
    </dl>
    <p class="pequeno"><strong>Origem da informação:</strong> <?= h($paciente['origem']) ?>
       · <strong>Atualizado em:</strong> <?= h(dt($paciente['atualizado_em'])) ?></p>
  </section>

  <section class="cartao">
    <h2>Últimos acessos a este resumo (auditoria)</h2>
    <table class="tabela">
      <thead><tr><th>Quando</th><th>Profissional</th><th>Motivo</th></tr></thead>
      <tbody>
      <?php foreach (ultimos_acessos((int)$paciente['id']) as $x): ?>
        <tr><td><?= h(dt($x['acesso_em'])) ?></td><td><?= h($x['profissional']) ?></td><td><?= h($x['justificativa']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
<?php endif; ?>
<?php pagina_fim();
