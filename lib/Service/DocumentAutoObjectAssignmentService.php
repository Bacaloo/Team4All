<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use OCA\Team4All\Db\DocumentReference;
use OCA\Team4All\Db\DocumentReferenceMapper;
use OCP\Files\File;
use OCP\Files\Folder;
use Throwable;

class DocumentAutoObjectAssignmentService {
	private const SUPPORTED_EXTENSIONS = ['docx', 'pdf'];
	private const MAX_SUBJECT_LENGTH = 180;
	private const PDF_OCR_MAX_PAGES = 1;
	private const DEFAULT_PDF_OCR_BATCH_LIMIT = 25;

	public function __construct(
		private DocumentReferenceMapper $documentReferenceMapper,
		private TeamFolderProvisioningService $teamFolderProvisioningService,
		private ContactGroupProvisioningService $contactGroupProvisioningService,
	) {
	}

	/**
	 * @return array{
	 *     available:bool,
	 *     processed:int,
	 *     assigned:int,
	 *     unsupported:int,
	 *     noUnit:int,
	 *     noObject:int,
	 *     readFailed:int,
	 *     missingFile:int,
	 *     examples:list<array{fileName:string,unit:string,object:string,subject:string,contactLabel:string}>,
	 *     message:?string
	 * }
	 */
	public function assignUnassignedDocumentsByDetectedUnit(): array {
		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
		if (!$documentsFolder instanceof Folder) {
			$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForBackgroundJob();
		}

		if (!$documentsFolder instanceof Folder) {
			return $this->buildResult(false, 'Team4All/Dokumente konnte fuer die automatische Zuordnung nicht aufgeloest werden.');
		}

		$objectContacts = $this->buildObjectContactIndex();
		if ($objectContacts === []) {
			return $this->buildResult(false, 'Es wurden keine Team4All-Objektgruppen gefunden.');
		}

		$fileIndex = null;
		$result = $this->buildResult(true);
		foreach ($this->documentReferenceMapper->findUnassigned() as $documentReference) {
			$this->assignDocumentReferenceByDetectedUnit($documentsFolder, $documentReference, $objectContacts, $fileIndex, $result);
		}

		return $result;
	}

	/**
	 * @return array{
	 *     available:bool,
	 *     processed:int,
	 *     assigned:int,
	 *     unsupported:int,
	 *     noUnit:int,
	 *     noObject:int,
	 *     readFailed:int,
	 *     missingFile:int,
	 *     examples:list<array{fileName:string,unit:string,object:string,subject:string,contactLabel:string}>,
	 *     message:?string,
	 *     batchLimit:int,
	 *     remainingPdfBefore:int,
	 *     remainingPdfAfter:int
	 * }
	 */
	public function assignUnassignedPdfDocumentsByDetectedUnitBatch(int $limit = self::DEFAULT_PDF_OCR_BATCH_LIMIT): array {
		$limit = max(1, min(100, $limit));
		$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForBackgroundJob();
		if (!$documentsFolder instanceof Folder) {
			return $this->buildPdfBatchResult(false, $limit, 0, 'Team4All/Dokumente konnte fuer die OCR-Zuordnung nicht aufgeloest werden.');
		}

		$objectContacts = $this->buildObjectContactIndex();
		if ($objectContacts === []) {
			return $this->buildPdfBatchResult(false, $limit, 0, 'Es wurden keine Team4All-Objektgruppen gefunden.');
		}

		$remainingPdfBefore = $this->countUnassignedPdfReferences();
		$result = $this->buildPdfBatchResult(true, $limit, $remainingPdfBefore);
		$fileIndex = null;
		foreach ($this->documentReferenceMapper->findUnassigned() as $documentReference) {
			if ($result['processed'] >= $limit) {
				break;
			}

			$fileName = trim($documentReference->getFileName());
			if (mb_strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== 'pdf') {
				continue;
			}

			$this->assignDocumentReferenceByDetectedUnit($documentsFolder, $documentReference, $objectContacts, $fileIndex, $result);
		}

		$result['remainingPdfAfter'] = $this->countUnassignedPdfReferences();

		return $result;
	}

