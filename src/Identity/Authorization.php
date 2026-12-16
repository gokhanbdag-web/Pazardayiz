<?php
declare(strict_types=1);
namespace Pazardayiz\Identity;

use PDO;

/** Exact warehouse scope; no implicit branch or company-wide permission. */
final class Authorization
{
    public function __construct(private readonly PDO $db) {}

    public function permitsPersonnel(string $token, int $company, int $branch, int $warehouse, string $permission): bool
    {
        if (min($company,$branch,$warehouse)<=0 || !preg_match('/\A[a-z][a-z0-9_.]{0,99}\z/D',$permission) || !preg_match('/\Apersonnel\.[a-f0-9]{64}\z/D',$token)) {
            return false;
        }
        $q=$this->db->prepare('SELECT 1 FROM pz_personnel_sessions s
            JOIN pz_personnel_accounts a ON a.company_id=s.company_id AND a.id=s.account_id
            JOIN pz_auth_personnel_grants g ON g.company_id=a.company_id AND g.account_id=a.id
            JOIN pz_auth_roles r ON r.company_id=g.company_id AND r.id=g.role_id
            JOIN pz_auth_permissions p ON p.company_id=r.company_id AND p.role_id=r.id
            JOIN pz_auth_branches b ON b.company_id=g.company_id AND b.id=g.branch_id
            JOIN pz_auth_warehouses w ON w.company_id=g.company_id AND w.branch_id=g.branch_id AND w.id=g.warehouse_id
            WHERE s.token_hash=? AND s.company_id=? AND g.branch_id=? AND g.warehouse_id=?
              AND s.mfa_verified=1 AND s.csrf_hash IS NOT NULL AND p.permission=? AND a.active=1 AND r.active=1 AND b.active=1 AND w.active=1
              AND s.expires_at>UTC_TIMESTAMP(6) AND g.expires_at>UTC_TIMESTAMP(6) LIMIT 1');
        $q->execute([hash('sha256',$token),$company,$branch,$warehouse,$permission]);
        return $q->fetchColumn()!==false;
    }
}
