<?php

return [

    /*
    | Longest reservation allowed, in days (inclusive of start and end).
    */
    'max_days' => (int) env('RENTAL_MAX_DAYS', 30),

    /*
    | Late fee per day = daily rate × this multiplier.
    */
    'late_fee_multiplier' => (float) env('RENTAL_LATE_FEE_MULTIPLIER', 1.0),

];
