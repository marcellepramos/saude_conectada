<?php
/**
 * TELA 3 - PAINEL DA ENFERMAGEM (precisa de login)
 * Fila, sinais vitais, classificação de risco (decidida pelo PROFISSIONAL),
 * chamada do paciente e conclusão do atendimento.
 */
require_once __DIR__ . '/app/layout.php';
$prof = exigir_login();

/** Converte um campo numérico opcional; devolve null se vazio, false se inválido. */
function numero_opcional(string $nome, float $min, float $max, bool $decimal = false)
{
    $bruto = trim((string)($_POST[$nome] ?? ''));
    if ($bruto === '') {
        return null;
    }
    $bruto = str_replace(',', '.', $bruto);
    if (!is_numeric($bruto)) {
        return false;
    }
    $n = $decimal ? (float)$bruto : (int)$bruto;
    return ($n >= $min && $n <= $max) ? $n : false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $acao = (string)($_POST['acao'] ?? '');
    $id   = (int)($_POST['id'] ?? 0);

    $s = db()->prepare('SELECT * FROM atendimentos WHERE id = ?');
    $s->execute([$id]);
    $a = $s->fetch();

    if (!$a) {
        flash('erro', 'Atendimento não encontrado.');
    } elseif ($acao === 'salvar') {
        $risco = ($_POST['risco'] ?? '') === '' ? null : (int)$_POST['risco'];
        $pressao = trim((string)($_POST['pressao'] ?? ''));
        $fc    = numero_opcional('fc', 20, 250);
        $temp  = numero_opcional('temperatura', 30, 45, true);
        $spo2  = numero_opcional('spo2', 50, 100);
        $obs   = mb_substr(trim((string)($_POST['observacao'] ?? '')), 0, 300);

        if ($risco !== null && !isset(RISCOS[$risco])) {
            flash('erro', 'Classificação de risco inválida.');
        } elseif ($pressao !== '' && !preg_match('/^\d{2,3}\/\d{2,3}$/', $pressao)) {
            flash('erro', 'Pressão arterial: use o formato 120/80.');
        } elseif ($fc === false || $temp === false || $spo2 === false) {
            flash('erro', 'Confira os sinais vitais: há valor fora do intervalo aceito.');
        } else {
            db()->prepare(
                'UPDATE atendimentos SET risco=?, pressao=?, fc=?, temperatura=?, spo2=?, observacao=?, classificado_por=?
                  WHERE id=?'
            )->execute([$risco, $pressao ?: null, $fc, $temp, $spo2, $obs ?: null, $prof['id'], $id]);
            flash('ok', 'Avaliação salva.');
        }
    } elseif ($acao === 'chamar') {
        $cons = (int)($_POST['consultorio'] ?? 0);
        if ($a['status'] !== 'aguardando') {
            flash('erro', 'Só é possível chamar quem está aguardando.');
        } elseif ($a['risco'] === null) {
            flash('erro', 'Registre a classificação de risco antes de chamar o paciente.');
        } elseif ($cons < 1 || $cons > NUM_CONSULTORIOS) {
            flash('erro', 'Consultório inválido.');
        } else {
            db()->prepare("UPDATE atendimentos SET status='chamado', consultorio=?, chamado_em=? WHERE id=?")
                ->execute([$cons, date('Y-m-d H:i:s'), $id]);
            flash('ok', 'Paciente chamado para o consultório ' . $cons . '.');
        }
    } elseif ($acao === 'concluir') {
        if ($a['status'] !== 'chamado') {
            flash('erro', 'Só é possível concluir quem já foi chamado.');
        } else {
            db()->prepare("UPDATE atendimentos SET status='atendido', atendido_em=? WHERE id=?")
                ->execute([date('Y-m-d H:i:s'), $id]);
            flash('ok', 'Atendimento concluído.');
        }
    }
    header('Location: painel.php');
    exit;
}

