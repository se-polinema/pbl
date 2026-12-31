<?php

namespace App\Enums;

/** Values of users.auth_provider. */
enum AuthProvider: string
{
    case Local = 'local';
    case Google = 'google';
    case Siakad = 'siakad';
}
