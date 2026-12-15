<?php

return [
    // The default engine uses MAXPORT's seeded USB-C HS reference rules.
    'driver' => env('COMPLIANCE_ENGINE', 'rules'),
];
