<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup\Database;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;

/** mysqldump / pg_dump and mysql / psql for restore, when the host allows running them. */
final class NativeDumper
{
    public function __construct(private readonly Connection $db) {}

    public static function canRunProcesses(): bool
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return function_exists('proc_open') && ! in_array('proc_open', $disabled, true);
    }

    /** Path of the dump tool for this driver, or null (not MySQL/PostgreSQL, not found, or processes disabled). */
    public function dumpBinary(): ?string
    {
        return match ($this->db->getDriverName()) {
            'mysql', 'mariadb' => $this->mysqlTool('mariadb-dump', 'mysqldump'),
            'pgsql' => $this->binary('pg_dump'),
            default => null,
        };
    }

    public function restoreBinary(): ?string
    {
        return match ($this->db->getDriverName()) {
            'mysql', 'mariadb' => $this->mysqlTool('mariadb', 'mysql'),
            'pgsql' => $this->binary('psql'),
            default => null,
        };
    }

    public function dump(string $file): void
    {
        $binary = $this->dumpBinary() ?? throw new RuntimeException('No dump tool available.');
        $c = $this->db->getConfig();

        $command = $this->db->getDriverName() === 'pgsql'
            ? [$binary, '--no-owner', '--no-privileges', '--clean', '--if-exists', '--file='.$file, ...$this->pgArgs($c)]
            : [$binary, '--single-transaction', '--skip-lock-tables', '--no-tablespaces', '--routines', '--default-character-set=utf8mb4',
                // GTID statements break restoring into a server with its own GTID history (MySQL only; MariaDB's tool lacks the flag).
                ...($this->isMariaDbTool($binary) ? [] : ['--set-gtid-purged=OFF']),
                '--result-file='.$file, ...$this->mysqlArgs($c)];

        $result = Process::timeout(3600)->env($this->env($c))->run($command);
        if (! $result->successful()) {
            throw new RuntimeException(trim($result->errorOutput()) ?: 'Dump failed.');
        }
    }

    public function restore(string $file): void
    {
        $binary = $this->restoreBinary() ?? throw new RuntimeException('No restore tool available.');
        $c = $this->db->getConfig();

        $command = $this->db->getDriverName() === 'pgsql'
            ? [$binary, '--quiet', '--set=ON_ERROR_STOP=1', '--file='.$file, ...$this->pgArgs($c)]
            : [$binary, '--default-character-set=utf8mb4', ...$this->mysqlArgs($c)];

        $process = Process::timeout(3600)->env($this->env($c));
        if ($this->db->getDriverName() !== 'pgsql') {
            $process = $process->input(fopen($file, 'rb'));
        }
        $result = $process->run($command);
        if (! $result->successful()) {
            throw new RuntimeException(trim($result->errorOutput()) ?: 'Restore failed.');
        }
    }

    /**
     * A MariaDB server needs MariaDB's own tools (MySQL's mysqldump queries
     * tables MariaDB does not have); without them the PHP dumper is used.
     */
    private function mysqlTool(string $mariadbName, string $mysqlName): ?string
    {
        if (! $this->isMariaDbServer()) {
            return $this->binary($mysqlName);
        }

        foreach ([$mariadbName, $mysqlName] as $name) {
            if (($binary = $this->binary($name)) !== null && $this->isMariaDbTool($binary)) {
                return $binary;
            }
        }

        return null;
    }

    private function isMariaDbServer(): bool
    {
        return $this->db->getDriverName() === 'mariadb'
            || str_contains((string) $this->db->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION), 'MariaDB');
    }

    private function isMariaDbTool(string $binary): bool
    {
        return str_contains(Process::run([$binary, '--version'])->output(), 'MariaDB');
    }

    private function binary(?string $name): ?string
    {
        if ($name === null || ! self::canRunProcesses()) {
            return null;
        }
        $configured = (string) config('dk-backup.binaries.'.$name);
        if ($configured !== '') {
            return is_executable($configured) ? $configured : null;
        }

        return (new ExecutableFinder)->find($name, null, ['/usr/bin', '/usr/local/bin', '/opt/homebrew/bin', '/usr/local/mysql/bin']);
    }

    /**
     * @param  array<string, mixed>  $c
     * @return list<string>
     */
    private function mysqlArgs(array $c): array
    {
        $args = ['--user='.$c['username']];
        if (! empty($c['unix_socket'])) {
            $args[] = '--socket='.$c['unix_socket'];
        } else {
            $args[] = '--host='.($c['host'] ?? '127.0.0.1');
            $args[] = '--port='.($c['port'] ?? 3306);
        }
        $args[] = (string) $c['database'];

        return $args;
    }

    /**
     * @param  array<string, mixed>  $c
     * @return list<string>
     */
    private function pgArgs(array $c): array
    {
        return ['--host='.($c['host'] ?? '127.0.0.1'), '--port='.($c['port'] ?? 5432), '--username='.$c['username'], '--dbname='.$c['database']];
    }

    /**
     * Passwords go through the environment, never the command line.
     *
     * @param  array<string, mixed>  $c
     * @return array<string, string>
     */
    private function env(array $c): array
    {
        $password = (string) ($c['password'] ?? '');

        return $this->db->getDriverName() === 'pgsql' ? ['PGPASSWORD' => $password] : ['MYSQL_PWD' => $password];
    }
}
