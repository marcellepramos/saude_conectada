<?php
/**
 * CONEXÃO COM O BANCO DE DADOS
 * db() devolve sempre a mesma conexão (PDO) com o arquivo SQLite.
 * Usamos "prepared statements" em todo o projeto: os dados do usuário
 * nunca são colados dentro do SQL, o que bloqueia ataques de SQL Injection.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/schema.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        migrar_banco($pdo);   // atualiza bancos de versões anteriores
    }
    return $pdo;
}
