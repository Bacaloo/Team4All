<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use OCA\Team4All\Db\ImapAccount;
use RuntimeException;
use Throwable;

class ImapMailService {
	public function __construct(
		private ImapAccountService $imapAccountService,
		private MailReferenceService $mailReferenceService,
	) {
	}

	/**
	 * @return array{found:bool,messages:list<array<string,mixed>>,message:string,total:int,mailboxTotal:int,offset:int,limit:int,nextOffset:int,hasMore:bool}
	 */
	public function listMessages(int $accountId, int $limit = 50, int $offset = 0, string $query = ''): array {
		$limit = max(1, min(100, $limit));
		$offset = max(0, $offset);
		$query = trim($query);
		$account = $this->imapAccountService->getAccountForCurrentUser($accountId);
		if (!$account instanceof ImapAccount) {
			return [
				'found' => false,
				'messages' => [],
				'message' => 'IMAP-Konto wurde nicht gefunden.',
				'total' => 0,
				'mailboxTotal' => 0,
				'offset' => $offset,
				'limit' => $limit,
				'nextOffset' => $offset,
				'hasMore' => false,
			];
		}

		$stream = null;
		try {
			$stream = $this->openAccount($account);
			$mailboxTotal = max(0, (int)\imap_num_msg($stream));
			$uids = $this->searchUids($stream, $query);
			rsort($uids, SORT_NUMERIC);
			$total = count($uids);
			$pageUids = array_slice($uids, $offset, $limit);
			$nextOffset = min($total, $offset + count($pageUids));
			$messages = [];
			foreach ($pageUids as $uid) {
				$overview = \imap_fetch_overview($stream, (string)$uid, $this->imapConstant('FT_UID'));
				$row = is_array($overview) && isset($overview[0]) ? $overview[0] : null;
				if (!is_object($row)) {
					continue;
				}

				$messages[] = [
					'favoriteKey' => FavoriteService::mailKey((string)($row->message_id ?? ''), '', (int)$account->getId(), (string)$uid),
					'accountId' => (int)($account->getId() ?? 0),
					'uid' => (string)$uid,
					'subject' => $this->decodeHeaderValue((string)($row->subject ?? '')),
					'from' => $this->decodeHeaderValue((string)($row->from ?? '')),
					'to' => $this->decodeHeaderValue((string)($row->to ?? '')),
					'date' => $this->resolveOverviewDate($row)?->format(DATE_ATOM),
					'messageId' => trim((string)($row->message_id ?? '')),
					'seen' => !empty($row->seen),
				];
			}

			return [
				'found' => true,
				'messages' => $messages,
				'message' => '',
				'total' => $total,
				'mailboxTotal' => $mailboxTotal,
				'offset' => $offset,
				'limit' => $limit,
				'nextOffset' => $nextOffset,
				'hasMore' => $nextOffset < $total,
			];
		} catch (Throwable $exception) {
			return [
				'found' => false,
				'messages' => [],
				'message' => $exception->getMessage(),
				'total' => 0,
				'mailboxTotal' => 0,
				'offset' => $offset,
				'limit' => $limit,
				'nextOffset' => $offset,
				'hasMore' => false,
			];
		} finally {
			if ($stream !== null) {
				\imap_close($stream);
			}
		}
	}

