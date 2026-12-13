# DynamoDB Table Setup - CloudCart_Users

The users table stores flexible, semi-structured user/profile data.
DynamoDB is a good NoSQL fit for varying user attributes and fast
key-value lookups without requiring relational joins.

## Create via AWS CLI

Run the following command to create the CloudCart users table:

```bash
aws dynamodb create-table \
    --table-name CloudCart_Users \
    --attribute-definitions AttributeName=user_id,AttributeType=S \
    --key-schema AttributeName=user_id,KeyType=HASH \
    --billing-mode PAY_PER_REQUEST \
    --region ap-southeast-2
