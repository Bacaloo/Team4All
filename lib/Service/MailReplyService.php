<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTimeImmutable;
use DateTimeZone;
use OCA\Team4All\Db\ImapAccount;
use OCP\Files\File;
use OCP\Files\IRootFolder;
use OCP\IDBConnection;
use OCP\IUserSession;
use RuntimeException;
use Throwable;

class MailReplyService {
	public function __construct(
		private ImapAccountService $imapAccountService,
		private MailReferenceService $mailReferenceService,
		private AppAccessService $appAccessService,
		private IDBConnection $db,
		private IRootFolder $rootFolder,
		private IUserSession $userSession,
	) {
	}

	/**
	 * @return array<string,mixed>
	 */
	public function buildDraft(string $storagePath): array {
		$context = $this->mailReferenceService->buildReplyContext($storagePath);
		if ($context === null) {
			return [
				'found' => false,
				'message' => 'Mail wurde nicht gefunden.',
			];
		}

		$accounts = $this->imapAccountService->listSmtpAccountsForCurrentUser();
		$toAddress = $this->extractEmailAddress((string)($context['to'] ?? ''));
		$suggestedAccountId = $this->suggestSmtpAccountId($accounts, (string)(($context['mail']['to'] ?? '') ?: ''));

		return [
			'found' => true,
			'draft' => [
				'storagePath' => $storagePath,
				'smtpAccountId' => $suggestedAccountId,
				'to' => $toAddress !== '' ? $toAddress : (string)($context['to'] ?? ''),
				'cc' => '',
				'bcc' => '',
				'subject' => (string)($context['subject'] ?? ''),
				'body' => (string)($context['quotedBody'] ?? ''),
				'bodyHtml' => (string)($context['bodyHtml'] ?? ''),
				'inReplyTo' => (string)($context['inReplyTo'] ?? ''),
				'referencesHeader' => (string)($context['referencesHeader'] ?? ''),
				'contactUid' => (string)($context['mail']['contactUid'] ?? ''),
				'secondaryContactUid' => (string)($context['mail']['secondaryContactUid'] ?? ''),
				'private' => (bool)($context['mail']['private'] ?? false),
			],
			'accounts' => $accounts,
			'textBlocks' => $this->listMailTextBlocks(),
		];
	}

	/**
	 * @return array<string,mixed>
	 */
	public function buildForwardDraft(string $storagePath): array {
		$context = $this->mailReferenceService->buildForwardContext($storagePath);
		if ($context === null) {
			return [
				'found' => false,
				'message' => 'Mail wurde nicht gefunden.',
			];
		}

		$mail = is_array($context['mail'] ?? null) ? $context['mail'] : [];
		$accounts = $this->imapAccountService->listSmtpAccountsForCurrentUser();
		$accountAddress = (string)(($mail['direction'] ?? 'incoming') === 'outgoing'
			? ($mail['from'] ?? '')
			: ($mail['to'] ?? ''));

		return [
			'found' => true,
			'draft' => [
				'storagePath' => $storagePath,
				'smtpAccountId' => $this->suggestSmtpAccountId($accounts, $accountAddress),
				'to' => '',
				'cc' => '',
				'bcc' => '',
				'subject' => (string)($context['subject'] ?? ''),
				'body' => (string)($context['forwardedBody'] ?? ''),
				'bodyHtml' => (string)($context['bodyHtml'] ?? ''),
				'inReplyTo' => '',
				'referencesHeader' => '',
				'contactUid' => (string)($mail['contactUid'] ?? ''),
				'secondaryContactUid' => (string)($mail['secondaryContactUid'] ?? ''),
				'private' => (bool)($mail['private'] ?? false),
				'forwardAttachments' => array_values((array)($context['attachments'] ?? [])),
			],
			'accounts' => $accounts,
			'textBlocks' => $this->listMailTextBlocks(),
		];
	}

