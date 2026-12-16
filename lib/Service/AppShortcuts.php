<?php

declare(strict_types=1);

namespace OCA\ExternalPortal\Service;

use OCA\ExternalPortal\AppInfo\Application;
use OCP\IAppConfig;
use OCP\INavigationManager;

/**
 * The Nextcloud apps the admin has chosen to show as shortcuts in the widget.
 */
class AppShortcuts {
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
			// Before 3.1.0 only a Files shortcut could be enabled.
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
	 * @return list<array{id: string, name: string, href: string, icon: string}>
	 */
	public function getForCurrentUser(): array {
		$entries = $this->getAppEntries();
		$apps = [];
		foreach ($this->getIds() as $id) {
			if (isset($entries[$id])) {
				$apps[] = self::toShortcut($entries[$id]);
			}
		}
		return $apps;
	}

	/**
	 * All apps in the current user's app menu, sorted by name.
	 *
	 * @return list<array{id: string, name: string, href: string, icon: string}>
	 */
	public function getAvailable(): array {
		$apps = array_map(
			self::toShortcut(...),
			array_values($this->getAppEntries()),
		);
		usort($apps, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));
		return $apps;
	}

	/**
	 * The current user's app menu entries that belong to an app, keyed by id.
	 * Links from the External sites app have no app and are left out: the
	 * widget already shows them.
	 *
	 * @return array<string, array{id: string, name: string, href: string, icon: string, app?: string, ...}>
	 */
	private function getAppEntries(): array {
		return array_filter(
			$this->navigationManager->getAll(INavigationManager::TYPE_APPS),
			static fn (array $entry): bool => ($entry['app'] ?? '') !== '',
		);
	}

	/**
	 * @param array{id: string, name: string, href: string, icon: string, ...} $entry
	 * @return array{id: string, name: string, href: string, icon: string}
	 */
	private static function toShortcut(array $entry): array {
		return [
			'id' => $entry['id'],
			'name' => $entry['name'],
			'href' => $entry['href'],
			'icon' => $entry['icon'],
		];
	}
}
