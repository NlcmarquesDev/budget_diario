<?php
/*
 * Envia o lembrete diário. Corre de 5 em 5 minutos (cron), por exemplo:
 *   *\/5 * * * * php /caminho/para/budget-diario/bin/lembrete.php
 * Só envia uma vez por dia, depois da hora definida nas Definições.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit("Só pela linha de comandos.\n");
}
if (setting('reminder_on', '0') !== '1') {
    exit(0);
}
$hoje = today();
if (setting('reminder_last_sent') === $hoje) {
    exit(0);
}
if (date('H:i') < setting('reminder_time', '21:00')) {
    exit(0);
}
if (setting('reminder_only_missing', '1') === '1' && get_day($hoje) !== null) {
    set_setting('reminder_last_sent', $hoje); // já registado: nada a lembrar hoje
    exit(0);
}
if (!push_available() || push_count() === 0) {
    exit(0);
}

[$enviados, $falhados] = push_send_all('Budget Diário', 'Já registaste o gasto de hoje?', './?p=editar&d=' . $hoje);
set_setting('reminder_last_sent', $hoje);
echo date('c') . " lembrete: $enviados enviado(s), $falhados falhado(s)\n";
