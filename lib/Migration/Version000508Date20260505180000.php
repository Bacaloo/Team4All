<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000508Date20260505180000 extends SimpleMigrationStep {
	private const STORAGE_PATH_INDEX_NAME = 't4a_doc_ref_storage_path_idx';

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('team4all_document_reference')) {
			return $schema;
		}

		$table = $schema->getTable('team4all_document_reference');
		if (!$table->hasColumn('storage_path')) {
			$table->addColumn('storage_path', Types::STRING, [
				'length' => 1024,
				'notnull' => false,
			]);
		}

		if (!$table->hasIndex(self::STORAGE_PATH_INDEX_NAME)) {
			$table->addIndex(['storage_path'], self::STORAGE_PATH_INDEX_NAME);
		}

		return $schema;
	}
}
