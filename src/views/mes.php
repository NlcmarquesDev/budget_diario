<?php
/** @var array $md  @var string $ym */
$prev = add_months($ym, -1);
$next = add_months($ym, 1);
$isAtual = $md['status'] === 'atual';
$falta = count($md['missing_past']);
$saldo = $md['saldo'];
?>
<div class="cab-mes">
  <a class="btn-q" href="<?= h(url(['p' => 'mes', 'm' => $prev])) ?>" aria-label="Mês anterior"><?= icon('esq', 18) ?></a>
  <div class="cab-centro">
    <h1><?= h(mes_nome($ym)) ?></h1>
    <div class="sm">
      <?php if ($isAtual): ?>
        Dia <?= $md['elapsed'] ?> de <?= $md['days_in_month'] ?> · faltam <?= $md['days_in_month'] - $md['elapsed'] ?> dias
      <?php else: ?>
        Mês fechado · <?= $md['days_in_month'] ?> dias
      <?php endif; ?>
    </div>
  </div>
  <?php if ($next <= current_month()): ?>
    <a class="btn-q" href="<?= h(url(['p' => 'mes', 'm' => $next])) ?>" aria-label="Mês seguinte"><?= icon('dir', 18) ?></a>
  <?php else: ?>
    <span class="btn-q desativado" aria-hidden="true"><?= icon('dir', 18) ?></span>
  <?php endif; ?>
</div>

<?php if ($md['budget'] === null): ?>
  <a class="alerta" href="./?p=definicoes#budget">
    <?= icon('aviso', 22) ?>
    <span class="alerta-txt"><strong>Ainda não há budget diário</strong><br>Define-o nas Definições para veres as contas.</span>
    <span class="alerta-btn">Definir</span>
  </a>
<?php endif; ?>

<?php if ($falta > 0): ?>
  <div class="alerta">
    <?= icon('aviso', 22) ?>
    <span class="alerta-txt">
      <strong><?= $falta ?> <?= $falta === 1 ? 'dia' : 'dias' ?> por registar</strong><br>
      <?php if ($falta === 1): ?>
        <?= h(data_longa($md['missing_past'][0])) ?>
      <?php else: ?>
        <?= h(implode(', ', array_map(fn($d) => (int) substr($d, 8), array_slice($md['missing_past'], 0, 5)))) ?><?= $falta > 5 ? '…' : '' ?> de <?= h(MESES[(int) substr($ym, 5)]) ?>
      <?php endif; ?>
    </span>
    <a class="alerta-btn" href="<?= h(url(['p' => 'editar', 'd' => $md['missing_past'][0]])) ?>">Preencher</a>
  </div>
<?php endif; ?>

<?php if ($isAtual): ?>
  <a class="btn-grande" href="<?= h(url(['p' => 'editar', 'd' => today()])) ?>">
    <?= icon('mais', 20) ?><?= $md['today_registered'] ? 'Editar hoje' : 'Registar hoje' ?> · <?= h(dia_semana(today())) ?> <?= (int) date('j') ?>
  </a>
<?php endif; ?>