	/**
	 * @return array<string,mixed>
	 */
	public function buildNewDraft(string $contactUid = '', string $secondaryContactUid = ''): array {
		$accounts = $this->imapAccountService->listSmtpAccountsForCurrentUser();

		return [
			'found' => true,
			'draft' => [
				'storagePath' => '',
				'smtpAccountId' => (int)($accounts[0]['id'] ?? 0),
				'to' => '',
				'cc' => '',
				'bcc' => '',
				'subject' => '',
				'body' => '',
				'inReplyTo' => '',
				'referencesHeader' => '',
				'contactUid' => trim($contactUid),
				'secondaryContactUid' => trim($secondaryContactUid),
				'private' => false,
			],
			'accounts' => $accounts,
			'textBlocks' => $this->listMailTextBlocks(),
		];
	}

	/**
	 * @return array{sent:bool,created:bool,mail?:array<string,mixed>,message:string}
	 */
	public function sendReply(
		string $replyToStoragePath,
		int $smtpAccountId,
		string $to,
		string $cc,
		string $bcc,
		string $subject,
		string $body,
		string $bodyHtml = '',
		string $inReplyTo = '',
		string $referencesHeader = '',
		string $contactUid = '',
		string $secondaryContactUid = '',
		bool $private = false,
		array $attachments = [],
		?int $dispatchId = null,
		string $priority = 'normal',
	): array {
		$account = $this->imapAccountService->getSmtpAccountForCurrentUser($smtpAccountId);
		if (!$account instanceof ImapAccount) {
			return [
				'sent' => false,
				'created' => false,
				'message' => 'Bitte ein aktives SMTP-Mailkonto auswählen.',
			];
		}

		$toRecipients = $this->parseAddressList($to);
		$ccRecipients = $this->parseAddressList($cc);
		$bccRecipients = $this->parseAddressList($bcc);
		$recipients = array_values(array_unique(array_merge($toRecipients, $ccRecipients, $bccRecipients)));
		if ($recipients === []) {
			return [
				'sent' => false,
				'created' => false,
				'message' => 'Bitte mindestens einen Empfänger eintragen.',
			];
		}

		$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
		$fromAddress = trim((string)$account->getEmailAddress());
		$messageId = $this->buildMessageId($fromAddress);
		try {
			$mailAttachments = $this->resolveOutgoingAttachments($attachments);
			$rawMail = $this->buildOutgoingMailContent($account, $toRecipients, $ccRecipients, $bccRecipients, $subject, $body, $bodyHtml, $messageId, $inReplyTo, $referencesHeader, $now, $mailAttachments, $priority);
		} catch (RuntimeException $exception) {
			return [
				'sent' => false,
				'created' => false,
				'message' => $exception->getMessage(),
			];
		}
		$sendError = '';
		$smtpResponse = '';
		$sent = false;
		if ($dispatchId === null) {
			try {
				$smtpResponse = $this->sendSmtp($account, $fromAddress, $recipients, $rawMail);
				$sent = true;
			} catch (Throwable $throwable) {
				$sendError = $throwable->getMessage();
			}
		}

		$result = $this->mailReferenceService->importRawMailContent($rawMail, [
			'dispatchId' => $dispatchId,
			'subject' => $subject,
			'from' => $this->formatAddressHeader($fromAddress, trim((string)$account->getSenderName())),
			'to' => implode(', ', $recipients),
			'mailDate' => $now,
			'messageId' => $messageId,
			'direction' => 'outgoing',
			'inReplyTo' => $inReplyTo,
			'referencesHeader' => $referencesHeader,
			'replyToStoragePath' => $replyToStoragePath,
			'smtpAccountId' => $smtpAccountId,
			'deliveryStatus' => $dispatchId !== null ? 'queued' : ($sent ? 'submitted' : 'failed'),
			'deliveryError' => $sent ? $smtpResponse : $sendError,
			'deliveryAttemptedAt' => $dispatchId !== null ? null : $now,
			'sourceType' => 'file',
		], $contactUid, $private, $secondaryContactUid);

		return [
			'envelopeRecipients' => $recipients,
			'rawSha256' => hash('sha256', $rawMail),
			'sent' => $sent,
			'created' => (bool)($result['created'] ?? false),
			'mail' => is_array($result['mail'] ?? null) ? $result['mail'] : null,
			'message' => ($sent || $dispatchId !== null)
				? ''
				: 'Die Mail wurde archiviert, konnte aber nicht versendet werden: ' . $sendError,
		];
	}

