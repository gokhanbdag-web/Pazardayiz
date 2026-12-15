<?php
declare(strict_types=1);
namespace Pazardayiz\Application;
use PDO;
use Throwable;
use LogicException;

final class UnitOfWork
{
    public function __construct(private readonly PDO $db) {}
    public function run(callable $operation): mixed
    {
        if ($this->db->inTransaction()) {
            throw new LogicException('Nested transaction is not supported');
        }
        $this->db->beginTransaction();
        try {
            $result = $operation($this->db);
            if (!$this->db->inTransaction()) {
                throw new LogicException('Transaction ended by operation');
            }
            $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
