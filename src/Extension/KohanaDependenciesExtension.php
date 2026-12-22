<?php

/**
 * @author    Andrew Coulton <andrew@ingenerator.com>
 */

namespace Ingenerator\BehatSupport\Extension;

use Behat\Behat\Context\ServiceContainer\ContextExtension;
use Behat\Testwork\ServiceContainer\Extension;
use Behat\Testwork\ServiceContainer\ExtensionManager;
use Dependencies;
use Ingenerator\BehatSupport\Extension\KohanaDependenciesExtension\KohanaDependenciesInitialiser;
use RuntimeException;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

use function class_exists;

class KohanaDependenciesExtension implements Extension
{
    public function configure(ArrayNodeDefinition $builder): void
    {
        // No configuration
    }

    public function getConfigKey(): string
    {
        return 'kohana_dependencies';
    }

    public function initialize(ExtensionManager $extensionManager): void
    {
        // No-op (this could be a place to warn if the bootstrapping extension isn't loaded)
    }

    public function load(ContainerBuilder $container, array $config): void
    {
        if (!class_exists('\Dependencies')) {
            throw new RuntimeException('No `\Dependencies` class found : is Kohana bootstrapped?');
        }
        $container->set('kohana.dependencies', Dependencies::instance());

        $this->loadInitialiser($container);
    }

    protected function loadInitialiser(ContainerBuilder $container): void
    {
        $definition = new Definition(KohanaDependenciesInitialiser::class, [new Reference('kohana.dependencies')]);
        $definition->addTag(ContextExtension::INITIALIZER_TAG, ['priority' => 0]);
        $container->setDefinition('kohana_dependencies.initializer', $definition);
    }

    public function process(ContainerBuilder $container): void
    {
        // No-op
    }
}
