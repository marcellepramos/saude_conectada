<?php
/**
 * ESTRUTURA DO BANCO (as 4 tabelas) E DADOS FICTÍCIOS INICIAIS
 *
 *  pacientes      -> dados clínicos declarados (TODOS FICTÍCIOS)
 *  atendimentos   -> cada chegada à UPA: sintomas, sinais vitais, risco, status
 *  profissionais  -> login da equipe (a senha é guardada só como hash)
 *  auditoria      -> quem abriu o resumo clínico de quem, quando e por quê
 *  tentativas     -> controle de erros de senha (limite de tentativas)
 */

function criar_tabelas(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS pacientes (
            id                 INTEGER PRIMARY KEY AUTOINCREMENT,
            codigo_id          TEXT NOT NULL UNIQUE,      -- identificador do cartão/QR de emergência
            nome               TEXT NOT NULL,
            nascimento         TEXT NOT NULL,
            nome_mae           TEXT NOT NULL DEFAULT '',   -- desempata homônimos (usado nos cadastros do SUS)
            cpf_hash           TEXT,                       -- CPF guardado só como hash (HMAC), nunca em texto
            cpf_final          TEXT,                       -- 2 últimos dígitos, só para conferência visual
            alergias           TEXT NOT NULL DEFAULT '',
            condicoes          TEXT NOT NULL DEFAULT '',
            medicamentos       TEXT NOT NULL DEFAULT '',
            contato_emergencia TEXT NOT NULL DEFAULT '',
            origem             TEXT NOT NULL,             -- de onde veio a informação
            atualizado_em      TEXT NOT NULL
        );

        CREATE UNIQUE INDEX IF NOT EXISTS idx_pac_cpf ON pacientes(cpf_hash);

        CREATE TABLE IF NOT EXISTS atendimentos (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            paciente_id    INTEGER NOT NULL REFERENCES pacientes(id),
            codigo_fila    TEXT NOT NULL UNIQUE,          -- código que o paciente usa para acompanhar
            sintomas       TEXT NOT NULL,
            chegada_em     TEXT NOT NULL,
            status         TEXT NOT NULL DEFAULT 'aguardando'
                           CHECK (status IN ('aguardando','chamado','atendido')),
            risco          INTEGER CHECK (risco BETWEEN 1 AND 5),  -- decidido pelo profissional
            pressao        TEXT,
            fc             INTEGER,
            temperatura    REAL,
            spo2           INTEGER,
            observacao     TEXT,
            consultorio    INTEGER,
            classificado_por INTEGER REFERENCES profissionais(id),
            chamado_em     TEXT,
            atendido_em    TEXT
        );
        CREATE INDEX IF NOT EXISTS idx_atend_status ON atendimentos(status);

        CREATE TABLE IF NOT EXISTS profissionais (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            usuario    TEXT NOT NULL UNIQUE,
            nome       TEXT NOT NULL,
            senha_hash TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS auditoria (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            profissional_id INTEGER NOT NULL REFERENCES profissionais(id),
            paciente_id    INTEGER NOT NULL REFERENCES pacientes(id),
            justificativa  TEXT NOT NULL,
            acesso_em      TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS tentativas (
            chave         TEXT PRIMARY KEY,
            qtd           INTEGER NOT NULL DEFAULT 0,
            bloqueado_ate INTEGER NOT NULL DEFAULT 0
        );
    ");
}

/**
 * Pacientes 100% inventados, para demonstrar o resumo de emergência.
 * Os CPFs abaixo são FICTÍCIOS e matematicamente inválidos (não existem de verdade).
 */
function pacientes_demo(): array
{
    return [
        ['SC-1001', 'Maria Exemplo da Silva', '1958-03-14', 'Joana Exemplo da Silva', '00000000101',
         'Dipirona (reação cutânea, declarada)', 'Hipertensão arterial; diabetes tipo 2',
         'Losartana (uso contínuo); metformina (uso contínuo)',
         'Paulo Exemplo (filho) - (00) 00000-0001', 'Registro de atendimento anterior na UPA Modelo A (fictícia)'],
        ['SC-1002', 'João Teste Pereira', '1990-11-02', 'Rita Teste Pereira', '00000000202',
         'Nenhuma alergia conhecida', 'Asma', 'Bombinha de resgate, se necessário',
         'Carla Teste (esposa) - (00) 00000-0002', 'Declarado pelo paciente na pré-triagem'],
        ['SC-1003', 'Ana Fictícia Lima', '1975-07-30', 'Lúcia Fictícia Lima', '00000000303',
         'Penicilina (declarada)', 'Nenhuma condição informada', 'Nenhum medicamento de uso contínuo informado',
         'Beatriz Lima (irmã) - (00) 00000-0003', 'Registro de atendimento anterior no Hospital Modelo (fictício)'],
    ];
}

function semear_pacientes(PDO $pdo): void
{
    $agora = date('Y-m-d H:i:s');
    $ins = $pdo->prepare(
        'INSERT OR IGNORE INTO pacientes
         (codigo_id, nome, nascimento, nome_mae, cpf_hash, cpf_final, alergias, condicoes, medicamentos,
          contato_emergencia, origem, atualizado_em)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    foreach (pacientes_demo() as [$cod, $nome, $nasc, $mae, $cpf, $alerg, $cond, $med, $contato, $origem]) {
        $ins->execute([$cod, $nome, $nasc, $mae, cpf_hash($cpf), substr($cpf, -2), $alerg, $cond, $med, $contato, $origem, $agora]);
    }
}

/**
 * Atualiza um banco criado numa versão anterior (adiciona as colunas novas
 * e dá CPF/nome da mãe aos pacientes de demonstração). Seguro rodar várias vezes.
 */
function migrar_banco(PDO $pdo): void
{
    static $feito = false;
    if ($feito) {
        return;
    }
    $feito = true;
    $cols = array_column($pdo->query('PRAGMA table_info(pacientes)')->fetchAll(), 'name');
    if (!$cols) {
        return;   // tabela ainda não existe (antes da instalação)
    }
    if (!in_array('nome_mae', $cols, true)) {
        $pdo->exec("ALTER TABLE pacientes ADD COLUMN nome_mae TEXT NOT NULL DEFAULT ''");
    }
    if (!in_array('cpf_hash', $cols, true)) {
        $pdo->exec('ALTER TABLE pacientes ADD COLUMN cpf_hash TEXT');
    }
    if (!in_array('cpf_final', $cols, true)) {
        $pdo->exec('ALTER TABLE pacientes ADD COLUMN cpf_final TEXT');
    }
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_pac_cpf ON pacientes(cpf_hash)');

    $falta = (int)$pdo->query("SELECT COUNT(*) FROM pacientes WHERE codigo_id IN ('SC-1001','SC-1002','SC-1003') AND cpf_hash IS NULL")->fetchColumn();
    if ($falta > 0) {
        $up = $pdo->prepare('UPDATE pacientes SET nome_mae = ?, cpf_hash = ?, cpf_final = ? WHERE codigo_id = ? AND cpf_hash IS NULL');
        foreach (pacientes_demo() as [$cod, , , $mae, $cpf]) {
            $up->execute([$mae, cpf_hash($cpf), substr($cpf, -2), $cod]);
        }
    }
}
