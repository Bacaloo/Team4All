<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use OCP\Files\File;
use OCP\Files\IRootFolder;
use OCP\IUserSession;
use OCP\Mail\IMailer;
use Psr\Log\LoggerInterface;
use Throwable;

class MailDocumentImportService {
	public function __construct(
		private DocumentReferenceService $documentReferenceService,
		private MailSettingsService $mailSettingsService,
		private IMailer $mailer,
		private IRootFolder $rootFolder,
		private IUserSession $userSession,
		private LoggerInterface $logger,
	) {
	}

	/**
	 * @return array{created:bool,sent?:bool,failedRecipients?:array<string,mixed>,document?:array<string,mixed>,documents?:list<array<string,mixed>>,openUrl?:string,message:string}
	 */
	public function importAndSendContent(
		string $content,
		string $originalFileName,
		string $contactUid,
		string $unit,
		string $subject,
		string $recipientEmail,
		string $mailSubject,
		string $mailBody,
		string $documentCreatedAt = '',
	): array {
		$metadataList = $this->extractTeam4AllMailMetadataList($content);
		if (count($metadataList) > 1) {
			return $this->importAndSendMultiPageContent($content, $originalFileName, $metadataList, $documentCreatedAt);
		}

		$metadata = $metadataList[0] ?? [];
		$recipientEmail = trim($recipientEmail) !== '' ? trim($recipientEmail) : trim((string)($metadata['recipientEmail'] ?? ''));
		$contactUid = trim($contactUid) !== '' ? trim($contactUid) : trim((string)($metadata['contactUid'] ?? ''));
		$unit = trim($unit) !== '' ? trim($unit) : trim((string)($metadata['unit'] ?? ''));
		$subject = trim($subject) !== '' ? trim($subject) : trim((string)($metadata['documentSubject'] ?? $metadata['mailSubject'] ?? ''));
		$mailSubject = trim($mailSubject) !== '' ? trim($mailSubject) : trim((string)($metadata['mailSubject'] ?? ''));
		$mailBody = trim($mailBody) !== '' ? trim($mailBody) : trim((string)($metadata['mailBody'] ?? ''));
		if (!$this->isValidMailAddress($recipientEmail)) {
			return [
				'created' => false,
				'sent' => false,
				'message' => 'Bitte eine gültige Empfänger-Mailadresse eintragen.',
			];
		}

		$importResult = $this->documentReferenceService->importDocumentContent($content, $originalFileName, $contactUid, $unit, $subject, $documentCreatedAt);
		if (!(bool)($importResult['created'] ?? false)) {
			return [
				...$importResult,
				'sent' => false,
			];
		}

		$sendResult = $this->sendImportedDocument(
			$content,
			trim($originalFileName) !== '' ? trim($originalFileName) : (string)($importResult['document']['fileName'] ?? 'Anschreiben.pdf'),
			$recipientEmail,
			$this->resolveMailSubject($mailSubject, $subject, $importResult),
			$mailBody,
		);

		$this->logger->info('Team4All document imported with mail processing.', [
			'metadataFound' => $metadata !== [],
			'contactUid' => $contactUid,
			'personId' => trim((string)($metadata['personId'] ?? '')),
			'recipientEmail' => $recipientEmail,
			'sent' => (bool)($sendResult['sent'] ?? false),
			'documentFileName' => (string)($importResult['document']['fileName'] ?? ''),
			'documentStoragePath' => (string)($importResult['document']['storagePath'] ?? ''),
			'documentSubject' => (string)($importResult['document']['subject'] ?? ''),
		]);

		return [
			...$importResult,
			...$sendResult,
			'mailMetadataFound' => $metadata !== [],
		];
	}

