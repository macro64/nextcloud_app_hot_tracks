<?php
/** @var array $_ */
/** @var \OCP\IL10N $l */
$proxyConfigured = !empty($_['secretSet']) && $_['authServiceUrl'] !== '';
?>
<div class="section" id="hot-tracks-admin">
	<h2><?php p($l->t('Hot Tracks')); ?></h2>
	<?php if (!empty($_['error'])): ?>
		<p class="hot-tracks-admin-banner hot-tracks-admin-banner--error"><strong><?php p($_['error']); ?></strong></p>
	<?php endif; ?>
	<?php if (!empty($_['notice'])): ?>
		<p class="hot-tracks-admin-banner"><?php p($_['notice']); ?></p>
	<?php endif; ?>

	<style>
		#hot-tracks-admin { max-width: 42rem; }
		.hot-tracks-admin-banner { margin: 0 0 1rem; padding: 0.65rem 0.8rem; border-radius: 8px; background: var(--color-background-hover); }
		.hot-tracks-admin-banner--error { background: var(--color-error, #ffe8e8); }
		.hot-tracks-admin-status { margin: 0 0 1.25rem; }
		.hot-tracks-admin-lead { margin: 0.35rem 0 1rem; max-width: 36rem; line-height: 1.45; }
		.hot-tracks-admin-copyrow { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; margin-top: 0.35rem; }
		.hot-tracks-admin-copyrow code,
		.hot-tracks-admin-copyrow input[readonly] {
			flex: 1 1 16rem;
			min-width: 0;
			padding: 0.35rem 0.55rem;
			background: var(--color-background-dark, #eee);
			border: 1px solid var(--color-border, transparent);
			border-radius: 6px;
			font: inherit;
			font-family: var(--font-face-monospace, monospace);
			font-size: 0.85rem;
		}
		.hot-tracks-admin-hint { margin: 0.35rem 0 1rem; color: var(--color-text-maxcontrast); line-height: 1.45; font-size: 0.9rem; }
		.hot-tracks-admin-note { margin: 0 0 1.25rem; padding: 0.75rem 0.9rem; border: 1px solid var(--color-border); border-radius: 8px; background: var(--color-background-hover); line-height: 1.45; }
		.hot-tracks-admin-note strong { display: block; margin-bottom: 0.2rem; }
		.hot-tracks-admin-secondary { margin-top: 1.5rem; }
		.hot-tracks-admin-step { margin: 0 0 0.35rem; font-size: 1.05rem; }
		.hot-tracks-admin-fields { margin: 0.75rem 0 1rem; padding: 0; list-style: none; }
		.hot-tracks-admin-fields > li { margin: 0 0 0.95rem; }
		.hot-tracks-admin-kicker { display: block; font-weight: 600; }
		.hot-tracks-admin-link { display: inline-block; margin: 0.35rem 0 0.25rem; }
	</style>

	<aside class="hot-tracks-admin-note" role="note">
		<strong><?php p($l->t('Hint')); ?></strong>
		<?php p($l->t('One Strava API application serves this server. Each person connects under Personal settings → Hot Tracks.')); ?>
	</aside>

	<?php if (!empty($_['stravaReady'])): ?>
		<p class="hot-tracks-admin-status">
			<?php p($l->t('Strava API application is saved. Each person connects under Personal settings → Hot Tracks.')); ?>
		</p>
	<?php elseif ($proxyConfigured): ?>
		<p class="hot-tracks-admin-status">
			<?php p($l->t('Shared login is on. People can connect without their own Strava API app.')); ?>
		</p>
	<?php endif; ?>

	<h3 class="hot-tracks-admin-step"><?php p($l->t('1. Create the application at Strava')); ?></h3>
	<p class="hot-tracks-admin-lead">
		<?php p($l->t('A paid Strava subscription is required. Open the Strava page and copy the values below into the form, in this order.')); ?>
	</p>
	<p>
		<a class="button primary hot-tracks-admin-link" href="https://www.strava.com/settings/api" target="_blank" rel="noopener noreferrer"><?php p($l->t('Open Strava API settings')); ?></a>
	</p>

	<ol class="hot-tracks-admin-fields">
		<li>
			<span class="hot-tracks-admin-kicker"><?php p($l->t('Application name')); ?></span>
			<span class="hot-tracks-admin-copyrow">
				<input id="hot-tracks-app-name" type="text" readonly value="Hot Tracks">
				<button type="button" class="button hot-tracks-admin-copy" data-copy-target="hot-tracks-app-name"><?php p($l->t('Copy')); ?></button>
			</span>
			<p class="hot-tracks-admin-hint"><?php p($l->t('People see this name when they authorize.')); ?></p>
		</li>
		<li>
			<span class="hot-tracks-admin-kicker"><?php p($l->t('Category')); ?></span>
			<p class="hot-tracks-admin-hint"><?php p($l->t('Leave the default, Other.')); ?></p>
		</li>
		<li>
			<span class="hot-tracks-admin-kicker"><?php p($l->t('Club')); ?></span>
			<p class="hot-tracks-admin-hint"><?php p($l->t('Leave [None].')); ?></p>
		</li>
		<li>
			<span class="hot-tracks-admin-kicker"><?php p($l->t('Website')); ?></span>
			<span class="hot-tracks-admin-copyrow">
				<input id="hot-tracks-website" type="text" readonly value="<?php p($_['websiteUrl']); ?>">
				<button type="button" class="button hot-tracks-admin-copy" data-copy-target="hot-tracks-website"><?php p($l->t('Copy')); ?></button>
			</span>
			<p class="hot-tracks-admin-hint"><?php p($l->t('This Nextcloud address, including https://.')); ?></p>
		</li>
		<li>
			<span class="hot-tracks-admin-kicker"><?php p($l->t('Application description')); ?></span>
			<span class="hot-tracks-admin-copyrow">
				<input id="hot-tracks-app-description" type="text" readonly value="<?php p($l->t('Sync Strava activities into this Nextcloud.')); ?>">
				<button type="button" class="button hot-tracks-admin-copy" data-copy-target="hot-tracks-app-description"><?php p($l->t('Copy')); ?></button>
			</span>
		</li>
		<li>
			<span class="hot-tracks-admin-kicker"><?php p($l->t('Authorization callback domain')); ?></span>
			<span class="hot-tracks-admin-copyrow">
				<input id="hot-tracks-callback-domain" type="text" readonly value="<?php p($_['callbackDomain']); ?>">
				<button type="button" class="button hot-tracks-admin-copy" data-copy-target="hot-tracks-callback-domain"><?php p($l->t('Copy')); ?></button>
			</span>
		</li>
	</ol>
	<p class="hot-tracks-admin-hint">
		<?php p($l->t('Tick the box for Strava\'s API agreement, then press Create.')); ?>
	</p>

	<h3 class="hot-tracks-admin-step"><?php p($l->t('2. Paste the keys Strava shows')); ?></h3>
	<p class="hot-tracks-admin-lead">
		<?php p($l->t('The same page then shows a numeric Client ID and a Client Secret. Paste both here. The access token on that page stays unused.')); ?>
	</p>
	<form method="post" action="<?php p($_['saveStravaUrl']); ?>">
		<input type="hidden" name="requesttoken" value="<?php p($_['requesttoken']); ?>">
		<p>
			<label for="hot-tracks-strava-client-id"><?php p($l->t('Client ID')); ?></label><br>
			<input id="hot-tracks-strava-client-id" name="stravaClientId" type="text" inputmode="numeric" pattern="[0-9]*" value="<?php p($_['stravaClientId']); ?>" autocomplete="off" required style="width: min(100%, 16rem);">
		</p>
		<p>
			<label for="hot-tracks-strava-client-secret"><?php p($l->t('Client secret')); ?></label><br>
			<input id="hot-tracks-strava-client-secret" name="stravaClientSecret" type="password" value="" autocomplete="new-password" placeholder="<?php p(!empty($_['stravaSecretSet']) ? $l->t('Set — leave empty to keep it') : $l->t('Paste the Client Secret from Strava')); ?>" style="width: min(100%, 24rem);">
		</p>
		<button type="submit" class="primary"><?php p($l->t('Save Strava API keys')); ?></button>
	</form>

	<details class="hot-tracks-admin-secondary"<?php if ($proxyConfigured): ?> open<?php endif; ?>>
		<summary style="cursor: pointer;"><?php p($l->t('Auth proxy instead of your own API application')); ?></summary>
		<p class="hot-tracks-admin-hint" style="margin-top: 0.75rem;">
			<?php p($l->t('Use this when a login service already holds the Strava API application.')); ?>
		</p>
		<form method="post" action="<?php p($_['saveUrl']); ?>">
			<input type="hidden" name="requesttoken" value="<?php p($_['requesttoken']); ?>">
			<p>
				<label for="hot-tracks-auth-url"><?php p($l->t('Login service URL')); ?></label><br>
				<input id="hot-tracks-auth-url" name="authServiceUrl" type="url" value="<?php p($_['authServiceUrl']); ?>" placeholder="https://…" style="width: min(100%, 36rem);" autocomplete="off">
			</p>
			<p>
				<label for="hot-tracks-client-id"><?php p($l->t('Client ID')); ?></label><br>
				<input id="hot-tracks-client-id" name="authClientId" type="text" value="<?php p($_['authClientId']); ?>" autocomplete="off" style="width: min(100%, 24rem);">
			</p>
			<p>
				<label for="hot-tracks-client-secret"><?php p($l->t('Client secret')); ?></label><br>
				<input id="hot-tracks-client-secret" name="authClientSecret" type="password" value="" autocomplete="new-password" placeholder="<?php p(!empty($_['secretSet']) ? $l->t('Set — leave empty to keep it') : $l->t('From your login service')); ?>" style="width: min(100%, 24rem);">
			</p>
			<button type="submit"><?php p($l->t('Save shared login')); ?></button>
		</form>
		<p style="margin-top: 1rem;">
			<label for="hot-tracks-redirect"><?php p($l->t('Full callback address for the login service')); ?></label>
			<span class="hot-tracks-admin-copyrow">
				<input id="hot-tracks-redirect" type="text" readonly value="<?php p($_['redirectUri']); ?>">
				<button type="button" class="button hot-tracks-admin-copy" data-copy-target="hot-tracks-redirect"><?php p($l->t('Copy')); ?></button>
			</span>
		</p>
	</details>
</div>
<script nonce="<?php p($_['cspNonce'] ?? ''); ?>">
(function () {
	var copied = <?php echo json_encode($l->t('Copied')); ?>;
	var copyLabel = <?php echo json_encode($l->t('Copy')); ?>;

	document.querySelectorAll('.hot-tracks-admin-copy').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var input = document.getElementById(btn.getAttribute('data-copy-target'));
			if (!input || !navigator.clipboard) return;
			navigator.clipboard.writeText(input.value).then(function () {
				btn.textContent = copied;
				window.setTimeout(function () { btn.textContent = copyLabel; }, 1500);
			});
		});
	});
})();
</script>
