<?php
function loadFileCache(): array
{
    $cacheFile = 'build/.file_cache.json';

    if (!file_exists($cacheFile)) {
        echo color("Cache file not found. Creating new one.\n", COLOR_YELLOW);
        file_put_contents($cacheFile, '{}');
        return [];
    }

    $cacheContent = file_get_contents($cacheFile);
    return json_decode($cacheContent, true) ?: [];
}

function saveFileCache(array $cache): void
{
    $cacheFile = 'build/.file_cache.json';
    file_put_contents($cacheFile, json_encode($cache, JSON_PRETTY_PRINT));
}

function createZip(array $manifest, array $devEnv): string {
    $cache = $devEnv['build_mode'] === 'dev_fast' ? loadFileCache() : [];

    $buildSaveFormat = $devEnv['build_save_format'] ?? '<name>-<version>';

    $name = $manifest['name'] ?? 'UnknownApp';

    $zipFileName = str_replace(
        ['<name>', '<version>', '<description>', '<author>', '<license>'],
        [
            $name,
            $manifest["version"],
            $manifest['description'] ?? 'No description',
            $manifest['author'] ?? 'Unknown Author',
            $manifest['license'] ?? 'Unknown License'
        ],
        $buildSaveFormat
    );

    $releaseFolder = $devEnv['release_folder'] ?? 'releases';

    if (!is_dir($releaseFolder)) {
        mkdir($releaseFolder, 0777, true);
    }

    if($devEnv["build_mode"] === "dev_fast")
        $zipFileName .= "-dev_fast";

    $zipFilePath = $releaseFolder . DIRECTORY_SEPARATOR . $zipFileName . '.zip';

    if (!extension_loaded('zip')) throw new RuntimeException('PHP ZIP extension is required.');
    if ($zipFileName === '' || strpbrk($zipFileName, '/\\') !== false || str_contains($zipFileName, '..')) throw new RuntimeException('Invalid build filename.');
    $zip = new ZipArchive();

    $rootPath = realpath(NAME);

    if ($rootPath === false) {
        throw new RuntimeException("Error: Invalid path for '$name'. Make sure the plugin folder exists.\n");
    }

    if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($rootPath, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        $filesZipped = [];

        foreach ($files as $file) {
            if ($file->isLink()) throw new RuntimeException('Symbolic links are not supported in package archives.');
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($rootPath) + 1);
            $normalizedRelativePath = str_replace('\\', '/', $relativePath);

            if ($file->isDir()) {
                $zip->addEmptyDir($normalizedRelativePath);
            } else {
                if (($devEnv["build_mode"] ?? "") === "dev_fast") {

                    if(str_ends_with($filePath, 'manifest.json')) {
                        $zip->addFile($filePath, $normalizedRelativePath);
                        $filesZipped[] = $filePath;
                        continue;
                    }

                    if(str_starts_with($normalizedRelativePath, 'data/'))
                    {
                        $zip->addFile($filePath, $normalizedRelativePath);
                        $filesZipped[] = $filePath;
                        continue;
                    }

                    $currentHash = hash_file('sha256', $filePath);
                    if (isset($cache[$normalizedRelativePath]) &&
                        $cache[$normalizedRelativePath] === $currentHash) {
                        continue;
                    }
                    $cache[$normalizedRelativePath] = $currentHash;
                }
                $zip->addFile($filePath, $normalizedRelativePath);
                $filesZipped[] = $filePath;
            }
        }

        if (($devEnv["build_mode"] ?? "") === "dev_fast") {
            // Cache is saved only after the archive has been finalized.
        }

        foreach ($filesZipped as $file) {
            echo color("Added file: $file\n", COLOR_GREEN);
        }

        if (!$zip->close()) throw new RuntimeException('Failed to finalize ZIP archive.');
        if (($devEnv['build_mode'] ?? '') === 'dev_fast') saveFileCache($cache);
        echo color("Folder zipped successfully as '$zipFilePath'.\n", COLOR_GREEN);
    } else {
        throw new RuntimeException("Failed to create zip file.\n");
    }

    return $zipFilePath;
}
