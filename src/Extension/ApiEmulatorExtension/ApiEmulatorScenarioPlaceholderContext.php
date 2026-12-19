<?php

namespace Ingenerator\BehatSupport\Extension\ApiEmulatorExtension;

use Behat\Behat\Context\Context;
use Behat\Testwork\Deprecation\DeprecationCollector;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\ScenarioPlaceholderAwareContext;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\ScenarioPlaceholderManager;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\UndefinedScenarioPlaceholderException;

/**
 * @deprecated 1.0.0 This class will be removed in ingenerator/behat-support 2.0
 */
class ApiEmulatorScenarioPlaceholderContext implements Context, ScenarioPlaceholderAwareContext, ApiEmulatorAwareContext
{
    private readonly ApiEmulatorClient $emulator;

    public function __construct(
        private readonly string $placeholder_type_name = 'api_emulator',
    ) {
        // The only placeholders that are provided relate to absolute URLs, because the base_url (host and port) cannot
        // be hardcoded in feature files. This will not be needed in 2.0, because assertions will all move to compare
        // only the path and query string.
        DeprecationCollector::trigger(
            'ApiEmulatorScenarioPlaceholderContext is deprecated and will be removed in ingenerator/behat-support 2.0',
        );
    }

    public function setApiEmulator(ApiEmulatorClient $client): void
    {
        $this->emulator = $client;
    }

    public function setScenarioPlaceholders(ScenarioPlaceholderManager $manager): void
    {
        $manager->registerCallback(
            $this->placeholder_type_name,
            fn ($arg) => match ($arg) {
                'base_url' => $this->emulator->base_url,
                'base_ping_url' => $this->emulator->base_url.'/ping-200',
                default => throw new UndefinedScenarioPlaceholderException(
                    sprintf(
                        'The `%s` placeholder type does not support an argument of "%s"',
                        $this->placeholder_type_name,
                        $arg
                    )
                ),
            }
        );
    }
}