	/**
	 * @return array{created:bool,mail?:array<string,mixed>,sourceMovedToTrash?:bool,message:string}
	 */
	public function archiveMessage(int $accountId, string $uid, string $contactUid, string $secondaryContactUid, string $archiveSubject, bool $private, string $note = ''): array {
		$account = $this->imapAccountService->getAccountForCurrentUser($accountId);
		if (!$account instanceof ImapAccount) {
			return [
				'created' => false,
				'message' => 'IMAP-Konto wurde nicht gefunden.',
			];
		}

		try {
			$uid = trim($uid);
			if ($uid === '' || !ctype_digit($uid)) {
				throw new RuntimeException('Die IMAP-UID ist ungültig.');
			}

			$uidNumber = (int)$uid;
			if ($uidNumber <= 0) {
				throw new RuntimeException('Die IMAP-UID ist ungültig.');
			}

			$stream = $this->openAccount($account);
			try {
				$trashMailbox = $this->resolveTrashMailbox($stream, $account);
				if ($trashMailbox === '') {
					throw new RuntimeException('Im Herkunftspostfach wurde kein Papierkorb gefunden. Die Mail wurde nicht archiviert.');
				}

				$overview = \imap_fetch_overview($stream, (string)$uidNumber, $this->imapConstant('FT_UID'));
				$row = is_array($overview) && isset($overview[0]) ? $overview[0] : null;
				$header = \imap_fetchheader($stream, $uidNumber, $this->imapConstant('FT_UID') | $this->imapConstant('FT_PREFETCHTEXT'));
				$body = \imap_body($stream, $uidNumber, $this->imapConstant('FT_UID') | $this->imapConstant('FT_PEEK'));
			} catch (Throwable $exception) {
				\imap_close($stream);
				throw $exception;
			}

			if (!is_string($header) || !is_string($body) || ($header === '' && $body === '')) {
				\imap_close($stream);
				return [
					'created' => false,
					'message' => 'Die Mail konnte nicht vollständig aus IMAP gelesen werden.',
				];
			}

			try {
				$originalSubject = is_object($row) ? $this->decodeHeaderValue((string)($row->subject ?? '')) : '';
				$result = $this->mailReferenceService->importRawMailContent($header . $body, [
					'subject' => trim($archiveSubject) !== '' ? trim($archiveSubject) : $originalSubject,
					'from' => is_object($row) ? $this->decodeHeaderValue((string)($row->from ?? '')) : '',
					'to' => is_object($row) ? $this->decodeHeaderValue((string)($row->to ?? '')) : '',
					'mailDate' => $this->resolveOverviewDate($row),
					'messageId' => is_object($row) ? trim((string)($row->message_id ?? '')) : '',
					'direction' => 'incoming',
					'sourceType' => 'file',
					'imapAccountId' => (int)($account->getId() ?? 0),
					'imapUid' => $uid,
				], $contactUid, $private, $secondaryContactUid, $note);
				if ((bool)($result['created'] ?? false)) {
					$moveResult = $this->moveMessageToTrash($stream, $uid, $trashMailbox);
					$result['sourceMovedToTrash'] = (bool)$moveResult['moved'];
					if (!(bool)$moveResult['moved']) {
						$result['message'] = 'Die Mail wurde in Team4All archiviert, konnte aber nicht in den Papierkorb des Herkunftspostfaches verschoben werden. Sie bleibt dort erhalten. ' . (string)$moveResult['message'];
					}
				}
			} finally {
				\imap_close($stream);
			}

			return $result;
		} catch (Throwable $exception) {
			return [
				'created' => false,
				'message' => $exception->getMessage(),
			];
		}
	}

	/**
	 * @return array{deleted:bool,message:string}
	 */
	public function deleteMessage(int $accountId, string $uid): array {
		$account = $this->imapAccountService->getAccountForCurrentUser($accountId);
		if (!$account instanceof ImapAccount) {
			return [
				'deleted' => false,
				'message' => 'IMAP-Konto wurde nicht gefunden.',
			];
		}

		try {
			$uid = trim($uid);
			if ($uid === '' || !ctype_digit($uid) || (int)$uid <= 0) {
				throw new RuntimeException('Die IMAP-UID ist ungültig.');
			}

			$stream = $this->openAccount($account);
			try {
				$trashMailbox = $this->resolveTrashMailbox($stream, $account);
				if ($trashMailbox === '') {
					throw new RuntimeException('Im Herkunftspostfach wurde kein Papierkorb gefunden. Die Mail bleibt erhalten.');
				}

				$result = $this->moveMessageToTrash($stream, $uid, $trashMailbox);
			} finally {
				\imap_close($stream);
			}

			return [
				// Keep the response key for compatibility with the existing endpoint and client.
				'deleted' => (bool)$result['moved'],
				'message' => (string)$result['message'],
			];
		} catch (Throwable $exception) {
			return [
				'deleted' => false,
				'message' => $exception->getMessage(),
			];
		}
	}