	private function findExistingAssignedReference(DocumentReference $documentReference, string $contactUid): ?DocumentReference {
		$storagePath = $this->normalizeRelativePath((string)$documentReference->getStoragePath());
		if ($storagePath !== '') {
			$existingReference = $this->documentReferenceMapper->findOneByStoragePathAndContactUid($storagePath, $contactUid);
			if ($existingReference instanceof DocumentReference) {
				return $existingReference;
			}
		}

		$fileName = trim($documentReference->getFileName());
		return $fileName !== '' ? $this->documentReferenceMapper->findOneByFileNameAndContactUid($fileName, $contactUid) : null;
	}

	/**
	 * @param array<string,array{uid:string,label:string}> $objectContacts
	 * @param array<string, File>|null $fileIndex
	 * @param array<string,mixed> $result
	 */
	private function assignDocumentReferenceByDetectedUnit(
		Folder $documentsFolder,
		DocumentReference $documentReference,
		array $objectContacts,
		?array &$fileIndex,
		array &$result,
	): void {
		$result['processed']++;
		$fileName = trim($documentReference->getFileName());
		$extension = mb_strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
		if (!in_array($extension, self::SUPPORTED_EXTENSIONS, true)) {
			$result['unsupported']++;
			return;
		}

		$file = $this->resolveReferenceFile($documentsFolder, $documentReference, $fileIndex);
		if (!$file instanceof File) {
			$result['missingFile']++;
			return;
		}

		$text = $this->extractText($file, $extension);
		if (trim($text) === '') {
			$result['readFailed']++;
			return;
		}

		$detected = $this->detectUnitAndSubject($text, array_keys($objectContacts));
		if ($detected === null) {
			$result['noUnit']++;
			return;
		}

		$objectCode = $detected['objectCode'];
		$objectContact = $objectContacts[$objectCode] ?? null;
		if (!is_array($objectContact)) {
			$result['noObject']++;
			return;
		}

		$contactUid = trim((string)($objectContact['uid'] ?? ''));
		if ($contactUid === '') {
			$result['noObject']++;
			return;
		}

		$subject = $this->buildAssignmentSubject($detected['unit'], $detected['subject'], $fileName);
		$existingReference = $this->findExistingAssignedReference($documentReference, $contactUid);
		if (
			$existingReference instanceof DocumentReference
			&& (int)($existingReference->getId() ?? 0) !== (int)($documentReference->getId() ?? 0)
		) {
			if (trim((string)$existingReference->getSubject()) === '' && $subject !== '') {
				$existingReference->setSubject($subject);
				$this->documentReferenceMapper->update($existingReference);
			}
			$this->documentReferenceMapper->delete($documentReference);
			$result['assigned']++;
			$this->appendExample($result, $fileName, $detected['unit'], $objectCode, $subject, $objectContact);
			return;
		}

		$documentReference->setContactUid($contactUid);
		$documentReference->setSecondaryContactUid(null);
		$documentReference->setSubject($subject);
		$this->documentReferenceMapper->update($documentReference);
		$result['assigned']++;
		$this->appendExample($result, $fileName, $detected['unit'], $objectCode, $subject, $objectContact);
	}

	/**
	 * @param array{
	 *     available:bool,
	 *     processed:int,
	 *     assigned:int,
	 *     unsupported:int,
	 *     noUnit:int,
	 *     noObject:int,
	 *     readFailed:int,
	 *     missingFile:int,
	 *     examples:list<array{fileName:string,unit:string,object:string,subject:string,contactLabel:string}>,
	 *     message:?string
	 * } $result
	 * @param array{uid:string,label:string} $objectContact
	 */
	private function appendExample(array &$result, string $fileName, string $unit, string $objectCode, string $subject, array $objectContact): void {
		if (count($result['examples']) >= 20) {
			return;
		}

		$result['examples'][] = [
			'fileName' => $fileName,
			'unit' => $unit,
			'object' => $objectCode,
			'subject' => $subject,
			'contactLabel' => trim((string)($objectContact['label'] ?? $objectCode)),
		];
	}

