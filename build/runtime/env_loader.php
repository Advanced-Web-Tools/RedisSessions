<?php

function loadEnvConfig(): array {
    $options = getopt('', ['install', 'fast', 'no-install', 'action:']);
    $install = isset($options['install']);
    $noInstall = isset($options['no-install']);
    if ($install && $noInstall) throw new InvalidArgumentException('--install and --no-install are mutually exclusive.');

    $devEnvPath = __DIR__ . '/../dev_env.json';
    $devEnv = [];
    if (is_file($devEnvPath)) {
        $devEnv = json_decode(file_get_contents($devEnvPath), true);
        if (!is_array($devEnv) || !$devEnv) {
            throw new RuntimeException("Error: Invalid JSON in dev_env.json.\n");
        }
    } elseif (!$noInstall) {
        throw new RuntimeException("Error: dev_env.json not found.\n");
    }

    $devEnv['build_mode'] = isset($options['fast']) ? "dev_fast" : "dev";
    $devEnv['install'] = $install;
    $devEnv['no_install'] = $noInstall;
    $devEnv['action'] = $options['action'] ?? $devEnv['action'] ?? 'install';
    if (!in_array($devEnv['action'], ['install', 'update'], true)) throw new InvalidArgumentException('Action must be install or update.');

    return $devEnv;
}
