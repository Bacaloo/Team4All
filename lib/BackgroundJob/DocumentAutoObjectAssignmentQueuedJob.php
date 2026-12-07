<?php

declare(strict_types=1);

namespace OCA\Team4All\BackgroundJob;

use OCA\Team4All\Service\DocumentAutoObjectAssignmentService;
use OCA\Team4All\Service\DocumentAutoObjectAssignmentStatusService;
use OCA\Team4All\Service\ViewCacheService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\QueuedJob;
use Psr\Log\LoggerInterface;
use Throwable;

class DocumentAutoObjectAssignmentQueuedJob extends QueuedJob {
	public function __construct(
		ITimeFactory $time,
		private DocumentAutoObjectAssignmentService $documentAutoObjectAssignmentService,
		private DocumentAutoObjectAssignmentStatusService $documentAutoObjectAssignmentStatusService,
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
		$this->documentAutoObjectAssignmentStatusService->markStarted();

		try {
			$result = $this->documentAutoObjectAssignmentService->assignUnassignedDocumentsByDetectedUnit();
			if ((bool)($result['available'] ?? true) === false) {
				$message = trim((string)($result['message'] ?? 'Automatische Objektzuordnung konnte nicht gestartet werden.'));
				$this->documentAutoObjectAssignmentStatusService->markFailed($message);
				$this->logger->warning('Team4All automatic document object assignment background job could not start.', [
					'manual' => is_array($argument) && (bool)($argument['manual'] ?? false),
					'message' => $message,
					'durationMs' => (int)round((microtime(true) - $startedAt) * 1000),
				]);
				return;
			}

			if ((int)($result['assigned'] ?? 0) > 0) {
				$this->viewCacheService->bumpDocumentRevision();
			}

			$this->documentAutoObjectAssignmentStatusService->markCompleted($result);
			$this->logger->info('Team4All automatic document object assignment background job finished.', [
				'manual' => is_array($argument) && (bool)($argument['manual'] ?? false),
				'processed' => (int)($result['processed'] ?? 0),
				'assigned' => (int)($result['assigned'] ?? 0),
				'durationMs' => (int)round((microtime(true) - $startedAt) * 1000),
			]);
		} catch (Throwable $exception) {
			$this->documentAutoObjectAssignmentStatusService->markFailed('Technischer Fehler bei der automatischen Objektzuordnung. Details stehen im Nextcloud-Log.');
			$this->logger->error('Team4All automatic document object assignment background job failed.', [
				'exception' => $exception,
				'durationMs' => (int)round((microtime(true) - $startedAt) * 1000),
			]);
		}
	}
}
