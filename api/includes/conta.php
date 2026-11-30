<?php
// Segurança da conta: verificação de e-mail, selos de confiança, termos (LGPD), suspensão e administração.
// Tudo depende da tabela usuarios_seguranca (banco_seguranca.sql); sem ela o site continua funcionando, só sem esses recursos.

function ip_cliente(): string { return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

function seguranca_ativa(): bool { return tabela_existe(pdo(), 'usuarios_seguranca'); }

function conta_info(int $uid, bool $recarregar = false): array
{
    static $cache = [];
    if (!$recarregar && isset($cache[$uid])) return $cache[$uid];
    $info = ['email_verificado' => 0, 'doc_verificado' => 0, 'status_conta' => 'ativa', 'motivo_status' => null, 'termos_versao' => null, 'ativo' => false];
    try {
        $pdo = pdo();
        if (tabela_existe($pdo, 'usuarios_seguranca')) {
            $info['ativo'] = true;
            $st = $pdo->prepare('SELECT email_verificado, doc_verificado, status_conta, motivo_status, termos_versao FROM usuarios_seguranca WHERE usuario_id = :u');
            $st->execute([':u' => $uid]);
            if ($r = $st->fetch()) $info = array_merge($info, $r);
        }
    } catch (PDOException $ex) { error_log('conta_info: ' . $ex->getMessage()); }
    return $cache[$uid] = $info;
}

/** Grava campos de usuarios_seguranca (cria a linha se não existir). */
function salvar_seguranca(int $uid, array $campos): void
{
    $permitidos = ['email_verificado', 'email_token', 'email_token_expira', 'doc_verificado', 'status_conta', 'motivo_status', 'termos_versao', 'termos_aceito_em'];
    $campos = array_intersect_key($campos, array_flip($permitidos));
    if (!$campos) return;
    $cols = implode(', ', array_keys($campos));
    $marc = implode(', ', array_map(fn($c) => ':' . $c, array_keys($campos)));
    $upd  = implode(', ', array_map(fn($c) => "$c = VALUES($c)", array_keys($campos)));
    $campos['uid'] = $uid;
    pdo()->prepare("INSERT INTO usuarios_seguranca (usuario_id, $cols) VALUES (:uid, $marc) ON DUPLICATE KEY UPDATE $upd")->execute($campos);
}

/** Roda em toda página protegida: suspensão e aceite dos termos vigentes. */
function regras_da_conta(int $uid): void
{
    $info = conta_info($uid);
    if (!$info['ativo']) return;
    if (in_array($info['status_conta'], ['suspensa', 'excluida'], true)) {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?conta=' . $info['status_conta']);
        exit;
    }
    $livres = ['aceitar-termos.php', 'termos.php', 'privacidade.php', 'logout.php'];
    if ($info['termos_versao'] !== TERMOS_VERSAO && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), $livres, true)) {
        header('Location: aceitar-termos.php');
        exit;
    }
}

function registrar_aceite(int $uid): void
{
    if (!seguranca_ativa()) return;
    salvar_seguranca($uid, ['termos_versao' => TERMOS_VERSAO, 'termos_aceito_em' => date('Y-m-d H:i:s')]);
    if (tabela_existe(pdo(), 'aceites_termos')) {
        pdo()->prepare('INSERT INTO aceites_termos (usuario_id, versao, ip) VALUES (:u, :v, :ip)')->execute([':u' => $uid, ':v' => TERMOS_VERSAO, ':ip' => ip_cliente()]);
    }
    conta_info($uid, true);
}

function url_base(): string
{
    $esq = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $esq . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
}

/** Gera o token, grava só o hash dele e devolve o link de confirmação (e tenta enviar por e-mail). */
function enviar_email_verificacao(int $uid, string $email, string $nome): string
{
    $token = bin2hex(random_bytes(24));
    salvar_seguranca($uid, ['email_token' => hash('sha256', $token), 'email_token_expira' => date('Y-m-d H:i:s', time() + 86400)]);
    $link = url_base() . '/verificar-email.php?token=' . $token;
    if (!EMAIL_MODO_TESTE) {
        $msg = "Olá, $nome!\n\nConfirme o seu e-mail no Nexus clicando no link abaixo (vale por 24 horas):\n$link\n\nSe não foi você, ignore esta mensagem.";
        @mail($email, 'Confirme seu e-mail - Nexus', $msg, 'From: ' . EMAIL_REMETENTE . "\r\nContent-Type: text/plain; charset=UTF-8");
    }
    return $link;
}

function email_verificado(int $uid): bool
{
    $i = conta_info($uid);
    return !$i['ativo'] || (int) $i['email_verificado'] === 1;   // recurso desligado = não bloqueia
}

function exigir_email_verificado(): void
{
    $uid = (int) ($_SESSION['id_usuario'] ?? 0);
    if ($uid > 0 && !email_verificado($uid)) { header('Location: verificar-email.php?preciso=1'); exit; }
}

function eh_admin(int $uid): bool
{
    static $cache = [];
    if (isset($cache[$uid])) return $cache[$uid];
    try {
        $pdo = pdo();
        if (!coluna_existe($pdo, 'usuarios', 'nivel_acesso')) return $cache[$uid] = false;
        $st = $pdo->prepare('SELECT nivel_acesso FROM usuarios WHERE id = :id');
        $st->execute([':id' => $uid]);
        return $cache[$uid] = ($st->fetchColumn() === 'admin');
    } catch (PDOException $ex) { return $cache[$uid] = false; }
}

/** Selos de confiança de um perfil. */
function selos_usuario(int $uid): array
{
    $i = conta_info($uid);
    $concluidos = 0;
    try {
        $pdo = pdo();
        if (tabela_existe($pdo, 'reservas')) {
            $st = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE status = 'concluida' AND (prestador_id = :u OR cliente_id = :u2)");
            $st->execute([':u' => $uid, ':u2' => $uid]);
            $concluidos = (int) $st->fetchColumn();
        }
    } catch (PDOException $ex) { error_log($ex->getMessage()); }
    return ['ativo' => $i['ativo'], 'email' => (int) $i['email_verificado'] === 1, 'documento' => (int) $i['doc_verificado'] === 1, 'concluidos' => $concluidos];
}

function selos_html(array $s): string
{
    $h = '<div class="selos">';
    $h .= $s['documento'] ? '<span class="selo-conf ok" title="Identidade conferida pela equipe do Nexus">🛡️ Identidade verificada</span>'
                          : '<span class="selo-conf" title="Este perfil ainda não enviou documento para verificação">Identidade não verificada</span>';
    if ($s['ativo']) $h .= $s['email'] ? '<span class="selo-conf ok">✉️ E-mail confirmado</span>' : '<span class="selo-conf">E-mail não confirmado</span>';
    $h .= '<span class="selo-conf' . ($s['concluidos'] > 0 ? ' ok' : '') . '">✅ ' . $s['concluidos'] . ' serviço(s) concluído(s)</span>';
    return $h . '</div>';
}

/** Condição SQL para esconder anúncios de contas suspensas/excluídas ('' se o recurso não existe). */
function sql_somente_ativos(PDO $pdo, string $alias = 'a'): string
{
    if (!tabela_existe($pdo, 'usuarios_seguranca')) return '';
    return " AND NOT EXISTS (SELECT 1 FROM usuarios_seguranca s WHERE s.usuario_id = $alias.usuario_id AND s.status_conta <> 'ativa')";
}
