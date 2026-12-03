<?php
/**
 * Database Singleton Connection Wrapper
 */

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    /**
     * Get or create PDO instance
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../config/database.php';
            
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['dbname'],
                $config['charset']
            );

            try {
                self::$instance = new PDO(
                    $dsn,
                    $config['username'],
                    $config['password'],
                    $config['options']
                );
                // Align MySQL NOW() with PHP (Asia/Karachi in security bootstrap).
                self::$instance->exec("SET time_zone = '+05:00'");
            } catch (PDOException $e) {
                // Do not expose sensitive credentials in error
                error_log('Database connection error: ' . $e->getMessage());
                die('Database connection error. Please ensure the MySQL server is running.');
            }
        }

        return self::$instance;
    }
}
