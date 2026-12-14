<?php
declare(strict_types=1);

function start_session(): void
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('budgetdiario');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $https,
    ]);
    session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
}

function csrf_token(): string
{
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function check_csrf(?string $token = null): void
{
    $token ??= (string) ($_POST['csrf'] ?? '');
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit('Pedido inválido. Volta atrás, atualiza a página e tenta outra vez.');
    }
}

function pin_is_set(): bool
{
    return setting('pin_hash') !== null;
}

function pin_format_ok(string $pin): bool
{
    return (bool) preg_match('/^\d{4,6}$/', $pin);
}

function set_pin(string $pin): void
{
    set_setting('pin_hash', password_hash($pin, PASSWORD_DEFAULT));
    set_setting('pin_len', (string) strlen($pin));
    set_setting('pin_fails', '0');
    set_setting('pin_blocks', '0');
    set_setting('pin_block_until', '0');
}

/**
 * Verifica o PIN. Ao fim de 5 tentativas erradas bloqueia 5 minutos;
 * cada novo bloqueio dura o dobro (até 24 horas).
 * Devolve 'ok', 'errado' ou 'bloqueado'.
 */
function try_pin(string $pin): string
{
    if (time() < (int) setting('pin_block_until', '0')) {
        return 'bloqueado';
    }
    if (password_verify($pin, (string) setting('pin_hash', ''))) {
        set_setting('pin_fails', '0');
        set_setting('pin_blocks', '0');
        return 'ok';
    }
    $fails = (int) setting('pin_fails', '0') + 1;
    if ($fails >= 5) {
        $blocks = (int) setting('pin_blocks', '0');
        $secs = min(300 * (2 ** $blocks), 86400);
        set_setting('pin_block_until', (string) (time() + $secs));
        set_setting('pin_blocks', (string) ($blocks + 1));
        $fails = 0;
    }
    set_setting('pin_fails', (string) $fails);
    return 'errado';
}

function pin_blocked_minutes(): int
{
    $left = (int) setting('pin_block_until', '0') - time();
    return $left > 0 ? (int) ceil($left / 60) : 0;
}

/** A app bloqueia sozinha depois de X minutos sem uso (Definições › Bloquear após). */
function is_unlocked(): bool
{
    if (empty($_SESSION['unlocked'])) {
        return false;
    }
    $limit = max(1, (int) setting('lock_minutes', '5')) * 60;
    if (time() - (int) ($_SESSION['last_seen'] ?? 0) > $limit) {
        lock();
        return false;
    }
    $_SESSION['last_seen'] = time();
    return true;
}

function unlock(): void
{
    session_regenerate_id(true);
    $_SESSION['unlocked'] = true;
    $_SESSION['last_seen'] = time();
}

function lock(): void
{
    unset($_SESSION['unlocked'], $_SESSION['last_seen']);
}
