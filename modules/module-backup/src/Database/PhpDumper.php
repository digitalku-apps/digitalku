<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup\Database;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Pure PHP database dump (for hosts without exec / mysqldump / pg_dump).
 *
 * Output is SQL for the same driver. Statements are separated by a marker
 * line written in the header, so restore never has to parse SQL:
 *   -- dk-backup-sql marker=<random>
 *   <statement>
 *   <marker>
 */
final class PhpDumper
{
    public const HEADER = '-- dk-backup-sql marker=';

    public function __construct(private readonly Connection $db) {}

    public function dump(string $file): void
    {
        $out = fopen($file, 'wb') ?: throw new RuntimeException("Cannot write {$file}");
        $marker = '-- dk:'.bin2hex(random_bytes(8));
        $write = function (string $sql) use ($out, $marker) {
            fwrite($out, rtrim($sql, "; \n").";\n".$marker."\n");
        };
        fwrite($out, self::HEADER.$marker."\n");
        fwrite($out, '-- driver: '.$this->db->getDriverName().', '.now()->toIso8601String()."\n");

        $driver = $this->db->getDriverName();
        $tables = $this->tables();
        $after = [];

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $write('SET FOREIGN_KEY_CHECKS=0');
        }

        foreach ($tables as $table) {
            [$create, $later] = $this->ddl($table);
            $write($create);
            $after = [...$after, ...$later];
            $this->data($table, $write);
            if ($driver === 'pgsql') {
                foreach ($this->pgSequenceResets($table) as $sql) {
                    $write($sql);
                }
            }
        }
        foreach ($after as $sql) {
            $write($sql);
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $write('SET FOREIGN_KEY_CHECKS=1');
        }
        fclose($out);
    }

    /** Run a dump made by dump() (drops every table first). */
    public static function restore(Connection $db, string $file): void
    {
        $in = fopen($file, 'rb') ?: throw new RuntimeException("Cannot read {$file}");
        $first = (string) fgets($in);
        if (! str_starts_with($first, self::HEADER)) {
            fclose($in);

            throw new RuntimeException('Not a Digitalku SQL dump.');
        }
        $marker = trim(substr($first, strlen(self::HEADER)));

        $schema = Schema::connection($db->getName());
        $schema->disableForeignKeyConstraints();
        $schema->dropAllViews();
        $schema->dropAllTables();

        try {
            $buffer = '';
            while (($line = fgets($in)) !== false) {
                if (rtrim($line, "\r\n") === $marker) {
                    $sql = trim($buffer);
                    if ($sql !== '' && ! str_starts_with($sql, '--')) {
                        $db->unprepared($sql);
                    }
                    $buffer = '';

                    continue;
                }
                if ($buffer === '' && str_starts_with($line, '-- ')) {
                    continue; // header comments
                }
                $buffer .= $line;
            }
        } finally {
            fclose($in);
            $schema->enableForeignKeyConstraints();
        }
    }

    /** @return list<string> */
    public function tables(): array
    {
        $schema = Schema::connection($this->db->getName());
        $current = $this->db->getDriverName() === 'pgsql'
            ? (string) ($this->db->selectOne('select current_schema() as s')->s ?? 'public')
            : null;
        $tables = [];
        foreach ($schema->getTables() as $table) {
            if ($current !== null && ($table['schema'] ?? $current) !== $current) {
                continue;
            }
            if (str_starts_with($table['name'], 'sqlite_')) {
                continue;
            }
            $tables[] = $table['name'];
        }
        sort($tables);

        return $tables;
    }

    /**
     * CREATE TABLE plus statements that must run after all data (indexes, foreign keys).
     *
     * @return array{0: string, 1: list<string>}
     */
    private function ddl(string $table): array
    {
        return match ($this->db->getDriverName()) {
            'sqlite' => $this->sqliteDdl($table),
            'mysql', 'mariadb' => [$this->mysqlDdl($table), []],
            'pgsql' => $this->pgsqlDdl($table),
            default => throw new RuntimeException('Unsupported driver '.$this->db->getDriverName()),
        };
    }

    /** @return array{0: string, 1: list<string>} */
    private function sqliteDdl(string $table): array
    {
        $rows = $this->db->select("select type, sql from sqlite_master where tbl_name = ? and sql is not null order by case type when 'table' then 0 else 1 end", [$table]);
        $create = '';
        $later = [];
        foreach ($rows as $row) {
            if ($row->type === 'table') {
                $create = (string) $row->sql;
            } else {
                $later[] = (string) $row->sql;
            }
        }

        return [$create, $later];
    }

    private function mysqlDdl(string $table): string
    {
        $row = (array) $this->db->selectOne('SHOW CREATE TABLE '.$this->quoteId($table));

        return (string) ($row['Create Table'] ?? array_values($row)[1] ?? '');
    }

    /**
     * Rebuilt from the schema (PostgreSQL has no SHOW CREATE TABLE).
     *
     * @return array{0: string, 1: list<string>}
     */
    private function pgsqlDdl(string $table): array
    {
        $schema = Schema::connection($this->db->getName());
        $columns = [];
        foreach ($schema->getColumns($table) as $column) {
            $type = (string) $column['type'];
            $default = $column['default'];
            if ($column['auto_increment'] || (is_string($default) && str_starts_with($default, 'nextval('))) {
                $type = str_starts_with($type, 'bigint') ? 'bigserial' : (str_starts_with($type, 'smallint') ? 'smallserial' : 'serial');
                $default = null;
            }
            $sql = $this->quoteId($column['name']).' '.$type;
            if (! $column['nullable']) {
                $sql .= ' not null';
            }
            if ($default !== null && $default !== '') {
                $sql .= ' default '.$default;
            }
            $columns[] = $sql;
        }

        $later = [];
        foreach ($schema->getIndexes($table) as $index) {
            $cols = implode(', ', array_map($this->quoteId(...), $index['columns']));
            if ($index['primary']) {
                $columns[] = "primary key ({$cols})";
            } elseif ($index['unique'] && $this->db->selectOne('select 1 as x from pg_constraint where conname = ? and contype = ?', [$index['name'], 'u']) !== null) {
                // Laravel's unique() makes a constraint; keep it one so later migrations can drop it.
                $later[] = 'alter table '.$this->quoteId($table).' add constraint '.$this->quoteId($index['name'])." unique ({$cols})";
            } else {
                $later[] = 'create '.($index['unique'] ? 'unique ' : '').'index '.$this->quoteId($index['name']).' on '.$this->quoteId($table)." ({$cols})";
            }
        }
        foreach ($schema->getForeignKeys($table) as $fk) {
            $later[] = 'alter table '.$this->quoteId($table).' add constraint '.$this->quoteId((string) $fk['name'])
                .' foreign key ('.implode(', ', array_map($this->quoteId(...), $fk['columns'])).')'
                .' references '.$this->quoteId($fk['foreign_table']).' ('.implode(', ', array_map($this->quoteId(...), $fk['foreign_columns'])).')'
                .($fk['on_delete'] ? ' on delete '.$fk['on_delete'] : '').($fk['on_update'] ? ' on update '.$fk['on_update'] : '');
        }

        return ['create table '.$this->quoteId($table)." (\n  ".implode(",\n  ", $columns)."\n)", $later];
    }

    /** @return list<string> */
    private function pgSequenceResets(string $table): array
    {
        $sql = [];
        foreach (Schema::connection($this->db->getName())->getColumns($table) as $column) {
            $default = (string) ($column['default'] ?? '');
            if ($column['auto_increment'] || str_starts_with($default, 'nextval(')) {
                $t = $this->db->getPdo()->quote($table);
                $c = $this->quoteId($column['name']);
                $sql[] = "select setval(pg_get_serial_sequence({$t}, ".$this->db->getPdo()->quote($column['name'])."), coalesce(max({$c}), 1), max({$c}) is not null) from ".$this->quoteId($table);
            }
        }

        return $sql;
    }

    /** @param  \Closure(string): void  $write */
    private function data(string $table, \Closure $write): void
    {
        $size = max(1, (int) config('dk-backup.rows_per_insert', 100));
        $pdo = $this->db->getPdo();
        [$true, $false] = $this->db->getDriverName() === 'pgsql' ? ['true', 'false'] : ['1', '0'];
        $prefix = null;
        $values = [];

        foreach ($this->db->table($table)->cursor() as $row) {
            $row = (array) $row;
            $prefix ??= 'insert into '.$this->quoteId($table).' ('.implode(', ', array_map($this->quoteId(...), array_keys($row))).') values ';
            $values[] = '('.implode(', ', array_map(fn ($v) => match (true) {
                $v === null => 'null',
                is_bool($v) => $v ? $true : $false,
                is_int($v), is_float($v) => (string) $v,
                default => $pdo->quote((string) $v),
            }, $row)).')';
            if (count($values) >= $size) {
                $write($prefix.implode(",\n", $values));
                $values = [];
            }
        }
        if ($prefix !== null && $values !== []) {
            $write($prefix.implode(",\n", $values));
        }
    }

    private function quoteId(string $name): string
    {
        return in_array($this->db->getDriverName(), ['mysql', 'mariadb'], true)
            ? '`'.str_replace('`', '``', $name).'`'
            : '"'.str_replace('"', '""', $name).'"';
    }
}
