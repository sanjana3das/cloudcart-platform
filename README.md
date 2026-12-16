<img width="1117" height="461" alt="image" src="https://github.com/user-attachments/assets/3e22672b-d68c-4871-bbdb-279b199ccbaf" /># CloudCart – Cloud-Integrated E-Commerce Platform

CloudCart is a PHP-based e-commerce application that demonstrates how an application can use Amazon RDS for MySQL for relational product and order data, and Amazon DynamoDB for user profile data.

The project focuses on integrating an application with managed AWS database services, configuring the runtime environment securely, and automating setup and verification with shell and PHP scripts.

## 1. Architecture

The following diagram illustrates the overall CloudCart architecture, including the frontend, PHP backend, Amazon RDS for MySQL, and Amazon DynamoDB.

![CloudCart Architecture](images/cloudcart-architecture.png)

## 2. Technology Stack

| Layer | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Relational Database | Amazon RDS for MySQL |
| NoSQL Database | Amazon DynamoDB |
| AWS Integration | AWS SDK for PHP |
| Configuration | vlucas/phpdotenv and `.env` |
| Runtime / Tooling | PHP CLI, Composer, MySQL client, Bash |

## 3. Application Design

CloudCart uses two database services for different data needs:

- **Amazon RDS for MySQL:** Stores relational application data, including products and orders.
- **Amazon DynamoDB:** Stores user profile records in the `CloudCart_Users` table.
- The PHP application connects to these services through dedicated configuration and model classes.
- Environment-specific values and credentials are loaded from a local `.env` file rather than being hard-coded into the application.
- The `orders.user_id` value identifies a user record in DynamoDB. It is an application-level relationship; it is not a cross-database MySQL foreign key.

## 4. Repository Structure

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
├── images/
│   ├── cloudcart-architecture.png
│   ├── RDS1
│   ├── DynamoDb1.png
│   └── mysql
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

## 5. AWS Resources

Configure the following resources in your own AWS account. Resource names below reflect the project environment; use your own values where appropriate.

### 5.1 Amazon RDS for MySQL

| Setting | Project Value |
|---|---|
| DB Instance Identifier | `cloudcart-mysql` |
| Database Name | `cloudcart_platform` |
| Port | `3306` |
| Engine | MySQL |
| Region Used in This Environment | `ap-southeast-2` |

The RDS database contains the `products` and `orders` tables. The SQL schema and initial product data are defined in `sql/schema.sql`.

**IAM and Security Group Setup**

1. Create an IAM policy that gives the CloudCart application user permission to access the required DynamoDB table operations.
2. ![CloudCart Architecture](images/IamPolicy1.png)
3. Create an access key and secret access key for the application IAM identity.
4.  ![CloudCart Architecture](images/aceeskey2.png)
5. Create a security group with the following configuration.
6. ![CloudCart Architecture](images/security_group3.png)

**Security Group Basic Details**

| Field | Value |
|---|---|
| Security Group Name | `cloudcart-rds-sg` |
| Description | Allow CloudCart app to access RDS MySQL |
| VPC | Default VPC |

**Inbound Rules**

| Field | Value |
|---|---|
| Type | MySQL/Aurora |
| Protocol | TCP |
| Port | 3306 |
| Source | Custom |
| Source CIDR | `YOUR_PUBLIC_IP/32` |

**RDS Security Group Configuration**

![RDS Security Group](images/RDS1)

Create the RDS instance in the same AWS region as DynamoDB.

**Amazon RDS Instance**

![Amazon RDS](images/RDS1)

### 5.2 Amazon DynamoDB

| Setting | Project Value |
|---|---|
| Table Name | `CloudCart_Users` |
| Partition Key | `user_id` |
| Key Type | String |
| Billing Mode | On-demand / PAY_PER_REQUEST |

The table is designed with one partition key, `user_id`, and no sort key.

**Create DynamoDB Table**

![DynamoDB Table](images/DynamoDb1.png)

### 5.3 Install MySQL

![MySQL Installation](images/Mysql)

### 5.4 Test the MySQL Connection

![MySQL Connection Test](images/mysql2.png)

