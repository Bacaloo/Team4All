<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000517Date20260721201500 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();
		if ($schema->hasTable('team4all_team_leader')) {
			return $schema;
		}

		$table = $schema->createTable('team4all_team_leader');
		$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
		$table->addColumn('company_key', Types::STRING, ['length' => 64, 'notnull' => true]);
		$table->addColumn('company_label', Types::STRING, ['length' => 1024, 'notnull' => true]);
		$table->addColumn('contact_uid', Types::STRING, ['length' => 255, 'notnull' => false]);
		$table->addColumn('contact_uri', Types::STRING, ['length' => 1024, 'notnull' => true]);
		$table->addColumn('address_book_id', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
		$table->addColumn('created_by', Types::STRING, ['length' => 64, 'notnull' => true]);
		$table->addColumn('created_at', Types::DATETIME_MUTABLE, ['notnull' => true]);
		$table->addColumn('updated_at', Types::DATETIME_MUTABLE, ['notnull' => true]);
		$table->setPrimaryKey(['id']);
		$table->addUniqueIndex(['company_key'], 't4a_team_leader_company_uidx');
		$table->addIndex(['contact_uid'], 't4a_team_leader_contact_idx');
		$table->addIndex(['address_book_id', 'contact_uri'], 't4a_team_leader_card_idx');

		return $schema;
	}
}
