<?php
/**
 * REGRAS DO NEGÓCIO (sem HTML aqui: só lógica, fácil de testar)
 */
require_once __DIR__ . '/db.php';

/** Níveis de risco. Quem decide é SEMPRE o profissional; o sistema só guarda. */
const RISCOS = [
    1 => ['Vermelho', 'vermelho'],
    2 => ['Laranja',  'laranja'],
    3 => ['Amarelo',  'amarelo'],
    4 => ['Verde',    'verde'],
    5 => ['Azul',     'azul'],
];

const ALFABETO_CODIGO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // sem 0/O, 1/I/L (evita confusão)

function gerar_codigo(int $tamanho = 8): string
{
    $c = '';
    $max = strlen(ALFABETO_CODIGO) - 1;
    for ($i = 0; $i < $tamanho; $i++) {
        $c .= ALFABETO_CODIGO[random_int(0, $max)];
    }
    return $c;
}

/* ------------------------------------------------------------------ */
/* IDENTIFICAÇÃO DO PACIENTE (CPF)                                     */
/* ------------------------------------------------------------------ */

function cpf_limpar(string $s): string
{
    return preg_replace('/\D/', '', $s) ?? '';
}

/** Confere os dois dígitos verificadores do CPF (cálculo oficial). */
function cpf_checksum_valido(string $c): bool
{
    if (strlen($c) !== 11 || preg_match('/^(\d)\1{10}$/', $c)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int)$c[$i] * (($t + 1) - $i);
        }
        if ((int)$c[$t] !== ((10 * $soma) % 11) % 10) {
            return false;
        }
    }
    return true;
}

/** Segredo do servidor usado no hash do CPF (criado sozinho, fica na pasta privada dados/). */
function pepper(): string
{
    $arq = dirname(DB_PATH) . '/pepper.key';
    if (!file_exists($arq)) {
        file_put_contents($arq, bin2hex(random_bytes(32)));
        @chmod($arq, 0600);
    }
    return trim((string)file_get_contents($arq));
}

/** CPF vira um código irreversível (HMAC-SHA256): dá para buscar, mas não dá para ler o CPF no banco. */
function cpf_hash(string $cpf_limpo): string
{
    return hash_hmac('sha256', $cpf_limpo, pepper());
}

function buscar_paciente_por_cpf(string $cpf): ?array
{
    $c = cpf_limpar($cpf);
    if (strlen($c) !== 11) {
        return null;
    }
    $s = db()->prepare('SELECT * FROM pacientes WHERE cpf_hash = ?');
    $s->execute([cpf_hash($c)]);
    return $s->fetch() ?: null;
}

/* ------------------------------------------------------------------ */
/* FILA                                                                */
/* ------------------------------------------------------------------ */

/**
 * Quem espera, na ordem certa:
 *  1º risco (1 = mais urgente), 2º hora de chegada.
 *  Quem ainda não foi classificado vem depois dos classificados.
 */
function fila_aguardando(): array
{
    return db()->query(
        "SELECT a.*, p.nome, p.codigo_id, p.nascimento
           FROM atendimentos a
           JOIN pacientes p ON p.id = a.paciente_id
          WHERE a.status = 'aguardando'
          ORDER BY CASE WHEN a.risco IS NULL THEN 99 ELSE a.risco END, a.chegada_em, a.id"
    )->fetchAll();
}

/** Posição (1, 2, 3...) de um código na fila, ou null se não estiver aguardando. */
function posicao_na_fila(string $codigo_fila): ?int
{
    foreach (fila_aguardando() as $i => $linha) {
        if ($linha['codigo_fila'] === $codigo_fila) {
            return $i + 1;
        }
    }
    return null;
}