$busca_cpf  = trim((string)($_GET['busca_cpf'] ?? ''));
$busca_nome = trim((string)($_GET['busca_nome'] ?? ''));
$busca_nasc = trim((string)($_GET['busca_nasc'] ?? ''));
$busca_mae  = trim((string)($_GET['busca_mae'] ?? ''));
$achados = null;                       // null = ninguém buscou ainda
if ($busca_cpf !== '') {
    $p = buscar_paciente_por_cpf($busca_cpf);
    $achados = $p ? [$p] : [];
} elseif ($busca_nome !== '' || $busca_nasc !== '' || $busca_mae !== '') {
    $achados = buscar_pacientes($busca_nome, $busca_nasc, $busca_mae);
}
$fila    = fila_aguardando();
$chamados = db()->query(
    "SELECT a.*, p.nome, p.codigo_id, p.nascimento FROM atendimentos a JOIN pacientes p ON p.id=a.paciente_id
      WHERE a.status='chamado' ORDER BY a.chamado_em"
)->fetchAll();
$atendidos_hoje = (int)db()->query(
    "SELECT COUNT(*) FROM atendimentos WHERE status='atendido' AND date(atendido_em)=date('now','localtime')"
)->fetchColumn();

/** Desenha o cartão de um atendimento (usado na fila e nos chamados). */
function cartao_atendimento(array $a, ?int $posicao): void
{
    $risco = $a['risco'] ? RISCOS[(int)$a['risco']] : null; ?>
  <details class="cartao paciente"<?= $a['status'] === 'aguardando' && $posicao === 1 ? ' open' : '' ?>>
    <summary>
      <?php if ($posicao !== null): ?><span class="posicao"><?= $posicao ?>º</span><?php endif; ?>
      <strong><?= h($a['nome']) ?></strong>, <?= idade($a['nascimento']) ?> anos
      <?php if ($risco): ?>
        <span class="etiqueta r-<?= h($risco[1]) ?>"><?= h($risco[0]) ?></span>
      <?php else: ?>
        <span class="etiqueta r-nenhum">Sem classificação</span>
      <?php endif; ?>
      <span class="pequeno">chegou às <?= h(date('H:i', strtotime($a['chegada_em']))) ?></span>
    </summary>

    <p><strong>Sintomas relatados:</strong> <?= h($a['sintomas']) ?></p>
    <p class="pequeno">Identificação: <?= h($a['codigo_id']) ?> ·
       <a href="resumo.php?cod=<?= urlencode($a['codigo_id']) ?>">Abrir resumo clínico (exige justificativa)</a></p>

    <form method="post" class="grade-vitais">
      <?= csrf_campo() ?>
      <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
      <label>Classificação de risco
        <select name="risco">
          <option value="">- selecione -</option>
          <?php foreach (RISCOS as $n => [$nome, $cls]): ?>
            <option value="<?= $n ?>"<?= (int)$a['risco'] === $n ? ' selected' : '' ?>><?= h($nome) ?></option>
          <?php endforeach; ?>
        </select></label>
      <label>Pressão (ex.: 120/80)
        <input name="pressao" type="text" maxlength="7" value="<?= h($a['pressao']) ?>"></label>
      <label>FC (bpm)
        <input name="fc" type="text" inputmode="numeric" maxlength="3" value="<?= h((string)$a['fc']) ?>"></label>
      <label>Temp. (°C)
        <input name="temperatura" type="text" inputmode="decimal" maxlength="4" value="<?= h((string)$a['temperatura']) ?>"></label>
      <label>SpO2 (%)
        <input name="spo2" type="text" inputmode="numeric" maxlength="3" value="<?= h((string)$a['spo2']) ?>"></label>
      <label class="largo">Observações da enfermagem
        <input name="observacao" type="text" maxlength="300" value="<?= h($a['observacao']) ?>"></label>
      <div class="acoes largo">
        <button class="botao" type="submit" name="acao" value="salvar">Salvar avaliação</button>
      </div>
    </form>

    <?php if ($a['status'] === 'aguardando'): ?>
      <form method="post" class="acoes">
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
        <label>Consultório
          <select name="consultorio">
            <?php for ($i = 1; $i <= NUM_CONSULTORIOS; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
          </select></label>
        <button class="botao botao-verde" type="submit" name="acao" value="chamar">Chamar paciente</button>
      </form>
    <?php else: ?>
      <form method="post" class="acoes">
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
        <span>Chamado para o consultório <strong><?= (int)$a['consultorio'] ?></strong></span>
        <button class="botao botao-cinza" type="submit" name="acao" value="concluir">Concluir atendimento</button>
      </form>
    <?php endif; ?>
  </details>
<?php }

pagina_inicio('Painel da enfermagem', 'painel');
?>
<h1>Painel da enfermagem <a class="botao botao-cinza botao-pequeno" href="painel.php">Atualizar fila</a></h1>
<p class="subtitulo"><?= h(NOME_UNIDADE) ?> · Olá, <?= h($prof['nome']) ?>.
   Aguardando: <strong><?= count($fila) ?></strong> · Chamados: <strong><?= count($chamados) ?></strong> ·
   Atendidos hoje: <strong><?= $atendidos_hoje ?></strong></p>

<section class="cartao">
  <h2>Identificação de emergência</h2>
  <p class="pequeno">Paciente sem condições de informar o histórico? Escolha o caminho que você tiver. O resumo clínico
     sempre exige login e o motivo do acesso, que fica registrado.</p>

  <h3>1. Pelo CPF (documento encontrado com o paciente, ou informado por acompanhante)</h3>
  <p class="pequeno">É o caminho mais seguro: o CPF é único por pessoa. Dados de demonstração:
     <code>000.000.001-01</code>, <code>000.000.002-02</code> e <code>000.000.003-03</code> (todos fictícios).</p>
  <form method="get" action="painel.php" class="linha-busca">
    <input name="busca_cpf" type="text" inputmode="numeric" maxlength="14" placeholder="000.000.000-00" aria-label="CPF" value="<?= h($busca_cpf) ?>" required>
    <button class="botao" type="submit">Buscar por CPF</button>
  </form>

  <h3>2. Sem documento: nome, data de nascimento e nome da mãe</h3>
  <p class="pequeno">Os três campos são obrigatórios. O nome da mãe separa pessoas com o mesmo nome e a mesma data de nascimento.</p>
  <form method="get" action="painel.php" class="grade-busca">
    <input name="busca_nome" type="text" maxlength="80" placeholder="Parte do nome" aria-label="Parte do nome" value="<?= h($busca_nome) ?>" required>
    <input name="busca_nasc" type="date" aria-label="Data de nascimento" value="<?= h($busca_nasc) ?>" required>
    <input name="busca_mae" type="text" maxlength="80" placeholder="Nome da mãe" aria-label="Nome da mãe" value="<?= h($busca_mae) ?>" required>
    <button class="botao" type="submit">Buscar paciente</button>
  </form>

  <h3>3. Cartão, pulseira ou celular (QR Code), se o paciente tiver</h3>
  <p class="pequeno">Escaneie o QR (abre o resumo após o login) ou digite o código (ex.: <code>SC-1001</code>).</p>
  <form method="get" action="resumo.php" class="linha-busca">
    <input name="cod" type="text" maxlength="10" placeholder="SC-0000" aria-label="Código de identificação" required>
    <button class="botao" type="submit">Abrir resumo clínico</button>
  </form>

  <?php if ($achados !== null): ?>
    <?php if (!$achados): ?>
      <p class="aviso aviso-atencao">Nenhum paciente encontrado com esses dados.</p>
    <?php else: ?>
      <p class="pequeno"><?= count($achados) > 1 ? 'Mais de um resultado: confira com o paciente, acompanhante ou documento.' : 'Resultado:' ?></p>
      <table class="tabela"><thead><tr><th>Paciente</th><th>Nascimento</th><th>Nome da mãe</th><th>CPF</th><th></th></tr></thead><tbody>
      <?php foreach ($achados as $a): ?>
        <tr><td><?= h($a['nome']) ?></td><td><?= h(date('d/m/Y', strtotime($a['nascimento']))) ?></td>
            <td><?= h($a['nome_mae']) ?></td><td>***.***.***-<?= h($a['cpf_final']) ?></td>
            <td><a href="resumo.php?cod=<?= urlencode($a['codigo_id']) ?>">Abrir resumo (exige justificativa)</a></td></tr>
      <?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php if ($chamados): ?>
  <h2>Chamados</h2>
  <?php foreach ($chamados as $a) { cartao_atendimento($a, null); } ?>
<?php endif; ?>

<h2>Fila de espera</h2>
<p class="pequeno">Ordem: classificação de risco (mais urgente primeiro) e, em seguida, hora de chegada.
   A decisão clínica é sempre do profissional; o sistema apenas organiza as informações.</p>
<?php if (!$fila): ?>
  <div class="cartao vazio">Ninguém aguardando no momento. Abra a <a href="triagem.php">pré-triagem</a>
  (em outro aparelho ou aba) para simular um paciente chegando.</div>
<?php endif; ?>
<?php foreach ($fila as $i => $a) { cartao_atendimento($a, $i + 1); } ?>
<?php pagina_fim();
