<?php
/**
 * PDO database connection
 * Default WampServer credentials: user "root", no password
 */

class Database
{
    private static ?PDO $connection = null;

    // Adjust these constants if your WampServer config differs
    private const HOST = '127.0.0.1';
    private const DBNAME = 'credit_transfer_db';
    private const USER = 'root';
    private const PASSWORD = '';
    private const CHARSET = 'utf8mb4';

    /**
     * Returns a single shared PDO connection (singleton pattern)
     * to avoid opening multiple connections unnecessarily.
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $dsn = 'mysql:host=' . self::HOST
                 . ';dbname=' . self::DBNAME
                 . ';charset=' . self::CHARSET;

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            try {
                self::$connection = new PDO($dsn, self::USER, self::PASSWORD, $options);
            } catch (PDOException $e) {
                // Shown here for development; remove detailed message in production
                die('Database connection error: ' . $e->getMessage());
            }
        }

        return self::$connection;
    }
}
