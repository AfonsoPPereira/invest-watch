<?php

namespace App\Market;

use RuntimeException;

/** A source answered with something that must not replace the data we have. */
class BadMarketData extends RuntimeException {}
