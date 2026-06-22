<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

/*
 * Forward-only SQL migration runner. Applies *.sql files from a directory in
 * filename order, recording each applied file in a `migrations` tracking table
 * so re-runs skip already-applied files. --fresh drops every table first.
 *
 * This is the hand-rolled equivalent of Laravel's migrator. No down() steps —
 * the reset path is run('fresh').
 */
final class Migrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $migrationsDir,
        private readonly string $databaseName,
    ) {
    }

    /**
     * Apply pending migrations.
     *
     * @return list<string> filenames applied this run
     */
    public function migrate(): array
    {
        $this->ensureTrackingTable();

        $applied = $this->appliedFilenames();
        $ran = [];

        foreach ($this->migrationFiles() as $path) {
            $filename = basename($path);
            if (in_array($filename, $applied, true)) {
                continue;
            }

            $sql = file_get_contents($path);
            if ($sql === false) {
                throw new RuntimeException("Cannot read migration: {$filename}");
            }

            $this->pdo->exec($sql);

            $stmt = $this->pdo->prepare('INSERT INTO migrations (filename) VALUES (:filename)');
            $stmt->execute(['filename' => $filename]);

            $ran[] = $filename;
        }

        return $ran;
    }

    /**
     * Drop all tables in the configured database, then migrate from the first.
     *
     * @return list<string> filenames applied after the rebuild
     */
    public function fresh(): array
    {
        $this->dropAllTables();

        return $this->migrate();
    }

    private function ensureTrackingTable(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                filename VARCHAR(255) NOT NULL,
                applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_migrations_filename (filename)
            ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci'
        );
    }

    /** @return list<string> */
    private function appliedFilenames(): array
    {
        return $this->pdo
            ->query('SELECT filename FROM migrations')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return list<string> absolute paths sorted by filename */
    private function migrationFiles(): array
    {
        $files = glob($this->migrationsDir . '/*.sql') ?: [];
        sort($files, SORT_STRING);

        return array_values($files);
    }

    private function dropAllTables(): void
    {
        $stmt = $this->pdo->prepare(
            'SELECT table_name FROM information_schema.tables WHERE table_schema = :schema'
        );
        $stmt->execute(['schema' => $this->databaseName]);
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if ($tables === []) {
            return;
        }

        // FK checks off so drop order does not matter.
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $table) {
            // Identifier comes from information_schema for our own DB; quote it.
            $this->pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '', (string) $table) . '`');
        }
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