	/** Prepare and archive exactly one envelope recipient before any SMTP operation. */
	public function prepareDispatchMail(
		int $dispatchId,
		array $draft,
		string $email,
		string $contactUid,
		array $attachments,
		bool $summary = false,
	): array {
		$account = $this->imapAccountService->getSmtpAccountForCurrentUser(
			(int) $draft['smtpAccountId'],
		);
		if (!($account instanceof ImapAccount)) {
			throw new RuntimeException('Aktives SMTP-Konto fehlt.');
		}
		if (!$summary && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			throw new RuntimeException('Ungültige Einzeladresse.');
		}
		$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
		$id = $this->buildMessageId((string) $account->getEmailAddress());
		$raw = $this->buildOutgoingMailContent(
			$account,
			$summary ? [] : [$email],
			[],
			[],
			(string) $draft['subject'],
			(string) $draft['body'],
			(string) $draft['bodyHtml'],
			$id,
			'',
			'',
			$now,
			$this->resolveOutgoingAttachments($attachments),
			(string)($draft['priority'] ?? 'normal'),
		);
		$r = $this->mailReferenceService->importRawMailContent(
			$raw,
			[
				'dispatchId' => $dispatchId,
				'subject' => $draft['subject'],
				'from' => (string) $account->getEmailAddress(),
				'to' => $email,
				'mailDate' => $now,
				'messageId' => $id,
				'direction' => 'outgoing',
				'smtpAccountId' => (int) $draft['smtpAccountId'],
				'deliveryStatus' => 'queued',
				'sourceType' => 'file',
			],
			$contactUid,
			(bool) ($draft['private'] ?? false),
		);
		if (!($r['created'] ?? false)) {
			throw new RuntimeException(
				$r['message'] ?? 'Archivierung fehlgeschlagen.',
			);
		}
		return $r['mail'];
	}

	/** Caller owns the database delivery claim; this method must never be called twice for it. */
	public function deliverDispatchMail(string $path, string $email, array $envelope = [], string $rawSha256 = ''): array
	{
		$r = $this->mailReferenceService->findVisibleMailReferenceByStoragePath(
			$path,
		);
		if (!$r || !$r->getDispatchId()) {
			throw new RuntimeException('Archivierte Mail des Versandauftrags fehlt.');
		}
		$account = $this->imapAccountService->getSmtpAccountForCurrentUser(
			(int) $r->getSmtpAccountId(),
		);
		if (!($account instanceof ImapAccount)) {
			return [
				'state' => 'failed',
				'error' => 'SMTP-Konto nicht mehr verfügbar.',
			];
		}
		$raw = $this->mailReferenceService->readVisibleRawMailContent($r);
		if ($envelope !== []) {
			if (!hash_equals($rawSha256, hash('sha256', $raw))) {
				throw new RuntimeException('Die archivierte Mail wurde nach der Versandplanung verändert.');
			}
			foreach ($envelope as $recipient) {
				if (!is_string($recipient) || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
					throw new RuntimeException('Gespeicherte Empfängeradresse ist ungültig.');
				}
			}
		} elseif ($this->extractRecipientsFromRawMail($raw) !== [$email]) {
			throw new RuntimeException(
				'Einzelempfänger stimmt nicht mit der archivierten Mail überein.',
			);
		}
		try {
			$reply = $this->sendSmtp(
				$account,
				(string) $account->getEmailAddress(),
				$envelope ?: [$email],
				$raw,
			);
			return ['state' => 'submitted', 'error' => $reply];
		} catch (SmtpDeliveryUncertainException $e) {
			return ['state' => 'uncertain', 'error' => $e->getMessage()];
		} catch (Throwable $e) {
			return ['state' => 'failed', 'error' => $e->getMessage()];
		}
	}

