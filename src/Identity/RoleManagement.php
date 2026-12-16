<?php
declare(strict_types=1);
namespace Pazardayiz\Identity;

use PDO;
use RuntimeException;
use InvalidArgumentException;

/** Only a currently active, MFA-authenticated owner may administer its own company. */
final class RoleManagement
{
    public function __construct(private readonly PDO $db) {}

    private function mutate(#[\SensitiveParameter] string $token,#[\SensitiveParameter] string $csrf,int $company,callable $operation): void
    {
        if($company<=0 || !preg_match('/\Aowner\.[a-f0-9]{64}\z/D',$token) || !preg_match('/\A[a-f0-9]{64}\z/D',$csrf))throw new RuntimeException('Forbidden');
        if($this->db->inTransaction())throw new RuntimeException('Role management owns transaction');
        $this->db->beginTransaction();
        try{
            // Serialize mutations within the tenant, and lock the actor session and account.
            $lock=$this->db->prepare('SELECT id FROM pz_identity_companies WHERE id=? FOR UPDATE');
            $lock->execute([$company]);
            if($lock->fetchColumn()===false)throw new RuntimeException('Forbidden');
            $q=$this->db->prepare('SELECT s.csrf_hash FROM pz_owner_sessions s JOIN pz_owner_accounts a ON a.company_id=s.company_id AND a.id=s.account_id WHERE s.token_hash=? AND s.company_id=? AND s.mfa_verified=1 AND s.expires_at>UTC_TIMESTAMP(6) AND a.active=1 FOR UPDATE');
            $q->execute([hash('sha256',$token),$company]);
            $hash=$q->fetchColumn();
            if(!is_string($hash)||!hash_equals($hash,hash('sha256',$csrf)))throw new RuntimeException('Forbidden');
            $operation();
            $this->db->commit();
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }

    private static function ids(int ...$ids):void
    {
        if(min($ids)<=0)throw new InvalidArgumentException('Invalid scope');
    }
    private static function permission(string $permission):void
    {
        if(!preg_match('/\A[a-z][a-z0-9_.]{0,99}\z/D',$permission))throw new InvalidArgumentException('Invalid permission');
    }

    public function createBranch(string $token,string $csrf,int $company,int $branch):void
    {
        self::ids($company,$branch);
        $this->mutate($token,$csrf,$company,fn()=>$this->db->prepare('INSERT INTO pz_auth_branches(company_id,id) VALUES (?,?)')->execute([$company,$branch]));
    }
    public function createWarehouse(string $token,string $csrf,int $company,int $branch,int $warehouse):void
    {
        self::ids($company,$branch,$warehouse);
        $this->mutate($token,$csrf,$company,fn()=>$this->db->prepare('INSERT INTO pz_auth_warehouses(company_id,branch_id,id) VALUES (?,?,?)')->execute([$company,$branch,$warehouse]));
    }
    public function createRole(string $token,string $csrf,int $company,int $role):void
    {
        self::ids($company,$role);
        $this->mutate($token,$csrf,$company,fn()=>$this->db->prepare('INSERT INTO pz_auth_roles(company_id,id) VALUES (?,?)')->execute([$company,$role]));
    }
    public function setPermission(string $token,string $csrf,int $company,int $role,string $permission,bool $enabled):void
    {
        self::ids($company,$role);self::permission($permission);
        $this->mutate($token,$csrf,$company,function()use($company,$role,$permission,$enabled){
            $sql=$enabled?'INSERT INTO pz_auth_permissions(company_id,role_id,permission) VALUES (?,?,?) ON DUPLICATE KEY UPDATE permission=VALUES(permission)':'DELETE FROM pz_auth_permissions WHERE company_id=? AND role_id=? AND permission=?';
            $this->db->prepare($sql)->execute([$company,$role,$permission]);
        });
    }
    public function grant(string $token,string $csrf,int $company,int $account,int $role,int $branch,int $warehouse,int $seconds):void
    {
        self::ids($company,$account,$role,$branch,$warehouse);
        if($seconds<1||$seconds>31536000)throw new InvalidArgumentException('Invalid grant lifetime');
        $this->mutate($token,$csrf,$company,function()use($company,$account,$role,$branch,$warehouse,$seconds){
            $q=$this->db->prepare('INSERT INTO pz_auth_personnel_grants(company_id,account_id,role_id,branch_id,warehouse_id,expires_at)
                SELECT a.company_id,a.id,r.id,b.id,w.id,TIMESTAMPADD(SECOND,?,UTC_TIMESTAMP(6))
                FROM pz_personnel_accounts a
                JOIN pz_auth_roles r ON r.company_id=a.company_id AND r.id=? AND r.active=1
                JOIN pz_auth_branches b ON b.company_id=a.company_id AND b.id=? AND b.active=1
                JOIN pz_auth_warehouses w ON w.company_id=b.company_id AND w.branch_id=b.id AND w.id=? AND w.active=1
                WHERE a.company_id=? AND a.id=? AND a.active=1
                ON DUPLICATE KEY UPDATE expires_at=VALUES(expires_at)');
            $q->execute([$seconds,$role,$branch,$warehouse,$company,$account]);
            // MariaDB may report zero for an identical existing grant. Verify exact scope.
            $verify=$this->db->prepare('SELECT 1 FROM pz_auth_personnel_grants g JOIN pz_personnel_accounts a ON a.company_id=g.company_id AND a.id=g.account_id AND a.active=1 JOIN pz_auth_roles r ON r.company_id=g.company_id AND r.id=g.role_id AND r.active=1 JOIN pz_auth_branches b ON b.company_id=g.company_id AND b.id=g.branch_id AND b.active=1 JOIN pz_auth_warehouses w ON w.company_id=g.company_id AND w.branch_id=g.branch_id AND w.id=g.warehouse_id AND w.active=1 WHERE g.company_id=? AND g.account_id=? AND g.role_id=? AND g.branch_id=? AND g.warehouse_id=? AND g.expires_at>UTC_TIMESTAMP(6)');
            $verify->execute([$company,$account,$role,$branch,$warehouse]);
            if($verify->fetchColumn()===false)throw new RuntimeException('Invalid grant scope');
        });
    }
    public function revoke(string $token,string $csrf,int $company,int $account,int $role,int $branch,int $warehouse):void
    {
        self::ids($company,$account,$role,$branch,$warehouse);
        $this->mutate($token,$csrf,$company,fn()=>$this->db->prepare('DELETE FROM pz_auth_personnel_grants WHERE company_id=? AND account_id=? AND role_id=? AND branch_id=? AND warehouse_id=?')->execute([$company,$account,$role,$branch,$warehouse]));
    }
    public function setActive(string $token,string $csrf,int $company,string $kind,int $id,bool $active,?int $branch=null):void
    {
        self::ids($company,$id);
        [$table,$where,$params]=match($kind){
            'role'=>['pz_auth_roles','id=?',[$id]],
            'branch'=>['pz_auth_branches','id=?',[$id]],
            'warehouse'=>['pz_auth_warehouses','branch_id=? AND id=?',[$branch,$id]],
            default=>throw new InvalidArgumentException('Invalid resource')
        };
        if($kind==='warehouse'?($branch===null||$branch<=0):$branch!==null)throw new InvalidArgumentException('Invalid branch scope');
        $this->mutate($token,$csrf,$company,fn()=>$this->db->prepare("UPDATE $table SET active=? WHERE company_id=? AND $where")->execute([(int)$active,$company,...$params]));
    }
}
