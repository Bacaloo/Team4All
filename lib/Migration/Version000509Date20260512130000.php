<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000509Date20260512130000 extends SimpleMigrationStep {
	private const SECONDARY_CONTACT_INDEX_NAME = 't4a_doc_ref_sec_contact_idx';

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('team4all_document_reference')) {
			return $schema;
		}

		$table = $schema->getTable('team4all_document_reference');
		if (!$table->hasColumn('secondary_contact_uid')) {
			$table->addColumn('secondary_contact_uid', Types::STRING, [
				'length' => 255,
				'notnull' => false,
			]);
		}

		if (!$table->hasIndex(self::SECONDARY_CONTACT_INDEX_NAME)) {
			$table->addIndex(['secondary_contact_uid'], self::SECONDARY_CONTACT_INDEX_NAME);
		}

		return $schema;
	}
}