	/**
	 * @return array{sent:bool,created:bool,duplicated:bool,mail?:array<string,mixed>,message:string}
	 */
	public function retry(string $storagePath): array {
		$mailReference = $this->mailReferenceService->findVisibleMailReferenceByStoragePath($storagePath);
		if ($mailReference === null || $mailReference->getDirection() !== 'outgoing') {
			return [
				'sent' => false,
				'created' => false,
				'duplicated' => false,
				'message' => 'Ausgehende Mail wurde nicht gefunden.',
			];
		}
		if ($mailReference->getDispatchId()) {
			return ['sent'=>false,'created'=>false,'duplicated'=>false,'message'=>'Bitte den Versandnachweis öffnen. Einzelwiederholungen werden dort gegen Doppelversand geschützt.'];
		}
		$account = $this->imapAccountService->getSmtpAccountForCurrentUser((int)($mailReference->getSmtpAccountId() ?? 0));
		if (!$account instanceof ImapAccount) {
			return [
				'sent' => false,
				'created' => false,
				'duplicated' => false,
				'message' => 'Das SMTP-Konto dieser Mail ist nicht mehr verfügbar.',
			];
		}
		$rawMail = $this->mailReferenceService->readVisibleRawMailContent($mailReference);
		if ($rawMail === '') {
			return [
				'sent' => false,
				'created' => false,
				'duplicated' => false,
				'message' => 'Die archivierte Ausgangsmail konnte nicht gelesen werden.',
			];
		}

		$recipients = $this->extractRecipientsFromRawMail($rawMail);
		if ($recipients === []) {
			$recipients = $this->parseAddressList((string)$mailReference->getMailTo());
		}
		$attemptedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
		try {
			$deliveryError = $this->sendSmtp($account, trim((string)$account->getEmailAddress()), $recipients, $rawMail);
			$sent = true;
			$deliveryStatus = 'submitted';
		} catch (Throwable $throwable) {
			$deliveryError = $throwable->getMessage();
			$sent = false;
			$deliveryStatus = 'failed';
		}

		if ($mailReference->getDeliveryStatus() === 'failed') {
			$mail = $this->mailReferenceService->updateMailDeliveryStatus($storagePath, $deliveryStatus, $deliveryError, $attemptedAt);
			return [
				'sent' => $sent,
				'created' => false,
				'duplicated' => false,
				'mail' => $mail ?? [],
				'message' => $sent ? '' : $deliveryError,
			];
		}

		$result = $this->mailReferenceService->importRawMailContent($rawMail, [
			'subject' => (string)$mailReference->getSubject(),
			'from' => (string)$mailReference->getMailFrom(),
			'to' => (string)$mailReference->getMailTo(),
			'mailDate' => $attemptedAt,
			'messageId' => (string)$mailReference->getMessageId(),
			'direction' => 'outgoing',
			'inReplyTo' => (string)$mailReference->getInReplyTo(),
			'referencesHeader' => (string)$mailReference->getReferencesHeader(),
			'replyToStoragePath' => (string)$mailReference->getReplyToStoragePath(),
			'smtpAccountId' => (int)($mailReference->getSmtpAccountId() ?? 0),
			'deliveryStatus' => $deliveryStatus,
			'deliveryError' => $deliveryError,
			'deliveryAttemptedAt' => $attemptedAt,
			'sourceType' => 'file',
		], $mailReference->getContactUid(), (bool)$mailReference->getPrivateFlag(), (string)$mailReference->getSecondaryContactUid(), (string)$mailReference->getNote());

		return [
			'sent' => $sent,
			'created' => (bool)($result['created'] ?? false),
			'duplicated' => true,
			'mail' => is_array($result['mail'] ?? null) ? $result['mail'] : null,
			'message' => $sent
				? ((bool)($result['created'] ?? false)
					? ''
					: ((string)($result['message'] ?? '') ?: 'Die Mail wurde erneut versendet, konnte aber nicht als eigener Vorgang archiviert werden.'))
				: $deliveryError,
		];
	}

	/**
	 * @return list<array{id:int,title:string,content:string}>
	 */
	private function listMailTextBlocks(): array {
		$user = $this->appAccessService->getCurrentUser();
		$userUid = $user !== null ? trim($user->getUID()) : '';
		if ($userUid === '') {
			return [];
		}
		try {
			$qb = $this->db->getQueryBuilder();
			$qb->select('id', 'title', 'content')
				->from('mail_text_blocks')
				->where($qb->expr()->eq('owner', $qb->createNamedParameter($userUid)))
				->orderBy('title', 'ASC');
			$rows = $qb->executeQuery()->fetchAll();
		} catch (Throwable) {
			return [];
		}

		return array_values(array_filter(array_map(static function ($row): array {
			return [
				'id' => (int)($row['id'] ?? 0),
				'title' => trim((string)($row['title'] ?? '')),
				'content' => (string)($row['content'] ?? ''),
			];
		}, $rows), static fn(array $row): bool => $row['id'] > 0 && $row['title'] !== ''));
	}

