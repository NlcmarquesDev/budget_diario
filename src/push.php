<?php
declare(strict_types=1);

/*
 * Notificações (lembrete diário) por Web Push.
 * Precisa da biblioteca minishlink/web-push: corre `composer install` na pasta da app.
 * Sem ela, a app funciona na mesma; só os lembretes ficam indisponíveis.
 */

function push_available(): bool
{
    static $ok = null;
    if ($ok === null) {
        $autoload = APP_ROOT . '/vendor/autoload.php';
        $ok = is_file($autoload);
        if ($ok) {
            require_once $autoload;
        }
    }
    return $ok;
}

/** Chaves VAPID: geradas automaticamente na primeira vez e guardadas na base de dados. */
function push_keys(): ?array
{
    if (!push_available()) {
        return null;
    }
    $pub = setting('vapid_public');
    $priv = setting('vapid_private');
    if (!$pub || !$priv) {
        $keys = \Minishlink\WebPush\VAPID::createVapidKeys();
        $pub = $keys['publicKey'];
        $priv = $keys['privateKey'];
        set_setting('vapid_public', $pub);
        set_setting('vapid_private', $priv);
    }
    return ['publicKey' => $pub, 'privateKey' => $priv];
}

function push_count(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM push_subscriptions')->fetchColumn();
}

function push_save(array $sub): bool
{
    $endpoint = (string) ($sub['endpoint'] ?? '');
    $p256dh = (string) ($sub['keys']['p256dh'] ?? '');
    $auth = (string) ($sub['keys']['auth'] ?? '');
    if (!str_starts_with($endpoint, 'https://') || $p256dh === '' || $auth === '') {
        return false;
    }
    db()->prepare('INSERT INTO push_subscriptions (endpoint, p256dh, auth, created_at) VALUES (?, ?, ?, ?)
                   ON CONFLICT(endpoint) DO UPDATE SET p256dh = excluded.p256dh, auth = excluded.auth')
        ->execute([$endpoint, $p256dh, $auth, date('c')]);
    return true;
}

function push_delete(string $endpoint): void
{
    db()->prepare('DELETE FROM push_subscriptions WHERE endpoint = ?')->execute([$endpoint]);
}

/** Envia para todos os dispositivos registados. Devolve [enviados, falhados]. */
function push_send_all(string $title, string $body, string $url = './?p=editar'): array
{
    $keys = push_keys();
    if ($keys === null) {
        return [0, 0];
    }
    $webPush = new \Minishlink\WebPush\WebPush([
        'VAPID' => [
            'subject' => VAPID_SUBJECT,
            'publicKey' => $keys['publicKey'],
            'privateKey' => $keys['privateKey'],
        ],
    ]);
    $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url], JSON_UNESCAPED_UNICODE);

    foreach (db()->query('SELECT endpoint, p256dh, auth FROM push_subscriptions') as $r) {
        $webPush->queueNotification(
            \Minishlink\WebPush\Subscription::create([
                'endpoint' => $r['endpoint'],
                'keys' => ['p256dh' => $r['p256dh'], 'auth' => $r['auth']],
            ]),
            $payload
        );
    }

    $sent = 0;
    $failed = 0;
    foreach ($webPush->flush() as $report) {
        if ($report->isSuccess()) {
            $sent++;
        } else {
            $failed++;
            if ($report->isSubscriptionExpired()) {
                push_delete($report->getEndpoint()); // dispositivo já não existe
            }
        }
    }
    return [$sent, $failed];
}