	/**
	 * @param list<array<string,mixed>> $metadataList
	 * @return array{created:bool,sent:bool,failedRecipients:array<string,mixed>,document?:array<string,mixed>,documents:list<array<string,mixed>>,message:string,mailMetadataFound:bool,split:bool,importedCount:int,sentCount:int}
	 */
	private function importAndSendMultiPageContent(string $content, string $originalFileName, array $metadataList, string $documentCreatedAt = ''): array {
		$splitResult = $this->splitPdfIntoSinglePages($content);
		if (!(bool)($splitResult['split'] ?? false)) {
			return [
				'created' => false,
				'sent' => false,
				'failedRecipients' => [],
				'documents' => [],
				'message' => (string)($splitResult['message'] ?? 'Die Serienbrief-PDF konnte nicht in Einzelbriefe getrennt werden.'),
				'mailMetadataFound' => true,
				'split' => false,
				'importedCount' => 0,
				'sentCount' => 0,
			];
		}

		$pages = $splitResult['pages'];
		if (!is_array($pages) || count($pages) !== count($metadataList)) {
			$this->cleanupSplitPages(is_array($pages) ? $pages : []);
			return [
				'created' => false,
				'sent' => false,
				'failedRecipients' => [],
				'documents' => [],
				'message' => 'Die Anzahl der PDF-Seiten passt nicht zu den Mail-Steuerdaten.',
				'mailMetadataFound' => true,
				'split' => true,
				'importedCount' => 0,
				'sentCount' => 0,
			];
		}

		$preparedPages = [];
		foreach ($pages as $index => $page) {
			$pageContent = is_string($page['content'] ?? null) ? $page['content'] : '';
			$pageMetadata = $this->extractTeam4AllMailMetadataList($pageContent);
			if (count($pageMetadata) !== 1) {
				$this->cleanupSplitPages($pages);
				return [
					'created' => false,
					'sent' => false,
					'failedRecipients' => [],
					'documents' => [],
					'message' => 'Mindestens eine PDF-Seite enthält keine eindeutigen Mail-Steuerdaten.',
					'mailMetadataFound' => true,
					'split' => true,
					'importedCount' => 0,
					'sentCount' => 0,
				];
			}

			$metadata = $pageMetadata[0];
			$recipientEmail = trim((string)($metadata['recipientEmail'] ?? ''));
			$contactUid = trim((string)($metadata['contactUid'] ?? ''));
			if (!$this->isValidMailAddress($recipientEmail) || $contactUid === '') {
				$this->cleanupSplitPages($pages);
				return [
					'created' => false,
					'sent' => false,
					'failedRecipients' => [],
					'documents' => [],
					'message' => 'Mindestens eine PDF-Seite enthält keine gültige Empfängeradresse oder Kontakt-UID.',
					'mailMetadataFound' => true,
					'split' => true,
					'importedCount' => 0,
					'sentCount' => 0,
				];
			}

			$preparedPages[] = [
				'content' => $pageContent,
				'metadata' => $metadata,
				'pageNumber' => (int)($index + 1),
			];
		}

		$documents = [];
		$sentCount = 0;
		$failedRecipients = [];
		foreach ($preparedPages as $page) {
			$metadata = $page['metadata'];
			$pageFileName = $this->buildPageAttachmentFileName($originalFileName, (int)$page['pageNumber'], (string)($metadata['recipientName'] ?? ''));
			$subject = trim((string)($metadata['documentSubject'] ?? $metadata['mailSubject'] ?? ''));
			$unit = trim((string)($metadata['unit'] ?? ''));
			$contactUid = trim((string)($metadata['contactUid'] ?? ''));
			$recipientEmail = trim((string)($metadata['recipientEmail'] ?? ''));

			$importResult = $this->documentReferenceService->importDocumentContent((string)$page['content'], $pageFileName, $contactUid, $unit, $subject, $documentCreatedAt);
			if (!(bool)($importResult['created'] ?? false)) {
				$this->cleanupSplitPages($pages);
				return [
					'created' => $documents !== [],
					'sent' => false,
					'failedRecipients' => $failedRecipients,
					'documents' => $documents,
					'document' => $documents[0] ?? null,
					'message' => 'Mindestens ein Einzelbrief konnte nicht importiert werden: ' . (string)($importResult['message'] ?? 'Unbekannter Fehler'),
					'mailMetadataFound' => true,
					'split' => true,
					'importedCount' => count($documents),
					'sentCount' => $sentCount,
				];
			}

			if (is_array($importResult['document'] ?? null)) {
				$documents[] = $importResult['document'];
			}

			$sendResult = $this->sendImportedDocument(
				(string)$page['content'],
				$pageFileName,
				$recipientEmail,
				$this->resolveMailSubject(trim((string)($metadata['mailSubject'] ?? '')), $subject, $importResult),
				trim((string)($metadata['mailBody'] ?? '')),
			);
			if ((bool)($sendResult['sent'] ?? false)) {
				$sentCount++;
			} else {
				$failedRecipients[$recipientEmail] = $sendResult['message'] ?? 'Mailversand fehlgeschlagen.';
			}

			$this->logger->info('Team4All single mail merge page imported with mail processing.', [
				'pageNumber' => (int)$page['pageNumber'],
				'contactUid' => $contactUid,
				'personId' => trim((string)($metadata['personId'] ?? '')),
				'recipientEmail' => $recipientEmail,
				'sent' => (bool)($sendResult['sent'] ?? false),
				'documentFileName' => (string)($importResult['document']['fileName'] ?? ''),
				'documentStoragePath' => (string)($importResult['document']['storagePath'] ?? ''),
				'documentSubject' => (string)($importResult['document']['subject'] ?? ''),
			]);
		}
		$this->cleanupSplitPages($pages);

		$allSent = $sentCount === count($preparedPages);
		return [
			'created' => $documents !== [],
			'sent' => $allSent,
			'failedRecipients' => $failedRecipients,
			'documents' => $documents,
			'document' => $documents[0] ?? null,
			'message' => $allSent
				? count($documents) . ' Einzelbriefe wurden importiert und per Mail versendet.'
				: count($documents) . ' Einzelbriefe wurden importiert, ' . $sentCount . ' Mails wurden versendet.',
			'mailMetadataFound' => true,
			'split' => true,
			'importedCount' => count($documents),
			'sentCount' => $sentCount,
		];
	}

