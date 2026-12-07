<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000516Date20260721190000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('team4all_collection_item')) {
			$table = $schema->createTable('team4all_collection_item');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('owner_uid', Types::STRING, ['length' => 64, 'notnull' => true]);
			$table->addColumn('item_type', Types::STRING, ['length' => 16, 'notnull' => true]);
			$table->addColumn('source_key', Types::STRING, ['length' => 64, 'notnull' => true]);
			$table->addColumn('source_storage_path', Types::STRING, ['length' => 1024, 'notnull' => false]);
			$table->addColumn('source_contact_uid', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('source_secondary_contact_uid', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('display_name', Types::STRING, ['length' => 1024, 'notnull' => true]);
			$table->addColumn('mime_type', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('snapshot_content', Types::TEXT, ['notnull' => false]);
			$table->addColumn('created_at', Types::DATETIME_MUTABLE, ['notnull' => true]);
			$table->addColumn('updated_at', Types::DATETIME_MUTABLE, ['notnull' => true]);
			$table->setPrimaryKey(['id']);
			$table->addUniqueIndex(['owner_uid', 'item_type', 'source_key'], 't4a_collect_owner_source_uidx');
			$table->addIndex(['owner_uid', 'created_at'], 't4a_collect_owner_created_idx');
		}

		if (!$schema->hasTable('team4all_collection_state')) {
			$table = $schema->createTable('team4all_collection_state');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('owner_uid', Types::STRING, ['length' => 64, 'notnull' => true]);
			$table->addColumn('last_prompted_at', Types::DATETIME_MUTABLE, ['notnull' => false]);
			$table->addColumn('remind_after', Types::DATETIME_MUTABLE, ['notnull' => false]);
			$table->setPrimaryKey(['id']);
			$table->addUniqueIndex(['owner_uid'], 't4a_collect_state_owner_uidx');
		}

		if (!$schema->hasTable('team4all_collection_preparation')) {
			$table = $schema->createTable('team4all_collection_preparation');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('owner_uid', Types::STRING, ['length' => 64, 'notnull' => true]);
			$table->addColumn('token', Types::STRING, ['length' => 64, 'notnull' => true]);
			$table->addColumn('status', Types::STRING, ['length' => 32, 'notnull' => true]);
			$table->addColumn('total_steps', Types::INTEGER, ['notnull' => true, 'default' => 0, 'unsigned' => true]);
			$table->addColumn('completed_steps', Types::INTEGER, ['notnull' => true, 'default' => 0, 'unsigned' => true]);
			$table->addColumn('current_label', Types::STRING, ['length' => 1024, 'notnull' => false]);
			$table->addColumn('message', Types::TEXT, ['notnull' => false]);
			$table->addColumn('result_json', Types::TEXT, ['notnull' => false]);
			$table->addColumn('created_at', Types::DATETIME_MUTABLE, ['notnull' => true]);
			$table->addColumn('updated_at', Types::DATETIME_MUTABLE, ['notnull' => true]);
			$table->addColumn('expires_at', Types::DATETIME_MUTABLE, ['notnull' => true]);
			$table->setPrimaryKey(['id']);
			$table->addUniqueIndex(['token'], 't4a_collect_prep_token_uidx');
			$table->addIndex(['owner_uid', 'created_at'], 't4a_collect_prep_owner_idx');
			$table->addIndex(['expires_at'], 't4a_collect_prep_expiry_idx');
		}

		return $schema;
	}
}
