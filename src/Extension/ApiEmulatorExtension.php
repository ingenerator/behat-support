<?php

namespace Ingenerator\BehatSupport\Extension;

use Behat\Behat\Context\ServiceContainer\ContextExtension;
use Behat\Testwork\EventDispatcher\ServiceContainer\EventDispatcherExtension;
use Behat\Testwork\ServiceContainer\Extension;
use Behat\Testwork\ServiceContainer\ExtensionManager;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorAwareContextInitialiser;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorClient;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorEventSubscriber;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpClient\HttpClient;

/**
 * @phpstan-type TApiEmulatorExtensionConfig array{
 *     base_url: string,
 *     healthcheck_wait_timeout_seconds: int,
 *     healthcheck_retry_interval_ms: int,
 * }
 */
class ApiEmulatorExtension implements Extension
{
    public const EMULATOR_HTTP_CLIENT_SERVICE_ID = 'api_emulator_client.http_client';
    public const EMULATOR_CLIENT_SERVICE_ID = 'api_emulator_client';

    public function getConfigKey(): string
    {
        return 'api_emulator';
    }

    public function configure(ArrayNodeDefinition $builder): void
    {
        $builder
            ->children()
            ->stringNode('base_url')
            ->defaultValue('http://api-emulator-http:9000')
            ->end()
            ->integerNode('healthcheck_wait_timeout_seconds')
            ->defaultValue(30)
            ->end()
            ->integerNode('healthcheck_retry_interval_ms')
            ->defaultValue(250)
            ->end();
    }

    public function initialize(ExtensionManager $extensionManager): void
    {
        // no-op
    }

    /**
     * @param TApiEmulatorExtensionConfig $config
     */
    public function load(ContainerBuilder $container, array $config): void
    {
        $this->loadEmulatorHttpClientService($container);
        $this->loadEmulatorClientService($container, $config);
        $this->loadContextInitializer($container);
        $this->loadEventListener($container, $config);
    }

    private function loadEmulatorHttpClientService(ContainerBuilder $container_builder): void
    {
        $definition = new Definition(HttpClient::class);
        $definition->setFactory(HttpClient::class.'::create');
        $container_builder->setDefinition(self::EMULATOR_HTTP_CLIENT_SERVICE_ID, $definition);
    }

    /**
     * @param TApiEmulatorExtensionConfig $config
     */
    private function loadEmulatorClientService(ContainerBuilder $container, array $config): void
    {
        $container->setDefinition(
            self::EMULATOR_CLIENT_SERVICE_ID,
            new Definition(
                ApiEmulatorClient::class,
                [
                    new Reference(self::EMULATOR_HTTP_CLIENT_SERVICE_ID),
                    $config['base_url'],
                ]
            )
        );
    }

    private function loadContextInitializer(ContainerBuilder $container): void
    {
        $definition = new Definition(
            ApiEmulatorAwareContextInitialiser::class,
            [new Reference(self::EMULATOR_CLIENT_SERVICE_ID)]
        );
        $definition->addTag(ContextExtension::INITIALIZER_TAG, ['priority' => 0]);
        $container->setDefinition('api_emulator.initializer', $definition);
    }

    /**
     * @param TApiEmulatorExtensionConfig $config
     */
    private function loadEventListener(ContainerBuilder $container, array $config): void
    {
        $definition = new Definition(
            ApiEmulatorEventSubscriber::class,
            [
                new Reference(self::EMULATOR_CLIENT_SERVICE_ID),
                $config['healthcheck_wait_timeout_seconds'],
                $config['healthcheck_retry_interval_ms'],
            ]
        );
        $definition->addTag(EventDispatcherExtension::SUBSCRIBER_TAG, ['priority' => 0]);
        $container->setDefinition('api_emulator.listener', $definition);
    }

    public function process(ContainerBuilder $container): void
    {
        // no-op
    }
}
