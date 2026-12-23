<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DeployInfo
{
    public static function commit(): ?string
    {
        $gitDir = base_path('.git');
        $headFile = $gitDir . '/HEAD';

        if (!is_file($headFile)) {
            return null;
        }

        $head = trim((string) @file_get_contents($headFile));
        $hash = null;

        if (str_starts_with($head, 'ref:')) {
            $hash = self::readRef($gitDir, trim(substr($head, 4)));
        } elseif (preg_match('/^[0-9a-f]{40}$/i', $head)) {
            $hash = $head;
        }

        return $hash && preg_match('/^[0-9a-f]{40}$/i', $hash)
            ? strtolower(substr($hash, 0, 7))
            : null;
    }

    public static function branch(): ?string
    {
        $headFile = base_path('.git/HEAD');

        if (!is_file($headFile)) {
            return null;
        }

        $head = trim((string) @file_get_contents($headFile));

        if (str_starts_with($head, 'ref: refs/heads/')) {
            return trim(substr($head, strlen('ref: refs/heads/'))) ?: null;
        }

        return null;
    }

    public static function latestMigration(): ?string
    {
        try {
            $migration = DB::table('migrations')->orderByDesc('id')->value('migration');

            return $migration ? (string) $migration : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function readRef(string $gitDir, string $ref): ?string
    {
        if ($ref === '' || str_contains($ref, '..')) {
            return null;
        }

        $refFile = $gitDir . '/' . $ref;

        if (is_file($refFile)) {
            return trim((string) @file_get_contents($refFile));
        }

        $packedRefs = $gitDir . '/packed-refs';

        if (is_file($packedRefs)) {
            foreach (file($packedRefs, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (str_starts_with($line, '#') || str_starts_with($line, '^')) {
                    continue;
                }

                $parts = preg_split('/\s+/', trim($line), 2);

                if (($parts[1] ?? null) === $ref) {
                    return trim((string) $parts[0]);
                }
            }
        }

        return null;
    }
}
