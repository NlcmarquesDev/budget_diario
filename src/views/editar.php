<?php
/** @var string $d  @var array $md  @var ?int $spent  @var int $saldoBase  @var string $prev  @var ?string $next */
$ym = substr($d, 0, 7);
$voltar = h(url(['p' => 'mes', 'm' => $ym])) . '#d-' . h($d);
?>
<a class="fundo" href="<?= $voltar ?>" aria-label="Fechar" tabindex="-1"></a>
<form class="folha" method="post" action="./?p=editar" id="form-dia"
      data-budget="<?= $md['budget'] ?? '' ?>" data-base="<?= (int) $saldoBase ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="d" value="<?= h($d) ?>">
  <div class="folha-pega" aria-hidden="true"></div>

  <div class="folha-cab">
    <h1>Editar dia</h1>
    <a class="btn-q btn-q-cinza" href="<?= $voltar ?>" aria-label="Fechar"><?= icon('fechar', 18) ?></a>
  </div>

  <div class="seletor-dia">
    <a class="btn-q" href="<?= h(url(['p' => 'editar', 'd' => $prev])) ?>" aria-label="Dia anterior"><?= icon('esq', 18) ?></a>
    <div class="seletor-centro">
      <strong><?= h(data_longa($d)) ?><?= $d === today() ? ' · hoje' : '' ?></strong>
      <span class="sm"><?= $md['budget'] !== null ? 'Budget do dia ' . eur($md['budget']) : 'Sem budget definido neste mês' ?></span>
    </div>
    <?php if ($next): ?>
      <a class="btn-q" href="<?= h(url(['p' => 'editar', 'd' => $next])) ?>" aria-label="Dia seguinte"><?= icon('dir', 18) ?></a>
    <?php else: ?>
      <span class="btn-q desativado" aria-hidden="true"><?= icon('dir', 18) ?></span>
    <?php endif; ?>
  </div>

  <div class="campo">
    <label for="valor">Total gasto no dia</label>
    <div class="campo-grande">
      <input id="valor" name="valor" class="num" type="text" inputmode="decimal" autocomplete="off"
             placeholder="0,00" value="<?= h(eur_input($spent)) ?>" <?= $spent === null ? 'autofocus' : '' ?> required>
      <span>€</span>
    </div>
  </div>

  <?php if ($md['budget'] !== null): ?>
    <div id="resultado" class="resultado" hidden><strong class="num" id="res-valor"></strong><span id="res-txt"></span></div>
    <div class="linha-saldo sm"><span>Saldo do mês depois de guardar</span><strong class="num" id="res-saldo"><?= eur($saldoBase, true) ?></strong></div>
  <?php endif; ?>

  <button type="button" class="btn-sec" id="btn-zero">Não gastei nada (0 €)</button>

  <div class="acoes">
    <button type="submit" name="acao" value="guardar" class="btn-prim">Guardar</button>
    <?php if ($spent !== null): ?>
      <button type="submit" name="acao" value="apagar" class="btn-perigo" formnovalidate
              data-confirm="Apagar o registo deste dia? Fica outra vez como “por registar”.">Apagar</button>
    <?php endif; ?>
  </div>
  <?php if ($spent !== null): ?>
    <p class="nota">Apagar volta a pôr o dia como “por registar”.</p>
  <?php endif; ?>
</form>
