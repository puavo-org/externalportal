<?php

declare(strict_types=1);

namespace OCA\ExternalPortal\Service;

use OCA\ExternalPortal\AppInfo\Application;
use OCP\IAppConfig;
use OCP\INavigationManager;

/**
 * @psalm-type Shortcut = array{id: string, name: string, href: string, icon: string}
 *
 * The Nextcloud apps the admin has chosen to show as shortcuts in the widget.
 */
final class AppShortcuts {
	/** @psalm-suppress PossiblyUnusedMethod */
	public function __construct(
		private IAppConfig $appConfig,
		private INavigationManager $navigationManager,
	) {
	}

	/**
	 * The configured app ids, in display order.
	 *
	 * @return list<string>
	 */
	public function getIds(): array {
		if (!$this->appConfig->hasKey(Application::APP_ID, 'apps')) {
			// Before app shortcuts, only a Files shortcut could be enabled.
			$showFiles = $this->appConfig->getValueString(Application::APP_ID, 'showFiles', '');
			return $showFiles !== '' ? ['files'] : [];
		}
		return self::parseIds($this->appConfig->getValueString(Application::APP_ID, 'apps', '[]'));
	}

	/**
	 * The configured app ids that are in the current user's app menu, so the
	 * settings never show an id without a name.
	 *
	 * @return list<string>
	 */
	public function getAvailableIds(): array {
		$entries = $this->getAppEntries();
		return array_values(array_filter($this->getIds(), static fn (string $id): bool => isset($entries[$id])));
	}

	/**
	 * Stores the app ids and drops the old Files setting.
	 *
	 * @param list<string> $ids
	 * @psalm-suppress PossiblyUnusedMethod Called from ConfigController, which only routes reach
	 */
	public function setIds(array $ids): void {
		$this->appConfig->setValueString(Application::APP_ID, 'apps', json_encode($ids, JSON_THROW_ON_ERROR));
		$this->appConfig->deleteKey(Application::APP_ID, 'showFiles');
	}

	/**
	 * Parses a JSON list of app ids, ignoring anything that is not a string.
	 *
	 * @return list<string>
	 */
	public static function parseIds(string $json): array {
		$decoded = json_decode($json, true);
		if (!is_array($decoded)) {
			return [];
		}
		$ids = array_filter($decoded, static fn ($id): bool => is_string($id) && $id !== '');
		return array_values(array_unique($ids));
	}

	/**
	 * The configured apps that the current user can open, in display order.
	 *
	 * @return list<Shortcut>
	 * @psalm-suppress PossiblyUnusedMethod Called from ConfigController, which only routes reach
	 */
	public function getForCurrentUser(): array {
		$entries = $this->getAppEntries();
		$apps = [];
		foreach ($this->getIds() as $id) {
			if (isset($entries[$id])) {
				$apps[] = $entries[$id];
			}
		}
		return $apps;
	}

	/**
	 * All apps in the current user's app menu, sorted by name.
	 *
	 * @return list<Shortcut>
	 */
	public function getAvailable(): array {
		$apps = array_values($this->getAppEntries());
		usort(
			$apps,
			/**
			 * @param Shortcut $a
			 * @param Shortcut $b
			 */
			static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']),
		);
		return $apps;
	}

	/**
	 * The current user's app menu entries that belong to an app, keyed by id.
	 * Links from the External sites app have no app and are left out: the
	 * widget already shows them.
	 *
	 * @return array<string, Shortcut>
	 */
	private function getAppEntries(): array {
		$apps = [];
		/** @var mixed $entry */
		foreach ($this->navigationManager->getAll(INavigationManager::TYPE_APPS) as $entry) {
			if (!is_array($entry) || self::stringValue($entry, 'app') === '') {
				continue;
			}
			$id = self::stringValue($entry, 'id');
			if ($id === '') {
				continue;
			}
			$apps[$id] = [
				'id' => $id,
				'name' => self::stringValue($entry, 'name'),
				'href' => self::stringValue($entry, 'href'),
				'icon' => self::stringValue($entry, 'icon'),
			];
		}
		return $apps;
	}

	/**
	 * Reads a string from a navigation entry. Older Nextcloud versions do not
	 * declare the entry's shape.
	 */
	private static function stringValue(array $entry, string $key): string {
		return isset($entry[$key]) && is_string($entry[$key]) ? $entry[$key] : '';
	}
}
