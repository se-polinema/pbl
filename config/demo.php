<?php

return [

    /*
    | Shared password of the demo accounts created by Database\Seeders\Demo,
    | which only runs in `local` and `testing`. A random one is generated and
    | printed by the seeder when this is empty.
    */
    'password' => env('DEMO_PASSWORD'),

    /*
    | Fills 24 classes of both programs with five teams each (some 550 students).
    | Off leaves only the hand-written scenario, which seeds much faster.
    */
    'bulk' => filter_var(env('DEMO_BULK', true), FILTER_VALIDATE_BOOL),

    /*
    | Lets seeded demo staff (@demo.test) use the email and password form, as
    | they have no Google account. Ignored outside `local` and `testing`.
    */
    'staff_login' => filter_var(env('DEMO_STAFF_LOGIN', false), FILTER_VALIDATE_BOOL),

    /*
    | Replaces the Google sign-in button with an offline account chooser.
    | Ignored outside `local` and `testing`.
    */
    'google_login' => filter_var(env('DEMO_GOOGLE_LOGIN', false), FILTER_VALIDATE_BOOL),

];
