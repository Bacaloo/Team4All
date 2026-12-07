<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000518Date20260729143000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('team4all_document_reference')) {
			$documentReference = $schema->getTable('team4all_document_reference');
			if (!$documentReference->hasColumn('note')) {
				$documentReference->addColumn('note', Types::TEXT, ['notnull' => false]);
			}
		}

		if ($schema->hasTable('team4all_mail_reference')) {
			$mailReference = $schema->getTable('team4all_mail_reference');
			if (!$mailReference->hasColumn('note')) {
				$mailReference->addColumn('note', Types::TEXT, ['notnull' => false]);
			}
		}

		return $schema;
	}
}
