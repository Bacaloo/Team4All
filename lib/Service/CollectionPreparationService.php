<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Imagick;
use OCA\Team4All\Db\CollectionItem;
use OCA\Team4All\Db\CollectionItemMapper;
use OCA\Team4All\Db\CollectionPreparation;
use OCA\Team4All\Db\CollectionPreparationMapper;
use OCP\Files\IAppData;
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\Http\Client\IClientService;
use OCP\IServerContainer;
use OCP\IURLGenerator;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

class CollectionPreparationService {
	private const TTL_HOURS = 24;
	private const ONLYOFFICE_EXTENSIONS = [
		'doc', 'docx', 'odt', 'rtf', 'txt', 'html', 'htm',
		'xls', 'xlsx', 'ods', 'csv',
		'ppt', 'pptx', 'odp',
	];
	private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'tif', 'tiff', 'webp'];

	public function __construct(
		private CollectionPreparationMapper $preparationMapper,
		private CollectionItemMapper $itemMapper,
		private DocumentReferenceService $documentReferenceService,
		private MailReferenceService $mailReferenceService,
		private IAppData $appData,
		private IServerContainer $serverContainer,
		private IURLGenerator $urlGenerator,
		private IClientService $clientService,
		private IUserSession $userSession,
		private LoggerInterface $logger,
	) {
	}

	/** @return array<string,mixed> */
	public function start(): array {
		$ownerUid = $this->requireOwnerUid();
		$items = $this->itemMapper->findByOwner($ownerUid);
		if ($items === []) {
			throw new RuntimeException('Der Sammelkorb ist leer.');
		}
		$this->assertConversionReady();

		$token = bin2hex(random_bytes(24));
		$this->appData->newFolder($token);
		$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
		$preparation = new CollectionPreparation();
		$preparation->setOwnerUid($ownerUid);
		$preparation->setToken($token);
		$preparation->setStatus('processing');
		$preparation->setTotalSteps(count($items));
		$preparation->setCompletedSteps(0);
		$preparation->setCurrentLabel($items[0]->getDisplayName());
		$preparation->setResultJson($this->encodeResult([
			'queue' => array_map(static fn(CollectionItem $item): int => (int)$item->getId(), $items),
			'outputs' => [],
			'warnings' => [],
		]));
		$preparation->setCreatedAt(DateTime::createFromImmutable($now));
		$preparation->setUpdatedAt(DateTime::createFromImmutable($now));
		$preparation->setExpiresAt(DateTime::createFromImmutable($now->add(new DateInterval('PT' . self::TTL_HOURS . 'H'))));
		$this->preparationMapper->insert($preparation);

		return $this->toPayload($preparation);
	}

	/** @return array<string,mixed> */
	public function processNext(string $token): array {
		$preparation = $this->requireOwnedPreparation($token);
		if ($preparation->getStatus() !== 'processing') {
			return $this->toPayload($preparation);
		}
		$result = $this->decodeResult($preparation->getResultJson());
		$queue = array_values(array_map('intval', (array)($result['queue'] ?? [])));
		$index = $preparation->getCompletedSteps();
		if (!isset($queue[$index])) {
			return $this->complete($preparation, $result);
		}

		$item = $this->itemMapper->findOneByIdAndOwner($queue[$index], $preparation->getOwnerUid());
		if (!$item instanceof CollectionItem) {
			$result['warnings'][] = 'Ein zwischenzeitlich entfernter Sammelkorb-Eintrag wurde übersprungen.';
		} else {
			$preparation->setCurrentLabel($item->getDisplayName());
			try {
				$this->prepareItem($preparation, $item, $result);
			} catch (Throwable $exception) {
				$this->logger->warning('Team4All collection item preparation failed.', [
					'exception' => $exception,
					'itemId' => $item->getId(),
					'type' => $item->getItemType(),
				]);
				$result['warnings'][] = $item->getDisplayName() . ': ' . $exception->getMessage();
			}
		}

		$preparation->setCompletedSteps($index + 1);
		$preparation->setUpdatedAt(new DateTime('now', new DateTimeZone('UTC')));
		$preparation->setResultJson($this->encodeResult($result));
		if ($preparation->getCompletedSteps() >= $preparation->getTotalSteps()) {
			return $this->complete($preparation, $result);
		}
		$nextItem = $this->itemMapper->findOneByIdAndOwner($queue[$index + 1], $preparation->getOwnerUid());
		$preparation->setCurrentLabel($nextItem?->getDisplayName());
		$this->preparationMapper->update($preparation);
		return $this->toPayload($preparation);
	}

	/**
	 * Builds the access-checked mail PDF used by the triple-click preview. Every
	 * attachment that cannot be converted is named inside the resulting PDF.
	 *
	 * @return array{content:string,fileName:string,mimeType:string,unavailableAttachments:list<string>}|null
	 */
	public function buildMailPreviewWithAttachments(string $storagePath): ?array {
		$mail = $this->mailReferenceService->buildMailAttachmentPreviewPackage($storagePath);
		if (!is_array($mail)) {
			return null;
		}

		$attachments = array_values(array_filter((array)($mail['attachments'] ?? []), 'is_array'));
		if ($attachments === []) {
			return [
				'content' => (string)$mail['pdf'],
				'fileName' => (string)$mail['fileName'],
				'mimeType' => 'application/pdf',
				'unavailableAttachments' => [],
			];
		}

		$preparation = $this->createTransientMailPreviewPreparation();
		$folder = $this->appData->getFolder($preparation->getToken());
		$convertedAttachments = [];
		$unavailableAttachments = [];
		try {
			foreach ($attachments as $attachment) {
				$fileName = trim((string)($attachment['filename'] ?? '')) ?: 'Anhang';
				try {
					$prepared = $this->convertIfPossible(
						$preparation,
						$folder,
						$fileName,
						(string)($attachment['mimeType'] ?? 'application/octet-stream'),
						(string)($attachment['content'] ?? ''),
					);
					if (
						$prepared['mimeType'] !== 'application/pdf'
						|| !str_starts_with($prepared['content'], '%PDF-')
					) {
						$unavailableAttachments[] = $fileName;
						continue;
					}
					$convertedAttachments[] = [
						'fileName' => $fileName,
						'content' => $prepared['content'],
					];
				} catch (Throwable $exception) {
					$this->logger->info('Team4All mail attachment cannot be included in PDF preview.', [
						'exception' => $exception,
						'fileName' => $fileName,
					]);
					$unavailableAttachments[] = $fileName;
				}
			}

			// Merge incrementally. A defective attachment then affects only itself,
			// while the mail and every other usable attachment remain available.
			while (true) {
				$mail = $this->mailReferenceService->buildMailAttachmentPreviewPackage($storagePath, $unavailableAttachments);
				if (!is_array($mail)) {
					return null;
				}
				$combinedPdf = (string)$mail['pdf'];
				$mergeFailures = [];
				foreach ($convertedAttachments as $index => $attachment) {
					try {
						$combinedPdf = $this->mergePdfs([$combinedPdf, (string)$attachment['content']]);
					} catch (Throwable $exception) {
						$this->logger->info('Team4All converted mail attachment cannot be merged into PDF preview.', [
							'exception' => $exception,
							'fileName' => (string)$attachment['fileName'],
						]);
						$mergeFailures[$index] = true;
						$unavailableAttachments[] = (string)$attachment['fileName'];
					}
				}
				if ($mergeFailures === []) {
					return [
						'content' => $combinedPdf,
						'fileName' => (string)$mail['fileName'],
						'mimeType' => 'application/pdf',
						'unavailableAttachments' => array_values(array_unique($unavailableAttachments)),
					];
				}
				$convertedAttachments = array_values(array_filter(
					$convertedAttachments,
					static fn(array $_attachment, int $index): bool => !isset($mergeFailures[$index]),
					ARRAY_FILTER_USE_BOTH,
				));
			}
		} finally {
			$this->deleteFolder($preparation->getToken());
			try {
				$this->preparationMapper->delete($preparation);
			} catch (Throwable) {
			}
		}
	}

	/** @return array<string,mixed> */
	public function status(string $token): array {
		return $this->toPayload($this->requireOwnedPreparation($token));
	}

	/** @return array<string,mixed> */
	public function cancel(string $token): array {
		$preparation = $this->requireOwnedPreparation($token);
		if ($preparation->getStatus() === 'processing') {
			$preparation->setStatus('cancelled');
			$preparation->setMessage('Die Bereitstellung wurde abgebrochen.');
			$preparation->setUpdatedAt(new DateTime('now', new DateTimeZone('UTC')));
			$this->preparationMapper->update($preparation);
		}
		$this->deleteFolder($token);
		return $this->toPayload($preparation);
	}

	/** @return array{content:string,fileName:string,mimeType:string}|null */
	public function readPublicSource(string $token, string $fileName): ?array {
		$preparation = $this->preparationMapper->findOneByToken(trim($token));
		if (!$preparation instanceof CollectionPreparation || $preparation->getStatus() !== 'processing' || $this->isExpired($preparation)) {
			return null;
		}
		$fileName = $this->safeStoredName($fileName);
		try {
			$file = $this->appData->getFolder($preparation->getToken())->getFile($fileName);
			return ['content' => $file->getContent(), 'fileName' => $fileName, 'mimeType' => $file->getMimeType()];
		} catch (Throwable) {
			return null;
		}
	}

	/** @param list<array{token:string,index:int}> $selections @return list<array{content:string,fileName:string,mimeType:string}> */
	public function resolveAttachmentsForOwner(array $selections): array {
		$ownerUid = $this->requireOwnerUid();
		$attachments = [];
		$groupedSelections = [];
		foreach ($selections as $selection) {
			if (!is_array($selection)) {
				continue;
			}
			$token = trim((string)($selection['token'] ?? ''));
			$index = filter_var($selection['index'] ?? null, FILTER_VALIDATE_INT);
			if ($token !== '' && $index !== false && $index >= 0) {
				$groupedSelections[$token][(int)$index] = true;
			}
		}
		foreach ($groupedSelections as $token => $selectedIndexes) {
			$preparation = $this->preparationMapper->findOneByTokenAndOwner(trim($token), $ownerUid);
			if (!$preparation instanceof CollectionPreparation || $preparation->getStatus() !== 'completed' || $this->isExpired($preparation)) {
				throw new RuntimeException('Ein Sammelkorb-Anhang ist nicht mehr verfügbar und muss erneut bereitgestellt werden.');
			}
			$result = $this->decodeResult($preparation->getResultJson());
			$folder = $this->appData->getFolder($preparation->getToken());
			foreach ((array)($result['outputs'] ?? []) as $index => $output) {
				if (!isset($selectedIndexes[$index])) {
					continue;
				}
				if (!is_array($output) || trim((string)($output['storedName'] ?? '')) === '') {
					continue;
				}
				$file = $folder->getFile($this->safeStoredName((string)$output['storedName']));
				$attachments[] = [
					'content' => $file->getContent(),
					'fileName' => (string)($output['fileName'] ?? $file->getName()),
					'mimeType' => (string)($output['mimeType'] ?? $file->getMimeType()),
				];
			}
		}
		return $attachments;
	}

	/** @param array<string,mixed> $result */
	private function prepareItem(CollectionPreparation $preparation, CollectionItem $item, array &$result): void {
		$folder = $this->appData->getFolder($preparation->getToken());
		if ($item->getItemType() === CollectionBasketService::TYPE_CONTACT) {
			$content = (string)$item->getSnapshotContent();
			if ($content === '') {
				throw new RuntimeException('Die gespeicherte VCF ist leer.');
			}
			$this->storeOutput($folder, $result, $item, $this->ensureExtension($item->getDisplayName(), 'vcf'), 'text/vcard', $content);
			return;
		}

		if ($item->getItemType() === CollectionBasketService::TYPE_DOCUMENT) {
			$document = $this->documentReferenceService->readVisibleDocumentForCollection((string)$item->getSourceStoragePath());
			if (!is_array($document)) {
				throw new RuntimeException('Das Dokument ist nicht mehr vorhanden oder zugänglich.');
			}
			$prepared = $this->convertIfPossible($preparation, $folder, $document['fileName'], $document['mimeType'], $document['content']);
			$this->storeOutput($folder, $result, $item, $prepared['fileName'], $prepared['mimeType'], $prepared['content']);
			if (!$prepared['converted'] && strtolower(pathinfo($document['fileName'], PATHINFO_EXTENSION)) !== 'pdf') {
				$result['warnings'][] = $document['fileName'] . ' konnte nicht in PDF umgewandelt werden und bleibt im Originalformat.';
			}
			return;
		}

		if ($item->getItemType() !== CollectionBasketService::TYPE_MAIL) {
			throw new RuntimeException('Unbekannter Eintragstyp.');
		}
		$mail = $this->mailReferenceService->buildCollectionMailPackage((string)$item->getSourceStoragePath());
		if (!is_array($mail)) {
			throw new RuntimeException('Die archivierte Mail ist nicht mehr vorhanden oder zugänglich.');
		}
		$pdfParts = [$mail['pdf']];
		foreach ($mail['attachments'] as $attachment) {
			$prepared = $this->convertIfPossible($preparation, $folder, $attachment['filename'], $attachment['mimeType'], $attachment['content']);
			if ($prepared['mimeType'] === 'application/pdf') {
				$pdfParts[] = $prepared['content'];
				continue;
			}
			$this->storeOutput($folder, $result, $item, $prepared['fileName'], $prepared['mimeType'], $prepared['content']);
			$result['warnings'][] = $attachment['filename'] . ' aus ' . $item->getDisplayName() . ' bleibt im Originalformat.';
		}
		$this->storeOutput($folder, $result, $item, $mail['fileName'], 'application/pdf', $this->mergePdfs($pdfParts));
	}

	/** @return array{fileName:string,mimeType:string,content:string,converted:bool} */
	private function convertIfPossible(CollectionPreparation $preparation, ISimpleFolder $folder, string $fileName, string $mimeType, string $content): array {
		$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
		if ($extension === 'pdf' || $mimeType === 'application/pdf') {
			return ['fileName' => $this->ensureExtension($fileName, 'pdf'), 'mimeType' => 'application/pdf', 'content' => $content, 'converted' => true];
		}
		if (in_array($extension, self::IMAGE_EXTENSIONS, true) && class_exists(Imagick::class) && class_exists('TCPDF')) {
			try {
				return [
					'fileName' => $this->replaceExtension($fileName, 'pdf'),
					'mimeType' => 'application/pdf',
					'content' => $this->convertImageToPdf($content),
					'converted' => true,
				];
			} catch (Throwable) {
				return ['fileName' => $fileName, 'mimeType' => $mimeType ?: 'application/octet-stream', 'content' => $content, 'converted' => false];
			}
		}
		if (!in_array($extension, self::ONLYOFFICE_EXTENSIONS, true)) {
			return ['fileName' => $fileName, 'mimeType' => $mimeType ?: 'application/octet-stream', 'content' => $content, 'converted' => false];
		}

		$sourceName = 'source-' . bin2hex(random_bytes(8)) . '.' . $extension;
		$folder->newFile($sourceName, $content);
		try {
			$serviceClass = 'OCA\\Onlyoffice\\DocumentService';
			if (!class_exists($serviceClass)) {
				throw new RuntimeException('ONLYOFFICE ist nicht verfügbar.');
			}
			$documentService = $this->serverContainer->query($serviceClass);
			$sourceUrl = $this->urlGenerator->linkToRouteAbsolute('team4all.collection.source', [
				'token' => $preparation->getToken(),
				'fileName' => $sourceName,
			]);
			$convertedUrl = $documentService->getConvertedUri($sourceUrl, $extension, 'pdf', hash('sha256', $preparation->getToken() . $sourceName));
			if (!is_string($convertedUrl) || trim($convertedUrl) === '') {
				throw new RuntimeException('ONLYOFFICE hat keine konvertierte Datei geliefert.');
			}
			$response = $this->clientService->newClient()->get($convertedUrl, ['timeout' => 180]);
			$pdf = (string)$response->getBody();
			if (!str_starts_with($pdf, '%PDF-')) {
				throw new RuntimeException('Das Konvertierungsergebnis ist keine PDF-Datei.');
			}
			return ['fileName' => $this->replaceExtension($fileName, 'pdf'), 'mimeType' => 'application/pdf', 'content' => $pdf, 'converted' => true];
		} finally {
			try {
				$folder->getFile($sourceName)->delete();
			} catch (Throwable) {
			}
		}
	}

	private function convertImageToPdf(string $content): string {
		$image = new Imagick();
		try {
			$image->readImageBlob($content);
			$image->setIteratorIndex(0);
			$image->setImageFormat('png');
			$normalized = $image->getImageBlob();
			$pixelWidth = max(1, $image->getImageWidth());
			$pixelHeight = max(1, $image->getImageHeight());
		} finally {
			$image->clear();
		}

		$pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
		$pdf->SetPrintHeader(false);
		$pdf->SetPrintFooter(false);
		$pdf->SetMargins(10, 10, 10);
		$pdf->AddPage();
		$maxWidth = 190.0;
		$maxHeight = 277.0;
		$scale = min($maxWidth / $pixelWidth, $maxHeight / $pixelHeight);
		$width = $pixelWidth * $scale;
		$height = $pixelHeight * $scale;
		$pdf->Image('@' . $normalized, 10 + ($maxWidth - $width) / 2, 10 + ($maxHeight - $height) / 2, $width, $height, 'PNG');
		$result = $pdf->Output('', 'S');
		if (!is_string($result) || !str_starts_with($result, '%PDF-')) {
			throw new RuntimeException('Bildkonvertierung hat keine gültige PDF-Datei erzeugt.');
		}
		return $result;
	}

	/** @param array<string,mixed> $result */
	private function storeOutput(ISimpleFolder $folder, array &$result, CollectionItem $item, string $fileName, string $mimeType, string $content): void {
		$fileName = $this->safeAttachmentName($fileName);
		$storedName = 'output-' . bin2hex(random_bytes(8)) . '-' . $this->safeStoredName($fileName);
		$folder->newFile($storedName, $content);
		$result['outputs'][] = [
			'storedName' => $storedName,
			'fileName' => $fileName,
			'mimeType' => $mimeType ?: 'application/octet-stream',
			'size' => strlen($content),
			'basketItemId' => (int)$item->getId(),
		];
	}

	/** @param list<string> $pdfParts */
	private function mergePdfs(array $pdfParts): string {
		$pdfParts = array_values(array_filter($pdfParts, static fn(string $content): bool => str_starts_with($content, '%PDF-')));
		if (count($pdfParts) <= 1) {
			return $pdfParts[0] ?? '';
		}
		if (!is_executable('/usr/bin/pdfunite')) {
			throw new RuntimeException('PDF-Dateien können nicht zusammengeführt werden: pdfunite fehlt.');
		}
		$tempDirectory = sys_get_temp_dir() . '/t4a-collection-' . bin2hex(random_bytes(8));
		if (!mkdir($tempDirectory, 0700) && !is_dir($tempDirectory)) {
			throw new RuntimeException('Temporärer Konvertierungsordner konnte nicht angelegt werden.');
		}
		$paths = [];
		try {
			foreach ($pdfParts as $index => $content) {
				$path = $tempDirectory . '/part-' . $index . '.pdf';
				file_put_contents($path, $content);
				$paths[] = $path;
			}
			$outputPath = $tempDirectory . '/merged.pdf';
			$command = array_merge(['/usr/bin/pdfunite'], $paths, [$outputPath]);
			$process = proc_open($command, [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, $tempDirectory);
			if (!is_resource($process)) {
				throw new RuntimeException('PDF-Zusammenführung konnte nicht gestartet werden.');
			}
			fclose($pipes[0]);
			stream_get_contents($pipes[1]);
			fclose($pipes[1]);
			$error = trim((string)stream_get_contents($pipes[2]));
			fclose($pipes[2]);
			if (proc_close($process) !== 0 || !is_file($outputPath)) {
				throw new RuntimeException('PDF-Zusammenführung ist fehlgeschlagen' . ($error !== '' ? ': ' . $error : '.'));
			}
			$content = file_get_contents($outputPath);
			if (!is_string($content) || $content === '') {
				throw new RuntimeException('Zusammengeführte PDF-Datei ist leer.');
			}
			return $content;
		} finally {
			foreach (array_merge($paths, [$tempDirectory . '/merged.pdf']) as $path) {
				if (is_file($path)) {
					@unlink($path);
				}
			}
			@rmdir($tempDirectory);
		}
	}

	/** @param array<string,mixed> $result @return array<string,mixed> */
	private function complete(CollectionPreparation $preparation, array $result): array {
		$hasOutputs = (array)($result['outputs'] ?? []) !== [];
		$preparation->setStatus($hasOutputs ? 'completed' : 'failed');
		$preparation->setCurrentLabel(null);
		$preparation->setMessage($hasOutputs ? 'Sammelkorb wurde als Mailanhang bereitgestellt.' : 'Es konnten keine Anhänge bereitgestellt werden.');
		$preparation->setResultJson($this->encodeResult($result));
		$preparation->setUpdatedAt(new DateTime('now', new DateTimeZone('UTC')));
		$this->preparationMapper->update($preparation);
		return $this->toPayload($preparation);
	}

	/** @return array<string,mixed> */
	private function toPayload(CollectionPreparation $preparation): array {
		$result = $this->decodeResult($preparation->getResultJson());
		$outputs = array_map(static fn(array $output): array => [
			'fileName' => (string)($output['fileName'] ?? 'Anhang'),
			'mimeType' => (string)($output['mimeType'] ?? 'application/octet-stream'),
			'size' => (int)($output['size'] ?? 0),
		], array_values(array_filter((array)($result['outputs'] ?? []), 'is_array')));
		return [
			'token' => $preparation->getToken(),
			'status' => $preparation->getStatus(),
			'total' => $preparation->getTotalSteps(),
			'completed' => $preparation->getCompletedSteps(),
			'percent' => $preparation->getTotalSteps() > 0 ? (int)floor(100 * $preparation->getCompletedSteps() / $preparation->getTotalSteps()) : 100,
			'currentLabel' => (string)$preparation->getCurrentLabel(),
			'message' => (string)$preparation->getMessage(),
			'outputs' => $outputs,
			'warnings' => array_values(array_map('strval', (array)($result['warnings'] ?? []))),
			'expiresAt' => $preparation->getExpiresAt()?->format(DATE_ATOM),
		];
	}

	private function assertConversionReady(): void {
		if (!is_executable('/usr/bin/pdfunite')) {
			throw new RuntimeException('Die benötigte Komponente pdfunite ist nicht installiert. Bitte Team4All erneut aktivieren oder den Administrator informieren.');
		}
		if (!class_exists('OCA\\Onlyoffice\\DocumentService')) {
			throw new RuntimeException('Die benötigte ONLYOFFICE-Komponente ist nicht aktiviert.');
		}
	}

	private function createTransientMailPreviewPreparation(): CollectionPreparation {
		$ownerUid = $this->requireOwnerUid();
		$token = bin2hex(random_bytes(24));
		$this->appData->newFolder($token);
		$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
		$preparation = new CollectionPreparation();
		$preparation->setOwnerUid($ownerUid);
		$preparation->setToken($token);
		$preparation->setStatus('processing');
		$preparation->setTotalSteps(1);
		$preparation->setCompletedSteps(0);
		$preparation->setCurrentLabel('Mailanhänge werden für die PDF-Vorschau aufbereitet.');
		$preparation->setResultJson($this->encodeResult(['queue' => [], 'outputs' => [], 'warnings' => []]));
		$preparation->setCreatedAt(DateTime::createFromImmutable($now));
		$preparation->setUpdatedAt(DateTime::createFromImmutable($now));
		$preparation->setExpiresAt(DateTime::createFromImmutable($now->add(new DateInterval('PT1H'))));
		return $this->preparationMapper->insert($preparation);
	}

	private function requireOwnedPreparation(string $token): CollectionPreparation {
		$preparation = $this->preparationMapper->findOneByTokenAndOwner(trim($token), $this->requireOwnerUid());
		if (!$preparation instanceof CollectionPreparation || $this->isExpired($preparation)) {
			throw new RuntimeException('Diese Sammelkorb-Bereitstellung ist nicht mehr verfügbar.');
		}
		return $preparation;
	}

	private function requireOwnerUid(): string {
		$uid = trim((string)$this->userSession->getUser()?->getUID());
		if ($uid === '') {
			throw new RuntimeException('Es ist kein Nextcloud-Benutzer angemeldet.');
		}
		return $uid;
	}

	private function isExpired(CollectionPreparation $preparation): bool {
		return $preparation->getExpiresAt() instanceof DateTime
			&& $preparation->getExpiresAt() < new DateTime('now', new DateTimeZone('UTC'));
	}

	private function deleteFolder(string $token): void {
		try {
			$this->appData->getFolder($token)->delete();
		} catch (Throwable) {
		}
	}

	/** @return array<string,mixed> */
	private function decodeResult(?string $json): array {
		$decoded = json_decode((string)$json, true);
		return is_array($decoded) ? $decoded : ['queue' => [], 'outputs' => [], 'warnings' => []];
	}

	/** @param array<string,mixed> $result */
	private function encodeResult(array $result): string {
		return (string)json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
	}

	private function safeStoredName(string $fileName): string {
		return mb_substr((string)preg_replace('/[^A-Za-z0-9._-]+/', '-', basename($fileName)), 0, 220);
	}

	private function safeAttachmentName(string $fileName): string {
		$fileName = trim((string)preg_replace('/[\\x00-\\x1F\\x7F\\\\\/:*?"<>|]+/u', '-', basename($fileName)), " .-\t\n\r\0\x0B");
		return mb_substr($fileName !== '' ? $fileName : 'Anhang', 0, 180);
	}

	private function ensureExtension(string $fileName, string $extension): string {
		return strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) === strtolower($extension)
			? $fileName
			: rtrim($fileName, '.') . '.' . $extension;
	}

	private function replaceExtension(string $fileName, string $extension): string {
		$baseName = pathinfo($fileName, PATHINFO_FILENAME);
		return ($baseName !== '' ? $baseName : 'Anhang') . '.' . $extension;
	}
}
