<?php

declare(strict_types=1);

$subject = (string)($_['subject'] ?? 'Ohne Betreff');
$from = (string)($_['from'] ?? '');
$to = (string)($_['to'] ?? '');
$mailDate = (string)($_['mailDate'] ?? '');
$body = (string)($_['body'] ?? '');
$attachments = is_array($_['attachments'] ?? null) ? $_['attachments'] : [];
$originalFileUrl = (string)($_['originalFileUrl'] ?? '');
?>
<div class="team4all-mail-original">
	<style>
		.team4all-mail-original {
			box-sizing: border-box;
			max-width: 920px;
			margin: 0 auto;
			padding: 32px 28px 48px;
			color: #1f1f1f;
			font: 14px/1.5 system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
			background: #fff;
		}
		.team4all-mail-original h1 {
			margin: 0 0 18px;
			font-size: 24px;
			line-height: 1.25;
			font-weight: 650;
		}
		.team4all-mail-original__meta {
			display: grid;
			grid-template-columns: max-content 1fr;
			gap: 6px 18px;
			margin: 0 0 24px;
			padding: 16px 0;
			border-top: 1px solid #ddd;
			border-bottom: 1px solid #ddd;
		}
		.team4all-mail-original__meta dt {
			color: #555;
			font-weight: 650;
		}
		.team4all-mail-original__meta dd {
			margin: 0;
			overflow-wrap: anywhere;
		}
		.team4all-mail-original__body {
			margin: 0 0 28px;
			white-space: pre-wrap;
			overflow-wrap: anywhere;
		}
		.team4all-mail-original__attachments {
			margin: 0 0 24px;
			padding-top: 18px;
			border-top: 1px solid #ddd;
		}
		.team4all-mail-original__attachments h2 {
			margin: 0 0 10px;
			font-size: 16px;
		}
		.team4all-mail-original__attachments ul {
			margin: 0;
			padding: 0;
			list-style: none;
		}
		.team4all-mail-original__attachments li {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 16px;
			padding: 9px 0;
			border-bottom: 1px solid #eee;
		}
		.team4all-mail-original a {
			color: #0058b3;
			text-decoration: none;
		}
		.team4all-mail-original a:hover {
			text-decoration: underline;
		}
		.team4all-mail-original__footer {
			padding-top: 18px;
			border-top: 1px solid #ddd;
		}
	</style>
	<h1><?php p($subject); ?></h1>
	<dl class="team4all-mail-original__meta">
		<?php if ($from !== ''): ?>
			<dt><?php p('Von'); ?></dt>
			<dd><?php p($from); ?></dd>
		<?php endif; ?>
		<?php if ($to !== ''): ?>
			<dt><?php p('An'); ?></dt>
			<dd><?php p($to); ?></dd>
		<?php endif; ?>
		<?php if ($mailDate !== ''): ?>
			<dt><?php p('Datum'); ?></dt>
			<dd><?php p($mailDate); ?></dd>
		<?php endif; ?>
	</dl>
	<div class="team4all-mail-original__body"><?php p($body); ?></div>
	<?php if ($attachments !== []): ?>
		<section class="team4all-mail-original__attachments">
			<h2><?php p('Anhänge'); ?></h2>
			<ul>
				<?php foreach ($attachments as $attachment): ?>
					<li>
						<span>
							<strong><?php p((string)($attachment['filename'] ?? 'Anhang')); ?></strong>
							<?php if (!empty($attachment['mimeType'])): ?>
								<br><small><?php p((string)$attachment['mimeType']); ?><?php if (!empty($attachment['size'])): ?> · <?php p(number_format((int)$attachment['size'] / 1024, 1, ',', '.')); ?> KB<?php endif; ?></small>
							<?php endif; ?>
						</span>
						<a href="<?php p((string)($attachment['downloadUrl'] ?? '#')); ?>"><?php p('Herunterladen'); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
	<?php if ($originalFileUrl !== ''): ?>
		<div class="team4all-mail-original__footer">
			<a href="<?php p($originalFileUrl); ?>"><?php p('Original-EML in Nextcloud öffnen'); ?></a>
		</div>
	<?php endif; ?>
</div>
