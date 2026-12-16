<?php
declare(strict_types=1);
namespace Pazardayiz\Identity;

enum Realm: string
{
    case Admin = 'admin';
    case Customer = 'customer';
    case Owner = 'owner';
    case Personnel = 'personnel';

    public function scoped(): bool
    {
        return $this === self::Owner || $this === self::Personnel;
    }
}
