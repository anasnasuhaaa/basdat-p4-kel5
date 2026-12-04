<?php

declare(strict_types=1);

chdir(dirname(__DIR__));
$failed = false;
foreach (['app', 'bootstrap', 'config', 'public', 'resources', 'routes', 'scripts', 'tests'] as $path) {
    if (!is_dir($path)) {
        continue;
    }
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            passthru(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()), $code);
            $failed = $failed || $code !== 0;
        }
    }
}
exit($failed ? 1 : 0);
