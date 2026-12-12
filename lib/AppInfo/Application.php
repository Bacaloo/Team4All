<?php

declare(strict_types=1);

namespace OCA\Team4All\AppInfo;

use OCA\Team4All\BackgroundJob\DocumentReferenceSyncJob;
use OCA\Team4All\BackgroundJob\CollectionPreparationCleanupJob;
use OCA\Team4All\BackgroundJob\ReorganizationJob;
use OCA\Team4All\Service\AppAccessService;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\BackgroundJob\IJobList;
use OCP\INavigationManager;
use OCP\IURLGenerator;

class Application extends App implements IBootstrap {
	public const APP_ID = 'team4all';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerEventListener(\OCA\Team4All\Event\ContactMergedEvent::class, \OCA\Team4All\Listener\RecipientGroupMergeListener::class);
	}

	public function boot(IBootContext $context): void {
		$context->injectFn([$this, 'registerNavigation']);
		$context->injectFn([$this, 'registerBackgroundJobs']);
	}

	public function registerNavigation(
		INavigationManager $navigationManager,
		IURLGenerator $urlGenerator,
		AppAccessService $appAccessService,
	): void {
		if (!$appAccessService->canCurrentUserAccess()) {
			return;
		}

		$navigationManager->add(static function () use ($urlGenerator): array {
			return [
				'id' => self::APP_ID,
				'order' => 80,
				'href' => $urlGenerator->linkToRoute('team4all.page.index'),
				'icon' => $urlGenerator->imagePath(self::APP_ID, 'app.svg'),
				'name' => 'Team4All',
			];
		});
	}

	public function registerBackgroundJobs(IJobList $jobList): void {
		if (!$jobList->has(\OCA\Team4All\BackgroundJob\MailDispatchJob::class, null)) {
			$jobList->add(\OCA\Team4All\BackgroundJob\MailDispatchJob::class, null);
		}
		if (!method_exists($jobList, 'has') || !$jobList->has(CollectionPreparationCleanupJob::class, null)) {
			$jobList->add(CollectionPreparationCleanupJob::class, null);
		}

		if (method_exists($jobList, 'remove') && method_exists($jobList, 'has') && $jobList->has(DocumentReferenceSyncJob::class, null)) {
			$jobList->remove(DocumentReferenceSyncJob::class, null);
		}

		if (method_exists($jobList, 'has') && $jobList->has(ReorganizationJob::class, null)) {
			return;
		}

		$jobList->add(ReorganizationJob::class, null);
	}
}
