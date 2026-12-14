<?php
declare(strict_types=1);

/**
 * Budget diário de um mês, em cêntimos (ou null se não houver).
 * Com "manter nos meses seguintes" ligado, um mês sem budget próprio herda o último budget definido.
 * Quando um mês até ao atual herda um budget, esse valor fica gravado nesse mês,
 * para que o histórico não mude se mais tarde alterares o budget ou desligares a opção.
 */
function budget_for_month(string $ym): ?int
{
    $st = db()->prepare('SELECT daily_cents FROM budgets WHERE month = ?');
    $st->execute([$ym]);
    $v = $st->fetchColumn();
    if ($v !== false) {
        return (int) $v;
    }
    if (setting('keep_budget', '1') !== '1') {
        return null;
    }
    $st = db()->prepare('SELECT daily_cents FROM budgets WHERE month < ? ORDER BY month DESC LIMIT 1');
    $st->execute([$ym]);
    $v = $st->fetchColumn();
    if ($v === false) {
        return null;
    }
    if ($ym <= current_month()) {
        set_budget($ym, (int) $v);
    }
    return (int) $v;
}

function set_budget(string $ym, int $cents): void
{
    db()->prepare('INSERT INTO budgets (month, daily_cents) VALUES (?, ?)
                   ON CONFLICT(month) DO UPDATE SET daily_cents = excluded.daily_cents')
        ->execute([$ym, $cents]);
}

function get_day(string $date): ?int
{
    $st = db()->prepare('SELECT spent_cents FROM days WHERE date = ?');
    $st->execute([$date]);
    $v = $st->fetchColumn();
    return $v === false ? null : (int) $v;
}

function save_day(string $date, int $cents): void
{
    db()->prepare('INSERT INTO days (date, spent_cents, updated_at) VALUES (?, ?, ?)
                   ON CONFLICT(date) DO UPDATE SET spent_cents = excluded.spent_cents, updated_at = excluded.updated_at')
        ->execute([$date, $cents, date('c')]);
}

function delete_day(string $date): void
{
    db()->prepare('DELETE FROM days WHERE date = ?')->execute([$date]);
}

/**
 * Todos os números de um mês. O saldo conta só os dias registados e recomeça do zero em cada mês.
 */
function month_data(string $ym): array
{
    $first = new DateTimeImmutable($ym . '-01');
    $n = (int) $first->format('t');
    $today = today();
    $budget = budget_for_month($ym);

    $st = db()->prepare('SELECT date, spent_cents FROM days WHERE date BETWEEN ? AND ?');
    $st->execute([$ym . '-01', $ym . '-' . $n]);
    $spentByDate = [];
    foreach ($st as $r) {
        $spentByDate[$r['date']] = (int) $r['spent_cents'];
    }

    $rows = [];
    $cumSpent = 0;
    $cumSaldo = 0;
    $registered = 0;
    $dentro = 0;
    $acima = 0;
    $missingPast = [];
    $elapsed = 0;

    for ($d = 1; $d <= $n; $d++) {
        $date = sprintf('%s-%02d', $ym, $d);
        if ($date > $today) {
            break; // dias futuros não entram na lista nem nas contas do saldo
        }
        $elapsed++;
        $spent = $spentByDate[$date] ?? null;
        $row = [
            'date' => $date,
            'day' => $d,
            'today' => $date === $today,
            'spent' => $spent,
            'diff' => null,
            'cum_spent' => null,
            'cum_saldo' => null,
        ];
        if ($spent !== null) {
            $registered++;
            $cumSpent += $spent;
            $row['cum_spent'] = $cumSpent;
            if ($budget !== null) {
                $diff = $budget - $spent;
                $cumSaldo += $diff;
                $row['diff'] = $diff;
                $row['cum_saldo'] = $cumSaldo;
                $diff >= 0 ? $dentro++ : $acima++;
            }
        } elseif ($date !== $today) {
            $missingPast[] = $date;
        }
        $rows[] = $row;
    }

    $monthBudget = $budget === null ? null : $budget * $n;
    $available = $monthBudget === null ? null : $monthBudget - $cumSpent;
    $openDays = $n - $registered; // dias ainda sem valor (por registar + futuros)

    if ($ym < current_month()) {
        $status = 'fechado';
    } elseif ($ym === current_month()) {
        $status = 'atual';
    } else {
        $status = 'futuro';
    }

    return [
        'month' => $ym,
        'status' => $status,
        'days_in_month' => $n,
        'elapsed' => $elapsed,
        'budget' => $budget,
        'month_budget' => $monthBudget,
        'spent' => $cumSpent,
        'registered' => $registered,
        'saldo' => $budget === null ? null : $cumSaldo,
        'available' => $available,
        'open_days' => $openDays,
        'per_day' => ($available !== null && $openDays > 0) ? intdiv($available, $openDays) : null,
        'dentro' => $dentro,
        'acima' => $acima,
        'missing_past' => $missingPast,
        'today_registered' => isset($spentByDate[$today]),
        'used_ratio' => ($monthBudget ?: 0) > 0 ? $cumSpent / $monthBudget : 0.0,
        'elapsed_ratio' => $elapsed / $n,
        'rows' => $rows,
    ];
}

/** Meses com dados (dias ou budget), do mais antigo até ao mês atual. */
function first_month(): string
{
    $a = db()->query('SELECT MIN(substr(date, 1, 7)) FROM days')->fetchColumn();
    $b = db()->query('SELECT MIN(month) FROM budgets')->fetchColumn();
    $all = array_filter([$a, $b, current_month()]);
    return min($all);
}

function years_with_data(): array
{
    $first = (int) substr(first_month(), 0, 4);
    return range((int) date('Y'), $first);
}

/** Relatório de um ano: só meses já fechados que tenham dados. */
function year_report(int $year): array
{
    $months = [];
    $tot = ['month_budget' => 0, 'spent' => 0, 'saldo' => 0, 'dentro' => 0, 'acima' => 0, 'registered' => 0, 'pos' => 0, 'neg' => 0];
    $first = first_month();

    for ($m = 1; $m <= 12; $m++) {
        $ym = sprintf('%04d-%02d', $year, $m);
        if ($ym >= current_month() || $ym < $first) {
            continue;
        }
        $md = month_data($ym);
        if ($md['registered'] === 0 && $md['budget'] === null) {
            continue;
        }
        $months[] = $md;
        $tot['month_budget'] += $md['month_budget'] ?? 0;
        $tot['spent'] += $md['spent'];
        $tot['saldo'] += $md['saldo'] ?? 0;
        $tot['dentro'] += $md['dentro'];
        $tot['acima'] += $md['acima'];
        $tot['registered'] += $md['registered'];
        if ($md['saldo'] !== null) {
            $md['saldo'] >= 0 ? $tot['pos']++ : $tot['neg']++;
        }
    }

    $best = null;
    $worst = null;
    foreach ($months as $md) {
        if ($md['saldo'] === null) {
            continue;
        }
        if ($best === null || $md['saldo'] > $best['saldo']) {
            $best = $md;
        }
        if ($worst === null || $md['saldo'] < $worst['saldo']) {
            $worst = $md;
        }
    }

    return ['year' => $year, 'months' => array_reverse($months), 'tot' => $tot, 'best' => $best, 'worst' => $worst];
}
