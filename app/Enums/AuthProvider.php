<?php

namespace App\Enums;

/**
 * The external identity providers users can sign in with.
 * Each value is also the Socialite driver name and the key of its config in config/services.php.
 */
enum AuthProvider: string
{
    case Microsoft = 'microsoft';
    case Google = 'google';

    /**
     * The name shown to users.
     */
    public function label(): string
    {
        return match ($this) {
            self::Microsoft => 'Microsoft',
            self::Google => 'Google',
        };
    }

    /**
     * Whether credentials for this provider are configured in .env.
     */
    public function isConfigured(): bool
    {
        return filled(config("services.{$this->value}.client_id"))
            && filled(config("services.{$this->value}.client_secret"));
    }

    /**
     * The organisations allowed to sign in: Microsoft tenant IDs or Google Workspace domains.
     * An empty list allows everyone.
     *
     * @return list<string>
     */
    public function allowedOrganisations(): array
    {
        return config("services.{$this->value}.allowed_organisations", []);
    }

    /**
     * Whether an account from the given organisation may sign in.
     * A null organisation (personal account, or unknown) only passes when no allowlist is set.
     */
    public function allowsOrganisation(?string $organisation): bool
    {
        $allowedOrganisations = $this->allowedOrganisations();

        if ($allowedOrganisations === []) {
            return true;
        }

        return $organisation !== null
            && in_array(strtolower($organisation), array_map(strtolower(...), $allowedOrganisations), true);
    }
}
