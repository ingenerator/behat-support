<?php

namespace test\Ingenerator\BehatSupport\Extension\ApiEmulatorExtension;

use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorAwareContext;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorClient;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorScenarioPlaceholderContext;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\ScenarioPlaceholderAwareContext;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\ScenarioPlaceholderManager;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\UndefinedScenarioPlaceholderException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

class ApiEmulatorScenarioPlaceholderContextTest extends TestCase
{
    public function testItIsScenarioPlaceholderAndApiEmulatorAware(): void
    {
        $subject = $this->newSubject();
        $this->assertInstanceOf(ScenarioPlaceholderAwareContext::class, $subject);
        $this->assertInstanceOf(ApiEmulatorAwareContext::class, $subject);
    }

    #[TestWith(['api_emulator', 'base_url', 'http://my-emulator.url.test:9000'])]
    #[TestWith(['api_emulator', 'base_ping_url', 'http://my-emulator.url.test:9000/ping-200'])]
    public function testItRegistersExpectedPlaceholders($type, $arg, $expect): void
    {
        $subject = $this->newSubject();
        $subject->setApiEmulator($this->stubEmulatorClientWithBaseUrl('http://my-emulator.url.test:9000'));

        $manager = new ScenarioPlaceholderManager();
        $subject->setScenarioPlaceholders($manager);

        $this->assertSame($expect, $manager->transform($type, $arg));
    }

    public function testItsPlaceholderThrowsOnUnexpectedArg(): void
    {
        $subject = $this->newSubject();
        $manager = new ScenarioPlaceholderManager();
        $subject->setScenarioPlaceholders($manager);

        $this->expectException(UndefinedScenarioPlaceholderException::class);
        $this->expectExceptionMessage('foobar');
        $manager->transform('api_emulator', 'foobar');
    }

    public function testUsersCanCustomiseThePlaceholderType(): void
    {
        $subject = new ApiEmulatorScenarioPlaceholderContext('my_random_type');
        $subject->setApiEmulator($this->stubEmulatorClientWithBaseUrl('http://my-emulator.url.test:9000'));

        $manager = new ScenarioPlaceholderManager();
        $subject->setScenarioPlaceholders($manager);

        $this->assertSame(
            'http://my-emulator.url.test:9000',
            $manager->transform('my_random_type', 'base_url')
        );
    }

    private function newSubject(): ApiEmulatorScenarioPlaceholderContext
    {
        return new ApiEmulatorScenarioPlaceholderContext();
    }

    private function stubEmulatorClientWithBaseUrl(string $base_url): ApiEmulatorClient
    {
        return new ApiEmulatorClient(new MockHttpClient(), $base_url);
    }
}
