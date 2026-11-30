<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/agenda.php';
$uid = exigir_login();
$pdo = pdo();

$st = $pdo->prepare('SELECT perfil FROM usuarios WHERE id = :id');
$st->execute([':id' => $uid]);
$anunciante = $st->fetchColumn() === 'anunciante';
$pronto = agenda_disponivel($pdo);

$msg = ''; $tipo_msg = 'alerta';
$avisos = ['janela' => 'Horários adicionados!', 'janela_removida' => 'Horário removido.', 'bloqueio' => 'Data bloqueada. Ninguém poderá reservar nesse dia.', 'bloqueio_removido' => 'Data liberada novamente.'];
if (isset($avisos[$_GET['ok'] ?? ''])) { $msg = $avisos[$_GET['ok']]; $tipo_msg = 'sucesso'; }

$duracoes = [30 => '30 minutos', 45 => '45 minutos', 60 => '1 hora', 90 => '1 hora e 30', 120 => '2 horas', 180 => '3 horas', 240 => '4 horas'];

if ($anunciante && $pronto && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    try {
        if ($acao === 'add_janela') {
            $dias   = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['dias'] ?? [])), fn($d) => $d >= 0 && $d <= 6)));
            $inicio = $_POST['hora_inicio'] ?? '';
            $fim    = $_POST['hora_fim'] ?? '';
            $dur    = (int) ($_POST['duracao'] ?? 60);
            if (!$dias) {
                $msg = 'Escolha pelo menos um dia da semana.';
            } elseif (!preg_match('/^\d{2}:\d{2}$/', $inicio) || !preg_match('/^\d{2}:\d{2}$/', $fim)) {
                $msg = 'Informe o horário de início e de fim.';
            } elseif (minutos($fim) <= minutos($inicio)) {
                $msg = 'O horário final precisa ser depois do inicial.';
            } elseif (!isset($duracoes[$dur]) || $dur > minutos($fim) - minutos($inicio)) {
                $msg = 'A duração de cada atendimento não cabe nesse intervalo.';
            } else {
                $novos = 0; $conflitos = [];
                $dup = $pdo->prepare('SELECT 1 FROM disponibilidades WHERE usuario_id = :u AND dia_semana = :d AND hora_inicio < :f AND hora_fim > :i LIMIT 1');
                $ins = $pdo->prepare('INSERT INTO disponibilidades (usuario_id, dia_semana, hora_inicio, hora_fim, duracao_min) VALUES (:u, :d, :i, :f, :dur)');
                foreach ($dias as $d) {
                    $dup->execute([':u' => $uid, ':d' => $d, ':i' => $inicio . ':00', ':f' => $fim . ':00']);
                    if ($dup->fetch()) { $conflitos[] = dias_semana()[$d]; continue; }
                    $ins->execute([':u' => $uid, ':d' => $d, ':i' => $inicio . ':00', ':f' => $fim . ':00', ':dur' => $dur]);
                    $novos++;
                }
                if ($novos > 0 && !$conflitos) { header('Location: horarios.php?ok=janela'); exit; }
                $msg = $novos > 0 ? "Horários adicionados, mas em " . implode(', ', $conflitos) . " já existia um horário que se sobrepõe."
                                  : 'Já existe um horário cadastrado que se sobrepõe a esse em ' . implode(', ', $conflitos) . '.';
                $tipo_msg = $novos > 0 ? 'sucesso' : 'alerta';
            }
        } elseif ($acao === 'del_janela') {
            $pdo->prepare('DELETE FROM disponibilidades WHERE id = :id AND usuario_id = :u')->execute([':id' => (int) ($_POST['id'] ?? 0), ':u' => $uid]);
            header('Location: horarios.php?ok=janela_removida'); exit;
        } elseif ($acao === 'add_bloqueio') {
            $data = $_POST['data'] ?? '';
            $d = DateTime::createFromFormat('Y-m-d', $data);
            if (!$d || $d->format('Y-m-d') !== $data || $data < date('Y-m-d')) {
                $msg = 'Informe uma data válida a partir de hoje.';
            } else {
                $pdo->prepare('INSERT IGNORE INTO bloqueios_agenda (usuario_id, data_bloqueio, motivo) VALUES (:u, :d, :m)')
                    ->execute([':u' => $uid, ':d' => $data, ':m' => mb_substr(trim($_POST['motivo'] ?? ''), 0, 120) ?: null]);
                header('Location: horarios.php?ok=bloqueio'); exit;
            }
        } elseif ($acao === 'del_bloqueio') {
            $pdo->prepare('DELETE FROM bloqueios_agenda WHERE id = :id AND usuario_id = :u')->execute([':id' => (int) ($_POST['id'] ?? 0), ':u' => $uid]);
            header('Location: horarios.php?ok=bloqueio_removido'); exit;
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $msg = 'Não foi possível salvar agora. Tente novamente.';
    }
}

$janelas = []; $bloqueios = []; $livres = [];
if ($anunciante && $pronto) {
    $st = $pdo->prepare('SELECT * FROM disponibilidades WHERE usuario_id = :u ORDER BY dia_semana, hora_inicio');
    $st->execute([':u' => $uid]);
    foreach ($st->fetchAll() as $j) $janelas[(int) $j['dia_semana']][] = $j;
    $st = $pdo->prepare('SELECT * FROM bloqueios_agenda WHERE usuario_id = :u AND data_bloqueio >= CURDATE() ORDER BY data_bloqueio');
    $st->execute([':u' => $uid]);
    $bloqueios = $st->fetchAll();
    $livres = slots_livres($pdo, $uid, 14);
}
$total_livres = array_sum(array_map('count', $livres));