### 5.5 IAM Permissions

The application IAM identity needs only the DynamoDB permissions required by the operations used by the application. The setup script also needs `dynamodb:CreateTable` if it is expected to create the table.

Do not commit AWS access keys or database passwords. Prefer an IAM role where the runtime supports it. If access keys are used for a lab, store them in `.env`, protect the file, and rotate or delete the keys after the lab.

## 6. Prerequisites

- Linux environment with `apt-get` (the setup script is designed for Debian/Ubuntu-based lab environments).
- PHP CLI and required PHP extensions.
- Composer.
- Git.
- MySQL client.
- An AWS account with permission to use the configured RDS and DynamoDB resources.
- Network access from the lab environment to the AWS database endpoints.

The dependency installation script installs the PHP runtime dependencies and Composer packages. Review the script before running it in a production environment.

## 7. Configuration

### Clone the Repository

```bash
git clone <YOUR_GITHUB_REPOSITORY_URL>
cd cloudcart-platform
```

### Create the Local Environment File

```bash
cp .env.example .env
chmod 600 .env
```

Edit `.env` and provide your own values:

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

## 8. Installation and Deployment

### 8.1 Automated Setup

The project includes a setup script that runs the installation, environment checks, database setup, DynamoDB setup, verification, and application startup steps.

```bash
chmod +x scripts/*.sh
bash scripts/setup-all.sh
```

The setup script expects `.env` to be configured before the database and service checks can succeed. If the script reports missing configuration or permissions, correct the relevant environment variables or IAM permissions and rerun the failed step.

### 8.2 Run Individual Steps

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

### 8.3 Access the Application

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

## 9. API

The PHP API entry points are located in the `api/` directory:

| Endpoint File | Responsibility |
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

## 10. Flow Connection

![CloudCart Architecture](images/flow.png)

### 10.1 File Responsibilities

| File | Responsibility |
|---|---|
| `index.html` | Frontend interface; sends API requests and displays responses. |
| `api/products.php` | Handles product CRUD operations through the Product model. |
| `api/orders.php` | Handles order operations and order requests. |
| `api/users.php` | Handles user profile operations through DynamoDB. |
| `api/helpers.php` | Provides reusable JSON parsing, validation, and response functions. |
| `api/setup_dynamo.php` | Creates and validates the DynamoDB table. |
| `models/Product.php` | Contains product business logic and MySQL queries. |
| `models/Order.php` | Handles order processing, stock validation, and transactions. |
| `models/User.php` | Manages user profile records in DynamoDB. |
| `config/config.php` | Loads environment variables and application configuration. |
| `config/Database.php` | Establishes PDO connection to Amazon RDS MySQL. |
| `config/DynamoClient.php` | Initializes the AWS DynamoDB client and Marshaler. |
| `sql/schema.sql` | Creates the MySQL database, tables, and sample product records. |
| `sql/dynamodb_setup.md` | Documents DynamoDB table configuration. |
| `composer.json` | Defines PHP dependencies and autoload configuration. |
| `composer.lock` | Locks dependency versions. |
| `.env.example` | Provides a template for environment variables. |
| `.env` | Stores local database and AWS configuration; excluded from Git. |

### 10.2 Automation Scripts

| Script | Purpose |
|---|---|
| `01-install-dependencies.sh` | Installs required system packages, PHP extensions, and Composer dependencies. |
| `02-setup-environment.sh` | Creates and validates the environment configuration. |
| `03-verify-services.php` | Checks RDS and DynamoDB connectivity and schemas. |
| `04-verify-project.sh` | Validates PHP syntax, Composer requirements, and services. |
| `05-start-app.sh` | Starts the PHP development server. |
| `06-stop-app.sh` | Stops the running application. |
| `setup-rds.php` | Initializes or validates the RDS database. |
| `setup-all.sh` | Automates the complete setup and application startup process. |

### 10.3 Application Request Flow

**Product Operations – Amazon RDS MySQL**

```text
Browser
   |
   v
index.html
   |
   v
products.php
   |
   v
Product.php
   |
   v
Database.php
   |
   v
PDO
   |
   v
Amazon RDS MySQL
   |
   v
JSON Response
   |
   v
Frontend
```