	/**
	 * @return array<string, array{uid:string,label:string}>
	 */
	private function buildObjectContactIndex(): array {
		$index = [];
		foreach ($this->contactGroupProvisioningService->getTeam4AllContactGroupsForBackgroundJob() as $group) {
			if (!is_array($group)) {
				continue;
			}

			$leader = is_array($group['leader'] ?? null) ? $group['leader'] : null;
			$leaderUid = $leader !== null ? trim((string)($leader['uid'] ?? '')) : '';
			if ($leaderUid === '') {
				continue;
			}

			$objectContact = [
				'uid' => $leaderUid,
				'label' => trim((string)($group['label'] ?? $leader['name'] ?? '')),
			];
			foreach ($this->extractPrimaryObjectCodes($group, $leader) as $objectCode) {
				$this->addObjectContactAlias($index, $objectCode, $objectContact);
				foreach ($this->buildLocalityObjectAliases($objectCode, $leader) as $alias) {
					$this->addObjectContactAlias($index, $alias, $objectContact);
				}
			}
		}

		return $index;
	}

	/**
	 * @param array<string,mixed> $group
	 * @param array<string,mixed> $leader
	 * @return list<string>
	 */
	private function extractPrimaryObjectCodes(array $group, array $leader): array {
		$codes = [];
		foreach ([
			(string)($group['company'] ?? ''),
			(string)($group['label'] ?? ''),
			(string)($leader['company'] ?? ''),
			(string)($leader['companyDisplay'] ?? ''),
		] as $value) {
			$value = $this->normalizeObjectCode($value);
			if ($value === '') {
				continue;
			}

			$codes[] = $value;
		}

		return array_values(array_unique($codes));
	}

	/**
	 * @param array<string,array{uid:string,label:string}> $index
	 * @param array{uid:string,label:string} $objectContact
	 */
	private function addObjectContactAlias(array &$index, string $objectCode, array $objectContact): void {
		$objectCode = $this->normalizeObjectAlias($objectCode);
		if ($objectCode === '') {
			return;
		}

		$index[$objectCode] ??= [
			'uid' => $objectContact['uid'],
			'label' => $objectContact['label'] !== '' ? $objectContact['label'] : $objectCode,
		];
	}

	/**
	 * @param array<string,mixed> $leader
	 * @return list<string>
	 */
	private function buildLocalityObjectAliases(string $objectCode, array $leader): array {
		$aliases = [];
		foreach ($this->extractLeaderLocalities($leader) as $locality) {
			$localityCode = $this->normalizeLocalityCode($locality);
			if ($localityCode === '') {
				continue;
			}

			$aliases[] = $localityCode . $objectCode;
		}

		return array_values(array_unique($aliases));
	}

	/**
	 * @param array<string,mixed> $leader
	 * @return list<string>
	 */
	private function extractLeaderLocalities(array $leader): array {
		$localities = [];
		$locality = trim((string)($leader['locality'] ?? ''));
		if ($locality !== '') {
			$localities[] = $locality;
		}

		foreach (($leader['addresses'] ?? []) as $address) {
			if (!is_array($address)) {
				continue;
			}

			$locality = trim((string)($address['locality'] ?? ''));
			if ($locality !== '') {
				$localities[] = $locality;
			}
		}

		return array_values(array_unique($localities));
	}

	private function normalizeObjectCode(string $value): string {
		$value = $this->normalizeText($value);
		if ($value === '' || $value !== mb_strtoupper($value)) {
			return '';
		}

		$value = preg_replace('/[^A-ZÄÖÜ0-9]/u', '', $value) ?? '';

		return preg_match('/^[A-ZÄÖÜ]{2,12}[0-9]?$/u', $value) === 1 ? $value : '';
	}

	private function normalizeObjectAlias(string $value): string {
		$value = mb_strtoupper($this->normalizeText($value));
		$value = preg_replace('/[^A-ZÄÖÜ0-9]/u', '', $value) ?? '';

		return preg_match('/^[A-ZÄÖÜ]{2,32}[0-9]?$/u', $value) === 1 ? $value : '';
	}

