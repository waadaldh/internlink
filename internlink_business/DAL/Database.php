<?php
namespace InternLink\DAL;

use PDO;

/**
 * Database connection + one helper that runs a stored procedure.
 * The DAL never sends raw SQL statements: every call is "CALL procedure(?, ?, ...)".
 */
class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            self::$connection = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$connection;
    }

    /**
     * Run a stored procedure with parameters and return all rows it selects.
     * Example: Database::callProcedure('sp_opportunity_get', [5]);
     */
    public static function callProcedure(string $procedure, array $params = []): array
    {
        if (!preg_match('/^sp_[a-z_]+$/', $procedure)) {
            throw new \InvalidArgumentException('Invalid procedure name.');
        }
        $placeholders = implode(', ', array_fill(0, count($params), '?'));
        $stmt = self::getConnection()->prepare("CALL $procedure($placeholders)");
        $stmt->execute(array_values($params));
        $rows = $stmt->columnCount() > 0 ? $stmt->fetchAll() : [];
        $stmt->closeCursor();
        return $rows;
    }

    /** Run several DAL calls as one transaction (used by the Business Layer). */
    public static function transaction(callable $work)
    {
        $db = self::getConnection();
        $db->beginTransaction();
        try {
            $result = $work();
            $db->commit();
            return $result;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
