<?php

/**
 * @author    Craig Gosman <craig@ingenerator.com>
 */

namespace Ingenerator\BehatSupport\Mink;

use Behat\Mink\Driver\DriverInterface;
use Behat\Mink\Exception\UnsupportedDriverActionException;
use Behat\Mink\Session;

class MinkBrowserChecker
{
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
    public static function requireJavascript(Session $session): void
    {
        // guard against drivers which don't support JS
        $driver = $session->getDriver();
        $driver->evaluateScript('return true');
    }
}
