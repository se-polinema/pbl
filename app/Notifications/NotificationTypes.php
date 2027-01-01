<?php

namespace App\Notifications;

/** Stable values of notifications.type, independent of the class namespace. */
final class NotificationTypes
{
    private const ALIASES = [
        'consultation_scheduled' => ConsultationScheduled::class,
        'logbook_resubmitted'    => LogbookResubmitted::class,
        'logbook_reviewed'       => LogbookReviewed::class,
        'proposal_decided'       => ProposalDecided::class,
    ];

    public static function aliasFor(string $class): string
    {
        return array_search($class, self::ALIASES, true)
            ?: throw new \InvalidArgumentException("No notification type alias for {$class}.");
    }

    /** @return class-string|null */
    public static function classFor(string $alias): ?string
    {
        return self::ALIASES[$alias] ?? null;
    }
}
