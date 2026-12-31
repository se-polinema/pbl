<?php

/*
| Ceilings per address and minute. A campus network can put many people behind
| one address, so these are configurable (PRD-03, SEC-21 and SEC-22).
*/

return [
    'siakad_per_ip' => (int) env('SIAKAD_IP_ATTEMPTS', 20),
    'oauth'         => (int) env('OAUTH_ATTEMPTS', 30),
];
