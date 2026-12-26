<?php

declare(strict_types=1);

return [

    /** Number of rounds in a game. Each round shows one pair of artifacts. */
    'rounds' => 10,

    /** The two artifacts of a pair are at least this many years apart. Must be 1 or more. */
    'min_year_gap' => 20,

    /** A category needs at least this many approved artifacts to be playable. */
    'min_approved_artifacts_per_category' => 20,

];