	/**
	 * @param list<array<string,mixed>> $accounts
	 */
	private function suggestSmtpAccountId(array $accounts, string $originalTo): int {
		$target = strtolower($this->extractEmailAddress($originalTo));
		foreach ($accounts as $account) {
			$email = strtolower(trim((string)($account['emailAddress'] ?? '')));
			if ($target !== '' && $email === $target) {
				return (int)($account['id'] ?? 0);
			}
		}

		return (int)($accounts[0]['id'] ?? 0);
	}

	public static function validatePriority(string $priority): void {
		if (!in_array($priority, ['normal', 'high', 'low'], true)) {
			throw new RuntimeException('Bitte eine gültige Dringlichkeit wählen.');
		}
	}

	/**
	 * @param list<string> $to
	 * @param list<string> $cc
	 * @param list<string> $bcc
	 */
	private function buildOutgoingMailContent(ImapAccount $account, array $to, array $cc, array $bcc, string $subject, string $body, string $bodyHtml, string $messageId, string $inReplyTo, string $referencesHeader, DateTimeImmutable $date, array $attachments = [], string $priority = 'normal'): string {
		self::validatePriority($priority);
		$from = $this->formatAddressHeader(trim((string)$account->getEmailAddress()), trim((string)$account->getSenderName()));
		$inlineImages = [];
		$sanitizedHtml = $this->sanitizeOutgoingHtmlBody($bodyHtml, $body, $inlineImages);
		if (count($attachments) + count($inlineImages) > 20 || array_sum(array_map(static fn(array $a): int => strlen($a['content']), array_merge($attachments, $inlineImages))) > 25 * 1024 * 1024) {
			throw new RuntimeException('Anhänge einschließlich eingebetteter Bilder überschreiten 25 MB oder 20 Dateien.');
		}
		$plainBody = quoted_printable_encode(str_replace(["\r\n", "\r"], "\n", $body));
		$headers = [
			'From' => $from,
			'To' => implode(', ', $to),
			'Subject' => mb_encode_mimeheader(trim($subject) !== '' ? trim($subject) : 'Ohne Betreff', 'UTF-8', 'Q'),
			'Date' => $date->format(DATE_RFC2822),
			'Message-ID' => $messageId,
			'MIME-Version' => '1.0',
		];
		$headers['Importance'] = $priority;
		$headers['X-Priority'] = ['high' => '1', 'normal' => '3', 'low' => '5'][$priority];
		if ($cc !== []) {
			$headers['Cc'] = implode(', ', $cc);
		}
		if (trim($inReplyTo) !== '') {
			$headers['In-Reply-To'] = trim($inReplyTo);
		}
		if (trim($referencesHeader) !== '') {
			$headers['References'] = trim($referencesHeader);
		}

		$lines = [];
		foreach ($headers as $name => $value) {
			$lines[] = $name . ': ' . str_replace(["\r", "\n"], ' ', $value);
		}

		$bodyPart = $this->buildOutgoingBodyPart($plainBody, $sanitizedHtml, '');
		if ($inlineImages !== []) {
			$bodyPart = $this->wrapMultipart('related', $bodyPart, $inlineImages);
		}
		if ($attachments !== []) {
			$bodyPart = $this->wrapMultipart('mixed', $bodyPart, $attachments);
		}
		return implode("\r\n", $lines) . "\r\n" . $bodyPart;
	}

	private function wrapMultipart(string $type, string $bodyPart, array $attachments): string {
		$boundary = 'team4all-' . $type . '-' . bin2hex(random_bytes(12));
		$result = 'Content-Type: multipart/' . $type . '; boundary="' . $boundary . '"'
			. "\r\n\r\n--" . $boundary . "\r\n" . $bodyPart;
		foreach ($attachments as $attachment) {
			$result .= "\r\n--" . $boundary . "\r\n" . $this->buildAttachmentPart($attachment);
		}
		return $result . "\r\n--" . $boundary . "--\r\n";
	}

