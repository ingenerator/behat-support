<?php

/**
 * @author    Andrew Coulton <andrew@ingenerator.com>
 */

namespace Ingenerator\BehatSupport\Assertion;

use Behat\Mink\Exception\UnsupportedDriverActionException;
use Exception;

use function call_user_func;
use function microtime;
use function usleep;

/**
 * Runs a callable assertion, waiting and retrying if required, and returns the result or throws
 * an exception.
 *
 *    Spin::fn(function () { $this->assertSomething('happened'); })
 *      ->setDelayMs(150) // or defaults to Spin::$default_delay_ms
 *      ->forRetries(5)   // retry up to 5 times
 *
 *    // or
 *
 *    Spin::fn(function () { $this->assertSomething('happened'); })
 *      ->setDelayMs(150)   // or defaults to Spin::$default_delay_ms
 *      ->forSeconds(1.5)   // retry for up to 1.5 seconds
 *
 * Optionally, pass a custom function to allow you to retry some exceptions but not others. In this example the
 * exception will be rethrown immediately without retrying unless the message is "Please wait".
 *
 *    Spin::fn(fn() => callMyApi())
 *      ->setExceptionFilter(fn(Exception $e) => $e->getMessage() === "Please wait")
 *      ->forSeconds(10);
 */
class Spin
{
    /**
     * @var int
     */
    public static $default_delay_ms = 100;

    /**
     * @var callable
     */
    protected $assertion;

    /**
     * @var int
     */
    protected $delay_ms;

    /**
     * @var callable
     */
    protected $exception_filter;

    /**
     * @param callable $assertion
     *
     * @see Spin::fn
     */
    protected function __construct($assertion)
    {
        $this->assertion = $assertion;
        $this->delay_ms = static::$default_delay_ms;
    }

    /**
     * @param callable $assertion
     *
     * @return Spin
     */
    public static function fn($assertion): static
    {
        return new static($assertion);
    }

    /**
     * Run the assertion up to $retry_count times and return the result.
     *
     * @param int $retry_count
     */
    public function forAttempts($retry_count): mixed
    {
        return $this->retryAssertionWhile(
            function () use (&$retries, $retry_count): bool {
                ++$retries;

                return $retries < $retry_count;
            }
        );
    }

    /**
     * Run the assertion while the callback returns true.
     *
     * @param callable $should_retry
     *
     * @throws UnsupportedDriverActionException
     * @throws Exception
     */
    protected function retryAssertionWhile($should_retry): mixed
    {
        $last_exception = null;
        do {
            try {
                return call_user_func($this->assertion);
            } catch (Exception $e) {
                if ($this->shouldRetryException($e)) {
                    $last_exception = $e;
                } else {
                    throw $e;
                }
            }
            usleep($this->delay_ms * 1000);
        } while ($should_retry());

        throw $last_exception;
    }

    protected function shouldRetryException(Exception $e): bool
    {
        if ($e instanceof UnsupportedDriverActionException) {
            return false;
        }

        if ($this->exception_filter) {
            return ($this->exception_filter)($e);
        }

        return true;
    }

    /**
     * Retry the assertion for up to the maximum number of seconds.
     *
     * @param float $seconds
     */
    public function forSeconds($seconds): mixed
    {
        $end_by = microtime(true) + $seconds;

        return $this->retryAssertionWhile(
            fn (): bool => microtime(true) < $end_by
        );
    }

    /**
     * Set the number of milliseconds to wait between retries (defaults to Spin::$default_delay_ms).
     *
     * @param int $delay
     *
     * @return $this
     */
    public function setDelayMs($delay): static
    {
        $this->delay_ms = $delay;

        return $this;
    }

    /**
     * @return $this
     */
    public function setExceptionFilter(callable $filter): static
    {
        $this->exception_filter = $filter;

        return $this;
    }
}
