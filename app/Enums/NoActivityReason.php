<?php

namespace App\Enums;

/** Why a day had no PBL activity (PRD-14, LOG-8). */
enum NoActivityReason: string
{
    case FullClassDay = 'full_class_day';
    case Sick = 'sick';
    case Leave = 'leave';
    case Other = 'other';
}
