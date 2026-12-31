<?php

namespace App\Enums;

/** Values of project_comments.status. */
enum CommentStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
