<?php

declare(strict_types=1);

namespace OCA\ExternalPortal\Settings;

use OCA\ExternalPortal\AppInfo\Application;
use OCA\ExternalPortal\Service\AppShortcuts;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IAppConfig;
use OCP\Settings\ISettings;

/** @psalm-suppress UnusedClass */
final class Admin implements ISettings {
	public function __construct(
		private IAppConfig $appConfig,
		private IInitialState $initialStateService,
		private AppShortcuts $appShortcuts,
	) {
	}

	#[\Override]
	public function getForm(): TemplateResponse {
		$adminConfig = [
			'widgetTitle' => $this->appConfig->getValueString(Application::APP_ID, 'widgetTitle', ''),
			'extraWide' => $this->appConfig->getValueString(Application::APP_ID, 'extraWide', ''),
			'iconSize' => $this->appConfig->getValueString(Application::APP_ID, 'iconSize', 'medium'),
			'apps' => $this->appShortcuts->getAvailableIds(),
			'iconColorMode' => $this->appConfig->getValueString(Application::APP_ID, 'iconColorMode', 'DEFAULT'),
			'customIconColor' => $this->appConfig->getValueString(Application::APP_ID, 'customIconColor', ''),
		];
		$this->initialStateService->provideInitialState('admin-config', $adminConfig);
		$this->initialStateService->provideInitialState('available-apps', $this->appShortcuts->getAvailable());
		return new TemplateResponse(Application::APP_ID, 'adminSettings');
	}

	#[\Override]
	public function getSection(): string {
		return 'externalportal';
	}

	#[\Override]
	public function getPriority(): int {
		return 10;
	}
}