	private function normalizeLocalityCode(string $value): string {
		$value = mb_strtoupper($this->normalizeText($value));

		return preg_replace('/[^A-ZÄÖÜ]/u', '', $value) ?? '';
	}

	/**
	 * @param array<string, File>|null $fileIndex
	 */
	private function resolveReferenceFile(Folder $documentsFolder, DocumentReference $documentReference, ?array &$fileIndex): ?File {
		$storagePath = $this->normalizeRelativePath((string)$documentReference->getStoragePath());
		if ($storagePath !== '') {
			try {
				if ($documentsFolder->nodeExists($storagePath)) {
					$node = $documentsFolder->get($storagePath);
					if ($node instanceof File) {
						return $node;
					}
				}
			} catch (Throwable) {
				// Fall through to the file-name index.
			}
		}

		if ($fileIndex === null) {
			$fileIndex = [];
			foreach ($this->collectFiles($documentsFolder) as $fileEntry) {
				$fileIndex[$fileEntry['storagePath']] = $fileEntry['file'];
				$fileIndex[$fileEntry['fileName']] ??= $fileEntry['file'];
			}
		}

		$fileName = trim($documentReference->getFileName());
		return $fileIndex[$storagePath] ?? $fileIndex[$fileName] ?? null;
	}

	/**
	 * @return list<array{fileName:string,storagePath:string,file:File}>
	 */
	private function collectFiles(Folder $folder, string $prefix = ''): array {
		$files = [];
		foreach ($folder->getDirectoryListing() as $node) {
			$name = trim($node->getName());
			if ($name === '') {
				continue;
			}

			if ($node instanceof Folder) {
				if ($prefix === '' && $name === TeamFolderProvisioningService::TEMPLATES_FOLDER_NAME) {
					continue;
				}
				$childPrefix = $prefix !== '' ? $prefix . '/' . $name : $name;
				$files = array_merge($files, $this->collectFiles($node, $childPrefix));
				continue;
			}

			if (!$node instanceof File) {
				continue;
			}

			$storagePath = $prefix !== '' ? $prefix . '/' . $name : $name;
			$files[] = [
				'fileName' => $name,
				'storagePath' => $storagePath,
				'file' => $node,
			];
		}

		return $files;
	}

	private function extractText(File $file, string $extension): string {
		try {
			$content = $file->getContent();
		} catch (Throwable) {
			return '';
		}

		if (!is_string($content) || $content === '') {
			return '';
		}

		return match ($extension) {
			'docx' => $this->extractTextFromDocx($content),
			'pdf' => $this->extractTextFromPdf($content),
			default => '',
		};
	}

	private function extractTextFromDocx(string $content): string {
		if (!class_exists(\ZipArchive::class)) {
			return $this->normalizeText($content);
		}

		$tempFile = $this->writeTempFile($content, 't4a-docx-');
		if ($tempFile === '') {
			return '';
		}

		try {
			$zip = new \ZipArchive();
			if ($zip->open($tempFile) !== true) {
				return '';
			}

			$textParts = [];
			for ($index = 0; $index < $zip->numFiles; $index++) {
				$name = (string)$zip->getNameIndex($index);
				if (!preg_match('/^word\/(document|header\d*|footer\d*)\.xml$/', $name)) {
					continue;
				}

				$xml = $zip->getFromIndex($index);
				if (is_string($xml) && $xml !== '') {
					$textParts[] = $this->textFromWordXml($xml);
				}
			}
			$zip->close();

			return $this->normalizeText(implode("\n", $textParts));
		} finally {
			@unlink($tempFile);
		}
	}

	private function textFromWordXml(string $xml): string {
		$xml = preg_replace('/<\/w:(?:p|tr|br)>/u', "\n", $xml) ?? $xml;
		$xml = preg_replace('/<w:tab\/>/u', "\t", $xml) ?? $xml;
		$text = strip_tags($xml);

		return html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
	}

