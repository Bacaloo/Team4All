<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use DateTime;
use DateTimeZone;
use OCA\Team4All\Db\DocumentReference;
use OCA\Team4All\Db\DocumentReferenceMapper;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\IURLGenerator;
use Psr\Log\LoggerInterface;
use Throwable;
use ZipArchive;

class DocumentTemplateService {
	private const ALLOWED_TEMPLATE_EXTENSIONS = ['docx', 'xlsx'];

	public function __construct(
		private TeamFolderProvisioningService $teamFolderProvisioningService,
		private DocumentReferenceMapper $documentReferenceMapper,
		private IURLGenerator $urlGenerator,
		private LoggerInterface $logger,
	) {
	}

	/**
	 * @return list<array{fileName:string,label:string,extension:string}>
	 */
	public function listTemplates(): array {
		$templatesFolder = $this->teamFolderProvisioningService->getTemplatesFolderForUserContext();
		if (!$templatesFolder instanceof Folder) {
			return [];
		}

		$templates = [];
		foreach ($templatesFolder->getDirectoryListing() as $node) {
			if (!$node instanceof File) {
				continue;
			}

			$fileName = trim($node->getName());
			if ($fileName === '') {
				continue;
			}

			$extension = $this->extractExtension($fileName);
			if (!in_array($extension, self::ALLOWED_TEMPLATE_EXTENSIONS, true)) {
				continue;
			}

			$templates[] = [
				'fileName' => $fileName,
				'label' => $fileName,
				'extension' => $extension,
			];
		}

		usort($templates, static fn(array $left, array $right): int => strcasecmp($left['label'], $right['label']));

		return $templates;
	}

