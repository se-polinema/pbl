<?php

namespace App\Enums;

/** Values of logbook_evidences.type. */
enum EvidenceType: string
{
    case GitCommit = 'git_commit';
    case File = 'file';
    case Url = 'url';
    case TaskRef = 'task_ref';
}
