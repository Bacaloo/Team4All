<?php
declare(strict_types=1);
namespace OCA\Team4All\Command;

use OCA\Team4All\BackgroundJob\MailDispatchJob;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Optional dedicated scheduler; the same durable claims also protect against concurrent Nextcloud cron. */
class MailDispatchCommand extends Command {
	public function __construct(private MailDispatchJob $job) { parent::__construct(); }
	protected function configure(): void {
		$this->setName('team4all:mail-dispatch')->setDescription('Verarbeitet alle fälligen Team4All-Versandaufträge.');
	}
	protected function execute(InputInterface $input, OutputInterface $output): int {
		$this->job->runBatch();
		$output->writeln('Fällige Team4All-Versandaufträge geprüft.');
		return 0;
	}
}
