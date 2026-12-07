<?php

declare(strict_types=1);

namespace OCA\Team4All\Settings;

use OCA\Team4All\Service\ImapAccountService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IURLGenerator;
use OCP\Settings\ISettings;

class PersonalSettings implements ISettings {
	public function __construct(
		private ImapAccountService $imapAccountService,
		private IURLGenerator $urlGenerator,
	) {
	}

	public function getForm(): TemplateResponse {
		return new TemplateResponse('team4all', 'personal', [
			'imapAccounts' => $this->imapAccountService->listForCurrentUser(),
			'saveUrl' => $this->urlGenerator->linkToRoute('team4all.personalSettings.saveImapAccount'),
			'deleteUrl' => $this->urlGenerator->linkToRoute('team4all.personalSettings.deleteImapAccount'),
		]);
	}

	public function getSection(): string {
		return 'team4all';
	}

	public function getPriority(): int {
		return 10;
	}
}
