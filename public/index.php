<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

start_session();

$p = (string) ($_GET['p'] ?? 'mes');
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

// ---------------------------------------------------------------- 1.ª utilização: criar PIN
if (!pin_is_set()) {
    $erro = null;
    if ($isPost) {
        check_csrf();
        $pin = (string) ($_POST['pin'] ?? '');
        $pin2 = (string) ($_POST['pin2'] ?? '');
        if (!pin_format_ok($pin)) {
            $erro = 'O PIN tem de ter entre 4 e 6 algarismos.';
        } elseif ($pin !== $pin2) {
            $erro = 'Os dois PIN não são iguais.';
        } else {
            set_pin($pin);
            unlock();
            flash('PIN criado. Começa por definir o teu budget diário.');
            redirect(['p' => 'definicoes']);
        }
    }
    render('pin', ['modo' => 'criar', 'erro' => $erro], null, 'Criar PIN');
    exit;
}

// ---------------------------------------------------------------- Desbloquear com PIN
if ($p === 'sair') {
    lock();
    redirect();
}

if (!is_unlocked()) {
    if ($p === 'push') {
        http_response_code(401);
        exit;
    }
    $erro = null;
    if ($isPost && isset($_POST['pin'])) {
        check_csrf();
        $r = try_pin((string) $_POST['pin']);
        if ($r === 'ok') {
            unlock();
            $next = (string) ($_SESSION['next'] ?? '');
            unset($_SESSION['next']);
            header('Location: ' . ($next !== '' ? $next : url()));
            exit;
        }
        $erro = $r === 'bloqueado'
            ? 'Demasiadas tentativas. Tenta outra vez daqui a ' . pin_blocked_minutes() . ' min.'
            : 'PIN errado.';
    } elseif (!$isPost) {
        $_SESSION['next'] = './' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
    }
    if (pin_blocked_minutes() > 0 && $erro === null) {
        $erro = 'Demasiadas tentativas. Tenta outra vez daqui a ' . pin_blocked_minutes() . ' min.';
    }
    render('pin', ['modo' => 'entrar', 'erro' => $erro, 'len' => (int) setting('pin_len', '4')], null, 'Entrar');
    exit;
}

