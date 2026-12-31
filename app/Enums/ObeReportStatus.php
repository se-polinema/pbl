<?php

namespace App\Enums;

/** Values of obe_reports.status. */
enum ObeReportStatus: string
{
    case Draft = 'draft';
    case Finalized = 'finalized';
}
