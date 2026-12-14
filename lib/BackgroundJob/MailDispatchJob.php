<?php
declare(strict_types=1);
namespace OCA\Team4All\BackgroundJob;
use OCA\Team4All\Service\MailDispatchService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;
use OCP\IUserManager;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;
class MailDispatchJob extends TimedJob
{
	public function __construct(
		ITimeFactory $time,
		private MailDispatchService $dispatch,
		private IUserManager $users,
		private IUserSession $session,
		private LoggerInterface $logger,
	) {
		parent::__construct($time);
		$this->setInterval(300);
		$this->setAllowParallelRuns(false);
	}
	protected function run($argument): void
	{
		$this->runBatch();
	}

	public function runBatch(): void
	{
		$previous = $this->session->getUser();
		try {
			foreach ($this->dispatch->work() as $row) {
				$u = $this->users->get($row['owner_uid']);
				if (!$u || !$u->isEnabled()) {
					continue;
				}
				$this->session->setUser($u);
				try {
					do {
						$d = $this->dispatch->process((int) $row['id']);
					} while ($d['state'] === 'ready');
				} catch (\Throwable $e) {
					$this->logger->warning('Team4All dispatch paused', [
						'dispatchId' => $row['id'],
						'exception' => $e,
					]);
				}
			}
		} finally {
			$this->session->setUser($previous);
		}
	}
}