	/**
	 * @return array{created:bool,sent?:bool,failedRecipients?:array<string,mixed>,document?:array<string,mixed>,openUrl?:string,message:string}
	 */
	public function importAndSendFromUserPath(
		string $sourcePath,
		string $contactUid,
		string $unit,
		string $subject,
		string $recipientEmail,
		string $mailSubject,
		string $mailBody,
		string $documentCreatedAt = '',
	): array {
		$fileResult = $this->readUserFile($sourcePath);
		if (!(bool)($fileResult['read'] ?? false)) {
			return [
				'created' => false,
				'sent' => false,
				'message' => (string)($fileResult['message'] ?? 'Die Nextcloud-Datei konnte nicht gelesen werden.'),
			];
		}

		return $this->importAndSendContent(
			(string)$fileResult['content'],
			(string)$fileResult['fileName'],
			$contactUid,
			$unit,
			$subject,
			$recipientEmail,
			$mailSubject,
			$mailBody,
			$documentCreatedAt,
		);
	}

	/**
	 * @return array{sent:bool,failedRecipients:array<string,mixed>,message:string}
	 */
	private function sendImportedDocument(
		string $content,
		string $attachmentFileName,
		string $recipientEmail,
		string $mailSubject,
		string $mailBody,
	): array {
		try {
			$message = $this->mailer->createMessage();
			$senderAddress = $this->mailSettingsService->getSenderAddress();
			if ($senderAddress !== '' && method_exists($message, 'setFrom')) {
				$message->setFrom([$senderAddress]);
			}
			$message->setSubject($mailSubject);
			$message->setTo([$recipientEmail]);
			$message->setPlainBody($this->resolveMailBody($mailBody));
			$message->attach($this->mailer->createAttachment($content, $attachmentFileName, $this->resolveContentType($attachmentFileName)));
			$failedRecipients = $this->mailer->send($message);
		} catch (Throwable $exception) {
			$this->logger->error('Team4All document import mail sending failed.', [
				'exception' => $exception,
				'recipientEmail' => $recipientEmail,
				'attachmentFileName' => $attachmentFileName,
			]);

			return [
				'sent' => false,
				'failedRecipients' => [],
				'message' => 'Dokument wurde importiert, der Mailversand ist fehlgeschlagen: ' . $exception->getMessage(),
			];
		}

		if ($failedRecipients !== []) {
			$this->logger->warning('Team4All document import mail had failed recipients.', [
				'failedRecipients' => $failedRecipients,
				'recipientEmail' => $recipientEmail,
				'attachmentFileName' => $attachmentFileName,
			]);

			return [
				'sent' => false,
				'failedRecipients' => $failedRecipients,
				'message' => 'Dokument wurde importiert, aber die Mail konnte nicht an alle Empfänger zugestellt werden.',
			];
		}

		return [
			'sent' => true,
			'failedRecipients' => [],
			'message' => 'Dokument wurde importiert und per Mail versendet.',
		];
	}

