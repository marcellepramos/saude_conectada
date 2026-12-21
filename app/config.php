<?php
/**
 * CONFIGURAÇÕES GERAIS DO PROJETO
 * Tudo que pode mudar fica aqui, num lugar só.
 * Este arquivo NÃO tem senhas nem chaves: o projeto é público no GitHub.
 */

date_default_timezone_set('America/Sao_Paulo');

// Onde fica o banco de dados (um único arquivo SQLite).
// Os testes automáticos definem DB_PATH antes, para usar um banco temporário.
if (!defined('DB_PATH')) {
    define('DB_PATH', __DIR__ . '/../dados/banco.sqlite');
}

const NOME_UNIDADE      = 'UPA Modelo (fictícia)';
const MAX_TENTATIVAS    = 5;     // erros de senha permitidos...
const BLOQUEIO_MINUTOS  = 15;    // ...antes de bloquear por este tempo
const SESSAO_MINUTOS    = 30;    // inatividade máxima do profissional logado
const NUM_CONSULTORIOS  = 4;
