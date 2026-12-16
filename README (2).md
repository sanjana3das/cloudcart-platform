# CloudCart – Cloud-Integrated E-Commerce Platform

CloudCart is a PHP-based e-commerce application that demonstrates how an application can use **Amazon RDS for MySQL** for relational product and order data, and **Amazon DynamoDB** for user profile data.

The project focuses on integrating an application with managed AWS database services, configuring the runtime environment securely, and automating setup and verification with shell and PHP scripts.

## Architecture

```mermaid
flowchart LR
    U[User / Browser] --> FE[CloudCart Frontend]
    FE --> API[PHP API]
    API --> RDS[(Amazon RDS<br/>MySQL)]
    API --> DDB[(Amazon DynamoDB<br/>CloudCart_Users)]
    RDS --> P[Products and Orders]
    DDB --> UP[User Profiles]
```

### Technology Stack

| Layer | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Relational database | Amazon RDS for MySQL |
| NoSQL database | Amazon DynamoDB |
| AWS integration | AWS SDK for PHP |
| Configuration | vlucas/phpdotenv and `.env` |
| Runtime / tooling | PHP CLI, Composer, MySQL client, Bash |

## Application Design

CloudCart uses two database services for different data needs:

- **Amazon RDS for MySQL** stores relational application data, including products and orders.
- **Amazon DynamoDB** stores user profile records in the `CloudCart_Users` table.
- The PHP application connects to these services through dedicated configuration and model classes.
- Environment-specific values and credentials are loaded from a local `.env` file rather than being hard-coded into the application.

The `orders.user_id` value identifies a user record in DynamoDB. It is an application-level relationship; it is not a cross-database MySQL foreign key.

## Repository Structure

```text
cloudcart-platform/
├── api/
│   ├── helpers.php
│   ├── orders.php
│   ├── products.php
│   ├── setup_dynamo.php
│   └── users.php
├── config/
│   ├── config.php
│   ├── Database.php
│   └── DynamoClient.php
├── models/
│   ├── Order.php
│   ├── Product.php
│   └── User.php
├── scripts/
│   ├── 01-install-dependencies.sh
│   ├── 02-setup-environment.sh
│   ├── 03-verify-services.php
│   ├── 04-verify-project.sh
│   ├── 05-start-app.sh
│   ├── 06-stop-app.sh
│   ├── setup-all.sh
│   └── setup-rds.php
├── sql/
│   ├── dynamodb_setup.md
│   └── schema.sql
├── .env.example
├── composer.json
├── composer.lock
├── index.html
└── README.md
```

## AWS Resources

Configure the following resources in your own AWS account. Resource names below reflect the project environment; use your own values where appropriate.

### 1. Amazon RDS for MySQL

| Setting | Project value |
|---|---|
| DB instance identifier | `cloudcart-mysql` |
| Database name | `cloudcart_platform` |
| Port | `3306` |
| Engine | MySQL |
| Region used in this environment | `ap-southeast-2` |

The RDS database contains the `products` and `orders` tables. The SQL schema and initial product data are defined in `sql/schema.sql`.

### 2. Amazon DynamoDB

| Setting | Project value |
|---|---|
| Table name | `CloudCart_Users` |
| Partition key | `user_id` |
| Key type | String |
| Billing mode | On-demand / PAY_PER_REQUEST |

The table is designed with one partition key, `user_id`, and no sort key.

### 3. IAM permissions

The application IAM identity needs only the DynamoDB permissions required by the operations used by the application. The setup script also needs `dynamodb:CreateTable` if it is expected to create the table.

Do not commit AWS access keys or database passwords. Prefer an IAM role where the runtime supports it. If access keys are used for a lab, store them in `.env`, protect the file, and rotate or delete the keys after the lab.

## Prerequisites

- Linux environment with `apt-get` (the setup script is designed for Debian/Ubuntu-based lab environments).
- PHP CLI and required PHP extensions.
- Composer.
- Git.
- MySQL client.
- An AWS account with permission to use the configured RDS and DynamoDB resources.
- Network access from the lab environment to the AWS database endpoints.

The dependency installation script installs the PHP runtime dependencies and Composer packages. Review the script before running it in a production environment.

## Configuration

1. Clone the repository:

   ```bash
   git clone <YOUR_GITHUB_REPOSITORY_URL>
   cd cloudcart-platform
   ```

2. Create the local environment file:

   ```bash
   cp .env.example .env
   chmod 600 .env
   ```

3. Edit `.env` and provide your own values:

   ```dotenv
   AWS_REGION=ap-southeast-2
   AWS_ACCESS_KEY_ID=your_access_key
   AWS_SECRET_ACCESS_KEY=your_secret_key

   RDS_HOST=your-rds-endpoint
   RDS_PORT=3306
   RDS_DB_NAME=cloudcart_platform
   RDS_USER=your_database_user
   RDS_PASSWORD=your_database_password

   DYNAMODB_USERS_TABLE=CloudCart_Users
   DYNAMODB_ENDPOINT=
   ```

Never publish the real `.env` file. Keep `.env` in `.gitignore`; commit `.env.example` with placeholder values only.

## Installation and Deployment

### Automated setup

The project includes a setup script that runs the installation, environment checks, database setup, DynamoDB setup, verification, and application startup steps.

```bash
chmod +x scripts/*.sh
bash scripts/setup-all.sh
```

