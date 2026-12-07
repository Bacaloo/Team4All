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

class DocumentOcrObjectAssignmentBatchJob extends QueuedJob {
	private const DEFAULT_BATCH_LIMIT = 25;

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
		$batchLimit = is_array($argument) ? (int)($argument['limit'] ?? self::DEFAULT_BATCH_LIMIT) : self::DEFAULT_BATCH_LIMIT;
		$this->documentAutoObjectAssignmentStatusService->markOcrStarted();

		try {
			$result = $this->documentAutoObjectAssignmentService->assignUnassignedPdfDocumentsByDetectedUnitBatch($batchLimit);
			if ((bool)($result['available'] ?? true) === false) {
				$message = trim((string)($result['message'] ?? 'OCR-Batch-Zuordnung konnte nicht gestartet werden.'));
				$this->documentAutoObjectAssignmentStatusService->markOcrFailed($message);
				$this->logger->warning('Team4All OCR document object assignment batch job could not start.', [
					'manual' => is_array($argument) && (bool)($argument['manual'] ?? false),
					'message' => $message,
					'durationMs' => (int)round((microtime(true) - $startedAt) * 1000),
				]);
				return;
			}

			if ((int)($result['assigned'] ?? 0) > 0) {
				$this->viewCacheService->bumpDocumentRevision();
			}

			$this->documentAutoObjectAssignmentStatusService->markOcrCompleted($result);
			$this->logger->info('Team4All OCR document object assignment batch job finished.', [
				'manual' => is_array($argument) && (bool)($argument['manual'] ?? false),
				'batchLimit' => (int)($result['batchLimit'] ?? $batchLimit),
				'processed' => (int)($result['processed'] ?? 0),
				'assigned' => (int)($result['assigned'] ?? 0),
				'remainingPdfAfter' => (int)($result['remainingPdfAfter'] ?? 0),
				'durationMs' => (int)round((microtime(true) - $startedAt) * 1000),
			]);
		} catch (Throwable $exception) {
			$this->documentAutoObjectAssignmentStatusService->markOcrFailed('Technischer Fehler bei der OCR-Batch-Zuordnung. Details stehen im Nextcloud-Log.');
			$this->logger->error('Team4All OCR document object assignment batch job failed.', [
				'exception' => $exception,
				'durationMs' => (int)round((microtime(true) - $startedAt) * 1000),
			]);
		}
	}
}
