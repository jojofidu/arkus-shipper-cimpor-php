<?php

namespace App\Enums;

/**
 * The administrative actions recorded in the user audit log.
 */
enum UserAuditAction: string
{
    case Activated = 'ACTIVATED';
    case Blocked = 'BLOCKED';
    case Unblocked = 'UNBLOCKED';
}