	private function extractTextFromPdf(string $content): string {
		$tempFile = $this->writeTempFile($content, 't4a-pdf-');
		if ($tempFile === '') {
			return '';
		}

		try {
			$binary = $this->resolvePdfToTextBinary();
			if ($binary !== '') {
				$command = escapeshellarg($binary) . ' -layout -enc UTF-8 ' . escapeshellarg($tempFile) . ' - 2>/dev/null';
				$output = function_exists('shell_exec') ? shell_exec($command) : null;
				if (is_string($output)) {
					$text = $this->normalizeText($output);
					if ($text !== '') {
						return $text;
					}
				}
			}

			$ocrText = $this->extractTextFromPdfWithOcr($tempFile);
			if ($ocrText !== '') {
				return $ocrText;
			}

			return $this->normalizeText($content);
		} finally {
			@unlink($tempFile);
		}
	}

	private function resolvePdfToTextBinary(): string {
		if (!function_exists('shell_exec')) {
			return '';
		}

		$binary = trim((string)@shell_exec('command -v pdftotext 2>/dev/null'));
		return $binary !== '' && is_file($binary) && is_executable($binary) ? $binary : '';
	}

	private function extractTextFromPdfWithOcr(string $pdfFile): string {
		if (!function_exists('shell_exec')) {
			return '';
		}

		$pdfToPpmBinary = $this->resolveExecutableBinary('pdftoppm');
		$tesseractBinary = $this->resolveExecutableBinary('tesseract');
		if ($pdfToPpmBinary === '' || $tesseractBinary === '') {
			return '';
		}

		$tempDir = $this->createTempDirectory('t4a-pdf-ocr-');
		if ($tempDir === '') {
			return '';
		}

		try {
			$imagePrefix = $tempDir . '/page';
			$command = escapeshellarg($pdfToPpmBinary)
				. ' -r 200 -f 1 -l ' . self::PDF_OCR_MAX_PAGES
				. ' -png '
				. escapeshellarg($pdfFile)
				. ' '
				. escapeshellarg($imagePrefix)
				. ' 2>/dev/null';
			@shell_exec($command);

			$imageFiles = glob($imagePrefix . '-*.png') ?: [];
			sort($imageFiles, SORT_NATURAL);
			$textParts = [];
			foreach ($imageFiles as $imageFile) {
				if (!is_string($imageFile) || !is_file($imageFile)) {
					continue;
				}

				$command = escapeshellarg($tesseractBinary)
					. ' '
					. escapeshellarg($imageFile)
					. ' stdout -l deu+eng --psm 4 2>/dev/null';
				$output = shell_exec($command);
				if (is_string($output) && trim($output) !== '') {
					$textParts[] = $output;
				}
			}

			return $this->normalizeText(implode("\n", $textParts));
		} finally {
			$this->removeDirectory($tempDir);
		}
	}

	private function resolveExecutableBinary(string $binaryName): string {
		if (!function_exists('shell_exec') || !preg_match('/^[a-z0-9._-]+$/i', $binaryName)) {
			return '';
		}

		$binary = trim((string)@shell_exec('command -v ' . escapeshellarg($binaryName) . ' 2>/dev/null'));
		return $binary !== '' && is_file($binary) && is_executable($binary) ? $binary : '';
	}

	private function writeTempFile(string $content, string $prefix): string {
		$tempFile = tempnam(sys_get_temp_dir(), $prefix);
		if (!is_string($tempFile) || $tempFile === '') {
			return '';
		}

		if (file_put_contents($tempFile, $content) === false) {
			@unlink($tempFile);
			return '';
		}

		return $tempFile;
	}

	private function createTempDirectory(string $prefix): string {
		$tempFile = tempnam(sys_get_temp_dir(), $prefix);
		if (!is_string($tempFile) || $tempFile === '') {
			return '';
		}

		@unlink($tempFile);
		if (!@mkdir($tempFile, 0700)) {
			return '';
		}

		return $tempFile;
	}

	private function removeDirectory(string $directory): void {
		if ($directory === '' || !is_dir($directory)) {
			return;
		}

		foreach (glob($directory . '/*') ?: [] as $path) {
			if (is_string($path) && is_file($path)) {
				@unlink($path);
			}
		}

		@rmdir($directory);
	}

