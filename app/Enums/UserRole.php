<?php

namespace App\Enums;

/**
 * Application roles. Backed enum so it stores/reads a stable string in the DB
 * while giving us type-safe comparisons and helpers throughout the codebase.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case User = 'user';

    /**
     * Roles allowed to reach the CMS.
     *
     * @return array<int, self>
     */
    public static function cmsRoles(): array
    {
        return [self::Admin, self::Editor];
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Quản trị viên',
            self::Editor => 'Biên tập viên',
            self::User => 'Người dùng',
        };
    }

    public function canManageContent(): bool
    {
        return in_array($this, self::cmsRoles(), true);
    }
}
