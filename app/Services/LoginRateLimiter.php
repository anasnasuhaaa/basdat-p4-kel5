<?php

declare(strict_types=1);

namespace Farmtech\Services;

use RuntimeException;

final class LoginRateLimiter
{
    private const WINDOW = 600;

    public function __construct(private readonly string $path)
    {
    }

    public function attempt(string $ip, string $email): bool
    {
        $directory = dirname($this->path);
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Penyimpanan pembatas login tidak tersedia');
        }
        $file = fopen($this->path, 'c+');
        if ($file === false) {
            throw new RuntimeException('Pembatas login tidak tersedia');
        }
        try {
            if (!flock($file, LOCK_EX)) {
                throw new RuntimeException('Pembatas login tidak dapat dikunci');
            }
            $now = time();
            $stored = stream_get_contents($file);
            $entries = $stored === '' ? [] : json_decode($stored, true, 512, JSON_THROW_ON_ERROR);
            $entries = array_filter($entries, static fn (array $entry): bool => $entry['expires'] > $now);
            $limits = [hash('sha256', 'ip:' . $ip) => 30, hash('sha256', 'email:' . $email) => 8];

            foreach ($limits as $key => $limit) {
                if (($entries[$key]['count'] ?? 0) >= $limit) {
                    return false;
                }
            }
            foreach ($limits as $key => $limit) {
                $entries[$key] ??= ['count' => 0, 'expires' => $now + self::WINDOW];
                $entries[$key]['count']++;
            }

            $json = json_encode($entries, JSON_THROW_ON_ERROR);
            rewind($file);
            if (fwrite($file, $json) !== strlen($json) || !ftruncate($file, strlen($json)) || !fflush($file)) {
                throw new RuntimeException('Pembatas login tidak dapat disimpan');
            }
            return true;
        } finally {
            fclose($file);
        }
    }
}
