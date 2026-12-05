<?php

declare(strict_types=1);

namespace OCA\\Daytracker\\Migration;

use Closure;
use OCP\\DB\\ISchemaWrapper;
use OCP\\Migration\\IOutput;
use OCP\\Migration\\SimpleMigrationStep;

/**
 * Remove the unused options.highlighted field.
 *
 * The field is not read or written by the current application. Existing
 * highlighted flags therefore have no application meaning and can be dropped.
 */
final class Version4000Date20261205150000 extends SimpleMigrationStep
{
    public function changeSchema(
        IOutput $output,
        Closure $schemaClosure,
        array $options,
    ): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        if (!$schema->hasTable('daytracker_options')) {
            $output->info('Die Tabelle daytracker_options existiert nicht; es ist nichts zu entfernen.');
            return null;
        }

        $table = $schema->getTable('daytracker_options');
        if (!$table->hasColumn('highlighted')) {
            $output->info('Die nicht verwendete Spalte highlighted ist bereits entfernt.');
            return null;
        }

        $table->dropColumn('highlighted');
        $output->info('Die nicht verwendete Spalte daytracker_options.highlighted wurde entfernt.');

        return $schema;
    }
}
