<?php

declare(strict_types=1);

namespace OCA\Team4All\Repair;

use OCA\Team4All\Service\ContactGroupProvisioningService;
use OCA\Team4All\Service\TeamFolderProvisioningService;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;
use OCP\App\IAppManager;

class EnsureTeam4AllStructure implements IRepairStep {
	public function __construct(
		private ContactGroupProvisioningService $contactGroupProvisioningService,
		private TeamFolderProvisioningService $teamFolderProvisioningService,
		private IAppManager $appManager,
	) {
	}

	public function getName(): string {
		return 'Ensure Team4All contacts, folders and permissions';
	}

	public function run(IOutput $output): void {
		$this->contactGroupProvisioningService->ensureTeam4AllContactGroup();
		$this->teamFolderProvisioningService->ensureTeamFolder();
		if (!$this->appManager->isEnabledForAnyone('onlyoffice')) {
			$output->warning('Team4All-Sammelkorb: ONLYOFFICE ist nicht aktiviert.');
		}
		if (!is_executable('/usr/bin/pdfunite')) {
			$output->warning('Team4All-Sammelkorb: /usr/bin/pdfunite fehlt. Bitte das Paket poppler-utils installieren.');
		}
		if (!class_exists(\Imagick::class)) {
			$output->warning('Team4All-Sammelkorb: Imagick fehlt; Bildanhänge bleiben im Originalformat.');
		}
	}
}
