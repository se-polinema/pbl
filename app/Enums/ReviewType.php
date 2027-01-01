<?php

namespace App\Enums;

/** The kinds of work that wait for a lecturer; also the Review queue's type filter. */
enum ReviewType: string
{
    case Logbooks = 'logbooks';
    case Deliverables = 'deliverables';
    case Gates = 'gates';
}
