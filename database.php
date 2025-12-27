<?php
// C:\xampp\htdocs\villoo\config\database.php

class Database {
    private static $connection = null;
    
    public static function getConnection() {
        if (self::$connection === null) {
            try {
                self::$connection = new PDO(
                    'mysql:host=localhost;dbname=villoo;charset=utf8mb4',
                    'root',  // نام کاربری
                    '',      // رمز عبور (اگر ندارید خالی بگذارید)
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );
            } catch (PDOException $e) {
                die("خطا در اتصال به دیتابیس: " . $e->getMessage());
            }
        }
        return self::$connection;
    }
}