	private function buildOutgoingBodyPart(string $plainBody, string $sanitizedHtml, string $alternativeBoundary): string {
		if ($sanitizedHtml === '') {
			return "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n" . $plainBody . "\r\n";
		}

		$boundary = $alternativeBoundary !== '' ? $alternativeBoundary : 'team4all-alt-' . bin2hex(random_bytes(12));
		$htmlDocument = '<!DOCTYPE html><html><body>' . $sanitizedHtml . '</body></html>';
		return 'Content-Type: multipart/alternative; boundary="' . $boundary . '"'
			. "\r\n\r\n--" . $boundary
			. "\r\nContent-Type: text/plain; charset=UTF-8"
			. "\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
			. $plainBody
			. "\r\n--" . $boundary
			. "\r\nContent-Type: text/html; charset=UTF-8"
			. "\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
			. quoted_printable_encode($htmlDocument)
			. "\r\n--" . $boundary . "--\r\n";
	}

	private function buildAttachmentPart(array $attachment): string {
		$content = (string)($attachment['content'] ?? '');
		$fileName = $this->sanitizeAttachmentFileName((string)($attachment['fileName'] ?? 'Anhang'));
		$mimeType = $this->sanitizeMimeType((string)($attachment['mimeType'] ?? 'application/octet-stream'));
		$fileNameParameter = "UTF-8''" . rawurlencode($fileName);

		return 'Content-Type: ' . $mimeType . '; name*=' . $fileNameParameter
			. "\r\nContent-Transfer-Encoding: base64"
			. "\r\nContent-Disposition: " . (isset($attachment['contentId']) ? 'inline' : 'attachment') . "; filename*=" . $fileNameParameter
			. (isset($attachment['contentId']) ? "\r\nContent-ID: <" . $attachment['contentId'] . ">" : '')
			. "\r\n\r\n"
			. rtrim(chunk_split(base64_encode($content), 76, "\r\n"), "\r\n") . "\r\n";
	}

	private function sanitizeAttachmentFileName(string $fileName): string {
		$fileName = trim(str_replace(["\r", "\n", '/', '\\'], ' ', $fileName));
		return $fileName !== '' ? $fileName : 'Anhang';
	}

	private function sanitizeMimeType(string $mimeType): string {
		$mimeType = strtolower(trim($mimeType));
		return preg_match('/^[a-z0-9.+-]+\/[a-z0-9.+-]+$/', $mimeType) === 1 ? $mimeType : 'application/octet-stream';
	}

	/**
	 * @param list<array<string,mixed>> $attachments
	 * @return list<array{content:string,fileName:string,mimeType:string}>
	 */
	private function resolveOutgoingAttachments(array $attachments): array {
		$resolved = [];
		$totalBytes = 0;
		foreach ($attachments as $attachment) {
			if (!is_array($attachment)) {
				continue;
			}
			$path = trim((string)($attachment['path'] ?? ''));
			$file = $path !== '' ? $this->readUserAttachmentFile($path) : [
				'content' => (string)($attachment['content'] ?? ''),
				'fileName' => (string)($attachment['fileName'] ?? ''),
				'mimeType' => (string)($attachment['mimeType'] ?? 'application/octet-stream'),
			];
			$content = (string)($file['content'] ?? '');
			$fileName = $this->sanitizeAttachmentFileName((string)($file['fileName'] ?? ''));
			if ($content === '' || $fileName === '') {
				continue;
			}
			$totalBytes += strlen($content);
			if (count($resolved) >= 20 || $totalBytes > 25 * 1024 * 1024) {
				throw new RuntimeException('Anhänge überschreiten die zulässige Gesamtgröße von 25 MB oder die maximale Anzahl von 20 Dateien.');
			}
			$resolved[] = [
				'content' => $content,
				'fileName' => $fileName,
				'mimeType' => $this->sanitizeMimeType((string)($file['mimeType'] ?? 'application/octet-stream')),
			];
		}

		return $resolved;
	}

