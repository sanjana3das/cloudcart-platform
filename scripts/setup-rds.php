<?php

require_once __DIR__ . '/../config/config.php';

echo "========== RDS DATABASE SETUP ==========\n";

$mysqlConfig = tempnam(sys_get_temp_dir(), 'cloudcart-mysql-');

$config = "[client]\n"
    . "host=" . RDS_HOST . "\n"
    . "port=" . RDS_PORT . "\n"
    . "user=" . RDS_USER . "\n"
    . "password=" . str_replace(["\\", "\n", "\r"], ["\\\\", "", ""], RDS_PASSWORD) . "\n";

file_put_contents($mysqlConfig, $config);
chmod($mysqlConfig, 0600);

function mysqlCommand(array $args, string $configFile): array
{
    $command = array_merge(
        ['mysql', "--defaults-extra-file={$configFile}", '--batch', '--skip-column-names'],
        $args
    );

    $process = proc_open(
        $command,
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ],
        $pipes
    );

    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start MySQL client.');
    }

    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    $status = proc_close($process);

    if ($status !== 0) {
        throw new RuntimeException(trim($error));
    }

    return [$output, $error];
}

try {
    // Check whether the database already exists.
    [$databaseExists] = mysqlCommand([
        '-e',
        "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = "
            . "'" . str_replace("'", "''", RDS_DB_NAME) . "'"
    ], $mysqlConfig);

    if (trim($databaseExists) === '0') {
        echo "Database does not exist. Importing schema.sql...\n";

        $command = [
            'mysql',
            "--defaults-extra-file={$mysqlConfig}",
        ];

        $process = proc_open(
            $command,
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w']
            ],
            $pipes,
            dirname(__DIR__)
        );

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start schema import.');
        }

        $sql = file_get_contents(__DIR__ . '/../sql/schema.sql');
        fwrite($pipes[0], $sql);
        fclose($pipes[0]);

        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $status = proc_close($process);

        if ($status !== 0) {
            throw new RuntimeException(trim($error));
        }

        echo "Schema imported successfully.\n";
    } else {
        echo "Database already exists. Checking tables...\n";

        [$tables] = mysqlCommand([
            '--database=' . RDS_DB_NAME,
            '-e',
            'SHOW TABLES'
        ], $mysqlConfig);

        $tableList = array_filter(array_map('trim', explode("\n", $tables)));

        $hasProducts = in_array('products', $tableList, true);
        $hasOrders = in_array('orders', $tableList, true);

        if ($hasProducts && $hasOrders) {
            echo "Existing products and orders tables preserved. Import skipped.\n";
        } elseif (!$hasProducts && !$hasOrders && count($tableList) === 0) {
            echo "Database is empty. Importing schema.sql...\n";

            $process = proc_open(
                ['mysql', "--defaults-extra-file={$mysqlConfig}"],
                [
                    0 => ['pipe', 'r'],
                    1 => ['pipe', 'w'],
                    2 => ['pipe', 'w']
                ],
                $pipes
            );

            if (!is_resource($process)) {
                throw new RuntimeException('Unable to start schema import.');
            }

            fwrite($pipes[0], file_get_contents(__DIR__ . '/../sql/schema.sql'));
            fclose($pipes[0]);

            stream_get_contents($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);

            if (proc_close($process) !== 0) {
                throw new RuntimeException(trim($error));
            }

            echo "Schema imported successfully.\n";
        } else {
            throw new RuntimeException(
                'Partial database schema detected. No changes made. Inspect tables manually.'
            );
        }
    }

    // Verify required tables.
    [$tables] = mysqlCommand([
        '--database=' . RDS_DB_NAME,
        '-e',
        'SHOW TABLES'
    ], $mysqlConfig);

    $tableList = array_filter(array_map('trim', explode("\n", $tables)));

    foreach (['products', 'orders'] as $required) {
        if (!in_array($required, $tableList, true)) {
            throw new RuntimeException("Required table missing: {$required}");
        }
    }

    echo "RDS setup successful.\n";
    echo "Database: " . RDS_DB_NAME . "\n";
    echo "Tables: " . implode(', ', $tableList) . "\n";

} catch (Throwable $e) {
    fwrite(STDERR, "RDS SETUP FAILED: " . $e->getMessage() . "\n");
    exit(1);
} finally {
    if (file_exists($mysqlConfig)) {
        unlink($mysqlConfig);
    }
}
