<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use RuntimeException;

class ReorganizationService {
	public function __construct(
		private ContactTrashService $contactTrashService,
		private DocumentReferenceSyncService $documentReferenceSyncService,
		private DocumentSyncStatusService $documentSyncStatusService,
		private ExternalPolicyService $externalPolicyService,
		private ViewCacheService $viewCacheService,
	) {
	}

	/**
	 * @return array<string,mixed>
	 */
	public function run(): array {
		$startedAt = microtime(true);
		$policyRefreshed = $this->externalPolicyService->refreshPolicy();
		$deletedTrashEntries = $this->contactTrashService->cleanupExpiredEntries();
		$documentResult = $this->documentReferenceSyncService->syncFromDocumentsFolder();
		if ((bool)($documentResult['available'] ?? true) === false) {
			$message = trim((string)($documentResult['message'] ?? 'Team4All/Dokumente konnte nicht gelesen werden.'));
			$this->documentSyncStatusService->markFailed($message);
			throw new RuntimeException($message);
		}

		$this->documentSyncStatusService->markCompleted($documentResult);
		$this->viewCacheService->bumpDocumentRevision();

		return [
			'durationMs' => (int)round((microtime(true) - $startedAt) * 1000),
			'bcontrolPolicyRefreshed' => $policyRefreshed,
			'contactTrashDeleted' => $deletedTrashEntries,
			'documents' => [
				'added' => (int)($documentResult['added'] ?? 0),
				'deleted' => (int)($documentResult['deleted'] ?? 0),
				'total' => (int)($documentResult['total'] ?? 0),
				'folders' => (int)($documentResult['folders'] ?? 0),
				'folderPath' => (string)($documentResult['folderPath'] ?? ''),
			],
		];
	}
}