	private function resolveMailSubject(string $mailSubject, string $documentSubject, array $importResult): string {
		$resolved = trim($mailSubject);
		if ($resolved !== '') {
			return $resolved;
		}

		$resolved = trim($documentSubject);
		if ($resolved !== '') {
			return $resolved;
		}

		$resolved = trim((string)($importResult['document']['subjectValue'] ?? ''));
		if ($resolved !== '') {
			return $resolved;
		}

		return 'Anschreiben';
	}

	private function resolveMailBody(string $mailBody): string {
		$mailBody = trim($mailBody);
		if ($mailBody !== '') {
			return $mailBody;
		}

		return "im Anhang erhalten Sie ein Anschreiben für Ihre Unterlagen und gegebenenfalls zur weiteren Veranlassung.\n\nViele Grüße";
	}

	private function resolveContentType(string $fileName): string {
		return str_ends_with(mb_strtolower($fileName), '.pdf') ? 'application/pdf' : 'application/octet-stream';
	}

	private function isValidMailAddress(string $mailAddress): bool {
		return $mailAddress !== '' && filter_var($mailAddress, FILTER_VALIDATE_EMAIL) !== false;
	}

	/**
	 * @return array<string,mixed>
	 */
	private function extractTeam4AllMailMetadata(string $content): array {
		return $this->extractTeam4AllMailMetadataList($content)[0] ?? [];
	}

	/**
	 * @return list<array<string,mixed>>
	 */
	private function extractTeam4AllMailMetadataList(string $content): array {
		$metadataList = [];
		foreach ([
			'/TEAM4ALL-MAIL:([A-Za-z0-9+\/=]+):END/',
			'/\/Keywords\s*\(team4all-mail:([A-Za-z0-9+\/=]+)\)/',
		] as $pattern) {
			if (preg_match_all($pattern, $content, $matches) <= 0) {
				continue;
			}

			foreach ($matches[1] as $encodedPayload) {
				$decoded = base64_decode((string)$encodedPayload, true);
				if (!is_string($decoded) || $decoded === '') {
					continue;
				}

				try {
					$metadata = json_decode($decoded, true, 512, JSON_THROW_ON_ERROR);
				} catch (Throwable) {
					continue;
				}

				if (!is_array($metadata) || (string)($metadata['kind'] ?? '') !== 'team4all-mail-import') {
					continue;
				}

				$metadataList[] = $metadata;
			}

			if ($metadataList !== []) {
				break;
			}
		}

		return $metadataList;
	}

	/**
	 * @return array{split:bool,pages?:list<array{path:string,content:string}>,message:string}
	 */
	private function splitPdfIntoSinglePages(string $content): array {
		$pdfSeparate = '/usr/bin/pdfseparate';
		if (!is_executable($pdfSeparate)) {
			return [
				'split' => false,
				'message' => 'pdfseparate ist auf dem Server nicht verfügbar.',
			];
		}

		$tempDir = rtrim(sys_get_temp_dir(), '/') . '/team4all-mailmerge-' . bin2hex(random_bytes(8));
		if (!mkdir($tempDir, 0700, true) && !is_dir($tempDir)) {
			return [
				'split' => false,
				'message' => 'Temporärer Arbeitsordner konnte nicht erstellt werden.',
			];
		}

		$inputPath = $tempDir . '/input.pdf';
		$outputPattern = $tempDir . '/page-%d.pdf';
		if (file_put_contents($inputPath, $content) === false) {
			$this->removeDirectory($tempDir);
			return [
				'split' => false,
				'message' => 'Temporäre PDF-Datei konnte nicht geschrieben werden.',
			];
		}

		$result = $this->runProcess([$pdfSeparate, $inputPath, $outputPattern]);
		if ((int)$result['exitCode'] !== 0) {
			$this->removeDirectory($tempDir);
			return [
				'split' => false,
				'message' => 'PDF-Trennung fehlgeschlagen: ' . trim((string)$result['stderr']),
			];
		}

		$pagePaths = glob($tempDir . '/page-*.pdf') ?: [];
		natsort($pagePaths);
		$pages = [];
		foreach ($pagePaths as $pagePath) {
			$pageContent = file_get_contents($pagePath);
			if (!is_string($pageContent) || $pageContent === '') {
				continue;
			}

			$pages[] = [
				'path' => $pagePath,
				'content' => $pageContent,
			];
		}

		if ($pages === []) {
			$this->removeDirectory($tempDir);
			return [
				'split' => false,
				'message' => 'PDF-Trennung hat keine Einzeldateien erzeugt.',
			];
		}

		return [
			'split' => true,
			'pages' => $pages,
			'message' => '',
		];
	}

