<?php
namespace RedisSessions\service\implementation;

use Deprecated;
use Predis\Client;
use Predis\PredisException;
use Predis\Session\Handler as PredisHandler;
use RedisSessions\service\exceptions\RedisSessionException;
use session\interfaces\ISession;
use setting\Config;

class SessionHandler implements ISession
{
    private const int ROTATION_GRACE_SECONDS = 60;

    /**
     * @throws RedisSessionException
     */
    #[Deprecated(message: "Will be replaced with start()", since: "29.0.0")]
    public function SessionHandler(): bool
    {
        return self::start();
    }

    #[Deprecated(message: "Will be replaced with clear()", since: "29.0.0")]
    public function sessionClearing(): void
    {
        self::clear();
    }

    #[Deprecated(message: "Will be removed", since: "29.0.0")]
    public function sessionDumper(): void
    {
        //var_dump($_SESSION ?? []);
    }

    /** @inheritDoc
     * @throws RedisSessionException
     */
    public static function start(): bool
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return true;
        }

        if (session_status() !== PHP_SESSION_NONE || headers_sent()) {
            return false;
        }

        $connection = [
            'host' => (string) (Config::getConfig('RedisSessions', 'redis_sessions_host')?->getValue() ?? 'localhost'),
            'port' => (int) (Config::getConfig('RedisSessions', 'redis_sessions_port')?->getValue() ?? 6379),
        ];
        $password = (string) (Config::getConfig('RedisSessions', 'redis_sessions_password')?->getValue() ?? '');
        if ($password !== '') {
            $connection['password'] = $password;
        }

        $client = new Client($connection, ['prefix' => 'awt:session:']);
        $handler = new PredisHandler($client, ['gc_maxlifetime' => max(1, (int) ini_get('session.gc_maxlifetime'))]);
        if (!session_set_save_handler($handler, true)) {
            return false;
        }

        try {
            $started = session_start([
                'use_strict_mode' => 1,
                'cookie_samesite' => Config::getConfig('AWT', 'Session SameSite')?->getValue() === 'true' ? 'Strict' : 'Lax',
                'cookie_secure' => Config::getConfig('AWT', 'Session HTTPS Only')?->getValue() === 'true',
                'cookie_httponly' => Config::getConfig('AWT', 'Session HTTP Only')?->getValue() === 'true',
            ]);
        } catch (PredisException $exception) {
            throw new RedisSessionException($exception);
        }

        if (!$started) {
            return false;
        }

        $now = time();
        $info = $_SESSION['sessionInfo'] ?? [];
        $retiredAt = $info['retired_at'] ?? null;
        $expires = $info['expires'] ?? null;

        if (($retiredAt !== null && $now - (int) $retiredAt >= self::ROTATION_GRACE_SECONDS)
            || ($expires !== null && (int) $expires < $now)) {
            self::end();
            return false;
        }

        $interval = max(1, (int) (Config::getConfig('AWT', 'Session ID Regeneration Time')?->getValue() ?? 900));
        $info['started'] ??= $now;
        $info['regenerate_id'] ??= $now;
        if ($expires !== null) {
            $info['expires'] = $now + $interval;
        }
        $_SESSION['sessionInfo'] = $info;

        if ($retiredAt !== null || $now - (int) $info['regenerate_id'] >= $interval) {
            // Persist the retirement time under the old ID before switching to the new one.
            $_SESSION['sessionInfo']['retired_at'] = $retiredAt ?? $now;
            if (session_regenerate_id()) {
                unset($_SESSION['sessionInfo']['retired_at']);
                $_SESSION['sessionInfo']['regenerate_id'] = $now;
            } elseif ($retiredAt === null) {
                unset($_SESSION['sessionInfo']['retired_at']);
            }
        }

        return session_status() === PHP_SESSION_ACTIVE;
    }

    /** @inheritDoc */
    public static function get(string $key): mixed
    {
        if(session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        return $_SESSION[$key] ?? null;
    }

    /** @inheritDoc */
    public static function set(string $key, mixed $value, bool $replace = true): bool
    {
        if ((!$replace && array_key_exists($key, $_SESSION)) || session_status() !== PHP_SESSION_ACTIVE ) {
            return false;
        }

        $_SESSION[$key] = $value;
        return true;
    }

    /** @inheritDoc */
    public static function end(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        self::clear();
        return session_destroy();
    }

    /** @inheritDoc */
    public static function clear(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
    }

    public static function exists(string $key): bool
    {
        return self::get($key) !== null;
    }
}