	/**
	 * @return array{moved:bool,message:string}
	 */
	public function moveMessage(int $sourceAccountId, int $targetAccountId, string $uid): array {
		$sourceAccount = $this->imapAccountService->getAccountForCurrentUser($sourceAccountId);
		$targetAccount = $this->imapAccountService->getAccountForCurrentUser($targetAccountId);
		if (!$sourceAccount instanceof ImapAccount || !$targetAccount instanceof ImapAccount) {
			return [
				'moved' => false,
				'message' => 'IMAP-Konto wurde nicht gefunden.',
			];
		}
		if ((int)($sourceAccount->getId() ?? 0) === (int)($targetAccount->getId() ?? 0)) {
			return [
				'moved' => false,
				'message' => 'Bitte ein anderes Zielpostfach auswählen.',
			];
		}

		$uid = trim($uid);
		if ($uid === '' || !ctype_digit($uid) || (int)$uid <= 0) {
			return [
				'moved' => false,
				'message' => 'Die IMAP-UID ist ungültig.',
			];
		}

		$sourceStream = null;
		$targetStream = null;
		try {
			$sourceStream = $this->openAccount($sourceAccount);
			$overview = \imap_fetch_overview($sourceStream, $uid, $this->imapConstant('FT_UID'));
			$row = is_array($overview) && isset($overview[0]) ? $overview[0] : null;
			$header = \imap_fetchheader($sourceStream, (int)$uid, $this->imapConstant('FT_UID') | $this->imapConstant('FT_PREFETCHTEXT'));
			$body = \imap_body($sourceStream, (int)$uid, $this->imapConstant('FT_UID') | $this->imapConstant('FT_PEEK'));
			if (!is_string($header) || !is_string($body) || ($header === '' && $body === '')) {
				throw new RuntimeException('Die Mail konnte nicht vollständig aus dem Quellpostfach gelesen werden.');
			}

			$targetStream = $this->openAccount($targetAccount);
			$rawMail = $this->normalizeRawMessageForAppend($header . $body);
			$appendFlags = is_object($row) ? $this->buildAppendFlags($row) : '';
			$appendDate = $this->buildAppendInternalDate(is_object($row) ? $row : null, $header);
			$appended = $appendDate !== ''
				? \imap_append($targetStream, $this->buildMailboxString($targetAccount), $rawMail, $appendFlags, $appendDate)
				: \imap_append($targetStream, $this->buildMailboxString($targetAccount), $rawMail, $appendFlags);
			if (!$appended) {
				throw new RuntimeException(trim((string)\imap_last_error()) ?: 'Die Mail konnte nicht ins Zielpostfach geschrieben werden.');
			}

			$deleted = \imap_delete($sourceStream, $uid, $this->imapConstant('FT_UID'));
			if (!$deleted) {
				throw new RuntimeException('Die Mail wurde ins Zielpostfach geschrieben, konnte aber im Quellpostfach nicht gelöscht werden.');
			}
			\imap_expunge($sourceStream);

			return [
				'moved' => true,
				'message' => '',
			];
		} catch (Throwable $exception) {
			return [
				'moved' => false,
				'message' => $exception->getMessage(),
			];
		} finally {
			if (is_resource($targetStream)) {
				\imap_close($targetStream);
			}
			if (is_resource($sourceStream)) {
				\imap_close($sourceStream);
			}
		}
	}

	/**
	 * @return resource
	 */
	private function openAccount(ImapAccount $account) {
		if (!function_exists('imap_open')) {
			throw new RuntimeException('PHP-IMAP ist auf dem Server nicht verfügbar.');
		}

		$mailbox = $this->buildMailboxString($account);
		$stream = @\imap_open($mailbox, $account->getUsername(), $this->imapAccountService->decryptPassword($account), 0, 1);
		if ($stream === false) {
			throw new RuntimeException(trim((string)\imap_last_error()) ?: 'IMAP-Verbindung konnte nicht geöffnet werden.');
		}

		return $stream;
	}

