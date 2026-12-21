<?php
/**
 * TESTES AUTOMÁTICOS DAS REGRAS PRINCIPAIS
 * Como rodar (no seu computador, com PHP instalado):   php tests/run.php
 * Usa um banco temporário: não mexe no banco de verdade.
 */
define('DB_PATH', sys_get_temp_dir() . '/saude_teste_' . getmypid() . '.sqlite');
@unlink(DB_PATH);

require_once __DIR__ . '/../app/regras.php';
require_once __DIR__ . '/../app/schema.php';

$ok = 0; $falhas = 0;
function teste(string $nome, bool $condicao): void
{
    global $ok, $falhas;
    if ($condicao) { $ok++; echo "  [ok]    $nome\n"; }
    else           { $falhas++; echo "  [FALHA] $nome\n"; }
}

$pdo = db();
criar_tabelas($pdo);
semear_pacientes($pdo);
$pdo->prepare('INSERT INTO profissionais (usuario, nome, senha_hash) VALUES (?,?,?)')
    ->execute(['enfermagem', 'Prof Teste', password_hash('SenhaCorreta123', PASSWORD_DEFAULT)]);
$prof_id = (int)$pdo->lastInsertId();

function novo(string $nome, string $sintomas = 'dor de cabeça', ?string $cpf = null): array
{
    static $n = 0; $n++;
    return criar_atendimento(['nome' => $nome, 'nascimento' => '2000-01-01', 'sintomas' => $sintomas,
        'nome_mae' => 'Mãe de ' . $nome, 'cpf' => $cpf ?? sprintf('9%010d', $n),
        'alergias' => 'Não informado', 'condicoes' => 'Não informado',
        'medicamentos' => 'Não informado', 'contato' => 'Não informado']);
}
function classificar(string $codigo_fila, ?int $risco): void
{
    db()->prepare('UPDATE atendimentos SET risco = ? WHERE codigo_fila = ?')->execute([$risco, $codigo_fila]);
}

echo "\nFILA\n";
$a = novo('Fictícia A'); usleep(1100000);
$b = novo('Fictícia B'); usleep(1100000);
$c = novo('Fictícia C');
teste('sem classificação, a ordem é a de chegada', posicao_na_fila($a['codigo_fila']) === 1
    && posicao_na_fila($b['codigo_fila']) === 2 && posicao_na_fila($c['codigo_fila']) === 3);
classificar($c['codigo_fila'], 1);   // C vermelho
classificar($a['codigo_fila'], 4);   // A verde
teste('risco mais urgente passa na frente', posicao_na_fila($c['codigo_fila']) === 1);
teste('classificados vêm antes de quem ainda não foi classificado', posicao_na_fila($a['codigo_fila']) === 2
    && posicao_na_fila($b['codigo_fila']) === 3);
classificar($b['codigo_fila'], 4);   // B verde, mesmo risco de A
teste('no mesmo risco, vale a hora de chegada', posicao_na_fila($a['codigo_fila']) === 2
    && posicao_na_fila($b['codigo_fila']) === 3);
db()->prepare("UPDATE atendimentos SET status='chamado' WHERE codigo_fila=?")->execute([$c['codigo_fila']]);
teste('quem foi chamado sai da fila', posicao_na_fila($c['codigo_fila']) === null);
teste('código de acompanhamento tem 8 caracteres do alfabeto seguro',
    preg_match('/^[A-Z2-9]{8}$/', $a['codigo_fila']) === 1);

echo "\nLOGIN E LIMITE DE TENTATIVAS\n";
$t0 = 1_800_000_000;
teste('senha correta entra', verificar_login('enfermagem', 'SenhaCorreta123', $t0)['ok'] === true);
for ($i = 1; $i <= MAX_TENTATIVAS - 1; $i++) {
    $r = verificar_login('enfermagem', 'errada' . $i, $t0 + $i);
}
teste('erros abaixo do limite ainda mostram mensagem genérica', $r['ok'] === false && str_contains($r['mensagem'], 'inválidos'));
$r = verificar_login('enfermagem', 'errada-final', $t0 + 10);   // atinge o limite
$r2 = verificar_login('enfermagem', 'SenhaCorreta123', $t0 + 20); // mesmo com a senha certa
teste('no limite de tentativas, bloqueia mesmo com a senha correta',
    $r2['ok'] === false && str_contains($r2['mensagem'], 'Muitas tentativas'));
$r3 = verificar_login('enfermagem', 'SenhaCorreta123', $t0 + BLOQUEIO_MINUTOS * 60 + 60);
teste('depois do tempo de bloqueio, volta a funcionar', $r3['ok'] === true);
teste('usuário inexistente recebe a mesma mensagem genérica',
    verificar_login('naoexiste', 'x', $t0)['mensagem'] === 'Usuário ou senha inválidos.');
