<?php

declare(strict_types=1);

namespace OCA\Team4All\Migration;

use Closure;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000514Date20260623110000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var Schema $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('team4all_mail_reference')) {
			$mailReference = $schema->getTable('team4all_mail_reference');
			if (!$mailReference->hasColumn('direction')) {
				$mailReference->addColumn('direction', Types::STRING, [
					'length' => 16,
					'notnull' => true,
					'default' => 'incoming',
				]);
			}
			if (!$mailReference->hasColumn('in_reply_to')) {
				$mailReference->addColumn('in_reply_to', Types::STRING, [
					'length' => 1024,
					'notnull' => false,
				]);
			}
			if (!$mailReference->hasColumn('references_header')) {
				$mailReference->addColumn('references_header', Types::TEXT, [
					'notnull' => false,
				]);
			}
			if (!$mailReference->hasColumn('reply_to_storage_path')) {
				$mailReference->addColumn('reply_to_storage_path', Types::STRING, [
					'length' => 1024,
					'notnull' => false,
				]);
			}
			if (!$mailReference->hasIndex('t4a_mail_direction_idx')) {
				$mailReference->addIndex(['direction'], 't4a_mail_direction_idx');
			}
			if (!$mailReference->hasIndex('t4a_mail_reply_path_idx')) {
				$mailReference->addIndex(['reply_to_storage_path'], 't4a_mail_reply_path_idx');
			}
		}

		if ($schema->hasTable('team4all_imap_account')) {
			$imapAccount = $schema->getTable('team4all_imap_account');
			if (!$imapAccount->hasColumn('email_address')) {
				$imapAccount->addColumn('email_address', Types::STRING, [
					'length' => 255,
					'notnull' => false,
				]);
			}
			if (!$imapAccount->hasColumn('sender_name')) {
				$imapAccount->addColumn('sender_name', Types::STRING, [
					'length' => 255,
					'notnull' => false,
				]);
			}
			if (!$imapAccount->hasColumn('smtp_host')) {
				$imapAccount->addColumn('smtp_host', Types::STRING, [
					'length' => 255,
					'notnull' => false,
				]);
			}
			if (!$imapAccount->hasColumn('smtp_port')) {
				$imapAccount->addColumn('smtp_port', Types::INTEGER, [
					'notnull' => true,
					'default' => 587,
				]);
			}
			if (!$imapAccount->hasColumn('smtp_encryption')) {
				$imapAccount->addColumn('smtp_encryption', Types::STRING, [
					'length' => 16,
					'notnull' => true,
					'default' => 'tls',
				]);
			}
			if (!$imapAccount->hasColumn('smtp_username')) {
				$imapAccount->addColumn('smtp_username', Types::STRING, [
					'length' => 255,
					'notnull' => false,
				]);
			}
			if (!$imapAccount->hasColumn('smtp_password_encrypted')) {
				$imapAccount->addColumn('smtp_password_encrypted', Types::TEXT, [
					'notnull' => false,
				]);
			}
			if (!$imapAccount->hasColumn('smtp_active_flag')) {
				$imapAccount->addColumn('smtp_active_flag', Types::SMALLINT, [
					'notnull' => true,
					'default' => 0,
				]);
			}
			if (!$imapAccount->hasIndex('t4a_imap_user_smtp_idx')) {
				$imapAccount->addIndex(['user_uid', 'smtp_active_flag'], 't4a_imap_user_smtp_idx');
			}
			if (!$imapAccount->hasIndex('t4a_imap_user_email_idx')) {
				$imapAccount->addIndex(['user_uid', 'email_address'], 't4a_imap_user_email_idx');
			}
		}

		return $schema;
	}
}
