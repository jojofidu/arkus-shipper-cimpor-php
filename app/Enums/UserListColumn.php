<?php

namespace App\Enums;

/**
 * The columns of the Manage Users table. Administrators can show, hide, reorder and resize them;
 * the order of the cases is the default order.
 */
enum UserListColumn: string
{
    case Name = 'name';
    case Email = 'email';
    case Phone = 'phone';
    case Status = 'status';
    case Role = 'role';
    case Company = 'company';
    case Provider = 'provider';
    case CreatedAt = 'created_at';
    case LastLoginAt = 'last_login_at';

    /**
     * The narrowest a column can be made, in pixels.
     */
    public const MIN_WIDTH = 80;

    /**
     * The widest a column can be made, in pixels.
     */
    public const MAX_WIDTH = 640;

    /**
     * The column header.
     */
    public function label(): string
    {
        return match ($this) {
            self::Name => __('Name'),
            self::Email => __('Email'),
            self::Phone => __('Phone'),
            self::Status => __('Status'),
            self::Role => __('Role'),
            self::Company => __('Shipper company'),
            self::Provider => __('Auth Provider'),
            self::CreatedAt => __('Created (UTC)'),
            self::LastLoginAt => __('Last login (UTC)'),
        };
    }

    /**
     * Whether the table can be sorted by this column.
     */
    public function isSortable(): bool
    {
        return $this !== self::Phone;
    }

    /**
     * The width of the column before the user resizes it, in pixels.
     */
    public function defaultWidth(): int
    {
        return match ($this) {
            self::Name, self::Company => 200,
            self::Email => 240,
            self::Phone => 150,
            self::Status, self::Role, self::Provider => 130,
            self::CreatedAt, self::LastLoginAt => 160,
        };
    }
}
