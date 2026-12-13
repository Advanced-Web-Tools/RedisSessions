<?php
/*
 *  Copyright (c) 2026 Stefan Crkvenjakov
 *  Username: stefan
 *  GitHub: https://github.com/ElStefanos
 *
 * File: RedisSessionException.php
 * Created: 12/12/2026, 23:49
 *
 * This file is part of the Advanced-Web-Tools-Framework project.
 * All rights reserved.
 *
 *
 */

namespace RedisSessions\service\exceptions;

use exception\ExceptionBase;

class RedisSessionException extends ExceptionBase
{

    public function buildMessage(): string
    {
        return "RedisSessions Exception: " . $this->getMessage();
    }
}