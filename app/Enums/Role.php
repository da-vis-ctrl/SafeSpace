<?php

namespace App\Enums;

/**
 * The five SafeSpace roles. Permissions for each role are enforced
 * on the server in policies (Milestone 3), never only by hiding buttons.
 */
enum Role: string
{
    case Student = 'student';
    case PeerSupporter = 'peer_supporter';
    case Counsellor = 'counsellor';
    case Moderator = 'moderator';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::PeerSupporter => 'Peer supporter',
            self::Counsellor => 'Counsellor',
            self::Moderator => 'Moderator',
            self::Admin => 'Administrator',
        };
    }

    /** Staff accounts will get stronger login protection later. */
    public function isStaff(): bool
    {
        return in_array($this, [self::Counsellor, self::Moderator, self::Admin], true);
    }
}