	private function resolveTrashMailbox($stream, ImapAccount $account): string {
		if (!function_exists('imap_getmailboxes')) {
			return '';
		}

		$root = $this->buildMailboxRoot($account);
		$mailboxes = @\imap_getmailboxes($stream, $root, '*');
		if (!is_array($mailboxes)) {
			return '';
		}

		return $this->selectTrashMailboxName($mailboxes, $root);
	}

	/**
	 * @param list<object> $mailboxes
	 */
	private function selectTrashMailboxName(array $mailboxes, string $root): string {
		$bestName = '';
		$bestRank = PHP_INT_MAX;
		$noSelectFlag = $this->imapConstant('LATT_NOSELECT');
		$trashNames = ['papierkorb', 'deleted items', 'deleted messages', 'gelöschte elemente', 'gelöschte objekte'];

		foreach ($mailboxes as $mailbox) {
			if (!is_object($mailbox)) {
				continue;
			}
			$attributes = (int)($mailbox->attributes ?? 0);
			if ($noSelectFlag > 0 && ($attributes & $noSelectFlag) === $noSelectFlag) {
				continue;
			}

			$fullName = (string)($mailbox->name ?? '');
			$name = str_starts_with($fullName, $root) ? substr($fullName, strlen($root)) : $fullName;
			$name = trim($name);
			if ($name === '') {
				continue;
			}

			$decodedName = function_exists('imap_utf7_decode') ? @\imap_utf7_decode($name) : $name;
			$decodedName = is_string($decodedName) && $decodedName !== '' ? $decodedName : $name;
			$normalizedName = mb_strtolower(trim($decodedName));
			$delimiter = trim((string)($mailbox->delimiter ?? ''));
			$nameParts = $delimiter !== '' ? explode($delimiter, $normalizedName) : [$normalizedName];
			$leafName = trim((string)end($nameParts));

			$rank = PHP_INT_MAX;
			if ($normalizedName === 'trash') {
				$rank = 0;
			} elseif ($leafName === 'trash') {
				$rank = 1;
			} elseif (in_array($normalizedName, $trashNames, true)) {
				$rank = 2;
			} elseif (in_array($leafName, $trashNames, true)) {
				$rank = 3;
			}

			if ($rank < $bestRank) {
				$bestRank = $rank;
				$bestName = $name;
			}
		}

		return $bestName;
	}

	/**
	 * @return array{moved:bool,message:string}
	 */
	private function moveMessageToTrash($stream, string $uid, string $trashMailbox): array {
		if (!function_exists('imap_mail_move')) {
			return [
				'moved' => false,
				'message' => 'Die IMAP-Verschiebefunktion ist nicht verfügbar.',
			];
		}

		$moved = @\imap_mail_move($stream, $uid, $trashMailbox, $this->imapConstant('CP_UID'));
		if (!$moved) {
			return [
				'moved' => false,
				'message' => trim((string)\imap_last_error()) ?: 'Der IMAP-Server hat die Verschiebung abgelehnt.',
			];
		}

		if (!@\imap_expunge($stream)) {
			if (function_exists('imap_undelete')) {
				@\imap_undelete($stream, $uid, $this->imapConstant('FT_UID'));
			}
			return [
				'moved' => false,
				'message' => 'Die Mail wurde in den Papierkorb kopiert, konnte aber im Herkunftsordner nicht abschließend entfernt werden.',
			];
		}

		return [
			'moved' => true,
			'message' => '',
		];
	}

