<?php
declare(strict_types=1);
namespace Pazardayiz\Identity;

use PDO;
use InvalidArgumentException;

final class AccountStore
{
    public function __construct(private readonly PDO $db, private readonly Realm $realm) {}

    private function scope(?int $company): array
    {
        if ($this->realm->scoped()) {
            if ($company === null || $company <= 0) {
                throw new InvalidArgumentException('Company scope required');
            }
            return [' AND company_id=?', [$company]];
        }
        if ($company !== null) {
            throw new InvalidArgumentException('Unexpected company scope');
        }
        return ['', []];
    }

    private function email(string $email): string
    {
        $email = strtolower(trim($email));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[^\x21-\x7e]/', $email)) {
            throw new InvalidArgumentException('Invalid email');
        }
        return $email;
    }

    public function create(string $email, #[\SensitiveParameter] string $password, ?int $company = null): int
    {
        [, $scope] = $this->scope($company);
        if (strlen($password) < 12 || strlen($password) > 1024) {
            throw new InvalidArgumentException('Invalid password length');
        }
        $hash = password_hash($password, PASSWORD_ARGON2ID);
        $table = 'pz_'.$this->realm->value.'_accounts';
        $sql = "INSERT INTO $table (email,password_hash".($scope ? ',company_id' : '').") VALUES (?,?".($scope ? ',?' : '').')';
        $this->db->prepare($sql)->execute([$this->email($email), $hash, ...$scope]);
        return (int)$this->db->lastInsertId();
    }

    public function authenticate(string $email, #[\SensitiveParameter] string $password, ?int $company = null): ?int
    {
        [$where, $scope] = $this->scope($company);
        $table = 'pz_'.$this->realm->value.'_accounts';
        $q = $this->db->prepare("SELECT id,password_hash,active FROM $table WHERE email=?".$where);
        $q->execute([$this->email($email), ...$scope]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row || !(int)$row['active'] || !password_verify($password, $row['password_hash'])) {
            return null;
        }
        return (int)$row['id'];
    }
}
