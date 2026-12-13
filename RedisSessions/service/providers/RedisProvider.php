<?php
namespace  RedisSessions\service\providers;
use RedisSessions\service\implementation\SessionHandler as RS;
use service\ServiceProviderBase;
use session\SessionHandler as SH;
class RedisProvider extends ServiceProviderBase
{

    public static function getName(): string
    {
        return "redis_sessions";
    }

    public static function getNamespace(): string
    {
        return RS::class;
    }

    public static function getReplaceNamespace(): string
    {
        return SH::class;
    }
}