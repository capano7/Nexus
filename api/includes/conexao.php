<?php
declare(strict_types=1);

/**
 * Conexão única com o banco. Em TODA página, troque o bloco de
 * "$pdo = new PDO(...)" por:   require_once __DIR__ . '/includes/seguranca.php';
 * e use a função pdo() (ou $pdo = pdo();).
 */
const DB_HOST   = 'localhost';
const DB_NAME   = 'criar_conta';
const DB_USER   = 'root';
const DB_PASS   = '';
const APP_DEBUG = false;   // coloque true só enquanto estiver desenvolvendo

date_default_timezone_set('America/Sao_Paulo');   // horário de Brasília (agenda e reservas)
ini_set('display_errors', APP_DEBUG ? '1' : '0'); // visitante nunca vê erro técnico
ini_set('log_errors', '1');
error_reporting(E_ALL);

const TERMOS_VERSAO   = '1.0';               // mude (ex.: '1.1') quando alterar os termos: todos precisarão aceitar de novo
const EMAIL_MODO_TESTE = true;               // true = mostra o link de confirmação na tela (o XAMPP não envia e-mail). Em produção: false
const EMAIL_REMETENTE  = 'nexus@gmail.com';

function coluna_existe(PDO $pdo, string $tabela, string $coluna): bool
{
    static $cache = [];
    $k = $tabela . '.' . $coluna;
    if (!isset($cache[$k])) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c');
        $st->execute([':t' => $tabela, ':c' => $coluna]);
        $cache[$k] = (int) $st->fetchColumn() > 0;
    }
    return $cache[$k];
}

function tabela_existe(PDO $pdo, string $tabela): bool
{
    static $cache = [];
    if (!isset($cache[$tabela])) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t');
        $st->execute([':t' => $tabela]);
        $cache[$tabela] = (int) $st->fetchColumn() > 0;
    }
    return $cache[$tabela];
}

function pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME),
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
            $pdo->exec("SET time_zone = '" . date('P') . "'");   // NOW() e CURDATE() do banco seguem o mesmo fuso do PHP
        } catch (PDOException $e) {
            error_log('Erro de conexão: ' . $e->getMessage());
            http_response_code(500);
            exit('Não foi possível acessar o sistema agora. Tente novamente em instantes.');
        }
    }
    return $pdo;
}
