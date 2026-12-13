<?php

use installer\interfaces\package\actions\IPostUpdate;

final class RedisSessionsUpdate implements IPostUpdate
{
    public function postUpdate(int $packageId, string $packageName): void
    {
        require_once __DIR__ . '/install.php';
        (new RedisSessionsInstall())->postInstall($packageId, $packageName);
    }
}