function criar_atendimento(array $d): array
{
    $pdo = db();
    $agora = date('Y-m-d H:i:s');
    $pdo->beginTransaction();
    try {
        // O mesmo CPF = a mesma pessoa. Se já existe cadastro, ele é PRESERVADO
        // (atualizar dados clínicos exigiria confirmação de um profissional).
        $achado = $pdo->prepare('SELECT id, codigo_id FROM pacientes WHERE cpf_hash = ?');
        $achado->execute([cpf_hash($d['cpf'])]);
        $existente = $achado->fetch();

        if ($existente) {
            $paciente_id = (int)$existente['id'];
            $codigo_id   = $existente['codigo_id'];
        } else {
            // código de identificação único (ex.: SC-4821)
            do {
                $codigo_id = 'SC-' . random_int(2000, 9999);
                $existe = $pdo->prepare('SELECT 1 FROM pacientes WHERE codigo_id = ?');
                $existe->execute([$codigo_id]);
            } while ($existe->fetchColumn());

            $pdo->prepare(
                'INSERT INTO pacientes
                 (codigo_id, nome, nascimento, nome_mae, cpf_hash, cpf_final, alergias, condicoes, medicamentos,
                  contato_emergencia, origem, atualizado_em)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $codigo_id, $d['nome'], $d['nascimento'], $d['nome_mae'], cpf_hash($d['cpf']), substr($d['cpf'], -2),
                $d['alergias'], $d['condicoes'], $d['medicamentos'], $d['contato'],
                'Declarado pelo paciente na pré-triagem (não confirmado)', $agora,
            ]);
            $paciente_id = (int)$pdo->lastInsertId();
        }

        // código de acompanhamento da fila (difícil de adivinhar)
        do {
            $codigo_fila = gerar_codigo(8);
            $existe = $pdo->prepare('SELECT 1 FROM atendimentos WHERE codigo_fila = ?');
            $existe->execute([$codigo_fila]);
        } while ($existe->fetchColumn());

        $pdo->prepare(
            'INSERT INTO atendimentos (paciente_id, codigo_fila, sintomas, chegada_em) VALUES (?,?,?,?)'
        )->execute([$paciente_id, $codigo_fila, $d['sintomas'], $agora]);

        $pdo->commit();
        return ['codigo_fila' => $codigo_fila, 'codigo_id' => $codigo_id];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/* ------------------------------------------------------------------ */
/* LOGIN COM LIMITE DE TENTATIVAS                                      */
/* ------------------------------------------------------------------ */

// Hash falso, usado quando o usuário não existe: assim o tempo de resposta
// é parecido com o de um usuário real e ninguém descobre quais usuários existem.
const HASH_FALSO = '$2y$10$37IHymC8O6M3KxXl3zttU.H7VnRn.tSzMwOoSkyHRGptoaFCxN4ty';

/**
 * Confere usuário e senha.
 * Devolve ['ok'=>bool, 'mensagem'=>string, 'profissional'=>?array]
 */
function verificar_login(string $usuario, string $senha, ?int $agora = null): array
{
    $pdo   = db();
    $agora = $agora ?? time();
    $chave = substr(mb_strtolower(trim($usuario)), 0, 50);

    // 1) já está bloqueado?
    $t = $pdo->prepare('SELECT qtd, bloqueado_ate FROM tentativas WHERE chave = ?');
    $t->execute([$chave]);
    $reg = $t->fetch();
    if ($reg && (int)$reg['bloqueado_ate'] > $agora) {
        $min = (int)ceil(((int)$reg['bloqueado_ate'] - $agora) / 60);
        return ['ok' => false, 'profissional' => null,
                'mensagem' => "Muitas tentativas erradas. Tente novamente em cerca de {$min} minuto(s)."];
    }

    // 2) confere a senha
    $p = $pdo->prepare('SELECT * FROM profissionais WHERE usuario = ?');
    $p->execute([$chave]);
    $prof = $p->fetch();
    $senha_ok = password_verify($senha, $prof['senha_hash'] ?? HASH_FALSO) && $prof;

    if ($senha_ok) {
        $pdo->prepare('DELETE FROM tentativas WHERE chave = ?')->execute([$chave]);
        return ['ok' => true, 'mensagem' => '', 'profissional' => $prof];
    }

    // 3) errou: soma uma tentativa; se chegou ao limite, bloqueia
    $qtd = ($reg ? (int)$reg['qtd'] : 0) + 1;
    $bloqueado_ate = 0;
    if ($qtd >= MAX_TENTATIVAS) {
        $bloqueado_ate = $agora + BLOQUEIO_MINUTOS * 60;
        $qtd = 0;
    }
    $pdo->prepare(
        'INSERT INTO tentativas (chave, qtd, bloqueado_ate) VALUES (?,?,?)
         ON CONFLICT(chave) DO UPDATE SET qtd = excluded.qtd, bloqueado_ate = excluded.bloqueado_ate'
    )->execute([$chave, $qtd, $bloqueado_ate]);

    return ['ok' => false, 'profissional' => null, 'mensagem' => 'Usuário ou senha inválidos.'];
}

/* ------------------------------------------------------------------ */
/* AUDITORIA                                                           */
/* ------------------------------------------------------------------ */

function registrar_acesso(int $profissional_id, int $paciente_id, string $justificativa): void
{
    db()->prepare(
        'INSERT INTO auditoria (profissional_id, paciente_id, justificativa, acesso_em) VALUES (?,?,?,?)'
    )->execute([$profissional_id, $paciente_id, $justificativa, date('Y-m-d H:i:s')]);
}

function ultimos_acessos(int $paciente_id, int $limite = 5): array
{
    $s = db()->prepare(
        'SELECT a.acesso_em, a.justificativa, pr.nome AS profissional
           FROM auditoria a JOIN profissionais pr ON pr.id = a.profissional_id
          WHERE a.paciente_id = ? ORDER BY a.id DESC LIMIT ' . (int)$limite
    );
    $s->execute([$paciente_id]);
    return $s->fetchAll();
}

function buscar_paciente_por_codigo(string $codigo_id): ?array
{
    $s = db()->prepare('SELECT * FROM pacientes WHERE codigo_id = ?');
    $s->execute([strtoupper(trim($codigo_id))]);
    return $s->fetch() ?: null;
}

/** Minúsculas e sem acentos ("Lúcia" e "LUCIA" viram "lucia"): numa emergência ninguém digita acento direito. */
function normalizar_texto(string $t): string
{
    $de   = ['á','à','â','ã','ä','é','è','ê','ë','í','ì','î','ï','ó','ò','ô','õ','ö','ú','ù','û','ü','ç','ñ',
             'Á','À','Â','Ã','Ä','É','È','Ê','Ë','Í','Ì','Î','Ï','Ó','Ò','Ô','Õ','Ö','Ú','Ù','Û','Ü','Ç','Ñ'];
    $para = ['a','a','a','a','a','e','e','e','e','i','i','i','i','o','o','o','o','o','u','u','u','u','c','n',
             'a','a','a','a','a','e','e','e','e','i','i','i','i','o','o','o','o','o','u','u','u','u','c','n'];
    return mb_strtolower(str_replace($de, $para, trim($t)));
}

/**
 * Busca SEM documento e SEM cartão: exige os três dados que os cadastros do SUS
 * usam para separar homônimos: nome, data de nascimento e nome da mãe.
 * Devolve no máximo 10 resultados (o profissional confere pessoalmente).
 */
function buscar_pacientes(string $nome_parte, string $nascimento, string $nome_mae): array
{
    $nome_parte = trim($nome_parte);
    $nome_mae   = trim($nome_mae);
    if (mb_strlen($nome_parte) < 3 || mb_strlen($nome_mae) < 3 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $nascimento)) {
        return [];
    }
    $s = db()->prepare('SELECT id, codigo_id, nome, nascimento, nome_mae, cpf_final FROM pacientes WHERE nascimento = ? ORDER BY nome LIMIT 50');
    $s->execute([$nascimento]);
    $achados = [];
    foreach ($s->fetchAll() as $p) {
        if (str_contains(normalizar_texto($p['nome']), normalizar_texto($nome_parte))
            && str_contains(normalizar_texto($p['nome_mae']), normalizar_texto($nome_mae))) {
            $achados[] = $p;
        }
    }
    return array_slice($achados, 0, 10);
}

function idade(string $nascimento): int
{
    return (new DateTime($nascimento))->diff(new DateTime('today'))->y;
}
