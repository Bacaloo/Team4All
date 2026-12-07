<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use OCP\Constants;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\Files\NotPermittedException;
use OCP\IServerContainer;
use Psr\Container\ContainerExceptionInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class TeamFolderProvisioningService {
	public const FOLDER_NAME = 'Team4All';
	public const DOCUMENTS_FOLDER_NAME = 'Dokumente';
	public const DOWNLOADS_FOLDER_NAME = 'Downloads';
	public const EMAILS_FOLDER_NAME = 'eMails';
	public const TEMPLATES_FOLDER_NAME = 'Vorlagen';
	private const GROUP_FOLDERS_MANAGER_CLASS = 'OCA\\GroupFolders\\Folder\\FolderManager';
	private const GROUP_FOLDERS_RULE_CLASS = 'OCA\\GroupFolders\\ACL\\Rule';
	private const GROUP_FOLDERS_RULE_MANAGER_CLASS = 'OCA\\GroupFolders\\ACL\\RuleManager';
	private const GROUP_FOLDERS_USER_MAPPING_CLASS = 'OCA\\GroupFolders\\ACL\\UserMapping\\UserMapping';
	private const ROOT_DENY_MASK = Constants::PERMISSION_UPDATE
		| Constants::PERMISSION_CREATE
		| Constants::PERMISSION_DELETE
		| Constants::PERMISSION_SHARE;
	private const DOCUMENTS_ALLOW_MASK = Constants::PERMISSION_ALL;
	private const DOWNLOADS_ALLOW_MASK = Constants::PERMISSION_ALL;
	private const EMAILS_ALLOW_MASK = Constants::PERMISSION_ALL;

	public function __construct(
		private GroupProvisioningService $groupProvisioningService,
		private IServerContainer $serverContainer,
		private LoggerInterface $logger,
	) {
	}

	public function ensureTeamFolder(): void {
		$this->ensureTeamFolderInternal(false);
	}

	public function ensureTeamFolderForUserContext(): void {
		$this->ensureTeamFolderInternal(true);
	}

	public function getDocumentsFolderForUserContext(): ?Folder {
		if (!class_exists(self::GROUP_FOLDERS_MANAGER_CLASS)) {
			return null;
		}

		$groupFolderManager = $this->resolveGroupFolderManager();
		if ($groupFolderManager === null) {
			return null;
		}

		$mountPoint = $groupFolderManager->trimMountpoint(self::FOLDER_NAME);
		$folderId = $this->findFolderIdByMountPoint($groupFolderManager, $mountPoint);
		if ($folderId === null) {
			return null;
		}

		$folder = $groupFolderManager->getFolder($folderId);

		return $this->ensureDocumentsFolder($folder, $mountPoint, true);
	}

	public function getDocumentsFolderForBackgroundJob(): ?Folder {
		if (!class_exists(self::GROUP_FOLDERS_MANAGER_CLASS)) {
			return null;
		}

		$groupFolderManager = $this->resolveGroupFolderManager();
		if ($groupFolderManager === null) {
			return null;
		}

		$mountPoint = $groupFolderManager->trimMountpoint(self::FOLDER_NAME);
		$folderId = $this->findFolderIdByMountPoint($groupFolderManager, $mountPoint);
		if ($folderId === null) {
			return null;
		}

		$folder = $groupFolderManager->getFolder($folderId);
		$documentsFolder = $this->ensureDocumentsFolder($folder, $mountPoint, true);
		if ($documentsFolder instanceof Folder) {
			return $documentsFolder;
		}

		$teamFolder = $this->resolveTeamFolderNode($folder, $mountPoint);
		if (!$teamFolder instanceof Folder) {
			return null;
		}

		try {
			if (!$teamFolder->nodeExists(self::DOCUMENTS_FOLDER_NAME)) {
				return null;
			}

			$documentsFolder = $teamFolder->get(self::DOCUMENTS_FOLDER_NAME);

			return $documentsFolder instanceof Folder ? $documentsFolder : null;
		} catch (NotFoundException|NotPermittedException) {
			return null;
		}
	}

	public function getEmailsFolderForUserContext(): ?Folder {
		$this->ensureTeamFolderForUserContext();
		if (!class_exists(self::GROUP_FOLDERS_MANAGER_CLASS)) {
			return null;
		}

		$groupFolderManager = $this->resolveGroupFolderManager();
		if ($groupFolderManager === null) {
			return null;
		}

		$mountPoint = $groupFolderManager->trimMountpoint(self::FOLDER_NAME);
		$folderId = $this->findFolderIdByMountPoint($groupFolderManager, $mountPoint);
		if ($folderId === null) {
			return null;
		}

		$folder = $groupFolderManager->getFolder($folderId);

		return $this->ensureEmailsFolder($folder, $mountPoint, true);
	}

	public function getDownloadsFolderForUserContext(): ?Folder {
		$this->ensureTeamFolderForUserContext();
		if (!class_exists(self::GROUP_FOLDERS_MANAGER_CLASS)) {
			return null;
		}

		$groupFolderManager = $this->resolveGroupFolderManager();
		if ($groupFolderManager === null) {
			return null;
		}

		$mountPoint = $groupFolderManager->trimMountpoint(self::FOLDER_NAME);
		$folderId = $this->findFolderIdByMountPoint($groupFolderManager, $mountPoint);
		if ($folderId === null) {
			return null;
		}

		$folder = $groupFolderManager->getFolder($folderId);

		return $this->ensureDownloadsFolder($folder, $mountPoint, true);
	}

	public function getTemplatesFolderForUserContext(): ?Folder {
		$documentsFolder = $this->getDocumentsFolderForUserContext();
		if (!$documentsFolder instanceof Folder) {
			return null;
		}

		return $this->ensureSubFolder($documentsFolder, self::TEMPLATES_FOLDER_NAME);
	}

	private function ensureTeamFolderInternal(bool $requireProvisioningUser): void {
		try {
			if (!$this->canProvisionTeamFolder()) {
				$this->logger->info('Skipped Team4All folder provisioning because current context is not allowed to provision.');
				return;
			}

			if (!class_exists(self::GROUP_FOLDERS_MANAGER_CLASS)) {
				$this->logger->warning('Skipped Team4All folder provisioning because Group Folders is not available.');
				return;
			}

			$groupFolderManager = $this->resolveGroupFolderManager();
			if ($groupFolderManager === null) {
				$this->logger->warning('Skipped Team4All folder provisioning because the Group Folders manager could not be resolved.');
				return;
			}

			$mountPoint = $groupFolderManager->trimMountpoint(self::FOLDER_NAME);
			$folderId = $this->findFolderIdByMountPoint($groupFolderManager, $mountPoint);

			if ($folderId === null) {
				$folderId = $groupFolderManager->createFolder($mountPoint);
				$this->logger->info('Created Team4All team folder.', [
					'mountPoint' => $mountPoint,
					'folderId' => $folderId,
				]);
			}

			$folder = $groupFolderManager->getFolder($folderId);
			$groups = is_object($folder) && property_exists($folder, 'groups') && is_array($folder->groups)
				? $folder->groups
				: [];

			if (!array_key_exists(GroupProvisioningService::GROUP_ID, $groups)) {
				$groupFolderManager->addApplicableGroup($folderId, GroupProvisioningService::GROUP_ID);
				$this->logger->info('Granted Team4All group access to team folder.', [
					'folderId' => $folderId,
					'groupId' => GroupProvisioningService::GROUP_ID,
				]);
			}

			$groupFolderManager->setGroupPermissions(
				$folderId,
				GroupProvisioningService::GROUP_ID,
				Constants::PERMISSION_ALL,
			);

			$groupFolderManager->setFolderACL($folderId, true);

			$documentsFolder = $this->ensureDocumentsFolder($folder, $mountPoint, $requireProvisioningUser);
			if (!$documentsFolder instanceof Folder) {
				$this->logger->warning(
					$requireProvisioningUser
						? 'Could not resolve or create the Dokumente folder inside Team4All in user context.'
						: 'Skipped Dokumente provisioning because no user context is available during activation.',
					[
						'mountPoint' => $mountPoint,
						'folderId' => $folderId,
					]
				);
				return;
			}

			$templatesFolder = $this->ensureSubFolder($documentsFolder, self::TEMPLATES_FOLDER_NAME);
			if (!$templatesFolder instanceof Folder) {
				$this->logger->warning('Could not resolve or create Vorlagen folder inside Dokumente.', [
					'mountPoint' => $mountPoint,
					'folderId' => $folderId,
					'documentsFolderId' => $documentsFolder->getId(),
				]);
			}

			$ruleManager = $this->resolveGroupFolderRuleManager();
			if ($ruleManager === null) {
				$this->logger->warning('Skipped ACL provisioning because the Group Folders rule manager could not be resolved.');
				return;
			}

			$teamFolder = $documentsFolder->getParent();
			if (!$teamFolder instanceof Folder) {
				$this->logger->warning('Could not resolve Team4All parent folder from Dokumente node.', [
					'documentsFolderId' => $documentsFolder->getId(),
				]);
				return;
			}
			$emailsFolder = $this->ensureEmailsFolder($folder, $mountPoint, $requireProvisioningUser);
			if (!$emailsFolder instanceof Folder) {
				$this->logger->warning('Could not resolve or create eMails folder inside Team4All.', [
					'mountPoint' => $mountPoint,
					'folderId' => $folderId,
				]);
			}
			$downloadsFolder = $this->ensureDownloadsFolder($folder, $mountPoint, $requireProvisioningUser);
			if (!$downloadsFolder instanceof Folder) {
				$this->logger->warning('Could not resolve or create Downloads folder inside Team4All.', [
					'mountPoint' => $mountPoint,
					'folderId' => $folderId,
				]);
			}

			$this->saveRule(
				$ruleManager,
				(int)$teamFolder->getId(),
				self::ROOT_DENY_MASK,
				0,
			);

			$this->saveRule(
				$ruleManager,
				(int)$documentsFolder->getId(),
				self::DOCUMENTS_ALLOW_MASK,
				self::DOCUMENTS_ALLOW_MASK,
			);
			if ($emailsFolder instanceof Folder) {
				$this->saveRule(
					$ruleManager,
					(int)$emailsFolder->getId(),
					self::EMAILS_ALLOW_MASK,
					self::EMAILS_ALLOW_MASK,
				);
			}
			if ($downloadsFolder instanceof Folder) {
				$this->saveRule(
					$ruleManager,
					(int)$downloadsFolder->getId(),
					self::DOWNLOADS_ALLOW_MASK,
					self::DOWNLOADS_ALLOW_MASK,
				);
			}

			$this->logger->info('Ensured Team4All folder structure and permissions.', [
				'teamFolderId' => $teamFolder->getId(),
				'documentsFolderId' => $documentsFolder->getId(),
				'downloadsFolderId' => $downloadsFolder?->getId(),
			]);
		} catch (Throwable $exception) {
			$this->logger->error('Failed to ensure Team4All folder structure.', [
				'exception' => $exception,
			]);
		}
	}

	private function ensureEmailsFolder(object $folder, string $mountPoint, bool $requireProvisioningUser): ?Folder {
		if (!$requireProvisioningUser) {
			return null;
		}

		$teamFolder = $this->resolveTeamFolderNode($folder, $mountPoint);
		if (!$teamFolder instanceof Folder) {
			$this->logger->warning('Could not resolve Team4All folder node while creating eMails.', [
				'mountPoint' => $mountPoint,
				'rootId' => property_exists($folder, 'rootId') ? $folder->rootId : null,
			]);
			return null;
		}

		$emailsFolder = $this->ensureSubFolder($teamFolder, self::EMAILS_FOLDER_NAME);
		if ($emailsFolder instanceof Folder) {
			return $emailsFolder;
		}

		return $this->ensureSubFolderThroughStorage($teamFolder, self::EMAILS_FOLDER_NAME);
	}

	private function ensureDownloadsFolder(object $folder, string $mountPoint, bool $requireProvisioningUser): ?Folder {
		if (!$requireProvisioningUser) {
			return null;
		}

		$teamFolder = $this->resolveTeamFolderNode($folder, $mountPoint);
		if (!$teamFolder instanceof Folder) {
			$this->logger->warning('Could not resolve Team4All folder node while creating Downloads.', [
				'mountPoint' => $mountPoint,
				'rootId' => property_exists($folder, 'rootId') ? $folder->rootId : null,
			]);
			return null;
		}

		$downloadsFolder = $this->ensureSubFolder($teamFolder, self::DOWNLOADS_FOLDER_NAME);
		if ($downloadsFolder instanceof Folder) {
			return $downloadsFolder;
		}

		return $this->ensureSubFolderThroughStorage($teamFolder, self::DOWNLOADS_FOLDER_NAME);
	}

	private function ensureSubFolderThroughStorage(Folder $parentFolder, string $folderName): ?Folder {
		$folderName = trim($folderName);
		if ($folderName === '') {
			return null;
		}

		try {
			if ($parentFolder->nodeExists($folderName)) {
				$node = $parentFolder->get($folderName);
				return $node instanceof Folder ? $node : null;
			}
		} catch (Throwable) {
			return null;
		}

		try {
			$wrappedStorage = $parentFolder->getStorage();
			$internalPath = trim($parentFolder->getInternalPath(), '/');
			$targetPath = trim($internalPath . '/' . $folderName, '/');
			if ($targetPath === '' || !is_object($wrappedStorage) || !method_exists($wrappedStorage, 'mkdir')) {
				return null;
			}

			$storage = $wrappedStorage;
			$exists = method_exists($storage, 'file_exists') && $storage->file_exists($targetPath);
			$created = $exists || $storage->mkdir($targetPath);

			if (!$created) {
				$storage = $this->unwrapStorage($wrappedStorage);
				$targetPath = $this->buildStorageSubFolderPath($storage, $parentFolder, $folderName);
				$exists = method_exists($storage, 'file_exists') && $storage->file_exists($targetPath);
				$created = $exists || (method_exists($storage, 'mkdir') && $storage->mkdir($targetPath));
			}

			if (!$created) {
				return null;
			}

			if (method_exists($storage, 'getScanner')) {
				$scanner = $storage->getScanner();
				if (is_object($scanner) && method_exists($scanner, 'scan')) {
					$scanner->scan($targetPath);
				}
			}

			$this->allowTeam4AllSubFolder($storage, $targetPath);

			if ($parentFolder->nodeExists($folderName)) {
				$node = $parentFolder->get($folderName);
				return $node instanceof Folder ? $node : null;
			}
		} catch (Throwable $exception) {
			$this->logger->warning('Could not create Team4All subfolder through storage fallback.', [
				'folderName' => $folderName,
				'exception' => $exception,
			]);
		}

		return null;
	}

	private function unwrapStorage(object $storage): object {
		$currentStorage = $storage;
		for ($i = 0; $i < 10 && method_exists($currentStorage, 'getWrapperStorage'); $i++) {
			try {
				$nextStorage = $currentStorage->getWrapperStorage();
			} catch (Throwable) {
				break;
			}

			if (!is_object($nextStorage) || $nextStorage === $currentStorage) {
				break;
			}

			$currentStorage = $nextStorage;
		}

		return $currentStorage;
	}

	private function buildStorageSubFolderPath(object $storage, Folder $parentFolder, string $folderName): string {
		$folderName = trim($folderName, '/');
		if (!method_exists($storage, 'getCache')) {
			return $folderName;
		}

		$parentId = (int)$parentFolder->getId();
		$candidates = array_values(array_unique(array_filter([
			trim($parentFolder->getInternalPath(), '/'),
			'files',
			'',
		], static fn(string $path): bool => true)));

		foreach ($candidates as $candidate) {
			try {
				$entry = $storage->getCache()->get($candidate);
			} catch (Throwable) {
				continue;
			}

			if (is_object($entry) && method_exists($entry, 'getId') && (int)$entry->getId() === $parentId) {
				return trim($candidate . '/' . $folderName, '/');
			}
		}

		return $folderName;
	}

	private function allowTeam4AllSubFolder(object $storage, string $targetPath): void {
		if (!method_exists($storage, 'getCache')) {
			return;
		}

		try {
			$cacheEntry = $storage->getCache()->get($targetPath);
		} catch (Throwable) {
			return;
		}

		if (!is_object($cacheEntry) || !method_exists($cacheEntry, 'getId')) {
			return;
		}

		$fileId = (int)$cacheEntry->getId();
		if ($fileId <= 0) {
			return;
		}

		$ruleManager = $this->resolveGroupFolderRuleManager();
		if ($ruleManager === null) {
			return;
		}

		$this->saveRule(
			$ruleManager,
			$fileId,
			self::EMAILS_ALLOW_MASK,
			self::EMAILS_ALLOW_MASK,
		);
	}

	private function ensureSubFolder(Folder $parentFolder, string $folderName): ?Folder {
		$folderName = trim($folderName);
		if ($folderName === '') {
			return null;
		}

		try {
			if ($parentFolder->nodeExists($folderName)) {
				$node = $parentFolder->get($folderName);
				return $node instanceof Folder ? $node : null;
			}

			$node = $parentFolder->newFolder($folderName);
			return $node instanceof Folder ? $node : null;
		} catch (NotPermittedException) {
			return null;
		}
	}

	private function getTeamFolderForUserContext(): ?Folder {
		if (!class_exists(self::GROUP_FOLDERS_MANAGER_CLASS)) {
			return null;
		}

		$groupFolderManager = $this->resolveGroupFolderManager();
		if ($groupFolderManager === null) {
			return null;
		}

		$mountPoint = $groupFolderManager->trimMountpoint(self::FOLDER_NAME);
		$folderId = $this->findFolderIdByMountPoint($groupFolderManager, $mountPoint);
		if ($folderId === null) {
			return null;
		}

		$folder = $groupFolderManager->getFolder($folderId);
		return $this->resolveTeamFolderNode($folder, $mountPoint);
	}

	private function resolveGroupFolderManager(): ?object {
		try {
			$manager = $this->serverContainer->get(self::GROUP_FOLDERS_MANAGER_CLASS);
		} catch (ContainerExceptionInterface) {
			return null;
		}

		return is_object($manager) ? $manager : null;
	}

	private function findFolderIdByMountPoint(object $groupFolderManager, string $mountPoint): ?int {
		foreach ($groupFolderManager->getAllFolders() as $folder) {
			if (!is_object($folder) || !property_exists($folder, 'mountPoint') || !property_exists($folder, 'id')) {
				continue;
			}

			if ($folder->mountPoint === $mountPoint) {
				return (int)$folder->id;
			}
		}

		return null;
	}

	private function ensureDocumentsFolder(object $folder, string $mountPoint, bool $requireProvisioningUser): ?Folder {
		$provisioningUser = $this->groupProvisioningService->getProvisioningUser();
		if ($provisioningUser === null) {
			if ($requireProvisioningUser) {
				$this->logger->warning('Could not provision Dokumente because no provisioning user could be resolved.', [
					'mountPoint' => $mountPoint,
				]);
			}
		}

			if ($provisioningUser !== null) {
				try {
					/** @var IRootFolder $rootFolder */
					$rootFolder = $this->serverContainer->get(IRootFolder::class);
					$userFolder = $rootFolder->getUserFolder($provisioningUser->getUID());
					$documentsPath = $mountPoint . '/' . self::DOCUMENTS_FOLDER_NAME;

					if ($userFolder->nodeExists($documentsPath)) {
						$node = $userFolder->get($documentsPath);

						return $node instanceof Folder ? $node : null;
					}

					$node = $userFolder->newFolder($documentsPath);

					return $node instanceof Folder ? $node : null;
				} catch (NotFoundException|NotPermittedException) {
					$this->logger->warning('Could not create Dokumente through user mount, falling back to direct folder node.', [
						'uid' => $provisioningUser->getUID(),
						'mountPoint' => $mountPoint,
					]);
			}
		}

		if (!$requireProvisioningUser) {
			return null;
		}

		$teamFolder = $this->resolveTeamFolderNode($folder, $mountPoint);
		if (!$teamFolder instanceof Folder) {
			$this->logger->warning('Could not resolve Team4All folder node while creating Dokumente.', [
				'mountPoint' => $mountPoint,
				'rootId' => property_exists($folder, 'rootId') ? $folder->rootId : null,
			]);
			return null;
		}

		try {
			if ($teamFolder->nodeExists(self::DOCUMENTS_FOLDER_NAME)) {
				$node = $teamFolder->get(self::DOCUMENTS_FOLDER_NAME);

				return $node instanceof Folder ? $node : null;
			}

			$node = $teamFolder->newFolder(self::DOCUMENTS_FOLDER_NAME);

			return $node instanceof Folder ? $node : null;
		} catch (NotPermittedException) {
			$this->logger->warning('Could not create Dokumente through direct Team4All folder node.', [
				'mountPoint' => $mountPoint,
			]);
			return null;
		}
	}

	private function resolveTeamFolderNode(object $folder, string $mountPoint): ?Folder {
		/** @var IRootFolder $rootFolder */
		$rootFolder = $this->serverContainer->get(IRootFolder::class);

		$rootId = property_exists($folder, 'rootId') ? $folder->rootId : null;
		if (is_int($rootId) || is_numeric($rootId)) {
			$node = $rootFolder->getFirstNodeById((int)$rootId);
			if ($node instanceof Folder) {
				return $node;
			}

			$nodes = $rootFolder->getById((int)$rootId);
			foreach ($nodes as $candidate) {
				if ($candidate instanceof Folder) {
					return $candidate;
				}
			}
		}

		try {
			$node = $rootFolder->get($mountPoint);
			if ($node instanceof Folder) {
				return $node;
			}
		} catch (NotFoundException|NotPermittedException) {
		}

		try {
			$node = $rootFolder->get(self::FOLDER_NAME);
			if ($node instanceof Folder) {
				return $node;
			}
		} catch (NotFoundException|NotPermittedException) {
		}

		$provisioningUser = $this->groupProvisioningService->getProvisioningUser();
		if ($provisioningUser === null) {
			$this->logger->warning('Could not resolve Team4All folder node because no provisioning user is available for mount lookup.', [
				'mountPoint' => $mountPoint,
			]);
			return null;
		}

		try {
			$userFolder = $rootFolder->getUserFolder($provisioningUser->getUID());
			$node = $userFolder->get($mountPoint);
		} catch (NotFoundException|NotPermittedException) {
			return null;
		}

		return $node instanceof Folder ? $node : null;
	}

	private function resolveGroupFolderRuleManager(): ?object {
		if (!class_exists(self::GROUP_FOLDERS_RULE_MANAGER_CLASS)) {
			return null;
		}

		try {
			$manager = $this->serverContainer->get(self::GROUP_FOLDERS_RULE_MANAGER_CLASS);
		} catch (ContainerExceptionInterface) {
			return null;
		}

		return is_object($manager) ? $manager : null;
	}

	private function saveRule(object $ruleManager, int $fileId, int $mask, int $permissions): void {
		if (!class_exists(self::GROUP_FOLDERS_RULE_CLASS) || !class_exists(self::GROUP_FOLDERS_USER_MAPPING_CLASS)) {
			return;
		}

		$userMapping = new (self::GROUP_FOLDERS_USER_MAPPING_CLASS)(
			'group',
			GroupProvisioningService::GROUP_ID,
			GroupProvisioningService::GROUP_ID,
		);

		$rule = new (self::GROUP_FOLDERS_RULE_CLASS)(
			$userMapping,
			$fileId,
			$mask,
			$permissions,
		);

		$ruleManager->saveRule($rule);
	}

	private function canProvisionTeamFolder(): bool {
		if (!$this->groupProvisioningService->groupExists()) {
			return $this->groupProvisioningService->isCurrentUserAdmin();
		}

		return true;
	}
}