	/**
	 * @return list<int>
	 */
	private function searchUids($stream, string $query = ''): array {
		$query = trim($query);
		$criteria = $query !== ''
			? 'TEXT "' . $this->escapeImapSearchValue($query) . '"'
			: 'ALL';
		$result = $query !== ''
			? @\imap_search($stream, $criteria, $this->imapConstant('SE_UID'), 'UTF-8')
			: @\imap_search($stream, $criteria, $this->imapConstant('SE_UID'));
		if (!is_array($result) && $query !== '') {
			$result = @\imap_search($stream, $criteria, $this->imapConstant('SE_UID'));
		}
		if (!is_array($result)) {
			return [];
		}

		return array_values(array_filter(array_map('intval', $result), static fn(int $uid): bool => $uid > 0));
	}

	private function escapeImapSearchValue(string $value): string {
		return str_replace(['\\', '"'], ['\\\\', '\\"'], trim($value));
	}

	private function buildMailboxString(ImapAccount $account): string {
		return $this->buildMailboxRoot($account) . ($account->getMailbox() ?: 'INBOX');
	}

	private function buildMailboxRoot(ImapAccount $account): string {
		$flags = '/imap';
		$encryption = strtolower(trim($account->getEncryption()));
		if ($encryption === 'ssl') {
			$flags .= '/ssl';
		} elseif ($encryption === 'tls') {
			$flags .= '/tls';
		} else {
			$flags .= '/notls';
		}

		return '{' . $account->getHost() . ':' . (int)$account->getPort() . $flags . '}';
	}

	private function normalizeRawMessageForAppend(string $rawMail): string {
		$rawMail = str_replace(["\r\n", "\r"], "\n", $rawMail);
		return str_replace("\n", "\r\n", rtrim($rawMail, "\n")) . "\r\n";
	}

	private function buildAppendFlags(object $overview): string {
		$flags = [];
		if (!empty($overview->seen)) {
			$flags[] = '\\Seen';
		}
		if (!empty($overview->answered)) {
			$flags[] = '\\Answered';
		}
		if (!empty($overview->flagged)) {
			$flags[] = '\\Flagged';
		}
		if (!empty($overview->draft)) {
			$flags[] = '\\Draft';
		}
		return implode(' ', $flags);
	}

	private function buildAppendInternalDate(?object $overview, string $header): string {
		$timestamp = is_object($overview) && isset($overview->udate) ? (int)$overview->udate : 0;
		if ($timestamp > 0) {
			return (new DateTimeImmutable('@' . $timestamp))
				->setTimezone(new DateTimeZone('UTC'))
				->format('d-M-Y H:i:s O');
		}

		$headerDate = is_object($overview) ? trim((string)($overview->date ?? '')) : '';
		if ($headerDate === '' && preg_match('/^Date:\s*(.+(?:\r?\n[ \t].+)*)/mi', $header, $matches) === 1) {
			$headerDate = preg_replace('/\r?\n[ \t]+/', ' ', (string)$matches[1]) ?? '';
		}

		$date = $this->parseMailDate($headerDate);
		return $date instanceof DateTime ? $date->format('d-M-Y H:i:s O') : '';
	}

	private function imapConstant(string $name): int {
		return defined($name) ? (int)constant($name) : 0;
	}

	private function decodeHeaderValue(string $value): string {
		$value = trim($value);
		if ($value === '') {
			return '';
		}
		$decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
		return is_string($decoded) && trim($decoded) !== '' ? trim($decoded) : $value;
	}

	private function resolveOverviewDate(?object $overview): ?DateTime {
		$timestamp = is_object($overview) && isset($overview->udate) ? (int)$overview->udate : 0;
		if ($timestamp > 0) {
			return new DateTime(
				(new DateTimeImmutable('@' . $timestamp))
					->setTimezone(new DateTimeZone('UTC'))
					->format(DATE_ATOM),
			);
		}

		return is_object($overview)
			? $this->parseMailDate((string)($overview->date ?? ''))
			: null;
	}

	private function parseMailDate(string $value): ?DateTime {
		$value = trim($value);
		if ($value === '') {
			return null;
		}
		try {
			return new DateTime((new DateTimeImmutable($value))->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM));
		} catch (Throwable) {
			return null;
		}
	}
}
