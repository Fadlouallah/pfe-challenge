-- Autorise l'utilisateur applicatif à gérer les bases de test (app_test, suffixes ParaTest…).
CREATE DATABASE IF NOT EXISTS `app_test`;
GRANT ALL PRIVILEGES ON `app\_%`.* TO 'app'@'%';
FLUSH PRIVILEGES;