	/**
	 * @return array{content:string,fileName:string,mimeType:string}
	 */
	private function readUserAttachmentFile(string $sourcePath): array {
		$sourcePath = ltrim(trim(str_replace('\\', '/', $sourcePath)), '/');
		if ($sourcePath === '') {
			throw new RuntimeException('Bitte eine Nextcloud-Datei auswählen.');
		}
		$user = $this->userSession->getUser();
		if ($user === null) {
			throw new RuntimeException('Es ist kein Nextcloud-Benutzer angemeldet.');
		}
		try {
			$userFolder = $this->rootFolder->getUserFolder($user->getUID());
			$sourceNode = $userFolder->get($sourcePath);
		} catch (Throwable) {
			throw new RuntimeException('Die Nextcloud-Datei "' . $sourcePath . '" wurde nicht gefunden.');
		}
		if (!$sourceNode instanceof File) {
			throw new RuntimeException('Der gewählte Nextcloud-Pfad "' . $sourcePath . '" ist keine Datei.');
		}
		$content = $sourceNode->getContent();
		if (!is_string($content) || $content === '') {
			throw new RuntimeException('Die Nextcloud-Datei "' . $sourcePath . '" konnte nicht gelesen werden.');
		}

		return [
			'content' => $content,
			'fileName' => $sourceNode->getName(),
			'mimeType' => $sourceNode->getMimeType(),
		];
	}

