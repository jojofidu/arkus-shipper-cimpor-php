<?php

namespace App\Enums;

/**
 * Account lifecycle status. Only ACTIVE users may use the application;
 * PENDING and BLOCKED users can only see their information page and sign out.
 */
enum UserStatus: string
{
    case Pending = 'PENDING';
    case Active = 'ACTIVE';
    case Blocked = 'BLOCKED';

    /**
     * The name shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Active => __('Active'),
            self::Blocked => __('Blocked'),
        };
    }

    /**
     * The Flux badge colour for this status.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Active => 'green',
            self::Blocked => 'red',
        };
    }

    /**
     * The route a signed-in user with this status lands on.
     */
    public function homeRouteName(): string
    {
        return match ($this) {
            self::Active => 'my-account',
            self::Pending => 'account.pending',
            self::Blocked => 'account.blocked',
        };
    }
}
