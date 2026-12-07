<?php

declare(strict_types=1);

namespace OCA\Team4All\BackgroundJob;

use DateTime;
use DateTimeZone;
use OCA\Team4All\Db\CollectionPreparationMapper;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\IJob;
use OCP\BackgroundJob\TimedJob;
use OCP\Files\IAppData;
use Psr\Log\LoggerInterface;
use Throwable;

class CollectionPreparationCleanupJob extends TimedJob {
	public function __construct(
		ITimeFactory $time,
		private CollectionPreparationMapper $preparationMapper,
		private IAppData $appData,
		private LoggerInterface $logger,
	) {
		parent::__construct($time);
		$this->setInterval(21600);
		$this->setTimeSensitivity(IJob::TIME_INSENSITIVE);
		$this->setAllowParallelRuns(false);
	}

	protected function run($argument): void {
		foreach ($this->preparationMapper->findExpired(new DateTime('now', new DateTimeZone('UTC'))) as $preparation) {
			try {
				$this->appData->getFolder($preparation->getToken())->delete();
			} catch (Throwable) {
			}
			try {
				$this->preparationMapper->delete($preparation);
			} catch (Throwable $exception) {
				$this->logger->warning('Team4All could not remove an expired collection preparation.', [
					'exception' => $exception,
					'token' => $preparation->getToken(),
				]);
			}
		}
	}
}
