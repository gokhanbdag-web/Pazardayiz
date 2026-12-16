<?php
declare(strict_types=1);
namespace Pazardayiz\Identity;

use PDO;
use InvalidArgumentException;

final class SessionStore
{
    public function __construct(private readonly PDO $db, private readonly Realm $realm) {}

    private function scope(?int $company): array
    {
        if ($this->realm->scoped()) {
            if ($company === null || $company <= 0) {
                throw new InvalidArgumentException('Company scope required');
            }
            return [' AND s.company_id=?', [$company]];
        }
        if ($company !== null) {
            throw new InvalidArgumentException('Unexpected company scope');
        }
        return ['', []];
    }

    private function digest(#[\SensitiveParameter] string $token): ?string
    {
        if (!preg_match('/\A'.$this->realm->value.'\.[a-f0-9]{64}\z/D', $token)) {
            return null;
        }
        return hash('sha256', $token);
    }

    // No public session issuance by bare account ID.
    public function login(string $email, #[\SensitiveParameter] string $password, ?int $company = null): ?string
    {
        [, $scope] = $this->scope($company);
        $id = (new AccountStore($this->db, $this->realm))->authenticate($email, $password, $company);
        if ($id === null) {
            return null;
        }
        $token = $this->realm->value.'.'.bin2hex(random_bytes(32));
        $hash = $this->digest($token);
        $accounts = 'pz_'.$this->realm->value.'_accounts';
        $sessions = 'pz_'.$this->realm->value.'_sessions';
        $columns = $scope ? ',company_id' : '';
        $predicate = $scope ? ' AND company_id=?' : '';
        $q = $this->db->prepare("INSERT INTO $sessions (token_hash,account_id,expires_at$columns) SELECT ?,id,DATE_ADD(UTC_TIMESTAMP(6), INTERVAL 1 HOUR)$columns FROM $accounts WHERE id=? AND active=1$predicate");
        $q->execute([$hash, $id, ...$scope]);
        return $q->rowCount() === 1 ? $token : null;
    }

    public function resolve(#[\SensitiveParameter] string $token, ?int $company = null): ?int
    {
        [$where, $scope] = $this->scope($company);
        $hash = $this->digest($token);
        if ($hash === null) {
            return null;
        }
        $accounts = 'pz_'.$this->realm->value.'_accounts';
        $sessions = 'pz_'.$this->realm->value.'_sessions';
        $join = $scope ? ' AND a.company_id=s.company_id' : '';
        $q = $this->db->prepare("SELECT a.id FROM $sessions s JOIN $accounts a ON a.id=s.account_id$join WHERE s.token_hash=? AND s.expires_at>UTC_TIMESTAMP(6) AND a.active=1".$where);
        $q->execute([$hash, ...$scope]);
        $id = $q->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    public function revoke(#[\SensitiveParameter] string $token, ?int $company = null): void
    {
        [, $scope] = $this->scope($company);
        $hash = $this->digest($token);
        if ($hash === null) {
            return;
        }
        $sessions = 'pz_'.$this->realm->value.'_sessions';
        $where = $scope ? ' AND company_id=?' : '';
        $this->db->prepare("DELETE FROM $sessions WHERE token_hash=?".$where)->execute([$hash, ...$scope]);
    }
}
