<?php
/**
 * TELA 1 - PRÉ-TRIAGEM DO PACIENTE (aberta pelo QR Code da unidade)
 * Fluxo: preencher -> confirmar que os dados são fictícios -> receber um código
 * e acompanhar a posição na fila.
 */
require_once __DIR__ . '/app/layout.php';
iniciar_sessao();

$erros = [];
$v = ['nome' => '', 'nascimento' => '', 'nome_mae' => '', 'cpf' => '', 'sintomas' => '', 'alergias' => '', 'condicoes' => '',
      'medicamentos' => '', 'contato' => '', 'ficticio' => ''];

/** Lê um campo de texto, tira espaços e limita o tamanho. */
function campo(string $nome, int $max): string
{
    return mb_substr(trim((string)($_POST[$nome] ?? '')), 0, $max);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $v = [
        'nome'         => campo('nome', 80),
        'nascimento'   => campo('nascimento', 10),
        'nome_mae'     => campo('nome_mae', 80),
        'cpf'          => campo('cpf', 14),
        'sintomas'     => campo('sintomas', 500),
        'alergias'     => campo('alergias', 300),
        'condicoes'    => campo('condicoes', 300),
        'medicamentos' => campo('medicamentos', 300),
        'contato'      => campo('contato', 120),
        'ficticio'     => isset($_POST['ficticio']) ? '1' : '',
    ];

    // --- validações ---
    if (mb_strlen($v['nome']) < 3) {
        $erros[] = 'Informe um nome (fictício) com pelo menos 3 letras.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $v['nascimento']);
    if (!$d || $d->format('Y-m-d') !== $v['nascimento'] || $d > new DateTime('today') || $d < new DateTime('1900-01-01')) {
        $erros[] = 'Informe uma data de nascimento válida.';
    }
    if (mb_strlen($v['nome_mae']) < 3) {
        $erros[] = 'Informe o nome da mãe (fictício): ele ajuda a diferenciar pessoas com o mesmo nome.';
    }
    $cpf_limpo = cpf_limpar($v['cpf']);
    if (strlen($cpf_limpo) !== 11) {
        $erros[] = 'Informe um CPF fictício com 11 dígitos (exemplo: 111.111.111-11).';
    } elseif (cpf_checksum_valido($cpf_limpo)) {
        // PROTEÇÃO DO MODO DEMONSTRAÇÃO: CPFs reais têm dígitos verificadores válidos.
        // Recusamos esses, para ninguém digitar um CPF verdadeiro por engano.
        $erros[] = 'Modo demonstração: este CPF parece real (dígitos verificadores válidos). Use um CPF inventado, como 111.111.111-11.';
    }
    if (mb_strlen($v['sintomas']) < 3) {
        $erros[] = 'Descreva brevemente os sintomas ou o motivo da visita.';
    }
    if ($v['ficticio'] !== '1') {
        $erros[] = 'Confirme que está usando apenas dados fictícios.';
    }
    // freio simples contra envios repetidos em sequência
    if (!$erros && time() - ($_SESSION['ultima_triagem'] ?? 0) < 15) {
        $erros[] = 'Aguarde alguns segundos antes de enviar outra pré-triagem.';
    }

    if (!$erros) {
        $r = criar_atendimento([
            'nome' => $v['nome'], 'nascimento' => $v['nascimento'], 'sintomas' => $v['sintomas'],
            'nome_mae' => $v['nome_mae'], 'cpf' => $cpf_limpo,
            'alergias' => $v['alergias'] ?: 'Não informado', 'condicoes' => $v['condicoes'] ?: 'Não informado',
            'medicamentos' => $v['medicamentos'] ?: 'Não informado', 'contato' => $v['contato'] ?: 'Não informado',
        ]);
        $_SESSION['ultima_triagem'] = time();
        header('Location: fila.php?c=' . urlencode($r['codigo_fila']) . '&novo=1');
        exit;
    }
}

pagina_inicio('Pré-triagem', 'paciente');
?>
<?= informativos_html() ?>

<h1>Pré-triagem do paciente</h1>
<p class="subtitulo">Unidade: <strong><?= h(NOME_UNIDADE) ?></strong>. Preencha antes de ser chamado: isso agiliza o acolhimento.</p>

<div class="aviso aviso-atencao">
  <strong>Atenção:</strong> este é um protótipo. Use <strong>somente dados fictícios</strong>
  (nome, data e informações de saúde inventados). Se você está passando mal de verdade, procure
  atendimento presencial ou ligue <strong>192 (SAMU)</strong>. Este formulário não faz diagnóstico
  nem substitui um profissional de saúde.
</div>

<?php if ($erros): ?>
  <div class="aviso aviso-erro" role="alert"><ul>
    <?php foreach ($erros as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>

<form method="post" class="cartao formulario" novalidate>
  <?= csrf_campo() ?>

  <label for="nome">Nome (fictício)</label>
  <input id="nome" name="nome" type="text" maxlength="80" required value="<?= h($v['nome']) ?>">

  <label for="nascimento">Data de nascimento (fictícia)</label>
  <input id="nascimento" name="nascimento" type="date" required value="<?= h($v['nascimento']) ?>">

  <label for="nome_mae">Nome da mãe (fictício)</label>
  <input id="nome_mae" name="nome_mae" type="text" maxlength="80" required value="<?= h($v['nome_mae']) ?>">

  <label for="cpf">CPF (fictício)</label>
  <input id="cpf" name="cpf" type="text" inputmode="numeric" maxlength="14" required placeholder="111.111.111-11" value="<?= h($v['cpf']) ?>">
  <p class="pequeno">Ele identifica você de forma única, mesmo se alguém tiver o mesmo nome. Aqui, use um número inventado
     (CPFs reais são recusados). O sistema guarda apenas um código irreversível do CPF, não o número.</p>

  <label for="sintomas">Motivo da visita / sintomas</label>
  <textarea id="sintomas" name="sintomas" rows="3" maxlength="500" required><?= h($v['sintomas']) ?></textarea>

  <label for="alergias">Alergias conhecidas</label>
  <input id="alergias" name="alergias" type="text" maxlength="300" value="<?= h($v['alergias']) ?>">

  <label for="condicoes">Doenças ou condições já diagnosticadas</label>
  <input id="condicoes" name="condicoes" type="text" maxlength="300" value="<?= h($v['condicoes']) ?>">

  <label for="medicamentos">Medicamentos de uso contínuo</label>
  <input id="medicamentos" name="medicamentos" type="text" maxlength="300" value="<?= h($v['medicamentos']) ?>">

  <label for="contato">Contato de emergência (nome e telefone fictícios)</label>
  <input id="contato" name="contato" type="text" maxlength="120" value="<?= h($v['contato']) ?>">

  <label class="check">
    <input type="checkbox" name="ficticio" value="1"<?= $v['ficticio'] === '1' ? ' checked' : '' ?>>
    <span>Declaro que estou usando <strong>apenas dados fictícios</strong>.</span>
  </label>

  <button type="submit" class="botao">Enviar pré-triagem</button>
</form>
<?php pagina_fim();
