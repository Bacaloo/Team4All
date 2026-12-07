<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use OCA\Team4All\Db\ImapAccount;
use OCA\Team4All\Db\ImapAccountMapper;
use OCP\IUserSession;
use OCP\Security\ICrypto;

class ImapAccountService {
	public function __construct(
		private ImapAccountMapper $imapAccountMapper,
		private ICrypto $crypto,
		private IUserSession $userSession,
	) {
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public function listForCurrentUser(bool $includePasswordState = true): array {
		$userUid = $this->getCurrentUserUid();
		if ($userUid === '') {
			return [];
		}

		return array_map(
			fn(ImapAccount $account): array => $this->toPayload($account, $includePasswordState),
			$this->imapAccountMapper->findByUserUid($userUid),
		);
	}

	public function getAccountForCurrentUser(int $id): ?ImapAccount {
		return $this->imapAccountMapper->findOneByIdAndUserUid($id, $this->getCurrentUserUid());
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	public function listSmtpAccountsForCurrentUser(): array {
		return array_values(array_filter(
			$this->listForCurrentUser(false),
			static fn(array $account): bool => !empty($account['smtpActive']) && trim((string)($account['emailAddress'] ?? '')) !== '',
		));
	}

	public function getSmtpAccountForCurrentUser(int $id): ?ImapAccount {
		$account = $this->getAccountForCurrentUser($id);
		if (!$account instanceof ImapAccount || !$account->getSmtpActiveFlag()) {
			return null;
		}
		if (trim((string)$account->getEmailAddress()) === '' || trim((string)$account->getSmtpHost()) === '') {
			return null;
		}

		return $account;
	}

	/**
	 * @return array<string,mixed>
	 */
	public function saveForCurrentUser(
		int $id,
		string $label,
		string $host,
		int $port,
		string $encryption,
		string $username,
		string $password,
		string $mailbox,
		bool $active,
		string $emailAddress = '',
		string $senderName = '',
		string $smtpHost = '',
		int $smtpPort = 587,
		string $smtpEncryption = 'tls',
		string $smtpUsername = '',
		string $smtpPassword = '',
		bool $smtpActive = false,
	): array {
		$userUid = $this->getCurrentUserUid();
		if ($userUid === '') {
			throw new InvalidArgumentException('Es ist kein Nextcloud-Benutzer angemeldet.');
		}

		$label = trim($label);
		$host = trim($host);
		$username = trim($username);
		$mailbox = trim($mailbox) !== '' ? trim($mailbox) : 'INBOX';
		$encryption = strtolower(trim($encryption));
		if (!in_array($encryption, ['ssl', 'tls', 'none'], true)) {
			$encryption = 'ssl';
		}
		if ($label === '' || $host === '' || $username === '') {
			throw new InvalidArgumentException('Bezeichnung, Server und Benutzername sind Pflichtfelder.');
		}
		$port = max(1, min(65535, $port));
		$emailAddress = trim($emailAddress);
		$senderName = trim($senderName);
		$smtpHost = trim($smtpHost);
		$smtpUsername = trim($smtpUsername);
		$smtpEncryption = strtolower(trim($smtpEncryption));
		if (!in_array($smtpEncryption, ['ssl', 'tls', 'none'], true)) {
			$smtpEncryption = 'tls';
		}
		$smtpPort = max(1, min(65535, $smtpPort));
		if ($smtpActive) {
			$smtpHost = $smtpHost !== '' ? $smtpHost : $host;
			$smtpUsername = $smtpUsername !== '' ? $smtpUsername : $username;
			if ($emailAddress === '') {
				$emailAddress = str_contains($username, '@') ? $username : '';
			}
			if ($emailAddress === '') {
				throw new InvalidArgumentException('Für SMTP ist eine Absenderadresse erforderlich.');
			}
		}

		$now = $this->now();
		$account = $id > 0 ? $this->getAccountForCurrentUser($id) : null;
		if (!$account instanceof ImapAccount) {
			$account = new ImapAccount();
			$account->setUserUid($userUid);
			$account->setCreatedAt($now);
		}

		$account->setLabel($label);
		$account->setHost($host);
		$account->setPort($port);
		$account->setEncryption($encryption);
		$account->setUsername($username);
		$account->setMailbox($mailbox);
		$account->setEmailAddress($emailAddress !== '' ? $emailAddress : null);
		$account->setSenderName($senderName !== '' ? $senderName : null);
		$account->setSmtpHost($smtpHost !== '' ? $smtpHost : null);
		$account->setSmtpPort($smtpPort);
		$account->setSmtpEncryption($smtpEncryption);
		$account->setSmtpUsername($smtpUsername !== '' ? $smtpUsername : null);
		$account->setSmtpActiveFlag($smtpActive ? 1 : 0);
		$account->setActiveFlag($active ? 1 : 0);
		$account->setUpdatedAt($now);
		if (trim($password) !== '') {
			$account->setPasswordEncrypted($this->crypto->encrypt($password));
		}
		if (trim($smtpPassword) !== '') {
			$account->setSmtpPasswordEncrypted($this->crypto->encrypt($smtpPassword));
		}
		if (trim((string)$account->getPasswordEncrypted()) === '') {
			throw new InvalidArgumentException('Bitte ein Passwort eintragen.');
		}
		if ($smtpActive && trim((string)$account->getSmtpPasswordEncrypted()) === '' && trim((string)$account->getPasswordEncrypted()) === '') {
			throw new InvalidArgumentException('Bitte ein SMTP-Passwort oder ein wiederverwendbares IMAP-Passwort eintragen.');
		}

		$account = $account->getId() !== null
			? $this->imapAccountMapper->update($account)
			: $this->imapAccountMapper->insert($account);

		return $this->toPayload($account);
	}

	public function deleteForCurrentUser(int $id): bool {
		$account = $this->getAccountForCurrentUser($id);
		if (!$account instanceof ImapAccount) {
			return false;
		}

		$this->imapAccountMapper->delete($account);
		return true;
	}

	public function decryptPassword(ImapAccount $account): string {
		return $this->crypto->decrypt($account->getPasswordEncrypted());
	}

	public function decryptSmtpPassword(ImapAccount $account): string {
		$password = trim((string)$account->getSmtpPasswordEncrypted());
		return $this->crypto->decrypt($password !== '' ? $password : $account->getPasswordEncrypted());
	}

	private function getCurrentUserUid(): string {
		$user = $this->userSession->getUser();
		return $user !== null ? trim($user->getUID()) : '';
	}

	private function now(): DateTime {
		return new DateTime((new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM));
	}

	/**
	 * @return array<string,mixed>
	 */
	private function toPayload(ImapAccount $account, bool $includePasswordState = true): array {
		return [
			'id' => (int)($account->getId() ?? 0),
			'label' => $account->getLabel(),
			'host' => $account->getHost(),
			'port' => (int)$account->getPort(),
			'encryption' => $account->getEncryption(),
			'username' => $account->getUsername(),
			'mailbox' => $account->getMailbox(),
			'emailAddress' => trim((string)$account->getEmailAddress()),
			'senderName' => trim((string)$account->getSenderName()),
			'smtpHost' => trim((string)$account->getSmtpHost()),
			'smtpPort' => (int)$account->getSmtpPort(),
			'smtpEncryption' => $account->getSmtpEncryption(),
			'smtpUsername' => trim((string)$account->getSmtpUsername()),
			'smtpActive' => (bool)$account->getSmtpActiveFlag(),
			'active' => (bool)$account->getActiveFlag(),
			'hasPassword' => $includePasswordState && trim($account->getPasswordEncrypted()) !== '',
			'hasSmtpPassword' => $includePasswordState && trim((string)$account->getSmtpPasswordEncrypted()) !== '',
		];
	}
}
