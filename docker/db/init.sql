CREATE DATABASE IF NOT EXISTS mumder_test CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
GRANT ALL PRIVILEGES ON mumder_test.* TO 'mumder'@'%';
GRANT ALL ON `mumder\_test%`.* TO 'mumder'@'%';
FLUSH PRIVILEGES;
