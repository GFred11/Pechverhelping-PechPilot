<?php
// Eén gedeelde databaseverbinding (PDO) voor het hele project.
// Gebruik ENKEL in klassen, nooit rechtstreeks in een pagina:
//
//   $conn = Db::getConnection();
//   $stmt = $conn->prepare('SELECT * FROM customer WHERE id = :id');
//   $stmt->bindValue(':id', $id);
//   $stmt->execute();
//
// Altijd prepared statements met :placeholders → geen SQL-injectie.

class Db
{
    private static ?PDO $conn = null;

    public static function getConnection(): PDO
    {
        if (self::$conn === null) {
            $host = getenv('MYSQLHOST') ?: (defined('DB_HOST') ? DB_HOST : 'localhost');
            $port = getenv('MYSQLPORT') ?: (defined('DB_PORT') ? DB_PORT : 3306);
            $name = getenv('MYSQLDATABASE') ?: (defined('DB_NAME') ? DB_NAME : 'pechverhelping');
            $user = getenv('MYSQLUSER') ?: (defined('DB_USER') ? DB_USER : 'root');
            $pass = getenv('MYSQLPASSWORD') ?: (defined('DB_PASS') ? DB_PASS : '');

            self::$conn = new PDO(
                "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        }
        return self::$conn;
    }
}
