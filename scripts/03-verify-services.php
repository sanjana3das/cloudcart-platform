<?php

require_once __DIR__ . '/../config/config.php';

use CloudCart\Config\Database;
use CloudCart\Config\DynamoClient;
use Aws\DynamoDb\Exception\DynamoDbException;

echo "========== RDS CHECK ==========\n";

try {
    $pdo = Database::getConnection();

    echo "RDS connection: SUCCESS\n";
    echo "Database: " . RDS_DB_NAME . "\n";

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    foreach (['products', 'orders'] as $requiredTable) {
        if (!in_array($requiredTable, $tables, true)) {
            throw new RuntimeException(
                "Required RDS table missing: {$requiredTable}"
            );
        }
    }

    echo "Tables: " . implode(', ', $tables) . "\n";
} catch (Throwable $e) {
    fwrite(STDERR, "RDS CHECK FAILED: " . $e->getMessage() . "\n");
    exit(1);
}

echo "\n========== DYNAMODB CHECK ==========\n";

try {
    $client = DynamoClient::getClient();

    $result = $client->describeTable([
        'TableName' => DYNAMODB_USERS_TABLE
    ]);

    $table = $result['Table'];
    $keys = $table['KeySchema'];

    if (
        count($keys) !== 1 ||
        $keys[0]['AttributeName'] !== 'user_id' ||
        $keys[0]['KeyType'] !== 'HASH'
    ) {
        throw new RuntimeException(
            'Incorrect DynamoDB KeySchema. Expected only user_id (HASH). Found: ' .
            json_encode($keys)
        );
    }

    echo "DynamoDB connection: SUCCESS\n";
    echo "Table: " . DYNAMODB_USERS_TABLE . "\n";
    echo "Partition key: user_id (HASH)\n";
    echo "Key schema: VALID\n";
} catch (Throwable $e) {
    fwrite(STDERR, "DYNAMODB CHECK FAILED: " . $e->getMessage() . "\n");
    exit(1);
}

echo "\nALL AWS SERVICE CHECKS PASSED.\n";
