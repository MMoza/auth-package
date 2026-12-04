-- Database used by examples/native-php.
--
-- The MySQL image only creates the database given in MYSQL_DATABASE, so the
-- example gets its own here. This script runs the first time the container
-- initializes its data directory.

CREATE DATABASE IF NOT EXISTS php_auth_example CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
GRANT ALL PRIVILEGES ON php_auth_example.* TO 'php_auth'@'%';
