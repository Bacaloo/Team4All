<?php

declare(strict_types=1);

script('team4all', 'personal');

$accounts = is_array($_['imapAccounts'] ?? null) ? $_['imapAccounts'] : [];
$message = trim((string)($_GET['t4aImapMessage'] ?? ''));
?>
<div class="section" id="team4all-personal-settings">
	<h2><?php p('Team4All'); ?></h2>
	<h3><?php p('Mailkonten'); ?></h3>
	<p><?php p('Hier können persönliche IMAP-Speicher und SMTP-Absender hinterlegt werden, aus denen Team4All Mails lesen und später Antworten versenden darf.'); ?></p>
	<?php if ($message !== ''): ?>
		<p><strong><?php p($message); ?></strong></p>
	<?php endif; ?>

	<?php if ($accounts !== []): ?>
		<table style="width:100%;max-width:980px;margin:0 0 18px;border-collapse:collapse;">
			<thead>
				<tr>
					<th style="text-align:left;padding:6px;border-bottom:1px solid var(--color-border);"><?php p('Bezeichnung'); ?></th>
					<th style="text-align:left;padding:6px;border-bottom:1px solid var(--color-border);"><?php p('Server'); ?></th>
					<th style="text-align:left;padding:6px;border-bottom:1px solid var(--color-border);"><?php p('Benutzer'); ?></th>
					<th style="text-align:left;padding:6px;border-bottom:1px solid var(--color-border);"><?php p('Postfach'); ?></th>
					<th style="text-align:left;padding:6px;border-bottom:1px solid var(--color-border);"><?php p('SMTP'); ?></th>
					<th style="text-align:left;padding:6px;border-bottom:1px solid var(--color-border);"><?php p('Absender'); ?></th>
					<th style="text-align:left;padding:6px;border-bottom:1px solid var(--color-border);"><?php p('Status'); ?></th>
					<th style="text-align:left;padding:6px;border-bottom:1px solid var(--color-border);"><?php p('Löschen'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($accounts as $account): ?>
					<tr
						class="team4all-mail-account-row"
						role="button"
						tabindex="0"
						data-team4all-mail-account="<?php p(base64_encode(json_encode($account, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}')); ?>"
					>
						<td style="padding:6px;border-bottom:1px solid var(--color-border);"><?php p((string)($account['label'] ?? '')); ?></td>
						<td style="padding:6px;border-bottom:1px solid var(--color-border);"><?php p((string)($account['host'] ?? '') . ':' . (string)($account['port'] ?? '')); ?></td>
						<td style="padding:6px;border-bottom:1px solid var(--color-border);"><?php p((string)($account['username'] ?? '')); ?></td>
						<td style="padding:6px;border-bottom:1px solid var(--color-border);"><?php p((string)($account['mailbox'] ?? 'INBOX')); ?></td>
						<td style="padding:6px;border-bottom:1px solid var(--color-border);"><?php p(!empty($account['smtpActive']) ? ((string)($account['smtpHost'] ?? '') . ':' . (string)($account['smtpPort'] ?? '')) : 'inaktiv'); ?></td>
						<td style="padding:6px;border-bottom:1px solid var(--color-border);"><?php p((string)($account['emailAddress'] ?? '')); ?></td>
						<td style="padding:6px;border-bottom:1px solid var(--color-border);"><?php p(!empty($account['active']) ? 'aktiv' : 'inaktiv'); ?></td>
						<td style="padding:6px;border-bottom:1px solid var(--color-border);">
							<form method="post" action="<?php p($_['deleteUrl'] ?? ''); ?>">
								<input type="hidden" name="imapAccountId" value="<?php p((string)($account['id'] ?? 0)); ?>">
								<button class="button" type="submit"><?php p('Löschen'); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<form id="team4all-mail-account-form" method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="max-width:980px;">
		<input id="team4all-imap-account-id" type="hidden" name="imapAccountId" value="0">
		<h4><?php p('IMAP'); ?></h4>
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
			<p>
				<label for="team4all-imap-label"><strong><?php p('Bezeichnung'); ?></strong></label><br>
				<input id="team4all-imap-label" name="imapLabel" type="text" required style="width:100%;" placeholder="<?php p('z. B. Büro'); ?>">
			</p>
			<p>
				<label for="team4all-imap-host"><strong><?php p('Server'); ?></strong></label><br>
				<input id="team4all-imap-host" name="imapHost" type="text" required style="width:100%;" placeholder="<?php p('imap.example.org'); ?>">
			</p>
			<p>
				<label for="team4all-imap-port"><strong><?php p('Port'); ?></strong></label><br>
				<input id="team4all-imap-port" name="imapPort" type="number" min="1" max="65535" value="993" required style="width:100%;">
			</p>
			<p>
				<label for="team4all-imap-encryption"><strong><?php p('Verschlüsselung'); ?></strong></label><br>
				<select id="team4all-imap-encryption" name="imapEncryption" style="width:100%;">
					<option value="ssl"><?php p('SSL/TLS'); ?></option>
					<option value="tls"><?php p('STARTTLS'); ?></option>
					<option value="none"><?php p('Keine'); ?></option>
				</select>
			</p>
			<p>
				<label for="team4all-imap-username"><strong><?php p('Benutzername'); ?></strong></label><br>
				<input id="team4all-imap-username" name="imapUsername" type="text" required style="width:100%;" autocomplete="username">
			</p>
			<p>
				<label for="team4all-imap-password"><strong><?php p('Passwort'); ?></strong></label><br>
				<input id="team4all-imap-password" name="imapPassword" type="password" style="width:100%;" autocomplete="current-password" placeholder="<?php p('bei Änderung leer lassen'); ?>">
			</p>
			<p>
				<label for="team4all-imap-mailbox"><strong><?php p('Postfach'); ?></strong></label><br>
				<input id="team4all-imap-mailbox" name="imapMailbox" type="text" value="INBOX" style="width:100%;">
			</p>
			<p>
				<label for="team4all-imap-active"><strong><?php p('Aktiv'); ?></strong></label><br>
				<input id="team4all-imap-active" name="imapActive" type="checkbox" value="1" checked>
			</p>
		</div>
		<h4><?php p('SMTP'); ?></h4>
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
			<p>
				<label for="team4all-email-address"><strong><?php p('Absenderadresse'); ?></strong></label><br>
				<input id="team4all-email-address" name="emailAddress" type="email" style="width:100%;" autocomplete="email" placeholder="<?php p('name@example.org'); ?>">
			</p>
			<p>
				<label for="team4all-sender-name"><strong><?php p('Absendername'); ?></strong></label><br>
				<input id="team4all-sender-name" name="senderName" type="text" style="width:100%;" autocomplete="name">
			</p>
			<p>
				<label for="team4all-smtp-host"><strong><?php p('SMTP-Server'); ?></strong></label><br>
				<input id="team4all-smtp-host" name="smtpHost" type="text" style="width:100%;" placeholder="<?php p('leer = IMAP-Server'); ?>">
			</p>
			<p>
				<label for="team4all-smtp-port"><strong><?php p('SMTP-Port'); ?></strong></label><br>
				<input id="team4all-smtp-port" name="smtpPort" type="number" min="1" max="65535" value="587" style="width:100%;">
			</p>
			<p>
				<label for="team4all-smtp-encryption"><strong><?php p('SMTP-Verschlüsselung'); ?></strong></label><br>
				<select id="team4all-smtp-encryption" name="smtpEncryption" style="width:100%;">
					<option value="tls"><?php p('STARTTLS'); ?></option>
					<option value="ssl"><?php p('SSL/TLS'); ?></option>
					<option value="none"><?php p('Keine'); ?></option>
				</select>
			</p>
			<p>
				<label for="team4all-smtp-username"><strong><?php p('SMTP-Benutzername'); ?></strong></label><br>
				<input id="team4all-smtp-username" name="smtpUsername" type="text" style="width:100%;" autocomplete="username" placeholder="<?php p('leer = IMAP-Benutzer'); ?>">
			</p>
			<p>
				<label for="team4all-smtp-password"><strong><?php p('SMTP-Passwort'); ?></strong></label><br>
				<input id="team4all-smtp-password" name="smtpPassword" type="password" style="width:100%;" autocomplete="current-password" placeholder="<?php p('leer = IMAP-Passwort'); ?>">
			</p>
			<p>
				<label for="team4all-smtp-active"><strong><?php p('SMTP aktiv'); ?></strong></label><br>
				<input id="team4all-smtp-active" name="smtpActive" type="checkbox" value="1">
			</p>
		</div>
		<button id="team4all-mail-account-submit" class="button button-primary" type="submit" data-save-label="<?php p('Mailkonto speichern'); ?>" data-edit-label="<?php p('Mailkonto ändern'); ?>"><?php p('Mailkonto speichern'); ?></button>
		<button id="team4all-mail-account-reset" class="button" type="reset"><?php p('Neues Mailkonto'); ?></button>
	</form>
</div>
