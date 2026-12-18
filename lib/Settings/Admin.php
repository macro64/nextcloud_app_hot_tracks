<?php

declare(strict_types=1);

namespace OCA\HotTracks\Settings;

use OCA\HotTracks\AppInfo\Application;
use OCA\HotTracks\Service\AppConfig;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\ISession;
use OCP\IURLGenerator;
use OCP\Settings\ISettings;

class Admin implements ISettings {
	public function __construct(
		private AppConfig $appConfig,
		private ISession $session,
		private IURLGenerator $urlGenerator,
	) {
	}

	public function getForm(): TemplateResponse {
		$error = $this->session->get('hot_tracks_admin_error');
		$notice = $this->session->get('hot_tracks_admin_notice');
		$this->session->remove('hot_tracks_admin_error');
		$this->session->remove('hot_tracks_admin_notice');

		$redirectUri = $this->appConfig->redirectUri();
		$host = parse_url($redirectUri, PHP_URL_HOST);

		return new TemplateResponse(Application::APP_ID, 'admin', [
			'authServiceUrl' => $this->appConfig->authServiceUrl(),
			'authClientId' => $this->appConfig->clientId(),
			'secretSet' => $this->appConfig->clientSecret() !== '',
			'redirectUri' => $redirectUri,
			'callbackDomain' => is_string($host) ? $host : '',
			'websiteUrl' => rtrim($this->urlGenerator->getBaseUrl(), '/'),
			'stravaClientId' => $this->appConfig->stravaClientId(),
			'stravaSecretSet' => $this->appConfig->stravaClientSecret() !== '',
			'stravaReady' => $this->appConfig->hasDirectStrava(),
			'saveUrl' => $this->urlGenerator->linkToRoute('hot_tracks.admin.save'),
			'saveStravaUrl' => $this->urlGenerator->linkToRoute('hot_tracks.admin.saveStrava'),
			'error' => is_string($error) ? $error : '',
			'notice' => is_string($notice) ? $notice : '',
		], '');
	}

	public function getSection(): string {
		return 'hot_tracks';
	}

	public function getPriority(): int {
		return 50;
	}
}
