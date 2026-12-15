<?php

/**
 * @author    Craig Gosman <craig@ingenerator.com>
 */

namespace Ingenerator\BehatSupport\Mink;

use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Driver\GoutteDriver;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Session;
use Behat\Testwork\Deprecation\DeprecationCollector;
use DMore\ChromeDriver\ChromeDriver;

class MinkBrowserChecker
{
    /**
     * Sugar to get/enforce a ChromeDriver instance with type hinting when necessary.
     *
     * Occasionally we specifically need a ChromeDriver - e.g. to call additional methods that are
     * not part of the standard Mink interface. This should generally be avoided, but if necessary
     * this simplifies asserting the driver is correct and providing type-hinting to the IDE.
     *
     * @throws UnsupportedDriverActionException
     *
     * @deprecated Use MinkBrowserChecker::requireDriverType
     */
    public static function requireChromeDriver(Session $session): ChromeDriver
    {
        DeprecationCollector::trigger(
            __METHOD__.' is deprecated and will be removed in ingenerator/behat-support 2.0, use MinkBrowserChecker::requireDriverType()',
        );

        return static::requireDriverType(ChromeDriver::class, $session);
    }

    /**
     * Sugar to get/enforce a GoutteDriver instance with type hinting when necessary.
     *
     * Occasionally we specifically need a GoutteDriver - e.g. to call additional methods that are
     * not part of the standard Mink interface. This should generally be avoided, but if necessary
     * this simplifies asserting the driver is correct and providing type-hinting to the IDE.
     *
     * @throws UnsupportedDriverActionException
     *
     * @deprecated Use MinkBrowserChecker::requireDriverType
     */
    public static function requireGoutteDriver(Session $session): GoutteDriver
    {
        DeprecationCollector::trigger(
            __METHOD__.' is deprecated and will be removed in ingenerator/behat-support 2.0, use MinkBrowserChecker::requireDriverType()',
        );

        return static::requireDriverType(GoutteDriver::class, $session);
    }

    /**
     * @template T of class-string<DriverInterface>
     *
     * @param T $class The class of driver to require
     *
     * @return T
     */
    public static function requireDriverType(string $class, Session $session): DriverInterface
    {
        $driver = $session->getDriver();
        if ($driver instanceof $class) {
            return $driver;
        }
        throw new UnsupportedDriverActionException('This step requires a '.$class, $driver);
    }

    /**
     * Guard against drivers which don't support JS.
     */
    public static function requireJavascript(Session $session)
    {
        // guard against drivers which don't support JS
        $driver = $session->getDriver();
        $driver->evaluateScript('return true');
    }
}
