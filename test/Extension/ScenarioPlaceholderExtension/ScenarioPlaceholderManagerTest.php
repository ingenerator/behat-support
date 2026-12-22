<?php

namespace test\Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension;

use Behat\Behat\EventDispatcher\Event\ScenarioTested;
use DateTimeImmutable;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\ConflictingPlaceholderDefinitionException;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\ScenarioPlaceholderManager;
use Ingenerator\BehatSupport\Extension\ScenarioPlaceholderExtension\UndefinedScenarioPlaceholderException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

use function strrev;

class ScenarioPlaceholderManagerTest extends TestCase
{
    public function testItIsInitialisable(): void
    {
        $this->assertInstanceOf(ScenarioPlaceholderManager::class, $this->newSubject());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provider_dates(): array
    {
        return [
            'tomorrow' => ['Y-m-(d+1)', new DateTimeImmutable('tomorrow')->format('Y-m-d')],
            'next year' => ['(Y+1)-03-02', (date('Y') + 1).'-03-02'],
            'custom format' => ['(Y+1)-03-02 as j M y', '2 Mar '.(date('y') + 1)],
        ];
    }

    #[DataProvider('provider_dates')]
    public function testItCanTransformDateParamsOutOfTheBox(string $arg, string $expect): void
    {
        $this->assertSame($expect, $this->newSubject()->transform('date', $arg));
    }

    public function testItCanTransformRegisteredLookups(): void
    {
        $subject = $this->newSubject();
        $subject->registerLookup('customer_id', 'Brian Jones', '921');
        $this->assertSame('921', $subject->transform('customer_id', 'Brian Jones'));
    }

    public function testItThrowsIfLookupValueNotRegistered(): void
    {
        $subject = $this->newSubject();
        $subject->registerLookup('customer_id', 'Bill Graham', '912');
        $this->expectException(UndefinedScenarioPlaceholderException::class);
        $this->expectExceptionMessage('"Brian Jones" is not registered in the "customer_id" placeholder lookup table');
        $subject->transform('customer_id', 'Brian Jones');
    }

    public function testItThrowsIfPlaceholderTypeNotRegistered(): void
    {
        $subject = $this->newSubject();
        $subject->registerLookup('customer_id', 'John G', '923');
        $this->expectException(UndefinedScenarioPlaceholderException::class);
        $this->expectExceptionMessage('"junk" is not a defined scenario placeholder type');
        $subject->transform('junk', 'whatever');
    }

    #[TestWith(['customer_id', 'Bill K', '024'])]
    #[TestWith(['reverse', 'James', 'semaJ'])]
    public function testRegisteredTransformsAreResetAfterEachScenario($type, $arg, $expect_first_time): void
    {
        $events = ScenarioPlaceholderManager::getSubscribedEvents();
        $method = $events[ScenarioTested::AFTER][0];
        $subject = $this->newSubject();
        $subject->registerLookup('customer_id', 'Bill K', '024');
        $subject->registerCallback('reverse', strrev(...));

        $this->assertSame($expect_first_time, $subject->transform($type, $arg), 'Works before reset');
        $subject->{$method}();

        $this->expectException(UndefinedScenarioPlaceholderException::class);
        $subject->transform($type, $arg);
    }

    public function testItCanTransformWithRegisteredCallbacks(): void
    {
        $subject = $this->newSubject();
        $subject->registerCallback('reverse', fn ($arg): string => strrev($arg));
        $this->assertSame('nairb', $subject->transform('reverse', 'brian'));
    }

    public function testBuiltinTransformsWorkAfterReset(): void
    {
        $subject = $this->newSubject();
        $before = $subject->transform('date', 'Y-(m-2)-03');
        $subject->reset();
        $this->assertSame($before, $subject->transform('date', 'Y-(m-2)-03'));
    }

    public function testCannotRegisterLookupThatConflictsWithCallbacks(): void
    {
        $subject = $this->newSubject();
        $subject->registerCallback('customer', fn ($arg) => $arg);
        $this->expectException(ConflictingPlaceholderDefinitionException::class);
        $subject->registerLookup('customer', 'Brian', '123');
    }

    public function testCannotRegisterCallbackThatConflictsWithLookup(): void
    {
        $subject = $this->newSubject();
        $subject->registerLookup('customer', 'Brian', '123');
        $this->expectException(ConflictingPlaceholderDefinitionException::class);
        $subject->registerCallback('customer', fn ($arg) => $arg);
    }

    private function newSubject(): ScenarioPlaceholderManager
    {
        return new ScenarioPlaceholderManager();
    }
}
