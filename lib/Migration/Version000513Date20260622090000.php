<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000513Date20260622090000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('team4all_imap_account')) {
			$imapAccount = $schema->createTable('team4all_imap_account');
			$imapAccount->addColumn('id', Types::INTEGER, [
				'autoincrement' => true,
				'notnull' => true,
				'unsigned' => true,
			]);
			$imapAccount->addColumn('user_uid', Types::STRING, [
				'length' => 255,
				'notnull' => true,
			]);
			$imapAccount->addColumn('label', Types::STRING, [
				'length' => 255,
				'notnull' => true,
			]);
			$imapAccount->addColumn('host', Types::STRING, [
				'length' => 255,
				'notnull' => true,
			]);
			$imapAccount->addColumn('port', Types::INTEGER, [
				'notnull' => true,
				'default' => 993,
			]);
			$imapAccount->addColumn('encryption', Types::STRING, [
				'length' => 16,
				'notnull' => true,
				'default' => 'ssl',
			]);
			$imapAccount->addColumn('username', Types::STRING, [
				'length' => 255,
				'notnull' => true,
			]);
			$imapAccount->addColumn('password_encrypted', Types::TEXT, [
				'notnull' => true,
			]);
			$imapAccount->addColumn('mailbox', Types::STRING, [
				'length' => 255,
				'notnull' => true,
				'default' => 'INBOX',
			]);
			$imapAccount->addColumn('active_flag', Types::SMALLINT, [
				'notnull' => true,
				'default' => 1,
			]);
			$imapAccount->addColumn('created_at', Types::DATETIME_MUTABLE, [
				'notnull' => true,
			]);
			$imapAccount->addColumn('updated_at', Types::DATETIME_MUTABLE, [
				'notnull' => true,
			]);
			$imapAccount->setPrimaryKey(['id']);
			$imapAccount->addIndex(['user_uid'], 't4a_imap_user_idx');
			$imapAccount->addIndex(['user_uid', 'active_flag'], 't4a_imap_user_active_idx');
		}

		if (!$schema->hasTable('team4all_mail_reference')) {
			$mailReference = $schema->createTable('team4all_mail_reference');
			$mailReference->addColumn('id', Types::INTEGER, [
				'autoincrement' => true,
				'notnull' => true,
				'unsigned' => true,
			]);
			$mailReference->addColumn('contact_uid', Types::STRING, [
				'length' => 255,
				'notnull' => true,
			]);
			$mailReference->addColumn('secondary_contact_uid', Types::STRING, [
				'length' => 255,
				'notnull' => false,
			]);
			$mailReference->addColumn('file_name', Types::STRING, [
				'length' => 255,
				'notnull' => true,
			]);
			$mailReference->addColumn('storage_path', Types::STRING, [
				'length' => 1024,
				'notnull' => true,
			]);
			$mailReference->addColumn('subject', Types::STRING, [
				'length' => 1024,
				'notnull' => false,
			]);
			$mailReference->addColumn('mail_from', Types::TEXT, [
				'notnull' => false,
			]);
			$mailReference->addColumn('mail_to', Types::TEXT, [
				'notnull' => false,
			]);
			$mailReference->addColumn('mail_date', Types::DATETIME_MUTABLE, [
				'notnull' => false,
			]);
			$mailReference->addColumn('message_id', Types::STRING, [
				'length' => 1024,
				'notnull' => false,
			]);
			$mailReference->addColumn('source_type', Types::STRING, [
				'length' => 32,
				'notnull' => true,
				'default' => 'file',
			]);
			$mailReference->addColumn('imap_account_id', Types::INTEGER, [
				'notnull' => false,
				'unsigned' => true,
			]);
			$mailReference->addColumn('imap_uid', Types::STRING, [
				'length' => 64,
				'notnull' => false,
			]);
			$mailReference->addColumn('private_flag', Types::SMALLINT, [
				'notnull' => true,
				'default' => 0,
			]);
			$mailReference->addColumn('private_owner_uid', Types::STRING, [
				'length' => 255,
				'notnull' => false,
			]);
			$mailReference->addColumn('imported_by_uid', Types::STRING, [
				'length' => 255,
				'notnull' => false,
			]);
			$mailReference->addColumn('created_at', Types::DATETIME_MUTABLE, [
				'notnull' => true,
			]);
			$mailReference->setPrimaryKey(['id']);
			$mailReference->addUniqueIndex(['storage_path'], 't4a_mail_storage_uidx');
			$mailReference->addIndex(['contact_uid'], 't4a_mail_contact_idx');
			$mailReference->addIndex(['secondary_contact_uid'], 't4a_mail_sec_contact_idx');
			$mailReference->addIndex(['mail_date'], 't4a_mail_date_idx');
			$mailReference->addIndex(['source_type'], 't4a_mail_source_idx');
			$mailReference->addIndex(['imap_account_id', 'imap_uid'], 't4a_mail_imap_uid_idx');
			$mailReference->addIndex(['private_owner_uid'], 't4a_mail_priv_owner_idx');
		}

		return $schema;
	}
}
