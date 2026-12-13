<?php

use RedisSessions\service\providers\RedisProvider;
use runtime\api\RuntimeAPI;
use runtime\enums\ERuntimeFlags;
use setting\Config;

require_once __DIR__ . '/vendor/autoload.php';

final class RedisSessions extends RuntimeAPI
{
    public function environmentSetup(): void
    {
        $this->setRuntimeFlag(ERuntimeFlags::ServiceProvider);
    }

    public function setup(): void
    {
        $provider = new RedisProvider();
        $enabled = Config::getConfig('RedisSessions', 'redis_sessions_enabled')?->getValue();
        $hostname = Config::getConfig('RedisSessions', 'redis_sessions_host')?->getValue();
        $port = Config::getConfig('RedisSessions', 'redis_sessions_port')?->getValue();

        if(empty(trim($hostname)) || empty(trim($port))) {
            $this->removeServiceProvider($provider);
        }

        if ($enabled === 'true' || $enabled === true) {
            $this->addServiceProvider($provider);
        } else {
            $this->removeServiceProvider($provider);
        }
    }

    public function main(): void
    {
        return;
    }
}
