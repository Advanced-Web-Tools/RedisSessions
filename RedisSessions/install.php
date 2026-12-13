<?php
use installer\interfaces\package\actions\IPostInstall;
use setting\Settings;
class RedisSessionsInstall implements IPostInstall
{
    public function postInstall(int $packageId, string $packageName): bool
    {
        $sm = new Settings();
        $sm->createSetting($packageId, "redis_sessions_enabled", "false", 0, "boolean", "Redis Sessions");
        $sm->createSetting($packageId, "redis_sessions_host", "localhost", 0, "text", "Redis Sessions");
        $sm->createSetting($packageId, "redis_sessions_port", "6379", 0, "number", "Redis Sessions");
        $sm->createSetting($packageId, "redis_sessions_password", "password", 0, "text", "Redis Sessions");
        return true;
    }
}
