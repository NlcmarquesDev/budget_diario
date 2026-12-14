<?php
/** @var string $modo  @var ?string $erro  @var int $len */
?>
<div class="ecra-pin">
  <div class="pin-logo"><?= icon('logo', 32) ?></div>
  <div class="pin-cab">
    <h1>Budget Diário</h1>
    <p><?= $modo === 'criar' ? 'Cria um PIN de 4 a 6 algarismos para proteger a app' : 'Introduz o teu PIN' ?></p>
  </div>

  <?php if ($erro): ?>
    <div class="pin-erro" role="alert"><?= h($erro) ?></div>
  <?php endif; ?>

  <?php if ($modo === 'criar'): ?>
    <form method="post" class="pin-criar">
      <?= csrf_field() ?>
      <label for="pin">Novo PIN</label>
      <input id="pin" name="pin" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6" autocomplete="new-password" required autofocus>
      <label for="pin2">Repetir PIN</label>
      <input id="pin2" name="pin2" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6" autocomplete="new-password" required>
      <button type="submit" class="btn-prim btn-bloco">Criar PIN</button>
    </form>
  <?php else: ?>
    <form method="post" id="form-pin" data-len="<?= (int) $len ?>">
      <?= csrf_field() ?>
      <label for="pin-input" class="visualmente-oculto">PIN</label>
      <input id="pin-input" name="pin" type="password" inputmode="numeric" pattern="\d{4,6}" maxlength="6"
             autocomplete="current-password" class="pin-input-texto">
      <div class="pin-pontos" aria-hidden="true">
        <?php for ($i = 0; $i < $len; $i++): ?><span class="ponto"></span><?php endfor; ?>
      </div>
      <div class="teclado">
        <?php foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $n): ?>
          <button type="button" class="tecla" data-n="<?= $n ?>"><?= $n ?></button>
        <?php endforeach; ?>
        <span></span>
        <button type="button" class="tecla" data-n="0">0</button>
        <button type="button" class="tecla tecla-limpa" data-apagar aria-label="Apagar"><?= icon('apagar', 26) ?></button>
      </div>
      <noscript><button type="submit" class="btn-prim btn-bloco">Entrar</button></noscript>
    </form>
    <details class="esqueci">
      <summary>Esqueci-me do PIN</summary>
      <p>Por segurança, o PIN só pode ser reposto no servidor: corre <code>php bin/repor-pin.php</code> na pasta da app. Os teus dados não se perdem.</p>
    </details>
  <?php endif; ?>
</div>
