<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000505Date20260423160000 extends SimpleMigrationStep {
	private const CREATED_BY_INDEX_NAME = 't4a_ctcby_idx';

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('team4all_contact_trash')) {
			return $schema;
		}

		$table = $schema->getTable('team4all_contact_trash');
		if (!$table->hasColumn('created_by')) {
			$table->addColumn('created_by', Types::STRING, [
				'length' => 64,
				'notnull' => false,
			]);
		}

		if (!$table->hasIndex(self::CREATED_BY_INDEX_NAME)) {
			$table->addIndex(['created_by'], self::CREATED_BY_INDEX_NAME);
		}

		return $schema;
	}
}
