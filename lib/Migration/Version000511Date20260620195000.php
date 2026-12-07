<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000511Date20260620195000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('team4all_work4all_contact_bridge')) {
			$bridge = $schema->getTable('team4all_work4all_contact_bridge');
			if (!$bridge->hasColumn('review_status')) {
				$bridge->addColumn('review_status', Types::STRING, [
					'length' => 32,
					'notnull' => true,
					'default' => 'open',
				]);
			}
			if (!$bridge->hasColumn('reviewed_by')) {
				$bridge->addColumn('reviewed_by', Types::STRING, [
					'length' => 255,
					'notnull' => false,
				]);
			}
			if (!$bridge->hasColumn('reviewed_at')) {
				$bridge->addColumn('reviewed_at', Types::DATETIME_MUTABLE, [
					'notnull' => false,
				]);
			}
			if (!$bridge->hasColumn('learned_rule_id')) {
				$bridge->addColumn('learned_rule_id', Types::INTEGER, [
					'notnull' => false,
					'unsigned' => true,
				]);
			}
			if (!$bridge->hasIndex('t4a_w4a_review_idx')) {
				$bridge->addIndex(['review_status'], 't4a_w4a_review_idx');
			}
			if (!$bridge->hasIndex('t4a_w4a_rule_idx')) {
				$bridge->addIndex(['learned_rule_id'], 't4a_w4a_rule_idx');
			}
		}

		if (!$schema->hasTable('team4all_work4all_match_rule')) {
			$rule = $schema->createTable('team4all_work4all_match_rule');
			$rule->addColumn('id', Types::INTEGER, [
				'autoincrement' => true,
				'notnull' => true,
				'unsigned' => true,
			]);
			$rule->addColumn('source_system', Types::STRING, [
				'length' => 32,
				'notnull' => true,
				'default' => 'work4all',
			]);
			$rule->addColumn('source_database', Types::STRING, [
				'length' => 64,
				'notnull' => true,
			]);
			$rule->addColumn('source_table', Types::STRING, [
				'length' => 64,
				'notnull' => true,
			]);
			$rule->addColumn('source_type', Types::STRING, [
				'length' => 32,
				'notnull' => true,
			]);
			$rule->addColumn('rule_kind', Types::STRING, [
				'length' => 64,
				'notnull' => true,
			]);
			$rule->addColumn('rule_key_hash', Types::STRING, [
				'length' => 64,
				'notnull' => true,
			]);
			$rule->addColumn('rule_payload_json', Types::TEXT, [
				'notnull' => true,
			]);
			$rule->addColumn('vcard_uid', Types::STRING, [
				'length' => 255,
				'notnull' => true,
			]);
			$rule->addColumn('vcard_uri', Types::STRING, [
				'length' => 255,
				'notnull' => false,
			]);
			$rule->addColumn('addressbook_id', Types::INTEGER, [
				'notnull' => false,
				'unsigned' => true,
			]);
			$rule->addColumn('confidence', Types::INTEGER, [
				'notnull' => true,
				'default' => 100,
			]);
			$rule->addColumn('active', Types::BOOLEAN, [
				'notnull' => true,
				'default' => true,
			]);
			$rule->addColumn('created_by', Types::STRING, [
				'length' => 255,
				'notnull' => false,
			]);
			$rule->addColumn('created_at', Types::DATETIME_MUTABLE, [
				'notnull' => true,
			]);
			$rule->addColumn('last_used_at', Types::DATETIME_MUTABLE, [
				'notnull' => false,
			]);
			$rule->addColumn('use_count', Types::INTEGER, [
				'notnull' => true,
				'default' => 0,
			]);
			$rule->setPrimaryKey(['id']);
			$rule->addUniqueIndex(['source_database', 'source_table', 'rule_kind', 'rule_key_hash'], 't4a_w4a_rule_uidx');
			$rule->addIndex(['source_type'], 't4a_w4a_rule_type_idx');
			$rule->addIndex(['vcard_uid'], 't4a_w4a_rule_vcard_idx');
			$rule->addIndex(['active'], 't4a_w4a_rule_active_idx');
		}

		return $schema;
	}
}