	/**
	 * @param list<string> $command
	 * @return array{exitCode:int,stdout:string,stderr:string}
	 */
	private function runProcess(array $command): array {
		$descriptorSpec = [
			1 => ['pipe', 'w'],
			2 => ['pipe', 'w'],
		];
		$process = proc_open($command, $descriptorSpec, $pipes);
		if (!is_resource($process)) {
			return [
				'exitCode' => 1,
				'stdout' => '',
				'stderr' => 'Prozess konnte nicht gestartet werden.',
			];
		}

		$stdout = stream_get_contents($pipes[1]);
		fclose($pipes[1]);
		$stderr = stream_get_contents($pipes[2]);
		fclose($pipes[2]);
		$exitCode = proc_close($process);

		return [
			'exitCode' => (int)$exitCode,
			'stdout' => is_string($stdout) ? $stdout : '',
			'stderr' => is_string($stderr) ? $stderr : '',
		];
	}

	/**
	 * @param list<array{path:string,content:string}> $pages
	 */
	private function cleanupSplitPages(array $pages): void {
		$directory = '';
		foreach ($pages as $page) {
			$path = (string)($page['path'] ?? '');
			if ($path !== '' && is_file($path)) {
				$directory = dirname($path);
				@unlink($path);
			}
		}

		if ($directory !== '') {
			@unlink($directory . '/input.pdf');
			$this->removeDirectory($directory);
		}
	}

	private function removeDirectory(string $directory): void {
		if (!is_dir($directory)) {
			return;
		}

		foreach (glob(rtrim($directory, '/') . '/*') ?: [] as $path) {
			if (is_file($path)) {
				@unlink($path);
			}
		}

		@rmdir($directory);
	}

	private function buildPageAttachmentFileName(string $originalFileName, int $pageNumber, string $recipientName): string {
		$originalFileName = trim($originalFileName);
		$baseName = $originalFileName !== '' ? preg_replace('/\.pdf$/i', '', $originalFileName) : 'Serienbrief';
		$baseName = is_string($baseName) && $baseName !== '' ? $baseName : 'Serienbrief';
		$recipientName = trim((string)preg_replace('/[^A-Za-z0-9ÄÖÜäöüß_. -]+/u', ' ', $recipientName));
		$suffix = $recipientName !== '' ? $recipientName : 'Seite-' . $pageNumber;

		return trim($baseName . ' - ' . $suffix) . '.pdf';
	}

	/**
	 * @return array{read:bool,content?:string,fileName?:string,message:string}
	 */
	private function readUserFile(string $sourcePath): array {
		$sourcePath = $this->normalizeUserFilePath($sourcePath);
		if ($sourcePath === '') {
			return [
				'read' => false,
				'message' => 'Bitte eine Nextcloud-Datei auswählen.',
			];
		}

		$user = $this->userSession->getUser();
		if ($user === null) {
			return [
				'read' => false,
				'message' => 'Es ist kein Nextcloud-Benutzer angemeldet.',
			];
		}

		try {
			$userFolder = $this->rootFolder->getUserFolder($user->getUID());
			$sourceNode = $userFolder->get($sourcePath);
		} catch (Throwable) {
			return [
				'read' => false,
				'message' => 'Die Nextcloud-Datei wurde nicht gefunden.',
			];
		}

		if (!$sourceNode instanceof File) {
			return [
				'read' => false,
				'message' => 'Der gewählte Nextcloud-Pfad ist keine Datei.',
			];
		}

		try {
			$content = $sourceNode->getContent();
		} catch (Throwable) {
			return [
				'read' => false,
				'message' => 'Die Nextcloud-Datei konnte nicht gelesen werden.',
			];
		}

		return [
			'read' => true,
			'content' => (string)$content,
			'fileName' => $sourceNode->getName(),
			'message' => '',
		];
	}

	private function normalizeUserFilePath(string $sourcePath): string {
		$sourcePath = trim(str_replace('\\', '/', $sourcePath));
		if ($sourcePath === '') {
			return '';
		}

		return ltrim($sourcePath, '/');
	}
}
