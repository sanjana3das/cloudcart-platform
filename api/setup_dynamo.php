<?php

require_once __DIR__ . '/../config/config.php';

use CloudCart\Config\DynamoClient;
use Aws\DynamoDb\Exception\DynamoDbException;

$client = DynamoClient::getClient();

function validateTableSchema(array $table): void
{
    $keys = $table['KeySchema'] ?? [];

    if (
        count($keys) !== 1 ||
        $keys[0]['AttributeName'] !== 'user_id' ||
        $keys[0]['KeyType'] !== 'HASH'
    ) {
        throw new RuntimeException(
            'Incorrect DynamoDB key schema. Expected only user_id (HASH). Found: '
            . json_encode($keys)
        );
    }

    $definitions = $table['AttributeDefinitions'] ?? [];
    $valid = false;

    foreach ($definitions as $definition) {
        if (
            $definition['AttributeName'] === 'user_id' &&
            $definition['AttributeType'] === 'S'
        ) {
            $valid = true;
        }
    }

    if (!$valid) {
        throw new RuntimeException('user_id must be a String attribute.');
    }
}

try {
    try {
        $result = $client->describeTable([
            'TableName' => DYNAMODB_USERS_TABLE
        ]);

        validateTableSchema($result['Table']);

        echo "DynamoDB table already exists and schema is valid.\n";

    } catch (DynamoDbException $e) {
        if ($e->getAwsErrorCode() !== 'ResourceNotFoundException') {
            throw $e;
        }

        echo "DynamoDB table missing. Creating table...\n";

        $client->createTable([
            'TableName' => DYNAMODB_USERS_TABLE,
            'AttributeDefinitions' => [
                [
                    'AttributeName' => 'user_id',
                    'AttributeType' => 'S'
                ]
            ],
            'KeySchema' => [
                [
                    'AttributeName' => 'user_id',
                    'KeyType' => 'HASH'
                ]
            ],
            'BillingMode' => 'PAY_PER_REQUEST'
        ]);

        $client->waitUntil('TableExists', [
            'TableName' => DYNAMODB_USERS_TABLE
        ]);

        $result = $client->describeTable([
            'TableName' => DYNAMODB_USERS_TABLE
        ]);

        validateTableSchema($result['Table']);

        echo "DynamoDB table created successfully.\n";
    }

    echo "Table: " . DYNAMODB_USERS_TABLE . "\n";
    echo "Partition key: user_id (String/HASH)\n";
    echo "No sort key required.\n";

} catch (Throwable $e) {
    fwrite(STDERR, "DYNAMODB SETUP FAILED: " . $e->getMessage() . "\n");
    exit(1);
}