The setup script expects `.env` to be configured before the database and service checks can succeed. If the script reports missing configuration or permissions, correct the relevant environment variables or IAM permissions and rerun the failed step.

### Run individual steps

For troubleshooting or learning, run the stages separately:

```bash
# 1. Install system and PHP dependencies
bash scripts/01-install-dependencies.sh

# 2. Prepare/check the environment file
bash scripts/02-setup-environment.sh

# 3. Configure or verify the RDS database
php scripts/setup-rds.php

# 4. Create/validate the DynamoDB table
php api/setup_dynamo.php

# 5. Verify PHP project and connected services
bash scripts/04-verify-project.sh

# 6. Start the PHP development server
bash scripts/05-start-app.sh
```

The RDS setup script is designed to preserve an existing database containing both expected tables. It imports `sql/schema.sql` when the database is not yet initialized. Review the script and SQL before using it against important data.

### Access the application

The start script uses port `8000` by default. Open the Killercoda preview for port `8000`, or visit:

```text
http://localhost:8000
```

To stop the application:

```bash
bash scripts/06-stop-app.sh
```

For a local manual run, from the repository root:

```bash
php -S 0.0.0.0:8000
```

## API

The PHP API entry points are located in the `api/` directory:

| Endpoint file | Responsibility |
|---|---|
| `api/products.php` | Product API |
| `api/orders.php` | Order API |
| `api/users.php` | User API |
| `api/setup_dynamo.php` | DynamoDB table setup and schema validation |

Example request to check the products endpoint:

```bash
curl -i http://localhost:8000/api/products.php
```

The exact supported HTTP methods, request fields, and response formats are defined in the corresponding API files. Refer to those files when integrating another client.

## Verification and Troubleshooting

Run the project verification script:

```bash
bash scripts/04-verify-project.sh
```

Useful checks:

```bash
# PHP syntax checks
find api config models scripts -name '*.php' -print0 | xargs -0 -n1 php -l

# Composer dependency validation
composer validate

# Confirm the local application process
cat logs/php-server.pid 2>/dev/null
ps -ef | grep '[p]hp -S'

# Inspect application logs
tail -n 100 logs/php-server.log
```

Common issues:

- **RDS connection failure:** verify the endpoint, database name, username, password, port, and security-group inbound rule. Allow TCP `3306` only from the lab's current public IP where possible; do not expose the database to `0.0.0.0/0`.
- **DynamoDB access denied:** verify the AWS region, credentials or role, table name, and IAM permissions.
- **DynamoDB key-schema error:** confirm that `CloudCart_Users` has exactly one partition key named `user_id` of type String and no sort key.
- **Missing PHP extension:** rerun the dependency installation script and confirm the required PHP extension is enabled.
- **Port already in use:** stop the existing PHP server or choose another port if the start script supports it.

Do not paste AWS credentials, database passwords, or `.env` contents into issue reports or chat messages.

## Security Notes

- Keep `.env` out of version control.
- Use `chmod 600 .env` on Linux.
- Restrict the RDS security group to trusted source IPs or private network access.
- Use least-privilege IAM permissions.
- Do not use root AWS credentials for the application.
- Rotate and remove temporary lab access keys after use.
- Enable appropriate backups and review deletion protection before removing cloud resources.

## Cleanup

When the lab is complete, stop the local application:

```bash
bash scripts/06-stop-app.sh
```

AWS resources may continue to incur charges after the lab ends. Before deleting anything, confirm that the resources are no longer needed and that any required data has been backed up. Review and delete the RDS instance, DynamoDB table, IAM access keys/policies/user, and project-specific security group according to your AWS account's cleanup process. Do not delete shared or default VPC resources.

## Resume Project Description

**CloudCart – Cloud-Integrated E-Commerce Platform**  
*PHP, AWS RDS (MySQL), Amazon DynamoDB, AWS SDK for PHP, Composer, Bash*

- Developed a PHP-based e-commerce application integrating Amazon RDS for relational product and order data and Amazon DynamoDB for user profile storage.
- Implemented database connectivity through reusable PHP configuration and model components, with environment-based configuration for credentials and endpoints.
- Automated dependency installation, database initialization, DynamoDB table setup, application verification, and startup using Bash and PHP scripts.
- Applied cloud security practices including environment-variable-based secrets management, IAM permissions, and restricted database network access.

Adjust these bullets to match the features you personally implemented and can confidently explain in an interview.

## Interview Walkthrough

A concise way to explain the project:

> CloudCart is a PHP e-commerce application connected to two AWS database services. I used Amazon RDS for MySQL to store relational product and order data, and DynamoDB to store user profile records. I separated database connectivity into reusable PHP classes and loaded credentials and environment-specific settings from a `.env` file. I also created setup and verification scripts to install dependencies, initialize or validate the databases, check connectivity, and start the application.

Be prepared to explain:

1. Why relational product/order data is stored in RDS MySQL.
2. Why DynamoDB is used for user profile records.
3. How the PHP application loads configuration and connects to each service.
4. How IAM permissions and RDS security-group rules control access.
5. How the setup scripts make a fresh lab environment repeatable.

---

**Note:** This README documents the project architecture and setup workflow. Confirm endpoint methods, payload fields, and any additional business rules directly in the current source code before presenting them as implemented features.
