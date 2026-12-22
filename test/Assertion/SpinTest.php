<?php

namespace test\Ingenerator\BehatSupport\Assertion;

use Behat\Mink\Exception\UnsupportedDriverActionException;
use Exception;
use Ingenerator\BehatSupport\Assertion\Spin;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PHPUnit\TextUI\RuntimeException;
use Throwable;
use UnderflowException;

use function array_shift;
use function class_alias;
use function class_exists;
use function in_array;
use function microtime;

/**
 * @author    Andrew Coulton <andrew@ingenerator.com>
 */
class SpinTest extends TestCase
{
    public function testItReturnsInstanceFromStaticConstructor(): void
    {
        $this->assertInstanceOf(
            Spin::class,
            Spin::fn(function (): void { })
        );
    }

    public function testItReturnsResultOfSuccessfulAssertionWithoutRetry(): void
    {
        $ran_count = 0;
        $this->assertSame(
            5,
            Spin::fn(
                function () use (&$ran_count): int {
                    ++$ran_count;

                    return 5;
                }
            )->forAttempts(3),
            'Should return assertion result'
        );
        $this->assertSame(1, $ran_count, 'Should run once');
    }

    public function testItReturnsFinalResultIfAssertionFailsThenSucceeds(): void
    {
        $ran_count = 0;
        $this->assertSame(
            3,
            Spin::fn(
                function () use (&$ran_count): int {
                    ++$ran_count;
                    if ($ran_count === 3) {
                        return $ran_count;
                    }
                    throw new \RuntimeException('Failed attempt '.$ran_count);
                }
            )
                ->setDelayMs(0)
                ->forAttempts(5)
        );
    }

    public function testItBubblesExceptionAfterFinalRetry(): void
    {
        $ran_count = 0;
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed attempt 4');
        Spin::fn(
            function () use (&$ran_count): void {
                ++$ran_count;
                throw new \RuntimeException('Failed attempt '.$ran_count);
            }
        )
            ->setDelayMs(0)
            ->forAttempts(4);
    }

    public function testItDoesNotDelayAfterSuccessfulAssertion(): void
    {
        $spin = Spin::fn(fn (): string => 'ok')->setDelayMs(200);
        $this->assertRetryExecutionTimeBetweenMs($spin, 3, 0, 5);
    }

    public function testItHasDefaultDelayBetweenRetriesIfNotCustomised(): void
    {
        Spin::$default_delay_ms = 10;
        $ran_count = 0;
        $spin = Spin::fn(
            function () use (&$ran_count): void {
                ++$ran_count;
                if ($ran_count <= 2) {
                    throw new \RuntimeException('fail');
                }
            }
        );

        $this->assertRetryExecutionTimeBetweenMs($spin, 3, 20, 30);
    }

    public function testItUsesCustomDelayBetweenRetriesIfSet(): void
    {
        Spin::$default_delay_ms = 300;
        $ran_count = 0;
        $spin = Spin::fn(
            function () use (&$ran_count): void {
                ++$ran_count;
                if ($ran_count <= 2) {
                    throw new \RuntimeException('fail');
                }
            }
        )->setDelayMs(5);

        $this->assertRetryExecutionTimeBetweenMs($spin, 3, 10, 15);
    }

    public function testItCanRunForNumberOfSecondsInsteadOfNumberOfRetries(): void
    {
        $ran_count = 0;
        try {
            Spin::fn(
                function () use (&$ran_count): void {
                    ++$ran_count;
                    throw new \RuntimeException('Attempt '.$ran_count);
                }
            )
                ->setDelayMs(200)
                ->forSeconds(1);

            $this->fail('Should be failing assertion');
        } catch (\RuntimeException) { // no action
        }
        $this->assertLessThanOrEqual(5, $ran_count, 'Max 5 runs in 1 second');
        $this->assertGreaterThanOrEqual(4, $ran_count, 'Should fit at least 4 runs in 1 second');
    }

    public function testItBubblesUnsupportedDriverActionImmediately(): void
    {
        $ran_count = 0;
        $this->expectException(UnsupportedDriverActionException::class);
        $this->expectExceptionMessage('Attempt 1');
        Spin::fn(
            function () use (&$ran_count): void {
                ++$ran_count;
                throw new UnsupportedDriverActionException('Attempt '.$ran_count);
            }
        )
            ->setDelayMs(0)
            ->forAttempts(3);
    }

    /**
     * @return list<array{array{callableResults: list<mixed>, retry: list<string>, forAttempts: int}, string>
     */
    public static function provider_custom_exception_filter(): array
    {
        return [
            [
                // Still throws after the allowed number of times regardless of the retry decider
                [
                    'callableResults' => [
                        new RuntimeException('Expected (1)'),
                        new RuntimeException('Expected (2)'),
                    ],
                    'retry' => ['Expected (1)', 'Expected (2)'],
                    'forAttempts' => 2,
                ],
                'Expected (2)',
            ],
            [
                // Throws if an exception is not retryable
                [
                    'callableResults' => [
                        new RuntimeException('Expected (1)'),
                        new RuntimeException('Expected (2)'),
                        new RuntimeException('Unexpected (3)'),
                        'OK',
                    ],
                    'retry' => ['Expected (1)', 'Expected (2)'],
                    'forAttempts' => 4,
                ],
                'Unexpected (3)',
            ],
            [
                // Succeeds if all exceptions are expected
                [
                    'callableResults' => [
                        new RuntimeException('Expected (1)'),
                        new RuntimeException('Expected (2)'),
                        new RuntimeException('Expected (3)'),
                        'OK',
                    ],
                    'retry' => ['Expected (1)', 'Expected (2)', 'Expected (3)'],
                    'forAttempts' => 4,
                ],
                null,
            ],
        ];
    }

    /**
     * @param array{callableResults: list<mixed>, retry: list<string>, forAttempts: int} $setup
     */
    #[DataProvider('provider_custom_exception_filter')]
    public function testItSupportsCustomExceptionFilter(array $setup, ?string $expect_throw): void
    {
        $callableResults = $setup['callableResults'];
        $spin = Spin::fn(
            function () use (&$callableResults) {
                if (empty($callableResults)) {
                    throw new UnderflowException('No behaviour defined for this callable execution');
                }
                $next = array_shift($callableResults);
                if ($next instanceof Exception) {
                    throw $next;
                }

                return $next;
            }
        )
            ->setDelayMs(0)
            ->setExceptionFilter(fn (Throwable $e): bool => in_array($e->getMessage(), $setup['retry']));

        try {
            $result = $spin->forAttempts($setup['forAttempts']);
            $this->assertSame('OK', $result);
        } catch (Exception$e) {
            $this->assertSame($expect_throw, $e->getMessage(), 'Expect correct exception');
        }
    }

    protected function assertRetryExecutionTimeBetweenMs(Spin $spin, int $retry_count, int $min, int $max): void
    {
        $start = microtime(true);
        $spin->forAttempts($retry_count);
        $end = microtime(true);
        $ran_ms = 1000 * ($end - $start);
        $this->assertGreaterThanOrEqual($min, $ran_ms, 'Should be at least '.$min.'ms to run');
        $this->assertLessThan($max, $ran_ms, 'Should run in less than '.$max.'ms');
    }
}

if (!class_exists(UnsupportedDriverActionException::class)) {
    class FakeException extends \RuntimeException
    {
    }

    class_alias(FakeException::class, UnsupportedDriverActionException::class);
}

class StubUnsupportedDriverActionException extends UnsupportedDriverActionException
{
    public function __construct($msg)
    {
        $this->message = $msg;
    }
}
