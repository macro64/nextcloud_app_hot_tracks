<?php

declare(strict_types=1);

namespace OCA\HotTracks\Service;

use OCP\ICache;
use OCP\ICacheFactory;

/**
 * Persists OAuth CSRF state outside the PHP session so the callback still
 * works if the browser drops the Nextcloud session cookie on the way back
 * from Strava / the auth broker.
 */
class OAuthStateStore {
	private const TTL_SECONDS = 600;

	private ICache $cache;

	public function __construct(ICacheFactory $cacheFactory) {
		$this->cache = $cacheFactory->createDistributed('hot_tracks_oauth');
	}

	public function put(string $state, string $uid): void {
		$this->cache->set($state, $uid, self::TTL_SECONDS);
	}

	/**
	 * First call claims the state. A repeat within two minutes is a replay:
	 * the code was already exchanged, so the callback must not fail the page.
	 *
	 * @return array{uid: string, replay: bool}|null
	 */
	public function consume(string $state): ?array {
		$value = $this->cache->get($state);
		if (!is_string($value) || $value === '') {
			return null;
		}
		if (str_starts_with($value, 'done:')) {
			$uid = substr($value, 5);
			return $uid === '' ? null : ['uid' => $uid, 'replay' => true];
		}
		$this->cache->set($state, 'done:' . $value, 120);
		return ['uid' => $value, 'replay' => false];
	}
}