// ---------------------------------------------------------------- Páginas
switch ($p) {

    case 'mes':
        $ym = (string) ($_GET['m'] ?? current_month());
        if (!valid_month($ym) || $ym > current_month()) {
            $ym = current_month();
        }
        render('mes', ['md' => month_data($ym), 'ym' => $ym], 'mes', mes_nome($ym));
        break;

    case 'editar':
        $d = (string) ($_REQUEST['d'] ?? today());
        if (!valid_date($d) || $d > today()) {
            $d = today();
        }
        $ym = substr($d, 0, 7);

        if ($isPost) {
            check_csrf();
            $acao = (string) ($_POST['acao'] ?? 'guardar');
            if ($acao === 'apagar') {
                delete_day($d);
                flash(data_longa($d) . ': registo apagado.');
            } else {
                $cents = parse_eur((string) ($_POST['valor'] ?? ''));
                if ($cents === null) {
                    flash('Valor inválido. Escreve só o número, por exemplo 31,20.', 'erro');
                    redirect(['p' => 'editar', 'd' => $d]);
                }
                save_day($d, $cents);
                flash(data_longa($d) . ': ' . eur($cents) . ' guardado.');
            }
            redirect(['p' => 'mes', 'm' => $ym], '#d-' . $d);
        }

        $md = month_data($ym);
        $spent = get_day($d);
        $diffAtual = ($spent !== null && $md['budget'] !== null) ? $md['budget'] - $spent : 0;
        render('editar', [
            'd' => $d,
            'md' => $md,
            'spent' => $spent,
            'saldoBase' => ($md['saldo'] ?? 0) - $diffAtual,
            'prev' => (new DateTimeImmutable($d))->modify('-1 day')->format('Y-m-d'),
            'next' => $d < today() ? (new DateTimeImmutable($d))->modify('+1 day')->format('Y-m-d') : null,
        ], null, 'Editar dia');
        break;

    case 'relatorios':
        $years = years_with_data();
        $year = (int) ($_GET['ano'] ?? date('Y'));
        if (!in_array($year, $years, true)) {
            $year = (int) date('Y');
        }
        render('relatorios', ['rep' => year_report($year), 'years' => $years], 'rel', 'Relatórios');
        break;

    case 'definicoes':
        if ($isPost) {
            check_csrf();
            $acao = (string) ($_POST['acao'] ?? '');

            if ($acao === 'budget') {
                $cents = parse_eur((string) ($_POST['budget'] ?? ''));
                if ($cents === null) {
                    flash('Budget inválido. Escreve só o número, por exemplo 40,00.', 'erro');
                } else {
                    $from = ($_POST['desde'] ?? '') === 'proximo' ? add_months(current_month(), 1) : current_month();
                    set_setting('keep_budget', isset($_POST['manter']) ? '1' : '0');
                    set_budget($from, $cents);
                    flash('Budget de ' . eur($cents) . ' por dia a partir de ' . mb_strtolower(mes_nome($from)) . '.');
                }
            } elseif ($acao === 'lembrete') {
                $hora = (string) ($_POST['hora'] ?? '21:00');
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora)) {
                    $hora = '21:00';
                }
                set_setting('reminder_on', isset($_POST['ativo']) ? '1' : '0');
                set_setting('reminder_time', $hora);
                set_setting('reminder_only_missing', isset($_POST['so_falta']) ? '1' : '0');
                flash('Lembrete guardado.');
            } elseif ($acao === 'seguranca') {
                $min = (int) ($_POST['bloquear'] ?? 5);
                set_setting('lock_minutes', (string) (in_array($min, [1, 5, 15, 60], true) ? $min : 5));
                flash('Segurança guardada.');
            } elseif ($acao === 'pin') {
                $atual = (string) ($_POST['atual'] ?? '');
                $novo = (string) ($_POST['novo'] ?? '');
                if (!password_verify($atual, (string) setting('pin_hash', ''))) {
                    flash('O PIN atual está errado.', 'erro');
                } elseif (!pin_format_ok($novo)) {
                    flash('O novo PIN tem de ter entre 4 e 6 algarismos.', 'erro');
                } elseif ($novo !== (string) ($_POST['novo2'] ?? '')) {
                    flash('Os dois novos PIN não são iguais.', 'erro');
                } else {
                    set_pin($novo);
                    flash('PIN alterado.');
                }
            }
            redirect(['p' => 'definicoes'], '#' . h($acao));
        }

        $keys = push_keys();
        render('definicoes', [
            'budgetAtual' => budget_for_month(current_month()),
            'budgetProximo' => (function () {
                $st = db()->prepare('SELECT daily_cents FROM budgets WHERE month = ?');
                $st->execute([add_months(current_month(), 1)]);
                $v = $st->fetchColumn();
                return $v === false ? null : (int) $v;
            })(),
            'manter' => setting('keep_budget', '1') === '1',
            'lembrete' => setting('reminder_on', '0') === '1',
            'hora' => setting('reminder_time', '21:00'),
            'soFalta' => setting('reminder_only_missing', '1') === '1',
            'bloquear' => (int) setting('lock_minutes', '5'),
            'pushKey' => $keys['publicKey'] ?? null,
            'pushDevices' => push_count(),
        ], 'def', 'Definições');
        break;

    case 'exportar':
        $periodo = in_array($_GET['periodo'] ?? '', ['tudo', 'ano', 'mes'], true) ? $_GET['periodo'] : 'tudo';
        match ($_GET['formato'] ?? 'csv') {
            'xlsx' => export_xlsx($periodo),
            'sqlite' => export_sqlite(),
            default => export_csv($periodo),
        };

    case 'push':
        // API usada pelo JavaScript das Definições para registar este dispositivo.
        header('Content-Type: application/json');
        if (!$isPost) {
            http_response_code(405);
            exit;
        }
        check_csrf((string) ($_SERVER['HTTP_X_CSRF'] ?? ''));
        $in = json_decode((string) file_get_contents('php://input'), true) ?: [];
        $res = ['ok' => false];
        switch ($in['acao'] ?? '') {
            case 'ativar':
                $res['ok'] = push_save((array) ($in['subscription'] ?? []));
                break;
            case 'desativar':
                push_delete((string) ($in['endpoint'] ?? ''));
                $res['ok'] = true;
                break;
            case 'testar':
                [$sent, $failed] = push_send_all('Budget Diário', 'Notificação de teste: está tudo a funcionar.');
                $res = ['ok' => $sent > 0, 'enviados' => $sent, 'falhados' => $failed];
                break;
        }
        $res['dispositivos'] = push_count();
        echo json_encode($res);
        exit;

    default:
        redirect();
}
