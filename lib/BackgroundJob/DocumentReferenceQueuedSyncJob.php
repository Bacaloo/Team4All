<?php

declare(strict_types=1);

namespace OCA\Team4All\BackgroundJob;

use OCA\Team4All\Service\DocumentReferenceSyncService;
use OCA\Team4All\Service\DocumentSyncStatusService;
use OCA\Team4All\Service\ViewCacheService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\QueuedJob;
use Psr\Log\LoggerInterface;
use Throwable;

class DocumentReferenceQueuedSyncJob extends QueuedJob {
	public function __construct(
		ITimeFactory $time,
		private DocumentReferenceSyncService $documentReferenceSyncService,
		private DocumentSyncStatusService $documentSyncStatusService,
		private ViewCacheService $viewCacheService,
		private LoggerInterface $logger,
	) {
		parent::__construct($time);
		$this->setAllowParallelRuns(false);
	}

	/**
	 * @param mixed $argument
	 */
	protected function run($argument): void {
		$startedAt = microtime(true);

		try {
			$result = $this->documentReferenceSyncService->syncFromDocumentsFolder();
			if ((bool)($result['available'] ?? true) === false) {
				$message = trim((string)($result['message'] ?? 'Team4All manual document reference sync did not receive a readable documents folder.'));
				$this->documentSyncStatusService->markFailed($message);
				$this->logger->warning('Team4All manual document reference sync background job could not read the documents folder.', [
					'manual' => is_array($argument) && (bool)($argument['manual'] ?? false),
					'message' => $message,
					'folderPath' => (string)($result['folderPath'] ?? ''),
					'durationMs' => (int)round((microtime(true) - $startedAt) * 1000),
				]);
				return;
			}

			$this->documentSyncStatusService->markCompleted($result);
			$this->viewCacheService->bumpDocumentRevision();

			$this->logger->info('Team4All manual document reference sync background job finished.', [
				'manual' => is_array($argument) && (bool)($argument['manual'] ?? false),
				'added' => (int)($result['added'] ?? 0),
				'deleted' => (int)($result['deleted'] ?? 0),
				'total' => (int)($result['total'] ?? 0),
				'durationMs' => (int)round((microtime(true) - $startedAt) * 1000),
			]);
		} catch (Throwable $exception) {
			$this->documentSyncStatusService->markFailed('Technischer Fehler beim Dokumentabgleich. Details stehen im Nextcloud-Log.');
			$this->logger->error('Team4All manual document reference sync background job failed.', [
				'exception' => $exception,
				'durationMs' => (int)round((microtime(true) - $startedAt) * 1000),
			]);
		}
	}
}
