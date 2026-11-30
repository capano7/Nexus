<?php
// Regras do sistema de reservas: horários livres, status e pequenos auxiliares de exibição.
require_once __DIR__ . '/componentes.php';

function dias_semana(): array { return [0 => 'Domingo', 1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado']; }
function dias_semana_curto(): array { return [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb']; }
function meses_curto(): array { return [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez']; }

function agenda_disponivel(PDO $pdo): bool
{
    return tabela_existe($pdo, 'disponibilidades') && tabela_existe($pdo, 'reservas') && tabela_existe($pdo, 'bloqueios_agenda') && tabela_existe($pdo, 'confirmacoes_servico');
}

function minutos(string $hora): int { $p = explode(':', substr($hora, 0, 5)); return ((int) $p[0]) * 60 + (int) ($p[1] ?? 0); }
function hm(int $min): string { return sprintf('%02d:%02d', intdiv($min, 60), $min % 60); }
function data_br(string $ymd): string { return date('d/m/Y', strtotime($ymd)); }

function rotulo_dia(string $ymd): string
{
    $hoje = date('Y-m-d');
    if ($ymd === $hoje) return 'Hoje · ' . date('d/m', strtotime($ymd));
    if ($ymd === date('Y-m-d', strtotime('+1 day'))) return 'Amanhã · ' . date('d/m', strtotime($ymd));
    $t = strtotime($ymd);
    return dias_semana()[(int) date('w', $t)] . ' · ' . date('d/m/Y', $t);
}

function bloco_data(string $ymd): string
{
    $t = strtotime($ymd);
    return '<div class="data-bloco"><div class="mes">' . meses_curto()[(int) date('n', $t)] . '</div><div class="dia">' . date('d', $t)
         . '</div><div class="sem">' . dias_semana_curto()[(int) date('w', $t)] . '</div></div>';
}

function info_status(string $s): array
{
    switch ($s) {
        case 'aceita':    return ['Confirmada', 'aceita'];
        case 'recusada':  return ['Recusada', 'recusada'];
        case 'cancelada': return ['Cancelada', 'cancelada'];
        case 'concluida': return ['Concluída', 'concluida'];
        default:          return ['Aguardando resposta', 'pendente'];
    }
}
function badge_status(string $s): string { [$t, $c] = info_status($s); return '<span class="status-reserva ' . $c . '">' . e($t) . '</span>'; }

/**
 * Horários livres do prestador nos próximos $dias dias.
 * Retorna ['2026-12-01' => [['inicio' => '09:00', 'fim' => '10:00'], ...], ...] (só dias com horário livre).
 * Um horário some se: o dia está bloqueado, já passou (ou falta menos de $antecedencia_min), ou já existe
 * reserva pendente/aceita que se sobreponha a ele.
 */
function slots_livres(PDO $pdo, int $prestador, int $dias = 21, int $antecedencia_min = 60): array
{
    $st = $pdo->prepare('SELECT dia_semana, hora_inicio, hora_fim, duracao_min FROM disponibilidades WHERE usuario_id = :u ORDER BY hora_inicio');
    $st->execute([':u' => $prestador]);
    $janelas = [];
    foreach ($st->fetchAll() as $j) $janelas[(int) $j['dia_semana']][] = $j;
    if (!$janelas) return [];

    $hoje = new DateTimeImmutable('today');
    $ini  = $hoje->format('Y-m-d');
    $fim  = $hoje->modify('+' . ($dias - 1) . ' days')->format('Y-m-d');

    $st = $pdo->prepare('SELECT data_bloqueio FROM bloqueios_agenda WHERE usuario_id = :u AND data_bloqueio BETWEEN :a AND :b');
    $st->execute([':u' => $prestador, ':a' => $ini, ':b' => $fim]);
    $bloqueados = array_flip($st->fetchAll(PDO::FETCH_COLUMN));

    $st = $pdo->prepare("SELECT data_servico, hora_inicio, hora_fim FROM reservas
                         WHERE prestador_id = :u AND status IN ('pendente','aceita') AND data_servico BETWEEN :a AND :b");
    $st->execute([':u' => $prestador, ':a' => $ini, ':b' => $fim]);
    $ocupado = [];
    foreach ($st->fetchAll() as $r) $ocupado[$r['data_servico']][] = [minutos($r['hora_inicio']), minutos($r['hora_fim'])];

    $agora_min = minutos(date('H:i')) + $antecedencia_min;
    $saida = [];
    for ($i = 0; $i < $dias; $i++) {
        $dia = $hoje->modify("+$i days");
        $ymd = $dia->format('Y-m-d');
        if (isset($bloqueados[$ymd])) continue;
        foreach ($janelas[(int) $dia->format('w')] ?? [] as $j) {
            $dur = max(15, (int) $j['duracao_min']);
            $fim_j = minutos($j['hora_fim']);
            for ($m = minutos($j['hora_inicio']); $m + $dur <= $fim_j; $m += $dur) {
                if ($i === 0 && $m < $agora_min) continue;
                foreach ($ocupado[$ymd] ?? [] as [$o1, $o2]) if ($o1 < $m + $dur && $o2 > $m) continue 2;
                $saida[$ymd][hm($m)] = ['inicio' => hm($m), 'fim' => hm($m + $dur)];
            }
        }
        if (!empty($saida[$ymd])) { ksort($saida[$ymd]); $saida[$ymd] = array_values($saida[$ymd]); }
    }
    return $saida;
}

/** Um dos lados confirma que o serviço foi realizado. Quando os DOIS confirmam, a reserva vira "concluída". Retorna 'concluida', 'aguardando' ou 'erro'. */
function confirmar_servico(PDO $pdo, int $reserva_id, string $papel): string
{
    $campo = $papel === 'prestador' ? 'prestador_em' : 'cliente_em';
    try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO confirmacoes_servico (reserva_id) VALUES (:r) ON DUPLICATE KEY UPDATE reserva_id = reserva_id')->execute([':r' => $reserva_id]);
        $pdo->prepare("UPDATE confirmacoes_servico SET $campo = COALESCE($campo, NOW()) WHERE reserva_id = :r")->execute([':r' => $reserva_id]);
        $st = $pdo->prepare('SELECT prestador_em, cliente_em FROM confirmacoes_servico WHERE reserva_id = :r FOR UPDATE');
        $st->execute([':r' => $reserva_id]);
        $c = $st->fetch();
        $res = 'aguardando';
        if ($c && $c['prestador_em'] && $c['cliente_em']) {
            $pdo->prepare("UPDATE reservas SET status = 'concluida' WHERE id = :r AND status = 'aceita'")->execute([':r' => $reserva_id]);
            $res = 'concluida';
        }
        $pdo->commit();
        return $res;
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('confirmar_servico: ' . $ex->getMessage());
        return 'erro';
    }
}

/** O cliente já contratou este anúncio e o serviço foi concluído (confirmado pelos dois lados)? Só ele pode avaliar. */
function contratou_servico(PDO $pdo, int $cliente_id, int $anuncio_id): bool
{
    if (!tabela_existe($pdo, 'reservas')) return false;
    $st = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE anuncio_id = :a AND cliente_id = :c AND status = 'concluida'");
    $st->execute([':a' => $anuncio_id, ':c' => $cliente_id]);
    return (int) $st->fetchColumn() > 0;
}
