<?php
declare(strict_types=1);

namespace Icars\AI;

/** Tiny locked JSON file shared by all PHP workers (circuit-breaker state, learned provider quirks). */
final class AIState
{
    public function __construct(private string $file)
    {
    }

    public function read(): array
    {
        $raw  = @file_get_contents($this->file);
        $data = $raw ? json_decode($raw, true) : null;
        return is_array($data) ? $data : [];
    }

    /** Atomically read-modify-write. Failures to persist never break the request. */
    public function update(callable $mutator): array
    {
        $dir = dirname($this->file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $fh = @fopen($this->file, 'c+');
        if (!$fh) {
            return $mutator($this->read());
        }
        flock($fh, LOCK_EX);
        $data = json_decode((string)stream_get_contents($fh), true);
        $data = $mutator(is_array($data) ? $data : []);
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($data));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
        return $data;
    }
}
