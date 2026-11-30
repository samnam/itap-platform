<?php

namespace App\Exceptions;

use RuntimeException;

/** A card/tag claim problem whose message is safe and meant to be shown to the user. */
class CardClaimException extends RuntimeException
{
}
