<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\CoreBundle\Installer;

/**
 * The state the web installer finds the platform in.
 */
enum InstallerState: string
{
    /**
     * No .env, or APP_INSTALLED is not 1. This is a first PostgreSQL installation.
     */
    case FreshInstall = 'fresh_install';

    /**
     * APP_INSTALLED is 1 but the database holds no configuration rows. The installer
     * wrote the flag and then stopped, so the wizard must stay reachable to finish.
     */
    case Unfinished = 'unfinished';

    /**
     * The PostgreSQL platform is installed and the code tree carries pending V320 forward migrations.
     */
    case UpgradePending = 'upgrade_pending';

    /**
     * The platform is installed and has migrations pending, but the administrator has
     * not authorised the upgrade: the flag file is absent from the project root.
     */
    case UpgradeNotAuthorised = 'upgrade_not_authorised';

    /**
     * APP_INSTALLED is 1 and .env is present, but the database is unreachable, so the
     * wizard cannot tell a transient outage from a greenfield server. It stays closed
     * unless an administrator authorises recovery on the server with the flag file,
     * exactly as the upgrade does. Otherwise an outage would let the wizard re-run a fresh
     * install and overwrite .env.
     */
    case RecoveryNotAuthorised = 'recovery_not_authorised';

    /**
     * The configured database contains a legacy schema that this PostgreSQL-only
     * distribution cannot upgrade in place. A fresh, empty PostgreSQL database is required.
     */
    case UnsupportedLegacySchema = 'unsupported_legacy_schema';

    /**
     * The platform is installed and nothing is pending. The installer must refuse
     * the request: it has no authentication of its own.
     */
    case UpToDate = 'up_to_date';

    /**
     * Tells whether this state must close the installer endpoints.
     */
    public function isLocked(): bool
    {
        return self::UpToDate === $this
            || self::UpgradeNotAuthorised === $this
            || self::RecoveryNotAuthorised === $this
            || self::UnsupportedLegacySchema === $this;
    }

    /**
     * Tells whether this state must offer the upgrade path instead of a first install.
     */
    public function isUpgrade(): bool
    {
        return self::UpgradePending === $this;
    }
}
