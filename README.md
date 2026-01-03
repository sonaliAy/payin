# Payin System

A robust, secure payment intent generation and status checking system implemented in Laravel.

## Features
- **Secure Communication**: AES-256-GCM encryption for all API request and response bodies.
- **Header Validation**: Strict checks for `client_secret` and `serviceid`.
- **Transaction Management**: Tracks transaction lifecycles in MySQL.
- **Banking Integration**: Service layer pattern for easy integration with upstream banking providers.
- **Merchant Callbacks**: Asynchronous notification system using Laravel Jobs.

## Prerequisites
- PHP 8.2+
- Composer
- MySQL 8.0+

## Installation

1.  **Clone & Setup**
    ```bash
    git clone <repository-url>
    cd payin
    composer install
    ```

2.  **Environment Configuration**
    Copy `.env.example` to `.env` and configure the following:

    **Database**:
    ```dotenv
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=payin
    DB_USERNAME=root
    DB_PASSWORD=your_password
    ```

    **Payin Security** (Keys & Auth):
    ```dotenv
    # Header Validation
    PAYIN_CLIENT_SECRET=test_secret
    PAYIN_SERVICE_ID=test_service_id

    # AES-256-GCM Key (32 bytes, Base64 Encoded)
    PAYIN_ENCRYPTION_KEY=MTIzNDU2Nzg5MDEyMzQ1Njc4OTAxMjM0NTY3ODkwMTI=
    ```

    **Banking Provider Config**:
    ```dotenv
    BANK_BASE_URL=https://api.bank.com
    BANK_CLIENT_ID=bank_id
    BANK_CLIENT_SECRET=bank_secret
    ```

3.  **Database Migration**
    ```bash
    php artisan migrate
    ```

## API Documentation

**Base URL**: `/payin/api/v2/t12/external/upi/qr`

### 1. Generate Intent
- **Endpoint**: `POST /generate/intent`
- **Method**: POST
- **Headers**:
    - `client_secret`: Matches `PAYIN_CLIENT_SECRET`
    - `serviceid`: Matches `PAYIN_SERVICE_ID`
- **Body**: Encrypted JSON containing `amount`, `refId`, `remark`.
- **Response**: Encrypted JSON containing the UPI intent string and transaction details.

### 2. Check Status
- **Endpoint**: `POST /status`
- **Method**: POST
- **Headers**: Same as above.
- **Body**: Encrypted JSON containing `transactionId` or `refId`.
- **Response**: Encrypted JSON containing transaction status and details.

## Project Structure

- **Controller**: `app/Http/Controllers/PayinController.php`
    - Handles the core API logic and request validation.
- **Middleware**: `app/Http/Middleware/PayinSecurityMiddleware.php`
    - Handles AES-256-GCM Encryption (Response) and Decryption (Request).
- **Services**:
    - `app/Services/PayinEncryptionService.php`: Encapsulates encryption logic.
    - `app/Services/BankingProviderService.php`: API Integration layer for the upstream bank.
- **Jobs**: `app/Jobs/SendMerchantCallback.php`
    - Handles sending asynchronous callbacks (webhooks) to the merchant on success.
- **Models**: `app/Models/Transaction.php`
    - Database model representing the `transactions` table.

## Implementation Roadmap (Next Steps)

To go to production, complete the following:

1.  **Banking Integration**:
    - Open `app/Services/BankingProviderService.php`.
    - Replace the placeholder `fetchIntent` method with the actual HTTP request to your banking provider using `Illuminate\Support\Facades\Http`.
    - Map the bank's response to the expected return format.

2.  **Incoming Webhooks**:
    - Create a new endpoint (e.g., `POST /api/bank/webhook`) to receive real-time status updates from the bank.
    - Update the `transactions` table based on this webhook data.

3.  **Production Deployment**:
    - Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`.
    - Ensure your MySQL database is secured.
    - Set up a Queue Worker to process callbacks:
        ```bash
        php artisan queue:work
        ```

## Verification
A helper script is included to verify the encryption and API flow locally:

```bash
php verify_payin.php
```
*Note: Check `verify_payin.php` to ensure `$baseUrl` matches your local server port (e.g., 8000 or 8001).*

## Database Setup & Fixes (Local/XAMPP)

If you hit database connection or missing-table errors during local testing, the following steps were performed to get the project working with XAMPP's MySQL (default root user):

- I updated the `.env` file to match the local XAMPP MySQL defaults:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=payin
DB_USERNAME=root
DB_PASSWORD=
```

- Commands run to ensure Laravel reads the new settings and creates required tables:

```bash
php artisan config:clear
php artisan cache:clear
php artisan migrate --force
php verify_payin.php
```

- I also verified the PHP PDO MySQL driver is available (example):

```bash
php -r "print_r(PDO::getAvailableDrivers());"
```

- Notes:
    - If your local MySQL uses a non-empty password, set `DB_PASSWORD` in `.env` accordingly and run `php artisan config:clear` again.
    - The `cache`, `jobs`, and `transactions` tables are created by the migrations; missing-table errors are resolved by running `php artisan migrate`.
    - If you prefer not to use database-backed cache/session/queue locally, change `CACHE_STORE`, `SESSION_DRIVER`, and `QUEUE_CONNECTION` in `.env` to `file`.
