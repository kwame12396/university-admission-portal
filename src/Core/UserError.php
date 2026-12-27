<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** A rule was broken in a way the person can fix. The message is safe to show. */
final class UserError extends RuntimeException
{
}
