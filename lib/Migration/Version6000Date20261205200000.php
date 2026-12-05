<?php

declare(strict_types=1);

namespace OCA\Daytracker\Migration;

use Closure;
use Doctrine\DBAL\Types\Type;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Store calendar dates and modification timestamps using native SQL types.
 *
 * The app only supports PostgreSQL. Explicit USING casts are required when
 * PostgreSQL converts the legacy VARCHAR columns to DATE/TIMESTAMP.
 */
final class Version6000Date20261205200000 extends SimpleMigrationStep
{
    public function __construct(
        private readonly IDBConnection $db,
    ) {
    }

    public function preSchemaChange(
        IOutput $output,
        Closure $schemaClosure,
        array $options,
    ): void {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('daytracker_entries')) {
            $output->info('Die Tabelle daytracker_entries existiert nicht; Datentypen werden nicht geändert.');
            return;
        }

        $table = $schema->getTable('daytracker_entries');
        if (!$table->hasColumn('entry_date') || !$table->hasColumn('updated_at')) {
            $output->warning('Daytracker-Datumsspalten fehlen; die Typmigration wurde übersprungen.');
            return;
        }

        $dateType = $table->getColumn('entry_date')->getType()->getName();
        $timestampType = $table->getColumn('updated_at')->getType()->getName();

        $alterations = [];
        $invalidChecks = [];

        if ($dateType !== Types::DATE) {
            if ($dateType !== Types::STRING) {
                throw new \RuntimeException('Unerwarteter Datentyp für daytracker_entries.entry_date: ' . $dateType);
            }
            $invalidChecks[] = "entry_date IS NULL OR entry_date::text !~ '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'";
            $alterations[] = 'ALTER COLUMN entry_date TYPE DATE USING entry_date::date';
        }

        if ($timestampType !== Types::DATETIME) {
            if ($timestampType !== Types::STRING) {
                throw new \RuntimeException('Unerwarteter Datentyp für daytracker_entries.updated_at: ' . $timestampType);
            }
            $invalidChecks[] = "updated_at IS NULL OR updated_at::text !~ '^[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}$'";
            $alterations[] = 'ALTER COLUMN updated_at TYPE TIMESTAMP WITHOUT TIME ZONE USING updated_at::timestamp without time zone';
        }

        if ($alterations === []) {
            $output->info('Die Daytracker-Datumsspalten verwenden bereits DATE und DATETIME.');
            return;
        }

        $invalidExpressions = implode(' OR ', array_map(
            static fn (string $condition): string => '(' . $condition . ')',
            $invalidChecks,
        ));
        $row = $this->db->executeQuery(
            'SELECT COUNT(*) FILTER (WHERE ' . $invalidExpressions . ') AS invalid_values
             FROM *PREFIX*daytracker_entries'
        )->fetchAssociative();

        if ($row === false || (int)$row['invalid_values'] > 0) {
            throw new \RuntimeException(
                'Daytracker-Datumswerte enthalten ungültige Formate. '
                . 'Die Typmigration wurde ohne Änderungen abgebrochen.'
            );
        }

        $this->db->executeStatement(
            'ALTER TABLE *PREFIX*daytracker_entries ' . implode(', ', $alterations)
        );

        $output->info('Die Spalten entry_date und updated_at wurden in native PostgreSQL-Datentypen konvertiert.');
    }

    public function changeSchema(
        IOutput $output,
        Closure $schemaClosure,
        array $options,
    ): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('daytracker_entries')) {
            return null;
        }

        $table = $schema->getTable('daytracker_entries');
        if (!$table->hasColumn('entry_date') || !$table->hasColumn('updated_at')) {
            return null;
        }

        $columnType = $table->getColumn('entry_date')->getType();
        if (get_class($columnType) === 'OCP\\DB\\Schema\\ColumnType') {
            // Nextcloud 35+ public schema wrapper returns the public ColumnType enum.
            $table->modifyColumn('entry_date', [
                'type' => Types::DATE,
                'notnull' => true,
                'length' => null,
            ]);
            $table->modifyColumn('updated_at', [
                'type' => Types::DATETIME,
                'notnull' => true,
                'length' => null,
            ]);
        } else {
            // Nextcloud 33/34 return Doctrine DBAL types and require changeColumn().
            $table->changeColumn('entry_date', [
                'type' => Type::getType(Types::DATE),
                'notnull' => true,
                'length' => null,
            ]);
            $table->changeColumn('updated_at', [
                'type' => Type::getType(Types::DATETIME),
                'notnull' => true,
                'length' => null,
            ]);
        }

        $output->info('Das Daytracker-Sollschema verwendet DATE und DATETIME.');
        return $schema;
    }
}