	private function sanitizeOutgoingHtmlBody(string $html, string $plainBody, array &$inlineImages = []): string {
		$renderer = new MailHtmlService();
		$byHash = [];
		$totalBytes = 0;
		$html = $renderer->sanitize($html, static function (string $source) use ($renderer, &$inlineImages, &$byHash, &$totalBytes): string {
			$image = $renderer->decodeImage($source);
			if ($image === null) {
				return '';
			}
			$key = hash('sha256', $image['content']);
			if (!isset($byHash[$key])) {
				$totalBytes += strlen($image['content']);
				if ($totalBytes > MailHtmlService::MAX_IMAGE_BYTES || count($inlineImages) >= 20) {
					throw new RuntimeException('Eingebettete Bilder überschreiten 25 MB oder 20 Dateien.');
				}
				$cid = 'team4all-' . bin2hex(random_bytes(16)) . '@inline';
				$extension = substr($image['mimeType'], 6);
				$inlineImages[] = $image + ['contentId' => $cid, 'fileName' => 'Bild-' . (count($inlineImages) + 1) . '.' . $extension];
				$byHash[$key] = $cid;
			}
			return 'cid:' . $byHash[$key];
		});
		if (trim(strip_tags($html)) === '' && $inlineImages === [] && trim($plainBody) !== '') {
			return trim($html) === '' ? '' : nl2br(htmlspecialchars($plainBody, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
		}
		return trim($html);
	}

	/**
	 * @param list<string> $recipients
	 */
	protected function sendSmtp(ImapAccount $account, string $fromAddress, array $recipients, string $rawMail): string {
		$host = trim((string)$account->getSmtpHost());
		$port = (int)$account->getSmtpPort();
		$encryption = strtolower(trim((string)$account->getSmtpEncryption()));
		$socketHost = $encryption === 'ssl' ? 'ssl://' . $host : $host;
		$stream = @stream_socket_client($socketHost . ':' . $port, $errno, $errstr, 20);
		if (!is_resource($stream)) {
			throw new RuntimeException($errstr !== '' ? $errstr : 'SMTP-Verbindung konnte nicht geöffnet werden.');
		}
		stream_set_timeout($stream, 20);
		try {
			$this->expectSmtp($stream, [220]);
			$this->smtpCommand($stream, 'EHLO team4all.local', [250]);
			if ($encryption === 'tls') {
				$this->smtpCommand($stream, 'STARTTLS', [220]);
				if (!stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
					throw new RuntimeException('STARTTLS konnte nicht aktiviert werden.');
				}
				$this->smtpCommand($stream, 'EHLO team4all.local', [250]);
			}
			$username = trim((string)$account->getSmtpUsername());
			if ($username !== '') {
				$password = $this->imapAccountService->decryptSmtpPassword($account);
				$this->smtpCommand($stream, 'AUTH PLAIN ' . base64_encode("\0" . $username . "\0" . $password), [235]);
			}
			$this->smtpCommand($stream, 'MAIL FROM:<' . $this->extractEmailAddress($fromAddress) . '>', [250]);
			foreach ($recipients as $recipient) {
				$this->smtpCommand($stream, 'RCPT TO:<' . $this->extractEmailAddress($recipient) . '>', [250, 251]);
			}
			$this->smtpCommand($stream, 'DATA', [354]);
			try {
				$data=$this->dotStuff($rawMail)."\r\n.\r\n";$offset=0;
				while ($offset<strlen($data)) {$n=fwrite($stream,substr($data,$offset));if (!$n) {throw new RuntimeException('SMTP-Verbindung beim Übertragen unterbrochen.');}$offset+=$n;}
				$acceptedResponse = $this->expectSmtp($stream, [250]);
			} catch (Throwable $e) {
				if (preg_match('/^[45][0-9]{2} /',$e->getMessage())) {throw $e;}
				throw new SmtpDeliveryUncertainException('Versandausgang unklar; vor erneutem Versand prüfen: '.$e->getMessage(),0,$e);
			}
			try {
				$this->smtpCommand($stream, 'QUIT', [221]);
			} catch (Throwable) {
				// DATA was already accepted; a QUIT problem must not turn the delivery into a failure.
			}
			return trim($acceptedResponse);
		} finally {
			fclose($stream);
		}
	}

	/**
	 * @param resource $stream
	 * @param list<int> $expectedCodes
	 */
	private function smtpCommand($stream, string $command, array $expectedCodes): string {
		fwrite($stream, $command . "\r\n");
		return $this->expectSmtp($stream, $expectedCodes);
	}

	/**
	 * @param resource $stream
	 * @param list<int> $expectedCodes
	 */
	private function expectSmtp($stream, array $expectedCodes): string {
		$response = '';
		while (($line = fgets($stream, 4096)) !== false) {
			$response .= $line;
			if (preg_match('/^\d{3} /', $line) === 1) {
				break;
			}
		}
		$code = (int)substr($response, 0, 3);
		if (!in_array($code, $expectedCodes, true)) {
			throw new RuntimeException(trim($response) ?: 'Unerwartete SMTP-Antwort.');
		}

		return $response;
	}

	private function dotStuff(string $rawMail): string {
		$rawMail = str_replace(["\r\n", "\r"], "\n", $rawMail);
		$rawMail = preg_replace('/^\./m', '..', $rawMail) ?? $rawMail;
		return str_replace("\n", "\r\n", rtrim($rawMail, "\n"));
	}

	/**
	 * @return list<string>
	 */
	private function parseAddressList(string $value): array {
		return array_values(array_unique(array_filter(array_map(
			fn(string $part): string => $this->extractEmailAddress($part),
			preg_split('/[,;]/', $value) ?: [],
		), static fn(string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)));
	}

	private function extractEmailAddress(string $value): string {
		if (preg_match('/<([^>]+)>/', $value, $match) === 1) {
			return trim($match[1]);
		}
		if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $value, $match) === 1) {
			return trim($match[0]);
		}

		return trim($value);
	}

	private function formatAddressHeader(string $email, string $name = ''): string {
		if ($name === '') {
			return $email;
		}

		return mb_encode_mimeheader($name, 'UTF-8', 'Q') . ' <' . $email . '>';
	}

	private function buildMessageId(string $fromAddress): string {
		$domain = 'team4all.local';
		if (str_contains($fromAddress, '@')) {
			$domain = substr(strrchr($fromAddress, '@') ?: '@team4all.local', 1) ?: $domain;
		}

		return '<' . bin2hex(random_bytes(16)) . '@' . $domain . '>';
	}

	/**
	 * @return list<string>
	 */
	private function extractRecipientsFromRawMail(string $rawMail): array {
		$headerBlock = preg_split("/\r\n\r\n|\n\n|\r\r/", $rawMail, 2)[0] ?? '';
		$headers = [];
		$current = '';
		foreach (preg_split('/\r\n|\r|\n/', $headerBlock) ?: [] as $line) {
			if (preg_match('/^\s+/', $line) === 1 && $current !== '') {
				$headers[$current] .= ' ' . trim($line);
				continue;
			}
			$position = strpos($line, ':');
			if ($position === false) {
				continue;
			}
			$current = strtolower(substr($line, 0, $position));
			$headers[$current] = trim(substr($line, $position + 1));
		}

		return $this->parseAddressList(implode(', ', array_filter([
			$headers['to'] ?? '',
			$headers['cc'] ?? '',
			$headers['bcc'] ?? '',
		])));
	}
}