teste('senha não é guardada em texto puro', !str_contains(
    (string)$pdo->query('SELECT senha_hash FROM profissionais')->fetchColumn(), 'SenhaCorreta123'));

echo "\nAUDITORIA E PRIVACIDADE\n";
$pac = buscar_paciente_por_codigo('sc-1001');
teste('busca por código de identificação funciona (sem diferenciar maiúsculas)', $pac && $pac['codigo_id'] === 'SC-1001');
teste('código inexistente retorna nada', buscar_paciente_por_codigo('SC-0000') === null);
registrar_acesso($prof_id, (int)$pac['id'], 'Paciente inconsciente ou sem condições de informar');
$ac = ultimos_acessos((int)$pac['id']);
teste('acesso ao resumo fica registrado na auditoria', count($ac) === 1 && $ac[0]['profissional'] === 'Prof Teste');
teste('código de acompanhamento da fila é diferente do código de identificação',
    $a['codigo_fila'] !== $a['codigo_id']);

echo "\nCPF E IDENTIFICAÇÃO ÚNICA\n";
teste('CPF de exemplo com dígitos verificadores corretos é reconhecido como válido', cpf_checksum_valido('52998224725'));
teste('CPF fictício (inválido) é reconhecido como inválido', !cpf_checksum_valido('11111111111') && !cpf_checksum_valido('00000000101'));
teste('CPFs de demonstração do projeto são todos inválidos (não existem de verdade)',
    !cpf_checksum_valido('00000000101') && !cpf_checksum_valido('00000000202') && !cpf_checksum_valido('00000000303'));
teste('limpeza aceita pontos e traço', cpf_limpar('000.000.001-01') === '00000000101');
$p = buscar_paciente_por_cpf('000.000.001-01');
teste('busca por CPF (com máscara) acha o paciente certo', $p && $p['codigo_id'] === 'SC-1001');
teste('CPF inexistente não acha ninguém', buscar_paciente_por_cpf('111.111.111-11') === null);
teste('CPF incompleto não busca', buscar_paciente_por_cpf('123') === null);
$cru = (string)$pdo->query("SELECT group_concat(cpf_hash || cpf_final) FROM pacientes")->fetchColumn();
teste('CPF não fica gravado em texto no banco', !str_contains($cru, '00000000101') && !str_contains($cru, '000.000.001'));
teste('banco guarda só os 2 últimos dígitos para conferência', $p['cpf_final'] === '01');
$r1 = novo('Pessoa Repetida', 'dor', '22222222222'); $r2 = novo('Pessoa Repetida Outra Vez', 'tontura', '22222222222');
teste('mesmo CPF = mesma pessoa (reaproveita o cadastro)', $r1['codigo_id'] === $r2['codigo_id']);
teste('mas cada visita gera um novo atendimento e um novo código de fila', $r1['codigo_fila'] !== $r2['codigo_fila']);
teste('CPFs diferentes viram pacientes diferentes', novo('X')['codigo_id'] !== novo('Y')['codigo_id']);

echo "\nBUSCA SEM DOCUMENTO (nome + nascimento + nome da mãe)\n";
teste('acha com os três dados', count(buscar_pacientes('maria', '1958-03-14', 'joana')) === 1);
teste('ignora acentos e maiúsculas (Lúcia = LUCIA, Fictícia = ficticia)', count(buscar_pacientes('ANA FICTICIA', '1975-07-30', 'lucia')) === 1);
teste('data errada não acha', buscar_pacientes('maria', '1958-03-15', 'joana') === []);
teste('nome da mãe errado não acha', buscar_pacientes('maria', '1958-03-14', 'rita') === []);
teste('sem nome da mãe, não busca', buscar_pacientes('maria', '1958-03-14', '') === []);
teste('nome muito curto não busca', buscar_pacientes('ma', '1958-03-14', 'joana') === []);
// homônimos: mesmo nome e mesma data, mães diferentes
foreach ([['33333333333', 'Beatriz Silva Homonima', 'Carla Alves'], ['44444444444', 'Beatriz Silva Homonima', 'Denise Prado']] as [$c, $n, $m]) {
    criar_atendimento(['nome' => $n, 'nascimento' => '1985-05-05', 'sintomas' => 'x', 'nome_mae' => $m, 'cpf' => $c,
        'alergias' => '-', 'condicoes' => '-', 'medicamentos' => '-', 'contato' => '-']);
}
teste('homônimos com mesma data: nome da mãe separa as duas pessoas',
    count(buscar_pacientes('Beatriz Silva', '1985-05-05', 'Carla')) === 1
    && count(buscar_pacientes('Beatriz Silva', '1985-05-05', 'Denise')) === 1);

echo "\nResultado: $ok ok, $falhas falha(s)\n";
@unlink(DB_PATH);
exit($falhas ? 1 : 0);
