<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000507Date20260505170000 extends SimpleMigrationStep {
	private const PRIVATE_OWNER_INDEX_NAME = 't4a_doc_ref_priv_owner_idx';

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('team4all_document_reference')) {
			return $schema;
		}

		$table = $schema->getTable('team4all_document_reference');
		if (!$table->hasColumn('private_flag')) {
			$table->addColumn('private_flag', Types::SMALLINT, [
				'notnull' => true,
				'default' => 0,
				'unsigned' => true,
			]);
		}

		if (!$table->hasColumn('private_owner_uid')) {
			$table->addColumn('private_owner_uid', Types::STRING, [
				'length' => 64,
				'notnull' => false,
			]);
		}

		if ($table->hasColumn('private_owner_uid') && !$table->hasIndex(self::PRIVATE_OWNER_INDEX_NAME)) {
			$table->addIndex(['private_owner_uid'], self::PRIVATE_OWNER_INDEX_NAME);
		}

		return $schema;
	}
}
