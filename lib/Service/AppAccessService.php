<?php

declare(strict_types=1);

namespace OCA\Team4All\Service;

use OCA\Team4All\AppInfo\Application;
use OCP\App\IAppManager;
use OCP\IConfig;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;

class AppAccessService {
	public const SCOPE_APP = 'app';
	public const SCOPE_CONTACTS_VIEW = 'contacts.view';
	public const SCOPE_CONTACTS_EDIT = 'contacts.edit';
	public const SCOPE_CONTACTS_DELETE = 'contacts.delete';
	public const SCOPE_GROUPS_MOVE = 'groups.move';
	public const SCOPE_DOCUMENTS_ASSIGN = 'documents.assign';
	public const SCOPE_DOCUMENTS_DELETE = 'documents.delete';
	public const SCOPE_TRASH_RESTORE = 'trash.restore';
	private const ADMIN_GROUP_ID = 'admin';
	private const FALLBACK_GROUP_IDS = [GroupProvisioningService::GROUP_ID];

	public function __construct(
		private IAppManager $appManager,
		private IConfig $config,
		private IGroupManager $groupManager,
		private IUserSession $userSession,
		private ExternalPolicyService $externalPolicyService,
	) {
	}

	public function canCurrentUserAccess(string $scope = self::SCOPE_APP): bool {
		$user = $this->getCurrentUser();
		if (!$user instanceof IUser) {
			return false;
		}

		return $this->passesAdditionalRestrictions($scope, $user);
	}

	public function canUserAccess(IUser $user): bool {
		if ($this->isUserAdmin($user)) {
			return true;
		}

		$restrictedGroupIds = $this->getRestrictedGroupIds();
		if ($restrictedGroupIds !== []) {
			$userGroupIds = $this->groupManager->getUserGroupIds($user);
			foreach ($userGroupIds as $userGroupId) {
				if (in_array($userGroupId, $restrictedGroupIds, true)) {
					return true;
				}
			}

			return false;
		}

		$fallbackGroupIds = $this->getFallbackGroupIds();
		if ($fallbackGroupIds !== []) {
			$userGroupIds = $this->groupManager->getUserGroupIds($user);
			foreach ($userGroupIds as $userGroupId) {
				if (in_array($userGroupId, $fallbackGroupIds, true)) {
					return true;
				}
			}

			return false;
		}

		$enabledValue = trim($this->config->getAppValue(Application::APP_ID, 'enabled', 'no'));
		if ($enabledValue === 'yes') {
			return $this->appManager->isEnabledForUser(Application::APP_ID, $user);
		}
		if ($enabledValue === 'no' || $enabledValue === '') {
			return false;
		}

		foreach ($this->parseRestrictedGroups($enabledValue) as $groupId) {
			$group = $this->groupManager->get($groupId);
			if ($group instanceof IGroup && $group->inGroup($user)) {
				return true;
			}
		}

		return false;
	}

	public function getCurrentUser(): ?IUser {
		$user = $this->userSession->getUser();

		return $user instanceof IUser ? $user : null;
	}

	protected function passesAdditionalRestrictions(string $scope, IUser $user): bool {
		// A remote policy can restrict local access, never grant it on its own.
		if (!$this->canUserAccess($user)) {
			return false;
		}

		$externalDecision = $this->externalPolicyService->getFeatureDecisionForUser($scope, $user);
		return $externalDecision !== false;
	}

	public function isUserAdmin(IUser $user): bool {
		$adminGroup = $this->groupManager->get(self::ADMIN_GROUP_ID);

		return $adminGroup instanceof IGroup && $adminGroup->inGroup($user);
	}

	/**
	 * @return list<string>
	 */
	private function getRestrictedGroupIds(): array {
		return $this->normalizeGroupIds($this->appManager->getAppRestriction(Application::APP_ID));
	}

	/**
	 * @return list<string>
	 */
	private function getFallbackGroupIds(): array {
		if ($this->getRestrictedGroupIds() !== []) {
			return [];
		}

		return array_values(array_filter(
			self::FALLBACK_GROUP_IDS,
			fn (string $groupId): bool => $this->groupManager->get($groupId) instanceof IGroup,
		));
	}

	/**
	 * @return list<string>
	 */
	private function parseRestrictedGroups(string $enabledValue): array {
		$decoded = json_decode($enabledValue, true);
		if (is_array($decoded)) {
			return $this->normalizeGroupIds($decoded);
		}

		return $this->normalizeGroupIds(explode(',', $enabledValue));
	}

	/**
	 * @param array<int|string, mixed> $groupIds
	 * @return list<string>
	 */
	private function normalizeGroupIds(array $groupIds): array {
		$normalized = [];
		foreach ($groupIds as $groupId) {
			$groupId = trim((string)$groupId);
			if ($groupId !== '') {
				$normalized[$groupId] = $groupId;
			}
		}

		return array_values($normalized);
	}
}
