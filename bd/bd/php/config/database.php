<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('MONGO_HOST', '127.0.0.1');
define('MONGO_PORT', '27017');
define('MONGO_DB_NAME', 'congresso_ads');

define('REDIS_HOST', '127.0.0.1');
define('REDIS_PORT', '6379');

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}


class Database {
    private static $mongoClient = null;
    private static $mongoDb = null;
    private static $redisClient = null;

    public static function getMongoDb() {
        if (self::$mongoDb !== null) {
            return self::$mongoDb;
        }

        try {
            if (class_exists('MongoDB\Client')) {
                $uri = "mongodb://" . MONGO_HOST . ":" . MONGO_PORT;
                self::$mongoClient = new MongoDB\Client($uri);
                self::$mongoDb = self::$mongoClient->selectDatabase(MONGO_DB_NAME);
                return self::$mongoDb;
            } else {
                return null;
            }
        } catch (\Exception $e) {
            return null;
        }
    }


    public static function getRedis() {
        if (self::$redisClient !== null) {
            return self::$redisClient;
        }

        try {
            if (class_exists('Predis\Client')) {
                self::$redisClient = new Predis\Client([
                    'scheme' => 'tcp',
                    'host'   => REDIS_HOST,
                    'port'   => REDIS_PORT,
                    'timeout' => 1.5
                ]);
                self::$redisClient->ping();
                return self::$redisClient;
            }
            
            if (class_exists('Redis')) {
                $redis = new Redis();
                $redis->connect(REDIS_HOST, (int)REDIS_PORT, 1.5);
                self::$redisClient = $redis;
                return self::$redisClient;
            }

            return null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
