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
		$this->setInterval(60);
		$this->setAllowParallelRuns(false);
	}
	protected function run($argument): void
	{
		$previous = $this->session->getUser();
		$deadline = time() + 45;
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
					} while ($d['state'] === 'ready' && time() < $deadline);
				} catch (\Throwable $e) {
					$this->logger->warning('Team4All dispatch paused', [
						'dispatchId' => $row['id'],
						'exception' => $e,
					]);
				}
				if (time() >= $deadline) {
					break;
				}
			}
		} finally {
			$this->session->setUser($previous);
		}
	}
}
