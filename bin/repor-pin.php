<?php
/*
 * Repõe o PIN (se te esqueceres dele). Os dados não são apagados.
 *   php bin/repor-pin.php
 * Na próxima vez que abrires a app, ela pede para criares um PIN novo.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit("Só pela linha de comandos.\n");
}
db()->exec("DELETE FROM settings WHERE key IN ('pin_hash', 'pin_len', 'pin_fails', 'pin_blocks', 'pin_block_until')");
echo "PIN removido. Abre a app para criar um PIN novo.\n";
