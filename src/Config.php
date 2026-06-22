<?php

declare(strict_types=1);

namespace App;

/*
 * Minimal .env reader. Laravel gives you config() + the dotenv package; here we
 * parse the file by hand to stay within the four allowed Composer packages.
 * Format handled: KEY=VALUE lines; blank lines and "#" comments are skipped.
 * Intentionally naive (no quoting/escaping) — the config here is simple.
 */
final class Config
{
    /** @var array<string,string> */
    private array $values;

    /** @param array<string,string> $values */
    private function __construct(array $values)
    {
        $this->values = $values;
    }

    public static function fromEnvFile(string $path): self
    {
        $values = [];

        if (is_file($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $pos = strpos($line, '=');
                if ($pos === false) {
                    continue;
                }
                $key = trim(substr($line, 0, $pos));
                $value = trim(substr($line, $pos + 1));
                $values[$key] = $value;
            }
        }

        return new self($values);
    }

    public function get(string $key, ?string $default = null): ?string
    {
        // Real environment variables win over the .env file.
        $env = getenv($key);
        if ($env !== false) {
            return $env;
        }

        return $this->values[$key] ?? $default;
    }
}
