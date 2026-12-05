<?php

declare(strict_types=1);

namespace OCA\Daytracker\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Reconcile historical Daytracker index names and remove the obsolete
 * pre-timeslice uniqueness rule without touching application data.
 */
final class Version5000Date20261205180000 extends SimpleMigrationStep
{
    public function changeSchema(
        IOutput $output,
        Closure $schemaClosure,
        array $options,
    ): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();
        $changed = false;

        if ($schema->hasTable('daytracker_categories')) {
            $table = $schema->getTable('daytracker_categories');
            if (!$table->hasIndex('dt_cat_user_idx')) {
                $table->addIndex(['user_id'], 'dt_cat_user_idx');
                $output->info('Der fehlende Index dt_cat_user_idx wurde angelegt.');
                $changed = true;
            }
        }

        if ($schema->hasTable('daytracker_options')) {
            $table = $schema->getTable('daytracker_options');
            if (!$table->hasIndex('dt_opt_category_idx')) {
                $table->addIndex(['category_id'], 'dt_opt_category_idx');
                $output->info('Der fehlende Index dt_opt_category_idx wurde angelegt.');
                $changed = true;
            }
        }

        if ($schema->hasTable('daytracker_entries')) {
            $table = $schema->getTable('daytracker_entries');
            if ($table->hasIndex('dt_entry_unique')) {
                $table->dropIndex('dt_entry_unique');
                $output->info('Der überholte Unique-Index dt_entry_unique wurde entfernt.');
                $changed = true;
            }
        }

        if (!$changed) {
            $output->info('Die Daytracker-Indizes entsprechen bereits dem erwarteten Schema.');
            return null;
        }

        return $schema;
    }
}
