<?php

/* Limits of the account spreadsheets (PRD-03, SEC-26). */

return [
    'max_rows'    => (int) env('IMPORT_MAX_ROWS', 500),
    'nim_pattern' => '/^\d{8,12}$/',
];
