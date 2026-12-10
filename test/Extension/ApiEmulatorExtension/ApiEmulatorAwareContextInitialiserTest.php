<?php

namespace test\Ingenerator\BehatSupport\Extension\ApiEmulatorExtension;

use Behat\Behat\Context\Context;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorAwareContext;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorAwareContextInitialiser;
use Ingenerator\BehatSupport\Extension\ApiEmulatorExtension\ApiEmulatorClient;
use PHPUnit\Framework\TestCase;

class ApiEmulatorAwareContextInitialiserTest extends TestCase
{
    private ApiEmulatorClient $emulator_client;

    public function testItIsInitialisable(): void
    {
        $this->assertInstanceOf(ApiEmulatorAwareContextInitialiser::class, $this->newSubject());
    }

    public function testItDoesNothingWithArbitraryContexts(): void
    {
        $this->newSubject()->initializeContext(
            new class implements Context {
            }
        );
        $this->addToAssertionCount(1);
    }

    public function testItAssignsPlaceholderManagerToContextsThatWantIt(): void
    {
        $context = new readonly class implements Context, ApiEmulatorAwareContext {
            public ApiEmulatorClient $client;

            public function setApiEmulator(ApiEmulatorClient $client): void
            {
                $this->client = $client;
            }
        };

        $this->newSubject()->initializeContext($context);

        $this->assertSame($this->emulator_client, $context->client);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->emulator_client = new class extends ApiEmulatorClient {
            public function __construct()
            {
            }
        };
    }

    private function newSubject(): ApiEmulatorAwareContextInitialiser
    {
        return new ApiEmulatorAwareContextInitialiser(
            $this->emulator_client
        );
    }
}
