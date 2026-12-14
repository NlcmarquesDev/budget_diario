<?php
/** @var array $rep  @var array $years */
$tot = $rep['tot'];
$months = $rep['months'];
$maxAbs = 1;
foreach ($months as $m) {
    $maxAbs = max($maxAbs, abs($m['saldo'] ?? 0));
}
// Para o gráfico: de janeiro a dezembro, por ordem
$porMes = [];
foreach ($months as $m) {
    $porMes[(int) substr($m['month'], 5)] = $m;
}
$iniciais = [1 => 'J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'];
?>
<div class="cab-pagina">
  <h1>Relatórios</h1>
  <form method="get" class="form-ano">
    <input type="hidden" name="p" value="relatorios">
    <label for="ano" class="visualmente-oculto">Ano</label>
    <select id="ano" name="ano" data-auto-submit>
      <?php foreach ($years as $y): ?>
        <option value="<?= $y ?>" <?= $y === $rep['year'] ? 'selected' : '' ?>><?= $y ?></option>
      <?php endforeach; ?>
    </select>
    <noscript><button type="submit" class="btn-sec">Ver</button></noscript>
  </form>
</div>

<?php if (!$months): ?>
  <div class="card vazio">
    <strong>Ainda não há meses fechados em <?= $rep['year'] ?>.</strong>
    <p class="sm">Os relatórios aparecem aqui quando um mês termina. O mês atual está em “Este mês”.</p>
  </div>
<?php else: ?>

<section class="resumo" aria-label="Resumo do ano">
  <div class="card"><div class="sm">Budget total</div><div class="valor num"><?= eur($tot['month_budget']) ?></div><div class="sm"><?= $tot['registered'] ?> dias registados</div></div>
  <div class="card"><div class="sm">Gasto total</div><div class="valor num"><?= eur($tot['spent']) ?></div><div class="sm">Média de <?= eur($tot['registered'] ? intdiv($tot['spent'], $tot['registered']) : 0) ?>/dia</div></div>
  <div class="card <?= $tot['saldo'] >= 0 ? 'card-pos' : 'card-neg' ?>">
    <div class="sm">Soma dos saldos</div>
    <div class="valor num"><?= $tot['saldo'] >= 0 ? '▲' : '▼' ?> <?= eur($tot['saldo'], true) ?></div>
    <div class="sm"><?= $tot['pos'] ?> meses abaixo · <?= $tot['neg'] ?> acima</div>
  </div>
  <div class="card">
    <div class="sm">Melhor / pior mês</div>
    <?php if ($rep['best']): ?>
      <div class="linha-mes"><span><?= h(mes_nome($rep['best']['month'], false)) ?></span><span class="num <?= $rep['best']['saldo'] >= 0 ? 'pos' : 'neg' ?>"><?= eur($rep['best']['saldo'], true) ?></span></div>
      <div class="linha-mes"><span><?= h(mes_nome($rep['worst']['month'], false)) ?></span><span class="num <?= $rep['worst']['saldo'] >= 0 ? 'pos' : 'neg' ?>"><?= eur($rep['worst']['saldo'], true) ?></span></div>
    <?php else: ?>
      <div class="valor">—</div>
    <?php endif; ?>
  </div>
</section>

<section class="card grafico-card">
  <div class="titulo-lista">
    <h2>Saldo por mês</h2>
    <span class="sm"><span class="pos">■</span> abaixo <span class="neg">■</span> acima</span>
  </div>
  <div class="grafico" role="img" aria-label="Gráfico do saldo de cada mês de <?= $rep['year'] ?>">
    <?php for ($i = 1; $i <= 12; $i++): $m = $porMes[$i] ?? null; $s = $m['saldo'] ?? null; $hgt = $s === null ? 0 : max(2, round(abs($s) / $maxAbs * 64)); ?>
      <div class="g-col" <?= $m ? 'title="' . h(mes_nome($m['month'], false) . ': ' . eur($s, true)) . '"' : '' ?>>
        <div class="g-cima"><?php if ($s !== null && $s >= 0): ?><div class="g-barra g-pos" style="height: <?= $hgt ?>px"></div><?php endif; ?></div>
        <div class="g-baixo"><?php if ($s !== null && $s < 0): ?><div class="g-barra g-neg" style="height: <?= $hgt ?>px"></div><?php endif; ?></div>
        <div class="g-lb"><?= $iniciais[$i] ?></div>
      </div>
    <?php endfor; ?>
  </div>
</section>

<div class="titulo-lista">
  <h2>Meses</h2>
  <span class="sm">Toca para ver o detalhe</span>
</div>
<div class="lista">
  <?php foreach ($months as $m): ?>
    <a class="dia" href="<?= h(url(['p' => 'mes', 'm' => $m['month']])) ?>">
      <div class="dia-meio">
        <div class="dia-titulo"><?= h(mes_nome($m['month'], false)) ?></div>
        <div class="sm num"><?= eur($m['spent']) ?> de <?= eur($m['month_budget']) ?></div>
      </div>
      <div class="dia-dir num">
        <?php if ($m['saldo'] !== null): ?>
          <span class="chip <?= $m['saldo'] >= 0 ? 'chip-pos' : 'chip-neg' ?>"><?= $m['saldo'] >= 0 ? '▲' : '▼' ?> <?= eur($m['saldo'], true) ?></span>
        <?php endif; ?>
        <span class="sm"><span class="pos"><?= $m['dentro'] ?></span> / <span class="neg"><?= $m['acima'] ?></span> dias<?= count($m['missing_past']) ? ' · ' . count($m['missing_past']) . ' por registar' : '' ?></span>
      </div>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
