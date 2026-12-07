<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000831Date20261115120000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		if (!$schema->hasTable('team4all_favorite')) {
			$table = $schema->createTable('team4all_favorite');
			$table->addColumn('source_key', Types::STRING, ['length' => 64, 'notnull' => true]);
			$table->setPrimaryKey(['source_key']);
		}
		return $schema;
	}
}