$titulo_pagina = 'Meus horários';
$pagina_ativa  = 'agenda';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
    <div class="topo-pg">
        <div><h1 class="titulo-pg">Meus horários</h1>
            <p class="subtitulo-pg" style="margin:0">Defina quando você atende. Os clientes escolhem um desses horários direto no seu anúncio.</p></div>
        <a class="botao secundario" href="solicitacoes.php">📅 Ver solicitações</a>
    </div>

    <?php if (!$anunciante): ?>
        <div class="alerta">Só contas de anunciante podem definir horários.</div>
        <a class="botao" style="width:auto" href="configuracoes.php#conta">Tornar minha conta anunciante</a>
    <?php elseif (!$pronto): ?>
        <div class="alerta">O sistema de reservas ainda não está ativo: falta criar as tabelas no banco (veja o arquivo banco_reservas.sql).</div>
    <?php else: ?>
        <?php if ($msg): ?><div class="<?= $tipo_msg ?>"><?= e($msg) ?></div><?php endif; ?>

        <div class="metricas">
            <div class="metrica"><small>Dias com atendimento</small><strong><?= count($janelas) ?></strong></div>
            <div class="metrica"><small>Horários livres (próx. 14 dias)</small><strong><?= $total_livres ?></strong></div>
            <div class="metrica"><small>Datas bloqueadas</small><strong><?= count($bloqueios) ?></strong></div>
        </div>

        <div class="gerencia">
            <section>
                <div class="bloco" style="margin-top:0">
                    <h2>Horários semanais</h2>
                    <?php if (!$janelas): ?>
                        <p class="sem-desc">Você ainda não cadastrou nenhum horário. Use o formulário ao lado para começar.</p>
                    <?php else: foreach (dias_semana() as $n => $nome): if (empty($janelas[$n])) continue; ?>
                        <div class="agenda-dia"><h4><?= e($nome) ?></h4>
                        <?php foreach ($janelas[$n] as $j): $qtd = intdiv(minutos($j['hora_fim']) - minutos($j['hora_inicio']), max(15, (int) $j['duracao_min'])); ?>
                            <div class="janela">
                                <div><b><?= e(substr($j['hora_inicio'], 0, 5)) ?> às <?= e(substr($j['hora_fim'], 0, 5)) ?></b><br>
                                    <small>Atendimentos de <?= (int) $j['duracao_min'] ?> min · <?= $qtd ?> horário(s) por dia</small></div>
                                <form method="POST" style="margin:0" onsubmit="return confirm('Remover este horário?')"><?= csrf_campo() ?>
                                    <input type="hidden" name="acao" value="del_janela"><input type="hidden" name="id" value="<?= (int) $j['id'] ?>">
                                    <button class="btn-mini perigo" type="submit">Remover</button></form>
                            </div>
                        <?php endforeach; ?></div>
                    <?php endforeach; endif; ?>
                </div>

                <div class="bloco">
                    <h2>Próximos horários livres</h2>
                    <?php if (!$livres): ?><p class="sem-desc">Nenhum horário livre nos próximos 14 dias.</p>
                    <?php else: foreach (array_slice($livres, 0, 7, true) as $ymd => $lista): ?>
                        <div class="compromisso"><b><?= e(rotulo_dia($ymd)) ?></b><span><?= e(implode(' · ', array_column($lista, 'inicio'))) ?></span></div>
                    <?php endforeach; endif; ?>
                </div>
            </section>

            <aside>
                <div class="editor-lateral" style="position:static">
                    <h3>➕ Adicionar horários</h3>
                    <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="add_janela">
                        <label>Dias da semana</label>
                        <div class="dias-check">
                            <?php foreach (dias_semana_curto() as $n => $abr): ?>
                                <label><input type="checkbox" name="dias[]" value="<?= $n ?>"><span><?= $abr ?></span></label>
                            <?php endforeach; ?>
                        </div>
                        <div class="dupla">
                            <div><label for="hora_inicio">Das</label><input type="time" id="hora_inicio" name="hora_inicio" value="08:00" required></div>
                            <div><label for="hora_fim">Até</label><input type="time" id="hora_fim" name="hora_fim" value="12:00" required></div>
                        </div>
                        <label for="duracao">Duração de cada atendimento</label>
                        <select id="duracao" name="duracao"><?php foreach ($duracoes as $m => $t): ?><option value="<?= $m ?>" <?= $m === 60 ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
                        <button class="botao" type="submit">Adicionar</button>
                    </form>
                </div>

                <div class="editor-lateral" style="position:static;margin-top:18px">
                    <h3>🚫 Bloquear uma data</h3>
                    <p class="sub" style="color:var(--suave);font-size:13px;margin:0 0 12px">Férias, feriado ou imprevisto: nesse dia ninguém consegue reservar.</p>
                    <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="add_bloqueio">
                        <input type="date" name="data" min="<?= date('Y-m-d') ?>" required>
                        <input type="text" name="motivo" maxlength="120" placeholder="Motivo (opcional)">
                        <button class="botao secundario" type="submit">Bloquear data</button>
                    </form>
                    <?php foreach ($bloqueios as $b): ?>
                        <div class="janela" style="margin-top:10px"><div><b><?= e(data_br($b['data_bloqueio'])) ?></b><?= $b['motivo'] ? '<br><small>' . e($b['motivo']) . '</small>' : '' ?></div>
                            <form method="POST" style="margin:0"><?= csrf_campo() ?><input type="hidden" name="acao" value="del_bloqueio"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <button class="btn-mini" type="submit">Liberar</button></form></div>
                    <?php endforeach; ?>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
