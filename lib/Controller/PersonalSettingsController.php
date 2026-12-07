<?php

declare(strict_types=1);

namespace OCA\Team4All\Controller;

use OCA\Team4All\AppInfo\Application;
use OCA\Team4All\Service\ImapAccountService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\IRequest;
use OCP\IURLGenerator;

class PersonalSettingsController extends Controller {
	public function __construct(
		IRequest $request,
		private ImapAccountService $imapAccountService,
		private IURLGenerator $urlGenerator,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function saveImapAccount(
		string $imapAccountId = '0',
		string $imapLabel = '',
		string $imapHost = '',
		string $imapPort = '993',
		string $imapEncryption = 'ssl',
		string $imapUsername = '',
		string $imapPassword = '',
		string $imapMailbox = 'INBOX',
		string $imapActive = '0',
		string $emailAddress = '',
		string $senderName = '',
		string $smtpHost = '',
		string $smtpPort = '587',
		string $smtpEncryption = 'tls',
		string $smtpUsername = '',
		string $smtpPassword = '',
		string $smtpActive = '0',
	): RedirectResponse {
		try {
			$this->imapAccountService->saveForCurrentUser(
				(int)$imapAccountId,
				$imapLabel,
				$imapHost,
				(int)$imapPort,
				$imapEncryption,
				$imapUsername,
				$imapPassword,
				$imapMailbox,
				in_array(strtolower(trim($imapActive)), ['1', 'true', 'yes', 'on'], true),
				$emailAddress,
				$senderName,
				$smtpHost,
				(int)$smtpPort,
				$smtpEncryption,
				$smtpUsername,
				$smtpPassword,
				in_array(strtolower(trim($smtpActive)), ['1', 'true', 'yes', 'on'], true),
			);
			return $this->redirectWithMessage('saved', 'Mailkonto wurde gespeichert.');
		} catch (\Throwable $throwable) {
			return $this->redirectWithMessage('error', $throwable->getMessage());
		}
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function deleteImapAccount(string $imapAccountId = '0'): RedirectResponse {
		$deleted = $this->imapAccountService->deleteForCurrentUser((int)$imapAccountId);
		return $this->redirectWithMessage($deleted ? 'deleted' : 'error', $deleted ? 'IMAP-Konto wurde gelöscht.' : 'IMAP-Konto wurde nicht gefunden.');
	}

	private function redirectWithMessage(string $result, string $message): RedirectResponse {
		$target = $this->request->getHeader('Referer');
		if (!is_string($target) || trim($target) === '') {
			$target = $this->urlGenerator->getAbsoluteURL('/settings/user/team4all');
		}

		$separator = str_contains($target, '?') ? '&' : '?';
		$target .= $separator . http_build_query([
			't4aImapResult' => $result,
			't4aImapMessage' => $message,
		]);

		return new RedirectResponse($target);
	}
}
