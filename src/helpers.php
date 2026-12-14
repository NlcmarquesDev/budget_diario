<?php
declare(strict_types=1);

const MESES = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
    'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
const MESES_CURTOS = [1 => 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
const DIAS_CURTOS = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
const DIAS_LONGOS = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];

function h(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function url(array $query = []): string
{
    return './' . ($query ? '?' . http_build_query($query) : '');
}

function redirect(array $query = [], string $hash = ''): never
{
    header('Location: ' . url($query) . $hash);
    exit;
}

/** Guarda uma mensagem para o próximo pedido, ou lê-a (e apaga-a). */
function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** 123456 → "1 234,56 €"; com $signed: "+1 234,56 €" / "−1 234,56 €". */
function eur(?int $cents, bool $signed = false, bool $symbol = true): string
{
    if ($cents === null) {
        return '—';
    }
    $txt = number_format(abs($cents) / 100, 2, ',', "\u{00A0}");
    $prefix = $signed ? ($cents >= 0 ? '+' : '−') : ($cents < 0 ? '−' : '');
    return $prefix . $txt . ($symbol ? "\u{00A0}€" : '');
}

/** Valor para um campo de texto: 6120 → "61,20". */
function eur_input(?int $cents): string
{
    return $cents === null ? '' : number_format($cents / 100, 2, ',', '');
}

/** Lê "31,20", "31.20", "1.234,56", "1 234,5", "40" → cêntimos. Devolve null se for inválido. */
function parse_eur(string $s): ?int
{
    $s = str_replace([' ', "\u{00A0}", "\u{202F}", '€'], '', trim($s));
    if ($s === '') {
        return null;
    }
    if (str_contains($s, ',')) {
        $s = str_replace('.', '', $s);   // pontos são separadores de milhares
        $s = str_replace(',', '.', $s);
    }
    if (!preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/', $s, $m)) {
        return null;
    }
    return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
}

function valid_date(string $d): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

function valid_month(string $m): bool
{
    return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m);
}

function today(): string
{
    return date('Y-m-d');
}

function current_month(): string
{
    return date('Y-m');
}

function add_months(string $ym, int $n): string
{
    return (new DateTimeImmutable($ym . '-01'))->modify(($n >= 0 ? '+' : '') . $n . ' month')->format('Y-m');
}

/** "2026-12" → "Dezembro 2026" */
function mes_nome(string $ym, bool $comAno = true): string
{
    [$y, $m] = explode('-', $ym);
    $nome = mb_convert_case(MESES[(int) $m], MB_CASE_TITLE, 'UTF-8');
    return $comAno ? "$nome $y" : $nome;
}

function dia_semana(string $date, bool $longo = false): string
{
    $w = (int) (new DateTimeImmutable($date))->format('w');
    return $longo ? DIAS_LONGOS[$w] : DIAS_CURTOS[$w];
}

/** "2026-12-04" → "Sexta, 4 dezembro" */
function data_longa(string $date): string
{
    $d = new DateTimeImmutable($date);
    return dia_semana($date, true) . ', ' . (int) $d->format('j') . ' ' . MESES[(int) $d->format('n')];
}

/** "2026-12-04" → "4 dez" */
function data_curta(string $date): string
{
    $d = new DateTimeImmutable($date);
    return (int) $d->format('j') . ' ' . MESES_CURTOS[(int) $d->format('n')];
}

function pct(float $v): string
{
    return number_format($v * 100, 1, ',', '') . '%';
}

function render(string $view, array $vars = [], ?string $tab = null, string $title = 'Budget Diário'): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/src/views/' . $view . '.php';
    $content = ob_get_clean();
    require APP_ROOT . '/src/views/layout.php';
}

/** Ícones simples em SVG (traço), usados nos ecrãs. */
function icon(string $name, int $size = 20): string
{
    $paths = [
        'esq'      => '<path d="M15 18l-6-6 6-6"/>',
        'dir'      => '<path d="M9 18l6-6-6-6"/>',
        'mais'     => '<path d="M12 5v14M5 12h14"/>',
        'fechar'   => '<path d="M6 6l12 12M18 6L6 18"/>',
        'aviso'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/>',
        'mes'      => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'rel'      => '<path d="M5 20V10M12 20V4M19 20v-7"/>',
        'def'      => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/>',
        'logo'     => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'apagar'   => '<path d="M9 5h11v14H9l-6-7z"/><path d="M13 10l4 4M17 10l-4 4"/>',
        'download' => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
    ];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? '') . '</svg>';
}