	/**
	 * @return array{unit:string,objectCode:string,subject:string}|null
	 */
	/**
	 * @param list<string> $objectCodes
	 */
	private function detectUnitAndSubject(string $text, array $objectCodes): ?array {
		$objectCodeLookup = $this->buildObjectCodeLookup($objectCodes);
		if ($objectCodeLookup === []) {
			return null;
		}

		$lines = $this->splitTextLines($text);
		foreach ($lines as $index => $line) {
			if (preg_match_all($this->getUnitCandidatePattern(), $line, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) < 1) {
				continue;
			}

			foreach ($matches as $match) {
				$objectCode = $this->normalizeObjectAlias((string)$match['objectCode'][0]);
				if (!isset($objectCodeLookup[$objectCode])) {
					continue;
				}

				$unitSuffix = isset($match['suffix'][0]) ? mb_strtoupper((string)$match['suffix'][0]) : '';
				$unit = $objectCode . '-' . (string)$match['unitNumber'][0] . $unitSuffix;
				$subject = $this->extractSubjectAfterUnitMatch($line, $match[0][1], strlen((string)$match[0][0]));
				if ($subject === '') {
					$subject = $this->findNextSubjectLine($lines, $index + 1, $objectCodeLookup);
				}

				return [
					'unit' => $unit,
					'objectCode' => $objectCode,
					'subject' => $subject,
				];
			}
		}

		return null;
	}

	/**
	 * @param list<string> $objectCodes
	 * @return array<string,true>
	 */
	private function buildObjectCodeLookup(array $objectCodes): array {
		$lookup = [];
		foreach ($objectCodes as $objectCode) {
			$objectCode = $this->normalizeObjectAlias($objectCode);
			if ($objectCode !== '') {
				$lookup[$objectCode] = true;
			}
		}

		return $lookup;
	}

	private function getUnitCandidatePattern(): string {
		return '/(?<![A-ZÄÖÜ0-9])(?P<objectCode>[A-ZÄÖÜ]{2,32})\s*[-–]\s*(?P<unitNumber>[0-9]{1,4})(?P<suffix>[A-ZÄÖÜ]{2,12}(?![a-zäöü]))?/u';
	}

	private function extractSubjectAfterUnitMatch(string $line, int $matchOffset, int $matchLength): string {
		$subject = substr($line, $matchOffset + $matchLength);
		if (!is_string($subject)) {
			$subject = '';
		}
		$subject = preg_replace('/^(?:einheit|objekt|wohnung|we|nr\.?)\s*[:\-–]?\s*/iu', '', $subject) ?? $subject;

		return $this->cleanSubject($subject, '');
	}

	/**
	 * @param list<string> $lines
	 * @param array<string,true> $objectCodeLookup
	 */
	private function findNextSubjectLine(array $lines, int $startIndex, array $objectCodeLookup): string {
		for ($index = $startIndex; $index < count($lines); $index++) {
			$subject = $this->cleanSubject($lines[$index], '');
			if ($subject === '') {
				continue;
			}
			if ($this->containsKnownObjectUnit($subject, $objectCodeLookup)) {
				continue;
			}

			return $subject;
		}

		return '';
	}

	/**
	 * @param array<string,true> $objectCodeLookup
	 */
	private function containsKnownObjectUnit(string $line, array $objectCodeLookup): bool {
		if (preg_match_all($this->getUnitCandidatePattern(), $line, $matches, PREG_SET_ORDER) < 1) {
			return false;
		}

		foreach ($matches as $match) {
			$objectCode = $this->normalizeObjectAlias((string)($match['objectCode'] ?? ''));
			if (isset($objectCodeLookup[$objectCode])) {
				return true;
			}
		}

		return false;
	}

	private function buildAssignmentSubject(string $unit, string $subject, string $fileName): string {
		$unit = $this->normalizeText($unit);
		$subject = $this->normalizeText($subject);
		if ($unit !== '' && $subject !== '') {
			return $unit . ' - ' . $subject;
		}
		if ($unit !== '') {
			return $unit;
		}
		if ($subject !== '') {
			return $subject;
		}

		return $this->normalizeText($fileName);
	}

