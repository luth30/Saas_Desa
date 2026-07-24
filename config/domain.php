<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Expected A Record
    |--------------------------------------------------------------------------
    |
    | The IPv4 address that tenant custom domains must point to in order for
    | DNS verification (Requirement 15.3 / 15.4) to succeed when configured
    | with an A record.
    |
    */
    'expected_a_record' => env('PLATFORM_A_RECORD', '127.0.0.1'),

    /*
    |--------------------------------------------------------------------------
    | Expected CNAME Target
    |--------------------------------------------------------------------------
    |
    | The canonical hostname that tenant custom domains may point to via a
    | CNAME record. Stored without a trailing dot — DNS responses are
    | normalized before comparison.
    |
    */
    'expected_cname' => env('PLATFORM_CNAME', 'platform.smartvillage.id'),
];
