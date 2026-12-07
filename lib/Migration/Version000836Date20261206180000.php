<?php
declare(strict_types=1);
namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000836Date20261206180000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		$table = $schema->getTable('team4all_note_image');
		if (!$table->hasColumn('position_data')) {
			$table->addColumn('position_data', Types::TEXT, ['notnull' => false]);
		}
		return $schema;
	}
}