	private function cleanSubject(string $subject, string $unit): string {
		$subject = $this->normalizeText($subject);
		$subject = trim($subject, " \t\n\r\0\x0B:-–");
		if ($subject === '' || mb_strtolower($subject) === mb_strtolower($unit)) {
			return '';
		}

		if (mb_strlen($subject) > self::MAX_SUBJECT_LENGTH) {
			$subject = mb_substr($subject, 0, self::MAX_SUBJECT_LENGTH);
			$subject = rtrim($subject, " \t\n\r\0\x0B,.;:-–");
		}

		return $subject;
	}

	/**
	 * @return list<string>
	 */
	private function splitTextLines(string $text): array {
		$text = str_replace(["\r\n", "\r"], "\n", $text);
		$lines = preg_split('/\n+/', $text) ?: [];

		return array_values(array_filter(array_map(
			fn(string $line): string => $this->normalizeText($line),
			$lines
		), static fn(string $line): bool => $line !== ''));
	}

	private function normalizeText(string $text): string {
		$text = $this->ensureUtf8($text);
		$text = preg_replace('/[^\P{C}\n\t]+/u', ' ', $text) ?? $text;
		$text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;

		return trim($text);
	}

	private function ensureUtf8(string $text): string {
		if ($text === '' || mb_check_encoding($text, 'UTF-8')) {
			return $text;
		}

		$converted = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
		if (mb_check_encoding($converted, 'UTF-8')) {
			return $converted;
		}

		$converted = iconv('UTF-8', 'UTF-8//IGNORE', $text);
		if (is_string($converted) && mb_check_encoding($converted, 'UTF-8')) {
			return $converted;
		}

		return preg_replace('/[\x80-\xFF]/', ' ', $text) ?? $text;
	}

	private function normalizeRelativePath(string $path): string {
		$path = str_replace('\\', '/', trim($path));
		$path = preg_replace('#/+#', '/', $path) ?? $path;

		return trim($path, '/');
	}

	/**
	 * @return array{
	 *     available:bool,
	 *     processed:int,
	 *     assigned:int,
	 *     unsupported:int,
	 *     noUnit:int,
	 *     noObject:int,
	 *     readFailed:int,
	 *     missingFile:int,
	 *     examples:list<array{fileName:string,unit:string,object:string,subject:string,contactLabel:string}>,
	 *     message:?string
	 * }
	 */
	private function buildResult(bool $available, ?string $message = null): array {
		return [
			'available' => $available,
			'processed' => 0,
			'assigned' => 0,
			'unsupported' => 0,
			'noUnit' => 0,
			'noObject' => 0,
			'readFailed' => 0,
			'missingFile' => 0,
			'examples' => [],
			'message' => $message,
		];
	}

	/**
	 * @return array{
	 *     available:bool,
	 *     processed:int,
	 *     assigned:int,
	 *     unsupported:int,
	 *     noUnit:int,
	 *     noObject:int,
	 *     readFailed:int,
	 *     missingFile:int,
	 *     examples:list<array{fileName:string,unit:string,object:string,subject:string,contactLabel:string}>,
	 *     message:?string,
	 *     batchLimit:int,
	 *     remainingPdfBefore:int,
	 *     remainingPdfAfter:int
	 * }
	 */
	private function buildPdfBatchResult(bool $available, int $batchLimit, int $remainingPdfBefore, ?string $message = null): array {
		return array_merge($this->buildResult($available, $message), [
			'batchLimit' => $batchLimit,
			'remainingPdfBefore' => $remainingPdfBefore,
			'remainingPdfAfter' => $remainingPdfBefore,
		]);
	}

	private function countUnassignedPdfReferences(): int {
		$count = 0;
		foreach ($this->documentReferenceMapper->findUnassigned() as $documentReference) {
			if (mb_strtolower(pathinfo(trim($documentReference->getFileName()), PATHINFO_EXTENSION)) === 'pdf') {
				$count++;
			}
		}

		return $count;
	}
}
