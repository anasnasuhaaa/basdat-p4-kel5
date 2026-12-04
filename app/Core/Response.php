<?php

declare(strict_types=1);

namespace Farmtech\Core;

final class Response
{
    public function __construct(
        public readonly string $body = '',
        public readonly int $status = 200,
        public readonly array $headers = [],
    ) {
    }

    public static function redirect(string $path): self
    {
        if (!str_starts_with($path, '/') || preg_match('~^//|[\\\\\x00-\x20]~', $path)) {
            throw new \InvalidArgumentException('Invalid redirect location');
        }
        return new self('', 303, ['Location' => $path]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $this->body;
    }
}
