<?php

namespace Ingenerator\BehatSupport\Extension\ApiEmulatorExtension;

use UnexpectedValueException;

/**
 * Thrown when an assertion on requests captured by the emulator fails.
 */
class ApiEmulatorAssertionFailedException extends UnexpectedValueException
{
}
