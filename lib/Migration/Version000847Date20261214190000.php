<?php
declare(strict_types=1);
namespace OCA\Team4All\Migration;
use Closure;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000847Date20261214190000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		$table = $schema->getTable('team4all_dispatch');
		if (!$table->hasColumn('due_at')) {
			$table->addColumn('due_at', Types::BIGINT, ['notnull' => false]);
			$table->addIndex(['state', 'due_at'], 't4a_dispatch_due');
		}
		return $schema;
	}
}
