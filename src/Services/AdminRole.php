<?php
declare(strict_types=1);

namespace App\Services;

/** Roles del panel. El superadmin puede todo; el admin, lo que le marcó el superadmin (ver Permission). */
enum AdminRole: string
{
    case Super = 'superadmin';
    case Admin = 'admin';

    public function label(): string
    {
        return $this === self::Super ? 'Superadmin' : 'Admin';
    }
}