<section class="resumo" aria-label="Resumo do mês">
  <div class="card">
    <div class="sm">Budget do mês</div>
    <div class="valor num"><?= eur($md['month_budget']) ?></div>
    <div class="sm"><?= $md['budget'] !== null ? eur($md['budget']) . ' × ' . $md['days_in_month'] . ' dias' : 'Sem budget definido' ?></div>
  </div>
  <div class="card">
    <div class="sm"><?= $isAtual ? 'Gasto até hoje' : 'Gasto no mês' ?></div>
    <div class="valor num"><?= eur($md['spent']) ?></div>
    <div class="sm"><?= $md['registered'] ?> <?= $md['registered'] === 1 ? 'dia registado' : 'dias registados' ?></div>
  </div>
  <?php if ($saldo === null || $md['registered'] === 0): ?>
    <div class="card">
      <div class="sm">Saldo do mês</div>
      <div class="valor num">—</div>
      <div class="sm">Ainda sem registos</div>
    </div>
  <?php elseif ($saldo >= 0): ?>
    <div class="card card-pos">
      <div class="sm">Saldo do mês</div>
      <div class="valor num">▲ <?= eur($saldo, true) ?></div>
      <div class="sm">Abaixo do budget</div>
    </div>
  <?php else: ?>
    <div class="card card-neg">
      <div class="sm">Saldo do mês</div>
      <div class="valor num">▼ <?= eur($saldo, true) ?></div>
      <div class="sm">Acima do budget</div>
    </div>
  <?php endif; ?>
  <div class="card">
    <div class="sm"><?= $isAtual ? 'Disponível' : 'Sobrou / faltou' ?></div>
    <div class="valor num"><?= eur($md['available']) ?></div>
    <div class="sm">
      <?php if ($isAtual && $md['per_day'] !== null): ?>
        <?= eur($md['per_day']) ?>/dia · <?= $md['open_days'] ?> dias
      <?php else: ?>
        Budget do mês − gasto
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($md['budget'] !== null): ?>
<section class="card progresso">
  <div class="prog-legenda sm">
    <span>Budget usado <strong class="num"><?= pct($md['used_ratio']) ?></strong></span>
    <span>Mês decorrido <strong class="num"><?= pct($md['elapsed_ratio']) ?></strong></span>
  </div>
  <div class="barra" role="img" aria-label="Budget usado <?= pct($md['used_ratio']) ?>, mês decorrido <?= pct($md['elapsed_ratio']) ?>">
    <div class="barra-enc <?= $md['used_ratio'] > $md['elapsed_ratio'] ? 'barra-neg' : '' ?>" style="width: <?= min(100, round($md['used_ratio'] * 100, 1)) ?>%"></div>
    <div class="barra-marca" style="left: <?= round($md['elapsed_ratio'] * 100, 1) ?>%"></div>
  </div>
  <div class="contagens">
    <div class="cont cont-pos"><b class="num"><?= $md['dentro'] ?></b><span>dentro</span></div>
    <div class="cont cont-neg"><b class="num"><?= $md['acima'] ?></b><span>acima</span></div>
    <div class="cont cont-cinza"><b class="num"><?= $falta + ($isAtual && !$md['today_registered'] ? 1 : 0) ?></b><span>por registar</span></div>
  </div>
</section>
<?php endif; ?>

<div class="titulo-lista">
  <h2>Dia a dia</h2>
  <span class="sm">Toca num dia para editar</span>
</div>

<div class="lista">
<?php foreach (array_reverse($md['rows']) as $r): ?>
  <?php $link = h(url(['p' => 'editar', 'd' => $r['date']])); ?>
  <?php if ($r['spent'] === null): ?>
    <a class="dia dia-vazio" id="d-<?= h($r['date']) ?>" href="<?= $link ?>">
      <div class="dia-data"><b><?= sprintf('%02d', $r['day']) ?></b><span><?= h(dia_semana($r['date'])) ?></span></div>
      <div class="dia-meio"><div class="dia-titulo"><?= $r['today'] ? 'Hoje · por registar' : 'Por registar' ?></div><div class="sm">Budget <?= eur($md['budget']) ?></div></div>
      <span class="btn-mini">+ Adicionar</span>
    </a>
  <?php else: ?>
    <a class="dia" id="d-<?= h($r['date']) ?>" href="<?= $link ?>">
      <div class="dia-data"><b><?= sprintf('%02d', $r['day']) ?></b><span><?= h(dia_semana($r['date'])) ?></span></div>
      <div class="dia-meio"><div class="dia-titulo num"><?= eur($r['spent']) ?><?= $r['today'] ? ' <span class="tag-hoje">hoje</span>' : '' ?></div><div class="sm num">Acum. <?= eur($r['cum_spent']) ?></div></div>
      <?php if ($r['diff'] !== null): ?>
        <div class="dia-dir num">
          <span class="chip <?= $r['diff'] >= 0 ? 'chip-pos' : 'chip-neg' ?>"><?= $r['diff'] >= 0 ? '▲' : '▼' ?> <?= eur($r['diff'], true, false) ?></span>
          <span class="dia-saldo <?= $r['cum_saldo'] >= 0 ? 'pos' : 'neg' ?>">Saldo <?= eur($r['cum_saldo'], true, false) ?></span>
        </div>
      <?php endif; ?>
    </a>
  <?php endif; ?>
<?php endforeach; ?>
</div>