**Order Operations – Amazon RDS MySQL**

```text
Browser
   |
   v
index.html
   |
   v
orders.php
   |
   v
Order.php
   |
   v
Database.php
   |
   v
RDS MySQL
   |
   v
Validate Stock
   |
   v
Create Order
   |
   v
Update Stock
   |
   v
Return Response
```

**User Operations – Amazon DynamoDB**

```text
Browser
   |
   v
index.html
   |
   v
users.php
   |
   v
User.php
   |
   v
DynamoClient.php
   |
   v
AWS SDK
   |
   v
Amazon DynamoDB
   |
   v
JSON Response
   |
   v
Frontend
```

### 10.4 Configuration and Dependency Flow

- `.env` stores AWS credentials, region, and RDS connection details.
- `config.php` loads environment variables using `vlucas/phpdotenv`.
- `Database.php` provides the MySQL PDO connection.
- `DynamoClient.php` initializes the DynamoDB client using the AWS SDK.
- `composer.json` defines dependencies, while `composer.lock` maintains consistent versions.
- Composer Autoload loads the required PHP libraries and configured classes.

### 10.5 Database Architecture

| AWS Service | Data Stored | Connection |
|---|---|---|
| Amazon RDS MySQL | Products and Orders | PHP PDO |
| Amazon DynamoDB | User Profiles | AWS SDK for PHP |

The `orders` table stores the user's DynamoDB `user_id` to associate orders with user profiles. This is an application-level relationship, not a cross-database foreign key.

### 10.6 Overall Workflow

1. The customer accesses CloudCart through the browser.
2. `index.html` sends HTTP requests to the PHP API endpoints.
3. API files validate requests and invoke the appropriate model.
4. Models execute business logic and database operations.
5. Configuration files provide the required AWS database connections.
6. RDS or DynamoDB processes the request.
7. The API returns a JSON response to the frontend.
8. The frontend displays the result to the customer.

This layered structure separates application responsibilities and demonstrates integration between PHP, Amazon RDS, and Amazon DynamoDB.

## 11. Verification and Troubleshooting

Run the project verification script:

```bash
bash scripts/04-verify-project.sh
```

### Useful Checks

**PHP Syntax Checks**

```bash
find api config models scripts -name '*.php' -print0 | xargs -0 -n1 php -l
```

**Composer Dependency Validation**

```bash
composer validate
```

**Confirm the Local Application Process**

```bash
cat logs/php-server.pid 2>/dev/null
ps -ef | grep '[p]hp -S'
```

**Inspect Application Logs**

```bash
tail -n 100 logs/php-server.log
```

## 12. Security Notes

- Keep `.env` out of version control.
- Use `chmod 600 .env` on Linux.
- Restrict the RDS security group to trusted source IPs or private network access.
- Use least-privilege IAM permissions.
- Do not use root AWS credentials for the application.
- Rotate and remove temporary lab access keys after use.
- Enable appropriate backups and review deletion protection before removing cloud resources.

## 13. Cleanup

When the lab is complete, stop the local application:

```bash
bash scripts/06-stop-app.sh
```

## 14. Project Summary

### CloudCart – Cloud-Integrated E-Commerce Platform

**Technologies:** PHP, AWS RDS (MySQL), Amazon DynamoDB, AWS SDK for PHP, Composer, Bash

- Developed a PHP-based e-commerce application integrating Amazon RDS for relational product and order data and Amazon DynamoDB for user profile storage.
- Implemented database connectivity through reusable PHP configuration and model components, with environment-based configuration for credentials and endpoints.
- Automated dependency installation, database initialization, DynamoDB table setup, application verification, and startup using Bash and PHP scripts.
- Applied cloud security practices including environment-variable-based secrets management, IAM permissions, and restricted database network access.

### Project Explanation

CloudCart is a PHP e-commerce application connected to two AWS database services. I used Amazon RDS for MySQL to store relational product and order data, and DynamoDB to store user profile records. I separated database connectivity into reusable PHP classes and loaded credentials and environment-specific settings from a `.env` file.
