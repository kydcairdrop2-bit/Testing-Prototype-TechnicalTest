<?php
return [
    // A fixed clock makes the technical-test states deterministic; clear it for real time.
    'demo_now' => env('FLASH_SALE_DEMO_NOW', '2026-12-29 10:00:00'),
];
