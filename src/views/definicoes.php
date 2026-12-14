<?php
/** @var ?int $budgetAtual @var ?int $budgetProximo @var bool $manter @var bool $lembrete @var string $hora
 *  @var bool $soFalta @var int $bloquear @var ?string $pushKey @var int $pushDevices */
$mesAtual = mb_strtolower(mes_nome(current_month()));
$mesProx = mb_strtolower(mes_nome(add_months(current_month(), 1)));
?>
<h1 class="titulo-def">Definições</h1>

<h2 class="grupo-titulo" id="budget">Budget</h2>
<form method="post" class="grupo">
  <?= csrf_field() ?><input type="hidden" name="acao" value="budget">
  <div class="item">
    <label for="budget-v"><strong>Budget diário</strong></label>
    <div class="campo-euro"><input id="budget-v" name="budget" class="num" inputmode="decimal" value="<?= h(eur_input($budgetAtual)) ?>" placeholder="40,00" required><span>€</span></div>
  </div>
  <div class="item">
    <label for="desde"><strong>Aplicar a partir de</strong></label>
    <select id="desde" name="desde">
      <option value="atual">Este mês (<?= h($mesAtual) ?>)</option>
      <option value="proximo">Próximo mês (<?= h($mesProx) ?>)</option>
    </select>
  </div>
  <label class="item">
    <span><strong>Manter nos meses seguintes</strong><span class="ajuda">Cada novo mês começa com este budget até o alterares. O saldo recomeça sempre do zero.</span></span>
    <input type="checkbox" name="manter" class="interruptor" <?= $manter ? 'checked' : '' ?>>
  </label>
  <?php if ($budgetProximo !== null): ?>
    <div class="item"><span class="ajuda">Já definiste <?= eur($budgetProximo) ?> por dia para <?= h($mesProx) ?>.</span></div>
  <?php endif; ?>
  <div class="item"><button class="btn-prim btn-bloco" type="submit">Guardar budget</button></div>
</form>

<h2 class="grupo-titulo" id="lembrete">Lembrete</h2>
<form method="post" class="grupo">
  <?= csrf_field() ?><input type="hidden" name="acao" value="lembrete">
  <label class="item">
    <span><strong>Lembrete diário</strong><span class="ajuda">“Já registaste o gasto de hoje?”</span></span>
    <input type="checkbox" name="ativo" class="interruptor" <?= $lembrete ? 'checked' : '' ?>>
  </label>
  <div class="item">
    <label for="hora"><strong>Hora</strong></label>
    <input id="hora" type="time" name="hora" value="<?= h($hora) ?>">
  </div>
  <label class="item">
    <span><strong>Só se o dia não estiver registado</strong></span>
    <input type="checkbox" name="so_falta" class="interruptor" <?= $soFalta ? 'checked' : '' ?>>
  </label>
  <div class="item"><button class="btn-prim btn-bloco" type="submit">Guardar lembrete</button></div>
</form>

<div class="grupo grupo-push" id="push"
     data-key="<?= h((string) $pushKey) ?>" data-csrf="<?= h(csrf_token()) ?>">
  <div class="item">
    <span><strong>Notificações neste dispositivo</strong>
      <span class="ajuda" id="push-estado">
        <?php if (!$pushKey): ?>
          Ainda não estão instaladas no servidor (vê o README: <code>composer install</code>).
        <?php else: ?>
          A verificar…
        <?php endif; ?>
      </span>
    </span>
  </div>
  <?php if ($pushKey): ?>
    <div class="item item-botoes">
      <button type="button" class="btn-sec" id="push-ativar" hidden>Ativar neste dispositivo</button>
      <button type="button" class="btn-sec" id="push-desativar" hidden>Desativar</button>
      <button type="button" class="btn-sec" id="push-testar" <?= $pushDevices ? '' : 'hidden' ?>>Enviar teste</button>
    </div>
  <?php endif; ?>
</div>

<h2 class="grupo-titulo" id="seguranca">Segurança</h2>
<form method="post" class="grupo">
  <?= csrf_field() ?><input type="hidden" name="acao" value="seguranca">
  <div class="item">
    <label for="bloquear"><strong>Bloquear após</strong><span class="ajuda">Tempo sem usar a app até pedir o PIN outra vez.</span></label>
    <select id="bloquear" name="bloquear">
      <?php foreach ([1 => '1 minuto', 5 => '5 minutos', 15 => '15 minutos', 60 => '1 hora'] as $v => $t): ?>
        <option value="<?= $v ?>" <?= $bloquear === $v ? 'selected' : '' ?>><?= $t ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="item"><button class="btn-prim btn-bloco" type="submit">Guardar</button></div>
</form>

<details class="grupo" id="pin">
  <summary class="item"><strong>Alterar PIN</strong><span class="val">›</span></summary>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="acao" value="pin">
    <div class="item"><label for="atual">PIN atual</label><input id="atual" name="atual" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6" autocomplete="current-password" required></div>
    <div class="item"><label for="novo">Novo PIN (4 a 6 algarismos)</label><input id="novo" name="novo" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6" autocomplete="new-password" required></div>
    <div class="item"><label for="novo2">Repetir novo PIN</label><input id="novo2" name="novo2" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6" autocomplete="new-password" required></div>
    <div class="item"><button class="btn-prim btn-bloco" type="submit">Alterar PIN</button></div>
  </form>
</details>

<h2 class="grupo-titulo" id="dados">Os meus dados</h2>
<form method="get" class="grupo" action="./">
  <input type="hidden" name="p" value="exportar">
  <div class="item">
    <label for="periodo"><strong>Período</strong></label>
    <select id="periodo" name="periodo">
      <option value="tudo">Tudo</option>
      <option value="ano">Este ano</option>
      <option value="mes">Este mês</option>
    </select>
  </div>
  <div class="item item-botoes">
    <button type="submit" name="formato" value="xlsx" class="btn-sec"><?= icon('download', 18) ?> Excel</button>
    <button type="submit" name="formato" value="csv" class="btn-sec"><?= icon('download', 18) ?> CSV</button>
  </div>
  <div class="item">
    <span class="ajuda">Cópia completa (para guardar ou restaurar):</span>
    <button type="submit" name="formato" value="sqlite" class="btn-sec">Base de dados</button>
  </div>
</form>

<a class="btn-perigo btn-bloco sair" href="./?p=sair">Bloquear agora</a>