	/**
	 * @param array<string,scalar|null> $parameters
	 * @return array{created:bool,message:string,fileName:string,openUrl:?string,document:?array}
	 */
	public function createDocumentFromTemplate(
		string $templateFileName,
		string $documentName = '',
		array $parameters = [],
	): array {
		try {
			$templateFileName = trim($templateFileName);
			if ($templateFileName === '') {
				return $this->errorResult('Vorlage wurde nicht ausgewählt.');
			}

			$documentsFolder = $this->teamFolderProvisioningService->getDocumentsFolderForUserContext();
			$templatesFolder = $this->teamFolderProvisioningService->getTemplatesFolderForUserContext();
			if (!$documentsFolder instanceof Folder || !$templatesFolder instanceof Folder) {
				return $this->errorResult('Dokumentenordner oder Vorlagenordner ist nicht verfügbar.');
			}

			if (!$templatesFolder->nodeExists($templateFileName)) {
				return $this->errorResult('Vorlage wurde nicht gefunden.');
			}

			$templateNode = $templatesFolder->get($templateFileName);
			if (!$templateNode instanceof File) {
				return $this->errorResult('Vorlage ist keine Datei.');
			}

			$extension = $this->extractExtension($templateFileName);
			if (!in_array($extension, self::ALLOWED_TEMPLATE_EXTENSIONS, true)) {
				return $this->errorResult('Vorlage muss eine Word- oder Excel-Datei sein.');
			}

			$templateContent = $this->readFileContent($templateNode);
			if ($templateContent === null) {
				return $this->errorResult('Vorlage konnte nicht gelesen werden.');
			}

			$templateContext = $this->buildTemplateContext($parameters);
			$renderedContent = $this->replacePlaceholdersInTemplate($templateContent, $extension, $templateContext);
			if ($renderedContent === null) {
				return $this->errorResult('Vorlage konnte nicht verarbeitet werden.');
			}

			$targetFileName = $this->buildUniqueGeneratedFileName($documentsFolder, $templateFileName);
			if ($targetFileName === '') {
				return $this->errorResult('Dateiname konnte nicht erzeugt werden.');
			}

			$createdFile = $this->createFileInFolder($documentsFolder, $targetFileName, $renderedContent);
			if (!$createdFile instanceof File) {
				return $this->errorResult('Dokument konnte nicht erzeugt werden.');
			}

			$subject = $this->resolveDocumentSubject($parameters, $targetFileName);
			$contactUid = $this->resolveDocumentContactUid($parameters);
			$documentReference = $this->ensureDocumentReferenceForFile($targetFileName, $subject, $contactUid);
			if (!$documentReference instanceof DocumentReference) {
				try {
					$createdFile->delete();
				} catch (Throwable $exception) {
					$this->logger->warning('Team4All template-based document could not be removed after reference creation failed.', [
						'exception' => $exception,
						'fileName' => $targetFileName,
					]);
				}

				return $this->errorResult('Dokument konnte nicht in Team4All registriert werden.');
			}
			$openUrl = $this->urlGenerator->getAbsoluteURL('/f/' . rawurlencode((string)$createdFile->getId()));
			$documentCreatedAt = $documentReference->getDocumentCreatedAt();

			return [
				'created' => true,
				'message' => '',
				'fileName' => $targetFileName,
				'openUrl' => $openUrl,
				'document' => [
					'contactUid' => $documentReference->getContactUid(),
					'secondaryContactUid' => trim((string)$documentReference->getSecondaryContactUid()),
					'fileName' => $targetFileName,
					'storagePath' => $targetFileName,
					'subject' => $subject,
					'subjectValue' => $subject,
					'documentCreatedAt' => $documentCreatedAt?->format(DATE_ATOM),
					'openUrl' => $openUrl,
					'private' => false,
				],
			];
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All document creation from template failed.', [
				'exception' => $exception,
				'templateFileName' => $templateFileName,
			]);
			return $this->errorResult('Dokument konnte aus der Vorlage nicht erstellt werden.');
		}
	}

	/**
	 * @param array<string,scalar|null> $parameters
	 * @return array<string,string>
	 */
	private function buildTemplateContext(array $parameters): array {
		$context = [];
		foreach ($parameters as $rawKey => $rawValue) {
			$key = trim((string)$rawKey);
			if ($key === '') {
				continue;
			}

			$value = trim((string)($rawValue ?? ''));
			$variants = array_values(array_unique([
				$key,
				mb_strtolower($key),
				mb_strtoupper($key),
			]));
			foreach ($variants as $variant) {
				$context[$variant] = $value;
			}
		}

		return $context;
	}

	/**
	 * @param array<string,string> $templateContext
	 */
	private function replacePlaceholdersInTemplate(string $content, string $extension, array $templateContext): ?string {
		if (($extension === 'docx' || $extension === 'xlsx') && class_exists(ZipArchive::class)) {
			return $this->replacePlaceholdersInZipArchive($content, $templateContext);
		}

		return $this->renderTemplateString($content, $templateContext);
	}

	/**
	 * @param array<string,string> $templateContext
	 */
	private function replacePlaceholdersInZipArchive(string $content, array $templateContext): ?string {
		$tempFile = tempnam(sys_get_temp_dir(), 't4a_tpl_');
		if ($tempFile === false) {
			return null;
		}

		try {
			if (file_put_contents($tempFile, $content) === false) {
				return null;
			}

			$zip = new ZipArchive();
			if ($zip->open($tempFile) !== true) {
				return null;
			}

			for ($index = 0; $index < $zip->numFiles; $index++) {
				$name = (string)$zip->getNameIndex($index);
				if (!str_ends_with(mb_strtolower($name), '.xml')) {
					continue;
				}

				$xmlContent = $zip->getFromIndex($index);
				if (!is_string($xmlContent) || $xmlContent === '') {
					continue;
				}

				$replacedContent = $this->renderTemplateString($xmlContent, $templateContext, true);
				if ($replacedContent === $xmlContent) {
					continue;
				}

				$zip->addFromString($name, $replacedContent);
			}

			$zip->close();
			$rendered = file_get_contents($tempFile);

			return is_string($rendered) ? $rendered : null;
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All template replacement in zip archive failed.', [
				'exception' => $exception,
			]);
			return null;
		} finally {
			@unlink($tempFile);
		}
	}

	/**
	 * @param array<string,string> $templateContext
	 */
	private function renderTemplateString(string $content, array $templateContext, bool $xmlContext = false): string {
		if ($xmlContext) {
			$content = $this->collapseSplitTemplateTagsInXml($content);
		}
		$content = $this->renderConditionalSections($content, $templateContext, $xmlContext);

		return strtr($content, $this->buildReplacementMap($templateContext, $xmlContext));
	}

	/**
	 * @param array<string,string> $templateContext
	 */
	private function renderConditionalSections(string $content, array $templateContext, bool $xmlContext): string {
		$pattern = '/{{\s*([#^])\s*([^{}#^\/]+?)\s*}}(.*?){{\s*\/\s*\2\s*}}/su';

		for ($pass = 0; $pass < 20; $pass++) {
			$changed = false;
			$rendered = preg_replace_callback(
				$pattern,
				function (array $matches) use ($templateContext, $xmlContext, &$changed): string {
					$changed = true;
					$mode = (string)$matches[1];
					$key = trim((string)$matches[2]);
					$innerContent = (string)$matches[3];
					$isTruthy = $this->isTruthyTemplateValue($templateContext[$key] ?? null);
					if (($mode === '#' && $isTruthy) || ($mode === '^' && !$isTruthy)) {
						return $this->renderTemplateString($innerContent, $templateContext, $xmlContext);
					}

					return '';
				},
				$content
			);

			if (!is_string($rendered) || !$changed || $rendered === $content) {
				return is_string($rendered) ? $rendered : $content;
			}

			$content = $rendered;
		}

		return $content;
	}

	/**
	 * @param array<string,string> $templateContext
	 * @return array<string,string>
	 */
	private function buildReplacementMap(array $templateContext, bool $xmlContext = false): array {
		$map = [];
		foreach ($templateContext as $key => $value) {
			$value = $xmlContext ? htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8') : $value;
			$map['{{' . $key . '}}'] = $value;
			$map['{{ ' . $key . ' }}'] = $value;
			$map['${' . $key . '}'] = $value;
		}

		return $map;
	}

	private function isTruthyTemplateValue(?string $value): bool {
		return trim((string)($value ?? '')) !== '';
	}

	private function collapseSplitTemplateTagsInXml(string $content): string {
		$pattern = '/\{(?:<[^>]+>)*\{(?:[^{}]|<[^>]+>)*\}(?:<[^>]+>)*\}/su';

		for ($pass = 0; $pass < 20; $pass++) {
			$changed = false;
			$collapsed = preg_replace_callback(
				$pattern,
				static function (array $matches) use (&$changed): string {
					$changed = true;

					return preg_replace('/<[^>]+>/u', '', (string)$matches[0]) ?? (string)$matches[0];
				},
				$content
			);

			if (!is_string($collapsed) || !$changed || $collapsed === $content) {
				return is_string($collapsed) ? $collapsed : $content;
			}

			$content = $collapsed;
		}

		return $content;
	}

	private function readFileContent(File $file): ?string {
		try {
			if (method_exists($file, 'getContent')) {
				$content = $file->getContent();
				return is_string($content) ? $content : null;
			}

			if (method_exists($file, 'fopen')) {
				$handle = $file->fopen('r');
				if (!is_resource($handle)) {
					return null;
				}

				$content = stream_get_contents($handle);
				fclose($handle);
				return is_string($content) ? $content : null;
			}
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All template file could not be read.', [
				'exception' => $exception,
			]);
		}

		return null;
	}

	private function createFileInFolder(Folder $folder, string $fileName, string $content): ?File {
		try {
			$node = $folder->newFile($fileName, $content);
			return $node instanceof File ? $node : null;
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All template-based document could not be created.', [
				'exception' => $exception,
				'fileName' => $fileName,
			]);
		}

		return null;
	}

	/**
	 * @param array<string,scalar|null> $parameters
	 */
	private function resolveDocumentSubject(array $parameters, string $fileName): string {
		foreach (['thema', 'Thema', 'THEMA'] as $key) {
			$subject = trim((string)($parameters[$key] ?? ''));
			if ($subject !== '') {
				return $subject;
			}
		}

		return trim($fileName);
	}

	/**
	 * @param array<string,scalar|null> $parameters
	 */
	private function resolveDocumentContactUid(array $parameters): string {
		foreach (['kontakt_uid', 'KontaktUid', 'contactUid', 'contact_uid'] as $key) {
			$contactUid = trim((string)($parameters[$key] ?? ''));
			if ($contactUid !== '' && $contactUid !== DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID) {
				return $contactUid;
			}
		}

		return '';
	}

	private function ensureDocumentReferenceForFile(string $fileName, string $subject, string $contactUid = ''): ?DocumentReference {
		$fileName = trim($fileName);
		if ($fileName === '') {
			return null;
		}
		$subject = trim($subject);
		if ($subject === '') {
			$subject = $fileName;
		}
		$contactUid = trim($contactUid);
		$referenceContactUid = $contactUid !== '' ? $contactUid : DocumentReferenceSyncService::UNASSIGNED_CONTACT_UID;

		$existing = $this->documentReferenceMapper->findOneByFileNameAndContactUid(
			$fileName,
			$referenceContactUid,
		);
		if ($existing instanceof DocumentReference) {
			return $existing;
		}

		try {
			$reference = new DocumentReference();
			$reference->setContactUid($referenceContactUid);
			$reference->setFileName($fileName);
			$reference->setStoragePath($fileName);
			$reference->setSubject($subject);
			$reference->setDocumentCreatedAt(new DateTime('now', new DateTimeZone('UTC')));
			return $this->documentReferenceMapper->insert($reference);
		} catch (Throwable $exception) {
			$this->logger->warning('Team4All template-based document reference could not be created.', [
				'exception' => $exception,
				'fileName' => $fileName,
				'contactUid' => $referenceContactUid,
			]);

			// Duplicate insert race is harmless; sync will reconcile.
			return $this->documentReferenceMapper->findOneByFileNameAndContactUid($fileName, $referenceContactUid);
		}
	}

	private function buildTargetFileName(string $templateFileName, string $documentName): string {
		$templateExtension = $this->extractExtension($templateFileName);
		$templateBaseName = pathinfo($templateFileName, PATHINFO_FILENAME);

		$documentName = trim($documentName);
		$documentName = str_replace(['\\', '/', "\0"], ' ', $documentName);
		$documentName = preg_replace('/\s+/', ' ', $documentName) ?? $documentName;
		$documentName = trim($documentName, " .\t\n\r\0\x0B");

		$baseName = $documentName !== '' ? $documentName : ($templateBaseName !== '' ? $templateBaseName : 'Dokument');
		if ($baseName === '') {
			$baseName = 'Dokument';
		}

		$providedExtension = $this->extractExtension($baseName);
		if ($providedExtension !== '') {
			$baseName = pathinfo($baseName, PATHINFO_FILENAME);
		}

		return $baseName . '.' . ($templateExtension !== '' ? $templateExtension : 'docx');
	}

	private function buildUniqueGeneratedFileName(Folder $folder, string $templateFileName): string {
		$extension = $this->extractExtension($templateFileName);
		$extension = $extension !== '' ? $extension : 'docx';

		for ($attempt = 0; $attempt < 5; $attempt++) {
			$candidate = $this->generateUuidV4String() . '.' . $extension;
			if (!$folder->nodeExists($candidate)) {
				return $candidate;
			}
		}

		return '';
	}

	private function generateUuidV4String(): string {
		try {
			$bytes = random_bytes(16);
		} catch (Throwable) {
			return md5((string)microtime(true)) . '-' . md5((string)mt_rand());
		}

		$bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
		$bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
		$hex = bin2hex($bytes);

		return sprintf(
			'%s-%s-%s-%s-%s',
			substr($hex, 0, 8),
			substr($hex, 8, 4),
			substr($hex, 12, 4),
			substr($hex, 16, 4),
			substr($hex, 20, 12),
		);
	}

	private function ensureUniqueFileName(Folder $folder, string $fileName): string {
		$fileName = trim($fileName);
		if ($fileName === '') {
			return '';
		}

		if (!$folder->nodeExists($fileName)) {
			return $fileName;
		}

		$baseName = pathinfo($fileName, PATHINFO_FILENAME);
		$extension = pathinfo($fileName, PATHINFO_EXTENSION);
		$counter = 2;
		do {
			$candidate = $baseName . '-' . $counter;
			if ($extension !== '') {
				$candidate .= '.' . $extension;
			}
			$counter++;
		} while ($folder->nodeExists($candidate));

		return $candidate;
	}

	private function extractExtension(string $fileName): string {
		return mb_strtolower(trim((string)pathinfo($fileName, PATHINFO_EXTENSION)));
	}

	/**
	 * @return array{created:bool,message:string,fileName:string,openUrl:?string,document:?array}
	 */
	private function errorResult(string $message): array {
		return [
			'created' => false,
			'message' => $message,
			'fileName' => '',
			'openUrl' => null,
			'document' => null,
		];
	}
}
