<?php

// Solo root por socket puede preparar la base; Laravel usa otra cuenta por TCP.
try {
    if (getenv('DB_CONNECTION') !== 'mysql' || getenv('DB_HOST') !== '127.0.0.1'
        || getenv('DB_PORT') !== '3306' || getenv('DB_DATABASE') !== 'portal_campanas_demo'
        || getenv('DB_USERNAME') !== 'portal_demo' || getenv('DB_URL') || getenv('DB_SOCKET')
        || getenv('MYSQL_ATTR_SSL_CA') || getenv('DEMO_EMBEDDED_DATABASE') !== 'true') {
        throw new RuntimeException('Configuración incompatible con la base interna de demo.');
    }
    $password = getenv('DB_PASSWORD');
    if (! is_string($password) || strlen($password) < 16) {
        throw new RuntimeException('Falta DB_PASSWORD privada de al menos 16 caracteres.');
    }
    $admin = new PDO('mysql:unix_socket=/run/mysqld/mysqld.sock;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $admin->exec('CREATE DATABASE IF NOT EXISTS `portal_campanas_demo` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $exists = $admin->query("SELECT COUNT(*) FROM mysql.user WHERE User = 'portal_demo' AND Host = '127.0.0.1'")->fetchColumn();
    if (! $exists) {
        $admin->exec("CREATE USER 'portal_demo'@'127.0.0.1' IDENTIFIED BY ".$admin->quote($password));
        $admin->exec("GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON `portal_campanas_demo`.* TO 'portal_demo'@'127.0.0.1'");
    }
    // No se cambia una contraseña ni un GRANT existentes: una discrepancia detiene el arranque.
    new PDO('mysql:host=127.0.0.1;port=3306;dbname=portal_campanas_demo;charset=utf8mb4', 'portal_demo', $password);
} catch (Throwable $exception) {
    fwrite(STDERR, "No se pudo preparar la DB interna. Revisa DB_* y conserva su contraseña si reutilizas el contenedor.\n");
    exit(1);
}
