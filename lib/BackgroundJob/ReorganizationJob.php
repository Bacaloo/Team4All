<?php

declare(strict_types=1);

namespace OCA\Team4All\BackgroundJob;

use OCA\Team4All\Service\ReorganizationService;
use OCA\Team4All\Service\ReorganizationStatusService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJob;
use OCP\BackgroundJob\TimedJob;
use Psr\Log\LoggerInterface;
use Throwable;

class ReorganizationJob extends TimedJob {
	public function __construct(
		ITimeFactory $time,
		private ReorganizationService $reorganizationService,
		private ReorganizationStatusService $reorganizationStatusService,
		private LoggerInterface $logger,
	) {
		parent::__construct($time);
		$this->setInterval(1800);
		$this->setTimeSensitivity(IJob::TIME_INSENSITIVE);
		$this->setAllowParallelRuns(false);
	}

	/**
	 * @param mixed $argument
	 */
	protected function run($argument): void {
		if (!$this->reorganizationStatusService->isDue()) {
			return;
		}

		$this->reorganizationStatusService->markStarted();
		try {
			$summary = $this->reorganizationService->run();
			$this->reorganizationStatusService->markCompleted($summary);
			$this->logger->info('Team4All reorganization background job finished.', $summary);
		} catch (Throwable $exception) {
			$this->reorganizationStatusService->markFailed($exception->getMessage());
			$this->logger->error('Team4All reorganization background job failed.', [
				'exception' => $exception,
			]);
		}
	}
}
