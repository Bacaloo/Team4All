<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000510Date20260620193000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('team4all_work4all_contact_bridge')) {
			return $schema;
		}

		$table = $schema->createTable('team4all_work4all_contact_bridge');
		$table->addColumn('id', Types::INTEGER, [
			'autoincrement' => true,
			'notnull' => true,
			'unsigned' => true,
		]);
		$table->addColumn('source_system', Types::STRING, [
			'length' => 32,
			'notnull' => true,
			'default' => 'work4all',
		]);
		$table->addColumn('source_database', Types::STRING, [
			'length' => 64,
			'notnull' => true,
		]);
		$table->addColumn('source_table', Types::STRING, [
			'length' => 64,
			'notnull' => true,
		]);
		$table->addColumn('source_type', Types::STRING, [
			'length' => 32,
			'notnull' => true,
		]);
		$table->addColumn('source_id', Types::STRING, [
			'length' => 64,
			'notnull' => true,
		]);
		$table->addColumn('parent_source_table', Types::STRING, [
			'length' => 64,
			'notnull' => false,
		]);
		$table->addColumn('parent_source_id', Types::STRING, [
			'length' => 64,
			'notnull' => false,
		]);
		$table->addColumn('source_display_name', Types::STRING, [
			'length' => 255,
			'notnull' => false,
		]);
		$table->addColumn('source_company', Types::STRING, [
			'length' => 255,
			'notnull' => false,
		]);
		$table->addColumn('source_email', Types::STRING, [
			'length' => 255,
			'notnull' => false,
		]);
		$table->addColumn('source_phone', Types::STRING, [
			'length' => 128,
			'notnull' => false,
		]);
		$table->addColumn('source_postal_code', Types::STRING, [
			'length' => 32,
			'notnull' => false,
		]);
		$table->addColumn('source_locality', Types::STRING, [
			'length' => 128,
			'notnull' => false,
		]);
		$table->addColumn('vcard_uid', Types::STRING, [
			'length' => 255,
			'notnull' => false,
		]);
		$table->addColumn('vcard_uri', Types::STRING, [
			'length' => 255,
			'notnull' => false,
		]);
		$table->addColumn('addressbook_id', Types::INTEGER, [
			'notnull' => false,
			'unsigned' => true,
		]);
		$table->addColumn('addressbook_display_name', Types::STRING, [
			'length' => 255,
			'notnull' => false,
		]);
		$table->addColumn('match_status', Types::STRING, [
			'length' => 32,
			'notnull' => true,
			'default' => 'pending',
		]);
		$table->addColumn('match_method', Types::STRING, [
			'length' => 64,
			'notnull' => false,
		]);
		$table->addColumn('match_confidence', Types::INTEGER, [
			'notnull' => true,
			'default' => 0,
		]);
		$table->addColumn('candidate_count', Types::INTEGER, [
			'notnull' => true,
			'default' => 0,
		]);
		$table->addColumn('source_hash', Types::STRING, [
			'length' => 64,
			'notnull' => true,
		]);
		$table->addColumn('source_payload_json', Types::TEXT, [
			'notnull' => false,
		]);
		$table->addColumn('candidate_payload_json', Types::TEXT, [
			'notnull' => false,
		]);
		$table->addColumn('match_notes', Types::TEXT, [
			'notnull' => false,
		]);
		$table->addColumn('first_seen_at', Types::DATETIME_MUTABLE, [
			'notnull' => true,
		]);
		$table->addColumn('last_seen_at', Types::DATETIME_MUTABLE, [
			'notnull' => true,
		]);
		$table->addColumn('updated_at', Types::DATETIME_MUTABLE, [
			'notnull' => true,
		]);

		$table->setPrimaryKey(['id']);
		$table->addUniqueIndex(['source_database', 'source_table', 'source_id'], 't4a_w4a_src_uidx');
		$table->addIndex(['source_type'], 't4a_w4a_type_idx');
		$table->addIndex(['parent_source_table', 'parent_source_id'], 't4a_w4a_parent_idx');
		$table->addIndex(['vcard_uid'], 't4a_w4a_vcard_uid_idx');
		$table->addIndex(['match_status'], 't4a_w4a_match_status_idx');

		return $schema;
	}
}
