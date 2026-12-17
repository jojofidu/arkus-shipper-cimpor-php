<?php

namespace App\Enums;

/**
 * The application roles. Each value is also a row in the roles table (seeded by its migration),
 * so the database rejects unknown codes too.
 */
enum UserRole: string
{
    case Admin = 'ADMIN';
    case Viewer = 'VIEWER';
    case ShipperAgent = 'SHIPPER_AGENT';

    /**
     * The name shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Admin'),
            self::Viewer => __('Viewer'),
            self::ShipperAgent => __('Shipper Agent'),
        };
    }

    /**
     * A short explanation of what users with this role can do.
     */
    public function description(): string
    {
        return match ($this) {
            self::Admin => __('Full access, including user management and corrections to finalized SOFs.'),
            self::Viewer => __('Can view all SOFs, but cannot change anything.'),
            self::ShipperAgent => __('Can view, create and edit the SOFs of their shipper company.'),
        };
    }

    /**
     * Whether users with this role must belong to a shipper company.
     */
    public function requiresShipperCompany(): bool
    {
        return $this === self::ShipperAgent;
    }
}
