<?php

namespace App\Enums;

/** Values of projects.visibility. */
enum ProjectVisibility: string
{
    case Private = 'private';
    case Public = 'public';
    case Featured = 'featured';
}
