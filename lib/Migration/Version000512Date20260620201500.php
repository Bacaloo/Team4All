<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000512Date20260620201500 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('team4all_work4all_document_bridge')) {
			return $schema;
		}

		$table = $schema->createTable('team4all_work4all_document_bridge');
		$table->addColumn('id', Types::INTEGER, [
			'autoincrement' => true,
			'notnull' => true,
			'unsigned' => true,
		]);
		$table->addColumn('source_database', Types::STRING, [
			'length' => 64,
			'notnull' => true,
		]);
		$table->addColumn('source_table', Types::STRING, [
			'length' => 64,
			'notnull' => true,
			'default' => 'Dokumente',
		]);
		$table->addColumn('source_id', Types::STRING, [
			'length' => 64,
			'notnull' => true,
		]);
		$table->addColumn('source_member_type', Types::INTEGER, [
			'notnull' => false,
		]);
		$table->addColumn('source_member_id', Types::STRING, [
			'length' => 64,
			'notnull' => false,
		]);
		$table->addColumn('source_contact_id', Types::STRING, [
			'length' => 64,
			'notnull' => false,
		]);
		$table->addColumn('source_file_path', Types::STRING, [
			'length' => 1024,
			'notnull' => false,
		]);
		$table->addColumn('source_file_name', Types::STRING, [
			'length' => 255,
			'notnull' => false,
		]);
		$table->addColumn('source_file_size', Types::BIGINT, [
			'notnull' => false,
		]);
		$table->addColumn('source_file_mtime', Types::DATETIME_MUTABLE, [
			'notnull' => false,
		]);
		$table->addColumn('source_subject', Types::STRING, [
			'length' => 1024,
			'notnull' => false,
		]);
		$table->addColumn('source_created_at', Types::DATETIME_MUTABLE, [
			'notnull' => false,
		]);
		$table->addColumn('source_modified_at', Types::DATETIME_MUTABLE, [
			'notnull' => false,
		]);
		$table->addColumn('primary_bridge_id', Types::INTEGER, [
			'notnull' => false,
			'unsigned' => true,
		]);
		$table->addColumn('secondary_bridge_id', Types::INTEGER, [
			'notnull' => false,
			'unsigned' => true,
		]);
		$table->addColumn('primary_vcard_uid', Types::STRING, [
			'length' => 255,
			'notnull' => false,
		]);
		$table->addColumn('secondary_vcard_uid', Types::STRING, [
			'length' => 255,
			'notnull' => false,
		]);
		$table->addColumn('target_storage_path', Types::STRING, [
			'length' => 1024,
			'notnull' => false,
		]);
		$table->addColumn('target_file_name', Types::STRING, [
			'length' => 255,
			'notnull' => false,
		]);
		$table->addColumn('copy_status', Types::STRING, [
			'length' => 32,
			'notnull' => true,
			'default' => 'pending',
		]);
		$table->addColumn('reference_status', Types::STRING, [
			'length' => 32,
			'notnull' => true,
			'default' => 'pending',
		]);
		$table->addColumn('source_hash', Types::STRING, [
			'length' => 64,
			'notnull' => true,
		]);
		$table->addColumn('source_payload_json', Types::TEXT, [
			'notnull' => false,
		]);
		$table->addColumn('status_message', Types::TEXT, [
			'notnull' => false,
		]);
		$table->addColumn('first_seen_at', Types::DATETIME_MUTABLE, [
			'notnull' => true,
		]);
		$table->addColumn('last_seen_at', Types::DATETIME_MUTABLE, [
			'notnull' => true,
		]);
		$table->addColumn('copied_at', Types::DATETIME_MUTABLE, [
			'notnull' => false,
		]);
		$table->addColumn('referenced_at', Types::DATETIME_MUTABLE, [
			'notnull' => false,
		]);
		$table->addColumn('updated_at', Types::DATETIME_MUTABLE, [
			'notnull' => true,
		]);

		$table->setPrimaryKey(['id']);
		$table->addUniqueIndex(['source_database', 'source_table', 'source_id'], 't4a_w4a_doc_src_uidx');
		$table->addIndex(['source_member_type', 'source_member_id'], 't4a_w4a_doc_member_idx');
		$table->addIndex(['source_contact_id'], 't4a_w4a_doc_contact_idx');
		$table->addIndex(['primary_vcard_uid'], 't4a_w4a_doc_prim_uid_idx');
		$table->addIndex(['secondary_vcard_uid'], 't4a_w4a_doc_sec_uid_idx');
		$table->addIndex(['copy_status'], 't4a_w4a_doc_copy_idx');
		$table->addIndex(['reference_status'], 't4a_w4a_doc_ref_idx');
		$table->addIndex(['target_storage_path'], 't4a_w4a_doc_target_idx');

		return $schema;
	}
}
