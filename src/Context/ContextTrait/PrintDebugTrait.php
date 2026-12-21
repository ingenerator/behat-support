<?php

/**
 * @author    Andrew Coulton <andrew@ingenerator.com>
 */

namespace Ingenerator\BehatSupport\Context\ContextTrait;

use function fwrite;

/**
 * You don't really need this, but it's a useful little shorthand and a drop-in replacement for the
 * old base class method.
 */
trait PrintDebugTrait
{
    protected function printDebug($string): void
    {
        fwrite(STDOUT, "\n".$string."\n");
    }
}
