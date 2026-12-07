<?php
/** @var array $_ */
?>
<div id="team4all-admin-settings" class="section">
	<style>
		.team4all-admin-pill-grid {
			display: flex;
			flex-wrap: wrap;
			gap: 8px;
			margin-top: 8px;
		}

		.team4all-admin-pill-grid input[type="checkbox"] {
			position: absolute;
			opacity: 0;
			pointer-events: none;
		}

		.team4all-admin-pill {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			padding: 6px 12px;
			border: 1px solid rgba(15,23,42,.18);
			border-radius: 999px;
			background: #f8fbff;
			cursor: pointer;
			user-select: none;
		}

		.team4all-admin-pill input[type="checkbox"]:checked + span {
			font-weight: 700;
		}

		.team4all-admin-pill:has(input[type="checkbox"]:checked) {
			border-color: #3d6a8b;
			background: rgba(61,106,139,.12);
		}

		.team4all-admin-summary-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
			gap: 10px;
			margin: 12px 0 16px;
			max-width: 980px;
		}

		.team4all-admin-summary-box {
			border: 1px solid rgba(15,23,42,.14);
			border-radius: 8px;
			padding: 10px 12px;
			background: rgba(248,250,252,.72);
		}

		.team4all-admin-summary-box strong {
			display: block;
			font-size: 18px;
			margin-bottom: 2px;
		}

		.team4all-admin-filter-row {
			display: flex;
			flex-wrap: wrap;
			gap: 10px;
			align-items: end;
			margin: 0 0 16px;
		}

		.team4all-admin-migration-table {
			width: 100%;
			border-collapse: collapse;
			margin: 0 0 16px;
		}

		.team4all-admin-migration-table th,
		.team4all-admin-migration-table td {
			text-align: left;
			vertical-align: top;
			padding: 8px;
			border-bottom: 1px solid rgba(15,23,42,.1);
		}

		.team4all-admin-migration-table th {
			background: rgba(15,23,42,.06);
		}

		.team4all-admin-muted {
			color: var(--color-text-maxcontrast);
			font-size: 12px;
		}

		.team4all-admin-candidate {
			border: 1px solid rgba(15,23,42,.12);
			border-radius: 8px;
			padding: 8px;
			margin: 0 0 8px;
			background: #fff;
		}

		.team4all-admin-action-row {
			display: flex;
			flex-wrap: wrap;
			gap: 8px;
			align-items: center;
			margin-top: 8px;
		}
	</style>
	<h2><?php p($_['pageTitle'] ?? 'Team4All'); ?></h2>
	<h3><?php p('Work4All Personenmigration'); ?></h3>
	<p><?php p('Diese Prüfliste verbindet Work4All-Kunden, Lieferanten und Ansprechpartner mit den vCard-UIDs der Nextcloud-Kontakte. Auf dieser Basis werden später Dokumente, Briefe und Mails zugeordnet.'); ?></p>
	<?php $work4AllMigrationSummary = is_array($_['work4AllContactMigrationSummary'] ?? null) ? $_['work4AllContactMigrationSummary'] : []; ?>
	<?php $work4AllMigrationPage = is_array($_['work4AllContactMigrationPage'] ?? null) ? $_['work4AllContactMigrationPage'] : []; ?>
	<?php if (empty($work4AllMigrationSummary['available']) || empty($work4AllMigrationPage['available'])): ?>
		<p><?php p('Die Work4All-Migrationstabelle wurde noch nicht aufgebaut.'); ?></p>
	<?php else: ?>
		<?php
		$reviewCounts = is_array($work4AllMigrationSummary['byReviewStatus'] ?? null) ? $work4AllMigrationSummary['byReviewStatus'] : [];
		$matchCounts = is_array($work4AllMigrationSummary['byMatchStatus'] ?? null) ? $work4AllMigrationSummary['byMatchStatus'] : [];
		$work4AllFilters = is_array($work4AllMigrationPage['filters'] ?? null) ? $work4AllMigrationPage['filters'] : [];
		$work4AllRows = is_array($work4AllMigrationPage['rows'] ?? null) ? $work4AllMigrationPage['rows'] : [];
		$work4AllVCardSearchBridgeId = (int)($_['work4AllVCardSearchBridgeId'] ?? 0);
		$work4AllVCardSearchQuery = (string)($_['work4AllVCardSearchQuery'] ?? '');
		$work4AllVCardSearchResults = is_array($_['work4AllVCardSearchResults'] ?? null) ? $_['work4AllVCardSearchResults'] : [];
		$work4AllSuggestedVCardSearch = is_array($_['work4AllSuggestedVCardSearch'] ?? null) ? $_['work4AllSuggestedVCardSearch'] : [];
		$reviewStatusLabels = [
			'all' => 'Alle',
			'open' => 'Offen',
			'auto_matched' => 'Automatisch übernommen',
			'manually_matched' => 'Manuell bestätigt',
			'uid_reserved' => 'Freie UID reserviert',
			'historical_without_vcard' => 'Historisch ohne vCard',
			'ignored' => 'Ignoriert',
		];
		$matchStatusLabels = [
			'all' => 'Alle',
			'matched' => 'Eindeutig',
			'ambiguous' => 'Mehrdeutig',
			'missing' => 'Ohne Treffer',
		];
		$sourceTypeLabels = [
			'all' => 'Alle',
			'customer' => 'Kunden',
			'customer_contact' => 'Kunden-Ansprechpartner',
			'supplier' => 'Lieferanten',
			'supplier_contact' => 'Lieferanten-Ansprechpartner',
		];
		$renderWork4AllFilterFields = static function (array $filters): void {
			?>
			<input type="hidden" name="w4aReviewStatus" value="<?php p((string)($filters['reviewStatus'] ?? 'open')); ?>">
			<input type="hidden" name="w4aMatchStatus" value="<?php p((string)($filters['matchStatus'] ?? 'all')); ?>">
			<input type="hidden" name="w4aSourceType" value="<?php p((string)($filters['sourceType'] ?? 'all')); ?>">
			<input type="hidden" name="w4aQuery" value="<?php p((string)($filters['query'] ?? '')); ?>">
			<input type="hidden" name="w4aOffset" value="<?php p((string)(int)($filters['offset'] ?? 0)); ?>">
			<?php
		};
		?>
		<div class="team4all-admin-summary-grid">
			<div class="team4all-admin-summary-box">
				<strong><?php p((string)(int)($work4AllMigrationSummary['total'] ?? 0)); ?></strong>
				<span><?php p('Work4All-Kontakte gesamt'); ?></span>
			</div>
			<div class="team4all-admin-summary-box">
				<strong><?php p((string)(int)($reviewCounts['open'] ?? 0)); ?></strong>
				<span><?php p('offen zu prüfen'); ?></span>
			</div>
			<div class="team4all-admin-summary-box">
				<strong><?php p((string)(int)($reviewCounts['uid_reserved'] ?? 0)); ?></strong>
				<span><?php p('freie UID reserviert'); ?></span>
			</div>
			<div class="team4all-admin-summary-box">
				<strong><?php p((string)(int)($matchCounts['missing'] ?? 0)); ?></strong>
				<span><?php p('ohne Treffer'); ?></span>
			</div>
		</div>
		<?php if (!empty($_['work4AllContactMigrationMessage'])): ?>
			<p><strong><?php p((string)$_['work4AllContactMigrationMessage']); ?></strong></p>
		<?php endif; ?>
		<form method="get" action="" class="team4all-admin-filter-row">
			<label>
				<?php p('Prüfstatus'); ?><br>
				<select name="w4aReviewStatus">
					<?php foreach ($reviewStatusLabels as $value => $label): ?>
						<option value="<?php p($value); ?>" <?php if ((string)($work4AllFilters['reviewStatus'] ?? 'open') === $value): ?>selected="selected"<?php endif; ?>><?php p($label); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<?php p('Trefferstatus'); ?><br>
				<select name="w4aMatchStatus">
					<?php foreach ($matchStatusLabels as $value => $label): ?>
						<option value="<?php p($value); ?>" <?php if ((string)($work4AllFilters['matchStatus'] ?? 'all') === $value): ?>selected="selected"<?php endif; ?>><?php p($label); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<?php p('Quelle'); ?><br>
				<select name="w4aSourceType">
					<?php foreach ($sourceTypeLabels as $value => $label): ?>
						<option value="<?php p($value); ?>" <?php if ((string)($work4AllFilters['sourceType'] ?? 'all') === $value): ?>selected="selected"<?php endif; ?>><?php p($label); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<?php p('Suche'); ?><br>
				<input type="search" name="w4aQuery" value="<?php p((string)($work4AllFilters['query'] ?? '')); ?>" placeholder="<?php p('Name, Firma, Mail, Ort'); ?>">
			</label>
			<input type="hidden" name="w4aOffset" value="0">
			<button class="button" type="submit"><?php p('Filtern'); ?></button>
		</form>
		<p class="team4all-admin-muted">
			<?php
			$offset = (int)($work4AllMigrationPage['offset'] ?? 0);
			$limit = (int)($work4AllMigrationPage['limit'] ?? 50);
			$total = (int)($work4AllMigrationPage['total'] ?? 0);
			$shownTo = min($total, $offset + $limit);
			$previousOffset = max(0, $offset - $limit);
			$nextOffset = (int)($work4AllMigrationPage['nextOffset'] ?? 0);
			$paginationBase = [
				'w4aReviewStatus' => (string)($work4AllFilters['reviewStatus'] ?? 'open'),
				'w4aMatchStatus' => (string)($work4AllFilters['matchStatus'] ?? 'all'),
				'w4aSourceType' => (string)($work4AllFilters['sourceType'] ?? 'all'),
				'w4aQuery' => (string)($work4AllFilters['query'] ?? ''),
			];
			p('Anzeige ' . ($total > 0 ? (string)($offset + 1) : '0') . ' bis ' . (string)$shownTo . ' von ' . (string)$total . ' gefilterten Datensätzen.');
			?>
		</p>
		<p>
			<?php if ($offset > 0): ?>
				<a class="button" href="?<?php p(http_build_query($paginationBase + ['w4aOffset' => $previousOffset])); ?>"><?php p('Zurück'); ?></a>
			<?php endif; ?>
			<?php if (!empty($work4AllMigrationPage['hasMore'])): ?>
				<a class="button" href="?<?php p(http_build_query($paginationBase + ['w4aOffset' => $nextOffset])); ?>"><?php p('Weiter'); ?></a>
			<?php endif; ?>
		</p>
		<?php if ($work4AllRows === []): ?>
			<p><?php p('Für diese Filter wurden keine Datensätze gefunden.'); ?></p>
		<?php else: ?>
			<table class="team4all-admin-migration-table">
				<thead>
					<tr>
						<th><?php p('Work4All'); ?></th>
						<th><?php p('Status'); ?></th>
						<th><?php p('Kandidaten / Entscheidung'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($work4AllRows as $row): ?>
						<?php $candidates = is_array($row['candidates'] ?? null) ? $row['candidates'] : []; ?>
						<tr>
							<td>
								<strong><?php p((string)($row['displayName'] ?? '')); ?></strong>
								<?php if (trim((string)($row['company'] ?? '')) !== ''): ?>
									<br><?php p((string)$row['company']); ?>
								<?php endif; ?>
								<br><span class="team4all-admin-muted"><?php p((string)($sourceTypeLabels[(string)($row['sourceType'] ?? '')] ?? (string)($row['sourceType'] ?? '')) . ' · ' . (string)($row['sourceTable'] ?? '') . ' #' . (string)($row['sourceId'] ?? '')); ?></span>
								<?php if (trim((string)($row['parentSourceId'] ?? '')) !== ''): ?>
									<br><span class="team4all-admin-muted"><?php p('Hauptdatensatz: ' . (string)($row['parentSourceTable'] ?? '') . ' #' . (string)$row['parentSourceId']); ?></span>
								<?php endif; ?>
								<?php if (trim((string)($row['email'] ?? '')) !== ''): ?>
									<br><?php p((string)$row['email']); ?>
								<?php endif; ?>
								<?php if (trim((string)($row['phone'] ?? '')) !== ''): ?>
									<br><?php p((string)$row['phone']); ?>
								<?php endif; ?>
								<?php if (trim((string)($row['postalCode'] ?? '') . (string)($row['locality'] ?? '')) !== ''): ?>
									<br><?php p(trim((string)($row['postalCode'] ?? '') . ' ' . (string)($row['locality'] ?? ''))); ?>
								<?php endif; ?>
							</td>
							<td>
								<strong><?php p((string)($reviewStatusLabels[(string)($row['reviewStatus'] ?? '')] ?? (string)($row['reviewStatus'] ?? ''))); ?></strong>
								<br><?php p((string)($matchStatusLabels[(string)($row['matchStatus'] ?? '')] ?? (string)($row['matchStatus'] ?? ''))); ?>
								<br><span class="team4all-admin-muted"><?php p((string)($row['matchMethod'] ?? '')); ?><?php if ((int)($row['matchConfidence'] ?? 0) > 0): ?> · <?php p((string)(int)$row['matchConfidence'] . ' %'); ?><?php endif; ?></span>
								<?php if (trim((string)($row['vcardUid'] ?? '')) !== ''): ?>
									<br><span class="team4all-admin-muted"><?php p('vCard: ' . (string)$row['vcardUid']); ?></span>
								<?php endif; ?>
								<?php if (trim((string)($row['addressbookDisplayName'] ?? '')) !== ''): ?>
									<br><span class="team4all-admin-muted"><?php p('Adressbuch: ' . (string)$row['addressbookDisplayName']); ?></span>
								<?php endif; ?>
								<?php if (trim((string)($row['reviewedBy'] ?? '')) !== ''): ?>
									<br><span class="team4all-admin-muted"><?php p('Geprüft von ' . (string)$row['reviewedBy'] . ' ' . (string)($row['reviewedAt'] ?? '')); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php foreach ($candidates as $candidate): ?>
									<div class="team4all-admin-candidate">
										<strong><?php p(implode(', ', is_array($candidate['names'] ?? null) ? $candidate['names'] : [])); ?></strong>
										<?php if (!empty($candidate['organizations'])): ?>
											<br><?php p(implode(', ', is_array($candidate['organizations'] ?? null) ? $candidate['organizations'] : [])); ?>
										<?php endif; ?>
										<?php if (!empty($candidate['emails'])): ?>
											<br><span class="team4all-admin-muted"><?php p(implode(', ', is_array($candidate['emails'] ?? null) ? $candidate['emails'] : [])); ?></span>
										<?php endif; ?>
										<?php if (!empty($candidate['phones'])): ?>
											<br><span class="team4all-admin-muted"><?php p(implode(', ', is_array($candidate['phones'] ?? null) ? $candidate['phones'] : [])); ?></span>
										<?php endif; ?>
										<?php if (!empty($candidate['addresses'])): ?>
											<br><span class="team4all-admin-muted"><?php p(implode(' | ', is_array($candidate['addresses'] ?? null) ? $candidate['addresses'] : [])); ?></span>
										<?php endif; ?>
										<br><span class="team4all-admin-muted"><?php p('UID: ' . (string)($candidate['vcardUid'] ?? '') . ' · ' . (string)($candidate['addressbookDisplayName'] ?? '')); ?></span>
										<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" class="team4all-admin-action-row">
											<input type="hidden" name="adminAction" value="confirmWork4AllCandidate">
											<?php $renderWork4AllFilterFields($work4AllFilters); ?>
											<input type="hidden" name="w4aBridgeId" value="<?php p((string)($row['id'] ?? 0)); ?>">
											<input type="hidden" name="w4aVcardUid" value="<?php p((string)($candidate['vcardUid'] ?? '')); ?>">
											<input type="hidden" name="w4aVcardUri" value="<?php p((string)($candidate['vcardUri'] ?? '')); ?>">
											<input type="hidden" name="w4aAddressbookId" value="<?php p((string)($candidate['addressbookId'] ?? '')); ?>">
											<input type="hidden" name="w4aAddressbookDisplayName" value="<?php p((string)($candidate['addressbookDisplayName'] ?? '')); ?>">
											<button class="button" type="submit"><?php p('Diesen Kandidaten bestätigen'); ?></button>
										</form>
									</div>
								<?php endforeach; ?>
								<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" class="team4all-admin-action-row">
									<input type="hidden" name="adminAction" value="confirmWork4AllManualUid">
									<?php $renderWork4AllFilterFields($work4AllFilters); ?>
									<input type="hidden" name="w4aBridgeId" value="<?php p((string)($row['id'] ?? 0)); ?>">
									<input type="text" name="w4aVcardUid" value="" placeholder="<?php p('Bestehende oder reservierte UID'); ?>" style="min-width:260px;">
									<button class="button" type="submit"><?php p('UID übernehmen'); ?></button>
								</form>
								<?php if ((int)($work4AllSuggestedVCardSearch['bridgeId'] ?? 0) === (int)($row['id'] ?? 0) && !empty($work4AllSuggestedVCardSearch['results'])): ?>
									<p class="team4all-admin-muted"><?php p('Schnelltreffer aus vCard-Suche nach: ' . (string)($work4AllSuggestedVCardSearch['query'] ?? '')); ?></p>
									<?php foreach ((array)$work4AllSuggestedVCardSearch['results'] as $searchCandidate): ?>
										<div class="team4all-admin-candidate">
											<strong><?php p(implode(', ', is_array($searchCandidate['names'] ?? null) ? $searchCandidate['names'] : [])); ?></strong>
											<?php if (!empty($searchCandidate['organizations'])): ?>
												<br><?php p(implode(', ', is_array($searchCandidate['organizations'] ?? null) ? $searchCandidate['organizations'] : [])); ?>
											<?php endif; ?>
											<?php if (!empty($searchCandidate['emails'])): ?>
												<br><span class="team4all-admin-muted"><?php p(implode(', ', is_array($searchCandidate['emails'] ?? null) ? $searchCandidate['emails'] : [])); ?></span>
											<?php endif; ?>
											<?php if (!empty($searchCandidate['phones'])): ?>
												<br><span class="team4all-admin-muted"><?php p(implode(', ', is_array($searchCandidate['phones'] ?? null) ? $searchCandidate['phones'] : [])); ?></span>
											<?php endif; ?>
											<?php if (!empty($searchCandidate['addresses'])): ?>
												<br><span class="team4all-admin-muted"><?php p(implode(' | ', is_array($searchCandidate['addresses'] ?? null) ? $searchCandidate['addresses'] : [])); ?></span>
											<?php endif; ?>
											<br><span class="team4all-admin-muted"><?php p('UID: ' . (string)($searchCandidate['vcardUid'] ?? '') . ' · ' . (string)($searchCandidate['addressbookDisplayName'] ?? '')); ?></span>
											<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" class="team4all-admin-action-row">
												<input type="hidden" name="adminAction" value="confirmWork4AllCandidate">
												<?php $renderWork4AllFilterFields($work4AllFilters); ?>
												<input type="hidden" name="w4aBridgeId" value="<?php p((string)($row['id'] ?? 0)); ?>">
												<input type="hidden" name="w4aVcardUid" value="<?php p((string)($searchCandidate['vcardUid'] ?? '')); ?>">
												<input type="hidden" name="w4aVcardUri" value="<?php p((string)($searchCandidate['vcardUri'] ?? '')); ?>">
												<input type="hidden" name="w4aAddressbookId" value="<?php p((string)($searchCandidate['addressbookId'] ?? '')); ?>">
												<input type="hidden" name="w4aAddressbookDisplayName" value="<?php p((string)($searchCandidate['addressbookDisplayName'] ?? '')); ?>">
												<button class="button" type="submit"><?php p('Diesen Schnelltreffer bestätigen'); ?></button>
											</form>
										</div>
									<?php endforeach; ?>
								<?php endif; ?>
								<form method="get" action="" class="team4all-admin-action-row">
									<?php $renderWork4AllFilterFields($work4AllFilters); ?>
									<input type="hidden" name="w4aUidSearchBridgeId" value="<?php p((string)($row['id'] ?? 0)); ?>">
									<input
										type="search"
										name="w4aUidSearchQuery"
										value="<?php p($work4AllVCardSearchBridgeId === (int)($row['id'] ?? 0) ? $work4AllVCardSearchQuery : ''); ?>"
										placeholder="<?php p('vCard suchen: Name, Firma, Mail, Telefon'); ?>"
										style="min-width:320px;"
									>
									<button class="button" type="submit"><?php p('vCard suchen'); ?></button>
								</form>
								<?php if ($work4AllVCardSearchBridgeId === (int)($row['id'] ?? 0)): ?>
									<?php if (trim($work4AllVCardSearchQuery) !== '' && $work4AllVCardSearchResults === []): ?>
										<p class="team4all-admin-muted"><?php p('Keine passende vCard gefunden.'); ?></p>
									<?php endif; ?>
									<?php foreach ($work4AllVCardSearchResults as $searchCandidate): ?>
										<div class="team4all-admin-candidate">
											<strong><?php p(implode(', ', is_array($searchCandidate['names'] ?? null) ? $searchCandidate['names'] : [])); ?></strong>
											<?php if (!empty($searchCandidate['organizations'])): ?>
												<br><?php p(implode(', ', is_array($searchCandidate['organizations'] ?? null) ? $searchCandidate['organizations'] : [])); ?>
											<?php endif; ?>
											<?php if (!empty($searchCandidate['emails'])): ?>
												<br><span class="team4all-admin-muted"><?php p(implode(', ', is_array($searchCandidate['emails'] ?? null) ? $searchCandidate['emails'] : [])); ?></span>
											<?php endif; ?>
											<?php if (!empty($searchCandidate['phones'])): ?>
												<br><span class="team4all-admin-muted"><?php p(implode(', ', is_array($searchCandidate['phones'] ?? null) ? $searchCandidate['phones'] : [])); ?></span>
											<?php endif; ?>
											<?php if (!empty($searchCandidate['addresses'])): ?>
												<br><span class="team4all-admin-muted"><?php p(implode(' | ', is_array($searchCandidate['addresses'] ?? null) ? $searchCandidate['addresses'] : [])); ?></span>
											<?php endif; ?>
											<br><span class="team4all-admin-muted"><?php p('UID: ' . (string)($searchCandidate['vcardUid'] ?? '') . ' · ' . (string)($searchCandidate['addressbookDisplayName'] ?? '')); ?></span>
											<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" class="team4all-admin-action-row">
												<input type="hidden" name="adminAction" value="confirmWork4AllCandidate">
												<?php $renderWork4AllFilterFields($work4AllFilters); ?>
												<input type="hidden" name="w4aBridgeId" value="<?php p((string)($row['id'] ?? 0)); ?>">
												<input type="hidden" name="w4aVcardUid" value="<?php p((string)($searchCandidate['vcardUid'] ?? '')); ?>">
												<input type="hidden" name="w4aVcardUri" value="<?php p((string)($searchCandidate['vcardUri'] ?? '')); ?>">
												<input type="hidden" name="w4aAddressbookId" value="<?php p((string)($searchCandidate['addressbookId'] ?? '')); ?>">
												<input type="hidden" name="w4aAddressbookDisplayName" value="<?php p((string)($searchCandidate['addressbookDisplayName'] ?? '')); ?>">
												<button class="button" type="submit"><?php p('Diese gefundene vCard bestätigen'); ?></button>
											</form>
										</div>
									<?php endforeach; ?>
								<?php endif; ?>
								<div class="team4all-admin-action-row">
									<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="margin:0;">
										<input type="hidden" name="adminAction" value="reserveGeneratedWork4AllVCardUid">
										<?php $renderWork4AllFilterFields($work4AllFilters); ?>
										<input type="hidden" name="w4aBridgeId" value="<?php p((string)($row['id'] ?? 0)); ?>">
										<button class="button" type="submit"><?php p('Freie UID reservieren'); ?></button>
									</form>
									<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="margin:0;">
										<input type="hidden" name="adminAction" value="markWork4AllHistorical">
										<?php $renderWork4AllFilterFields($work4AllFilters); ?>
										<input type="hidden" name="w4aBridgeId" value="<?php p((string)($row['id'] ?? 0)); ?>">
										<button class="button" type="submit"><?php p('Historisch ohne vCard'); ?></button>
									</form>
									<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="margin:0;">
										<input type="hidden" name="adminAction" value="ignoreWork4AllContact">
										<?php $renderWork4AllFilterFields($work4AllFilters); ?>
										<input type="hidden" name="w4aBridgeId" value="<?php p((string)($row['id'] ?? 0)); ?>">
										<button class="button" type="submit"><?php p('Nicht migrieren'); ?></button>
									</form>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
		?>
		<p>
			<?php if ((int)($work4AllMigrationPage['offset'] ?? 0) > 0): ?>
				<a class="button" href="?<?php p(http_build_query($paginationBase + ['w4aOffset' => $previousOffset])); ?>"><?php p('Zurück'); ?></a>
			<?php endif; ?>
			<?php if (!empty($work4AllMigrationPage['hasMore'])): ?>
				<a class="button" href="?<?php p(http_build_query($paginationBase + ['w4aOffset' => $nextOffset])); ?>"><?php p('Weiter'); ?></a>
			<?php endif; ?>
		</p>
	<?php endif; ?>


	<p>
		<?php p('Waehle fuer jeden Nutzer einzeln aus, welche fuer ihn sichtbaren freigegebenen Adressbuecher aus dem NC-Team Team4All in Team4All genutzt werden duerfen.'); ?>
	</p>
	<p>
		<?php p('Solange fuer einen Nutzer keine Auswahl gespeichert ist, bleiben fuer diesen Nutzer alle geteilten Adressbuecher des Teams in Team4All nutzbar.'); ?>
	</p>

	<h3><?php p('BControl'); ?></h3>
	<?php if (!empty($_['bcontrolMessage'])): ?>
		<p><strong><?php p((string)$_['bcontrolMessage']); ?></strong></p>
	<?php endif; ?>
	<?php $bcontrolStatus = is_array($_['bcontrolStatus'] ?? null) ? $_['bcontrolStatus'] : []; ?>
	<?php $bcontrolConfig = is_array($_['bcontrolConfig'] ?? null) ? $_['bcontrolConfig'] : []; ?>
	<p>
		<?php p(!empty($bcontrolStatus['configured']) ? 'BControl ist konfiguriert.' : 'BControl ist noch nicht vollstaendig konfiguriert.'); ?><br>
		<?php
		p('Letzter erfolgreicher Abruf: ' . (string)($_['bcontrolCachedAtLabel'] ?? 'n/a'));
		?><br>
		<?php p('Gueltig bis: ' . (string)($_['bcontrolValidUntilLabel'] ?? 'n/a')); ?>
		<?php if ((string)($bcontrolStatus['lastError'] ?? '') !== ''): ?>
			<br><?php p('Letzter Fehler: ' . (string)$bcontrolStatus['lastError']); ?>
		<?php endif; ?>
	</p>
	<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="max-width:820px;margin:0 0 16px;">
		<input type="hidden" name="adminAction" value="saveBControlConfig">
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
			<p>
				<label for="team4all-bcontrol-master-url"><strong><?php p('Master-URL'); ?></strong></label><br>
				<input id="team4all-bcontrol-master-url" type="url" name="bcontrolMasterUrl" value="<?php p((string)($bcontrolConfig['masterUrl'] ?? '')); ?>" style="width:100%;">
			</p>
			<p>
				<label for="team4all-bcontrol-instance-id"><strong><?php p('Instanz-ID'); ?></strong></label><br>
				<input id="team4all-bcontrol-instance-id" type="text" name="bcontrolInstanceId" value="<?php p((string)($bcontrolConfig['instanceId'] ?? '')); ?>" style="width:100%;">
			</p>
			<p>
				<label for="team4all-bcontrol-cache-ttl"><strong><?php p('Abrufintervall Sekunden'); ?></strong></label><br>
				<input id="team4all-bcontrol-cache-ttl" type="number" min="30" name="bcontrolCacheTtl" value="<?php p((string)($bcontrolConfig['cacheTtl'] ?? 86400)); ?>" style="width:100%;">
			</p>
		</div>
		<p>
			<label for="team4all-bcontrol-api-token"><strong><?php p('API-Token'); ?></strong></label><br>
			<textarea id="team4all-bcontrol-api-token" name="bcontrolApiToken" rows="2" style="width:100%;font-family:monospace;"><?php p((string)($bcontrolConfig['apiToken'] ?? '')); ?></textarea>
		</p>
		<p>
			<label for="team4all-bcontrol-public-key"><strong><?php p('Public Key'); ?></strong></label><br>
			<textarea id="team4all-bcontrol-public-key" name="bcontrolPublicKey" rows="3" style="width:100%;font-family:monospace;"><?php p((string)($bcontrolConfig['publicKey'] ?? '')); ?></textarea>
		</p>
		<p>
			<label for="team4all-bcontrol-license"><strong><?php p('Lizenzdatei einlesen'); ?></strong></label><br>
			<textarea id="team4all-bcontrol-license" name="bcontrolLicenseJson" rows="5" style="width:100%;font-family:monospace;" placeholder="<?php p('Lizenz-JSON aus BControl hier einfuegen'); ?>"></textarea>
		</p>
		<button class="button" type="submit"><?php p('BControl-Konfiguration speichern'); ?></button>
	</form>
	<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="margin:0 0 16px;">
		<input type="hidden" name="adminAction" value="refreshBControlPolicy">
		<button class="button" type="submit"><?php p('BControl-Richtlinie jetzt abrufen'); ?></button>
	</form>

	<h3><?php p('Mailversand'); ?></h3>
	<?php if (!empty($_['mailConfigMessage'])): ?>
		<p><strong><?php p((string)$_['mailConfigMessage']); ?></strong></p>
	<?php endif; ?>
	<?php $mailConfig = is_array($_['mailConfig'] ?? null) ? $_['mailConfig'] : []; ?>
	<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="max-width:820px;margin:0 0 24px;">
		<input type="hidden" name="adminAction" value="saveMailConfig">
		<p>
			<label for="team4all-mail-sender-address"><strong><?php p('Absenderadresse für Serienbrief-Mails'); ?></strong></label><br>
			<input
				id="team4all-mail-sender-address"
				type="email"
				name="mailSenderAddress"
				value="<?php p((string)($mailConfig['senderAddress'] ?? '')); ?>"
				placeholder="<?php p('leer = Nextcloud-Standardadresse'); ?>"
				style="min-width:360px;width:100%;max-width:520px;"
				autocomplete="email"
			>
		</p>
		<p class="team4all-admin-muted">
			<?php p('Bleibt das Feld leer, wird die in Nextcloud konfigurierte Standard-Absenderadresse verwendet.'); ?>
		</p>
		<button class="button" type="submit"><?php p('Mail-Einstellungen speichern'); ?></button>
	</form>

	<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>">
		<?php $selectedAddressBookIdsByUser = $_['selectedAddressBookIdsByUser'] ?? []; ?>
		<?php $defaultAddressBookIdsByUser = $_['defaultAddressBookIdsByUser'] ?? []; ?>
		<?php $addressBooksByUser = $_['addressBooksByUser'] ?? []; ?>
		<?php $availableContactGroups = $_['availableContactGroups'] ?? []; ?>
		<?php $selectedFrontendFilterGroups = $_['selectedFrontendFilterGroups'] ?? []; ?>

		<?php if ($addressBooksByUser === []): ?>
			<p><?php p('Aktuell wurden keine geteilten Adressbuecher im NC-Team Team4All gefunden.'); ?></p>
		<?php else: ?>
			<?php foreach ($addressBooksByUser as $userEntry): ?>
				<?php
				$userUid = (string)($userEntry['uid'] ?? '');
				$displayName = (string)($userEntry['displayName'] ?? $userUid);
				$addressBooks = $userEntry['addressBooks'] ?? [];
				$selectedAddressBookIds = $selectedAddressBookIdsByUser[$userUid] ?? [];
				$defaultAddressBookId = $defaultAddressBookIdsByUser[$userUid] ?? '';
				?>
				<input type="hidden" name="teamUserUids[]" value="<?php p($userUid); ?>">
				<fieldset style="margin:0 0 24px;padding:16px;border:1px solid rgba(15,23,42,.14);border-radius:12px;">
					<legend><strong><?php p($displayName); ?></strong><?php if ($displayName !== $userUid): ?> <span>(<?php p($userUid); ?>)</span><?php endif; ?></legend>

					<?php if ($addressBooks === []): ?>
						<p><?php p('Fuer diesen Nutzer wurden aktuell keine freigegebenen Team4All-Adressbuecher gefunden.'); ?></p>
					<?php else: ?>
						<?php foreach ($addressBooks as $addressBook): ?>
							<?php $inputId = 'team4all-address-book-' . md5($userUid . '|' . (string)$addressBook['id']); ?>
							<p>
								<input
									id="<?php p($inputId); ?>"
									type="checkbox"
									class="checkbox"
									name="addressBookIds[<?php p($userUid); ?>][]"
									value="<?php p($addressBook['id']); ?>"
									<?php if (in_array($addressBook['id'], $selectedAddressBookIds, true)): ?>checked="checked"<?php endif; ?>
								/>
								<label for="<?php p($inputId); ?>">
									<strong><?php p($addressBook['label']); ?></strong>
									<br>
									<span><?php p('Sichtbar fuer: ' . implode(', ', $addressBook['visibleFor'] ?? [])); ?></span>
								</label>
							</p>
						<?php endforeach; ?>
					<?php endif; ?>

					<h3><?php p('Standardadressbuch fuer automatisch angelegte Datensaetze'); ?></h3>
					<p><?php p('Hier wird festgelegt, in welchem der fuer diesen Nutzer ausgewaehlten Adressbuecher automatisch erzeugte Team4All-Kontakte angelegt werden.'); ?></p>
					<p>
						<label for="<?php p('team4all-default-address-book-' . md5($userUid)); ?>"><?php p('Standardadressbuch'); ?></label>
						<br>
						<select id="<?php p('team4all-default-address-book-' . md5($userUid)); ?>" name="defaultAddressBookId[<?php p($userUid); ?>]">
							<option value=""><?php p('Kein festes Standardadressbuch'); ?></option>
							<?php foreach ($addressBooks as $addressBook): ?>
								<option
									value="<?php p($addressBook['id']); ?>"
									<?php if ((string)$addressBook['id'] === (string)$defaultAddressBookId): ?>selected="selected"<?php endif; ?>
								>
									<?php p($addressBook['label']); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</p>
				</fieldset>
			<?php endforeach; ?>
		<?php endif; ?>

		<h3><?php p('Klickbare Frontend-Filter'); ?></h3>
		<p><?php p('Waehle die Kontaktgruppen aus, die im Frontend als klickbare Filter angeboten werden sollen.'); ?></p>
		<?php if ($availableContactGroups === []): ?>
			<p><?php p('Aktuell wurden keine Kontaktgruppen fuer die Filterauswahl gefunden.'); ?></p>
		<?php else: ?>
			<div class="team4all-admin-pill-grid">
				<?php foreach ($availableContactGroups as $contactGroup): ?>
					<?php $inputId = 'team4all-filter-group-' . md5((string)$contactGroup); ?>
					<label class="team4all-admin-pill" for="<?php p($inputId); ?>">
						<input
							id="<?php p($inputId); ?>"
							type="checkbox"
							name="frontendFilterGroups[]"
							value="<?php p($contactGroup); ?>"
							<?php if (in_array($contactGroup, $selectedFrontendFilterGroups, true)): ?>checked="checked"<?php endif; ?>
						/>
						<span><?php p($contactGroup); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<p>
			<button class="button button-primary" type="submit"><?php p('Auswahl speichern'); ?></button>
		</p>
	</form>

	<h3><?php p('Dokumentabgleich'); ?></h3>
	<p><?php p('Der Abgleich zwischen Datenbank und Team4All/Dokumente läuft nachts als Hintergrundjob. Manuell wird er hier ebenfalls nur vorgemerkt, damit der Bildschirmaufbau nicht wartet.'); ?></p>
	<p>
		<strong><?php p('Abendliche Reorganisation'); ?></strong><br>
		<?php p('Nächster geplanter Start: ' . (string)($_['reorganizationNextScheduledAtLabel'] ?? 'n/a')); ?><br>
		<?php p('Letzter Start: ' . (string)($_['reorganizationLastStartedAtLabel'] ?? 'n/a')); ?><br>
		<?php p('Letzter Abschluss: ' . (string)($_['reorganizationLastCompletedAtLabel'] ?? 'n/a')); ?>
		<?php if (!empty($_['reorganizationLastFailureMessage'])): ?>
			<br><?php p('Letzter Fehler: ' . (string)$_['reorganizationLastFailureMessage']); ?>
			<br><?php p('Fehlerzeitpunkt: ' . (string)($_['reorganizationLastFailedAtLabel'] ?? 'n/a')); ?>
		<?php endif; ?>
		<?php $reorganizationSummary = is_array($_['reorganizationLastSummary'] ?? null) ? $_['reorganizationLastSummary'] : []; ?>
		<?php if ($reorganizationSummary !== []): ?>
			<?php $reorganizationDocuments = is_array($reorganizationSummary['documents'] ?? null) ? $reorganizationSummary['documents'] : []; ?>
			<br><?php p('Letzter Lauf: '
				. (string)(int)($reorganizationSummary['contactTrashDeleted'] ?? 0)
				. ' Papierkorb-Einträge bereinigt'
				. ', '
				. (string)(int)($reorganizationDocuments['total'] ?? 0)
				. ' Dokumente geprüft'); ?>
		<?php endif; ?>
	</p>
	<?php if (!empty($_['documentSyncMessage'])): ?>
		<p><strong><?php p((string)$_['documentSyncMessage']); ?></strong></p>
	<?php endif; ?>
	<?php if (!empty($_['documentAutoObjectAssignmentMessage'])): ?>
		<p><strong><?php p((string)$_['documentAutoObjectAssignmentMessage']); ?></strong></p>
	<?php endif; ?>
	<?php if (!empty($_['documentOcrObjectAssignmentMessage'])): ?>
		<p><strong><?php p((string)$_['documentOcrObjectAssignmentMessage']); ?></strong></p>
	<?php endif; ?>
	<p>
		<?php
		$totalDocuments = (int)($_['documentReferenceTotal'] ?? 0);
		$unassignedDocuments = (int)($_['documentReferenceUnassigned'] ?? 0);
		p($totalDocuments . ' Datensätze, davon ' . $unassignedDocuments . ' nicht zugeordnet');
		?>
		<br>
		<?php
		$lastFileTotal = $_['documentSyncLastFileTotal'] ?? null;
		$lastFolderTotal = $_['documentSyncLastFolderTotal'] ?? null;
		p('Beim letzten abgeschlossenen Abgleich im Dateisystem gefunden: '
			. ($lastFileTotal !== null ? (string)(int)$lastFileTotal : 'n/a')
			. ' Dateien'
			. ($lastFolderTotal !== null ? ' in ' . (string)(int)$lastFolderTotal . ' Ordnern' : ''));
		?>
		<br>
		<?php p('Letzter abgeschlossener Abgleich: ' . (string)($_['documentSyncLastCompletedAtLabel'] ?? 'n/a')); ?>
		<?php if (!empty($_['documentSyncLastFolderPath'])): ?>
			<br>
			<?php p('Zuletzt gelesener Dokumentordner: ' . (string)$_['documentSyncLastFolderPath']); ?>
		<?php endif; ?>
		<?php if (!empty($_['documentSyncFailed'])): ?>
			<br>
			<?php p('Letzter fehlgeschlagener Abgleich: ' . (string)($_['documentSyncLastFailedAtLabel'] ?? 'n/a')); ?>
			<br>
			<?php p('Fehler: ' . (string)($_['documentSyncLastFailureMessage'] ?? 'Dokumentabgleich fehlgeschlagen.')); ?>
		<?php endif; ?>
		<?php if (!empty($_['documentSyncPending'])): ?>
			<br>
			<?php p('Ausstehender Abgleich vorgemerkt: ' . (string)($_['documentSyncPendingQueuedAtLabel'] ?? 'n/a')); ?>
			<br>
			<?php p('Voraussichtlicher Start: ' . (string)($_['documentSyncExpectedStartLabel'] ?? 'n/a')); ?>
		<?php endif; ?>
		<br>
		<?php p('Automatische Objektzuordnung zuletzt gestartet: ' . (string)($_['documentAutoObjectAssignmentLastStartedAtLabel'] ?? 'n/a')); ?>
		<br>
		<?php p('Automatische Objektzuordnung zuletzt beendet: ' . (string)($_['documentAutoObjectAssignmentLastFinishedAtLabel'] ?? 'n/a')); ?>
		<?php if (!empty($_['documentAutoObjectAssignmentPending'])): ?>
			<br>
			<?php p('Automatische Objektzuordnung vorgemerkt: ' . (string)($_['documentAutoObjectAssignmentPendingQueuedAtLabel'] ?? 'n/a')); ?>
		<?php endif; ?>
		<?php if (!empty($_['documentAutoObjectAssignmentRunning'])): ?>
			<br>
			<?php p('Automatische Objektzuordnung läuft seit: ' . (string)($_['documentAutoObjectAssignmentLastStartedAtLabel'] ?? 'n/a')); ?>
		<?php endif; ?>
		<?php if (!empty($_['documentAutoObjectAssignmentLastFailureMessage'])): ?>
			<br>
			<?php p('Letzter Fehler bei der automatischen Objektzuordnung: ' . (string)$_['documentAutoObjectAssignmentLastFailureMessage']); ?>
			<br>
			<?php p('Fehlerzeitpunkt: ' . (string)($_['documentAutoObjectAssignmentLastFailedAtLabel'] ?? 'n/a')); ?>
		<?php endif; ?>
		<?php $documentAutoObjectAssignmentLastResult = is_array($_['documentAutoObjectAssignmentLastResult'] ?? null) ? $_['documentAutoObjectAssignmentLastResult'] : []; ?>
		<?php if ($documentAutoObjectAssignmentLastResult !== []): ?>
			<br>
			<?php p('Letzte automatische Objektzuordnung: '
				. (string)(int)($documentAutoObjectAssignmentLastResult['processed'] ?? 0)
				. ' geprüft, '
				. (string)(int)($documentAutoObjectAssignmentLastResult['assigned'] ?? 0)
				. ' zugeordnet, '
				. (string)(int)($documentAutoObjectAssignmentLastResult['noUnit'] ?? 0)
				. ' ohne erkannte Einheit, '
				. (string)(int)($documentAutoObjectAssignmentLastResult['noObject'] ?? 0)
				. ' ohne passendes Objekt'); ?>
		<?php endif; ?>
		<br>
		<?php p('OCR-Batch-Zuordnung zuletzt gestartet: ' . (string)($_['documentOcrObjectAssignmentLastStartedAtLabel'] ?? 'n/a')); ?>
		<br>
		<?php p('OCR-Batch-Zuordnung zuletzt beendet: ' . (string)($_['documentOcrObjectAssignmentLastFinishedAtLabel'] ?? 'n/a')); ?>
		<?php if (!empty($_['documentOcrObjectAssignmentPending'])): ?>
			<br>
			<?php p('OCR-Batch-Zuordnung vorgemerkt: ' . (string)($_['documentOcrObjectAssignmentPendingQueuedAtLabel'] ?? 'n/a')); ?>
		<?php endif; ?>
		<?php if (!empty($_['documentOcrObjectAssignmentRunning'])): ?>
			<br>
			<?php p('OCR-Batch-Zuordnung läuft seit: ' . (string)($_['documentOcrObjectAssignmentLastStartedAtLabel'] ?? 'n/a')); ?>
		<?php endif; ?>
		<?php if (!empty($_['documentOcrObjectAssignmentLastFailureMessage'])): ?>
			<br>
			<?php p('Letzter Fehler bei der OCR-Batch-Zuordnung: ' . (string)$_['documentOcrObjectAssignmentLastFailureMessage']); ?>
			<br>
			<?php p('Fehlerzeitpunkt: ' . (string)($_['documentOcrObjectAssignmentLastFailedAtLabel'] ?? 'n/a')); ?>
		<?php endif; ?>
		<?php $documentOcrObjectAssignmentLastResult = is_array($_['documentOcrObjectAssignmentLastResult'] ?? null) ? $_['documentOcrObjectAssignmentLastResult'] : []; ?>
		<?php if ($documentOcrObjectAssignmentLastResult !== []): ?>
			<br>
			<?php p('Letzter OCR-Batch: '
				. (string)(int)($documentOcrObjectAssignmentLastResult['processed'] ?? 0)
				. ' PDFs geprüft, '
				. (string)(int)($documentOcrObjectAssignmentLastResult['assigned'] ?? 0)
				. ' zugeordnet, '
				. (string)(int)($documentOcrObjectAssignmentLastResult['noUnit'] ?? 0)
				. ' ohne erkannte Einheit, '
				. (string)(int)($documentOcrObjectAssignmentLastResult['readFailed'] ?? 0)
				. ' nicht lesbar, '
				. (string)(int)($documentOcrObjectAssignmentLastResult['remainingPdfAfter'] ?? 0)
				. ' PDFs verbleibend'); ?>
		<?php endif; ?>
	</p>
	<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="margin:0 0 16px;">
		<input type="hidden" name="adminAction" value="syncDocumentReferences">
		<button class="button" type="submit"><?php p('Dokumentabgleich als Hintergrundjob starten'); ?></button>
	</form>
	<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="margin:0 0 16px;">
		<input type="hidden" name="adminAction" value="assignUnassignedDocumentsByObject">
		<button class="button" type="submit"><?php p('Nicht zugeordnete Dokumente anhand Einheit dem Objekt zuordnen'); ?></button>
	</form>
	<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="margin:0 0 16px;">
		<input type="hidden" name="adminAction" value="assignUnassignedPdfDocumentsByOcr">
		<button class="button" type="submit"><?php p('Nächsten OCR-PDF-Batch zuordnen'); ?></button>
	</form>
	<p>
		<a class="button" href="<?php p($_['showUnassignedDocumentsUrl'] ?? ''); ?>"><?php p('Nicht zugeordnete Dateinamen anzeigen'); ?></a>
	</p>
	<form method="get" action="" style="margin:0 0 16px;">
		<label for="team4all-document-file-search"><?php p('Datei im Dokumentbaum suchen'); ?></label><br>
		<input
			type="search"
			id="team4all-document-file-search"
			name="documentFileSearch"
			value="<?php p((string)($_['documentFileSearchQuery'] ?? '')); ?>"
			placeholder="<?php p('Mindestens 3 Zeichen des Dateinamens'); ?>"
			style="min-width:360px;"
		>
		<button class="button" type="submit"><?php p('Suchen'); ?></button>
	</form>
	<?php $documentFileSearch = is_array($_['documentFileSearch'] ?? null) ? $_['documentFileSearch'] : null; ?>
	<?php if ($documentFileSearch !== null): ?>
		<?php $documentFileSearchResults = is_array($documentFileSearch['results'] ?? null) ? $documentFileSearch['results'] : []; ?>
		<p>
			<strong><?php p('Dateibaum-Suche: ' . (string)(int)($documentFileSearch['total'] ?? 0) . ' Treffer'); ?></strong>
			<?php if (!empty($documentFileSearch['limited'])): ?>
				<br><?php p('Die Anzeige ist auf die ersten 100 Treffer begrenzt. Bitte genauer suchen.'); ?>
			<?php endif; ?>
			<?php if (!empty($documentFileSearch['folderPath'])): ?>
				<br><?php p('Gesuchter Dokumentordner: ' . (string)$documentFileSearch['folderPath']); ?>
			<?php endif; ?>
			<?php if (!empty($documentFileSearch['message'])): ?>
				<br><?php p((string)$documentFileSearch['message']); ?>
			<?php endif; ?>
		</p>
		<?php if ($documentFileSearchResults !== []): ?>
			<table style="width:100%;border-collapse:collapse;margin:0 0 16px;">
				<thead>
					<tr>
						<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Datei'); ?></th>
						<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Pfad unter /Dokumente'); ?></th>
						<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Zuordnung'); ?></th>
						<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Betreff'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($documentFileSearchResults as $result): ?>
						<tr>
							<td style="padding:8px 8px 8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($result['fileName'] ?? '')); ?></td>
							<td style="padding:8px 8px 8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($result['storagePath'] ?? '')); ?></td>
							<td style="padding:8px 8px 8px 0;border-bottom:1px solid rgba(15,23,42,.08);">
								<?php
								$contactUid = trim((string)($result['contactUid'] ?? ''));
								$secondaryContactUid = trim((string)($result['secondaryContactUid'] ?? ''));
								$contactLabel = trim((string)($result['contactLabel'] ?? ''));
								$secondaryContactLabel = trim((string)($result['secondaryContactLabel'] ?? ''));
								if (empty($result['referenced'])) {
									p('kein DB-Eintrag');
								} elseif ($contactUid === '__unassigned__' || $contactUid === '') {
									p('nicht zugeordnet');
								} else {
									$primaryLabel = $contactLabel !== '' ? $contactLabel : $contactUid;
									$secondaryLabel = $secondaryContactLabel !== '' ? $secondaryContactLabel : $secondaryContactUid;
									p($primaryLabel . ($secondaryLabel !== '' ? ' / ' . $secondaryLabel : ''));
								}
								?>
							</td>
							<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($result['subject'] ?? '')); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	<?php endif; ?>
	<?php $documentReferenceFiles = $_['documentReferenceFiles'] ?? []; ?>
	<?php if (!empty($_['showUnassignedDocuments'])): ?>
		<?php if ($documentReferenceFiles === []): ?>
			<p><?php p('Aktuell sind keine nicht zugeordneten Dokumentdateien vorhanden.'); ?></p>
		<?php else: ?>
		<table style="width:100%;border-collapse:collapse;margin:0 0 16px;">
			<thead>
				<tr>
					<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Datei'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($documentReferenceFiles as $fileName): ?>
					<tr>
						<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)$fileName); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>
	<?php endif; ?>
	<h3><?php p('Performance-Metriken (Team4All Index)'); ?></h3>
	<?php if (!empty($_['performanceMetricsResetMessage'])): ?>
		<p><strong><?php p((string)$_['performanceMetricsResetMessage']); ?></strong></p>
	<?php endif; ?>
	<?php $performanceMetrics = $_['performanceMetrics'] ?? []; ?>
	<table style="width:100%;border-collapse:collapse;margin:0 0 16px;">
		<thead>
			<tr>
				<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Metrik'); ?></th>
				<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Wert'); ?></th>
			</tr>
		</thead>
		<tbody>
			<tr>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p('Requests (gesamt)'); ?></td>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($performanceMetrics['requests'] ?? 0)); ?></td>
			</tr>
			<tr>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p('Cache Hits / Misses'); ?></td>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($performanceMetrics['cacheHits'] ?? 0) . ' / ' . (string)($performanceMetrics['cacheMisses'] ?? 0)); ?></td>
			</tr>
			<tr>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p('Hit-Rate'); ?></td>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p(number_format((float)($performanceMetrics['hitRatePercent'] ?? 0), 2, ',', '.') . ' %'); ?></td>
			</tr>
			<tr>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p('Total Dauer p50 / p95'); ?></td>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($performanceMetrics['p50TotalDurationMs'] ?? 0) . ' ms / ' . (string)($performanceMetrics['p95TotalDurationMs'] ?? 0) . ' ms'); ?></td>
			</tr>
			<tr>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p('Build Dauer p50 / p95 (Miss)'); ?></td>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($performanceMetrics['p50BuildDurationMs'] ?? 0) . ' ms / ' . (string)($performanceMetrics['p95BuildDurationMs'] ?? 0) . ' ms'); ?></td>
			</tr>
			<tr>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p('Inline-Dokument-Sync Läufe'); ?></td>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($performanceMetrics['syncRuns'] ?? 0)); ?></td>
			</tr>
			<tr>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p('Inline-Dokument-Sync Dauer p50 / p95'); ?></td>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($performanceMetrics['p50SyncDurationMs'] ?? 0) . ' ms / ' . (string)($performanceMetrics['p95SyncDurationMs'] ?? 0) . ' ms'); ?></td>
			</tr>
			<tr>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p('Fenstergröße'); ?></td>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($performanceMetrics['windowSize'] ?? 0)); ?></td>
			</tr>
			<tr>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p('Letzte Aktualisierung'); ?></td>
				<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);">
					<?php p((string)($_['performanceMetricsLastUpdatedAtLabel'] ?? 'n/a')); ?>
				</td>
			</tr>
		</tbody>
	</table>
	<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="margin:0 0 16px;">
		<input type="hidden" name="adminAction" value="resetPerformanceMetrics">
		<button class="button" type="submit"><?php p('Performance-Metriken zurücksetzen'); ?></button>
	</form>

	<h3><?php p('Papierkorb Kontakte'); ?></h3>
	<p>
		<?php
		$retentionDays = (int)($_['contactTrashRetentionDays'] ?? 30);
		p('Aenderungen und Loeschungen von Kontakten werden ' . $retentionDays . ' Tage gespeichert und koennen wiederhergestellt werden.');
		?>
	</p>
	<?php if (!empty($_['contactTrashMessage'])): ?>
		<p><strong><?php p((string)$_['contactTrashMessage']); ?></strong></p>
	<?php endif; ?>
	<?php $contactTrashEntries = $_['contactTrashEntries'] ?? []; ?>
	<?php if ($contactTrashEntries === []): ?>
		<p><?php p('Aktuell sind keine wiederherstellbaren Kontakte im Papierkorb.'); ?></p>
	<?php else: ?>
		<table style="width:100%;border-collapse:collapse;margin:0 0 16px;">
			<thead>
				<tr>
					<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Name'); ?></th>
					<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Aktion'); ?></th>
					<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('UID'); ?></th>
					<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Ablauf'); ?></th>
					<th style="text-align:left;padding:8px 0;border-bottom:1px solid rgba(15,23,42,.14);"><?php p('Aktion'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($contactTrashEntries as $entry): ?>
					<tr>
						<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($entry['displayName'] ?? '')); ?></td>
						<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($entry['action'] ?? '')); ?></td>
						<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);"><?php p((string)($entry['contactUid'] ?? '')); ?></td>
						<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);">
							<?php p((string)($entry['restoreUntilAtLabel'] ?? 'n/a')); ?>
						</td>
						<td style="padding:8px 0;border-bottom:1px solid rgba(15,23,42,.08);">
							<form method="post" action="<?php p($_['saveUrl'] ?? ''); ?>" style="margin:0;">
								<input type="hidden" name="adminAction" value="restoreTrashEntry">
								<input type="hidden" name="trashEntryId" value="<?php p((string)($entry['id'] ?? 0)); ?>">
								<button class="button" type="submit"><?php p('Wiederherstellen'); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<hr style="margin:32px 0 10px;border:0;border-top:1px solid rgba(15,23,42,.14);">
	<p style="margin:0;font-size:12px;color:var(--color-text-maxcontrast);">
		<?php p('Team4All Version ' . ($_['appVersion'] ?? 'unbekannt')); ?>
	</p>
</div>
