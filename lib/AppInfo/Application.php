<?php

declare(strict_types=1);

namespace OCA\ExternalPortal\AppInfo;

use OCA\ExternalPortal\Dashboard\ExternalPortalWidget;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

final class Application extends App implements IBootstrap {
	public const APP_ID = 'externalportal';

	/** @psalm-suppress PossiblyUnusedMethod */
	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	#[\Override]
	public function register(IRegistrationContext $context): void {
		$context->registerDashboardWidget(ExternalPortalWidget::class);
	}

	#[\Override]
	public function boot(IBootContext $context): void {
	}
}
