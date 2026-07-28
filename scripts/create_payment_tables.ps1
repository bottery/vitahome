$migrationsDir = "c:\xampp\htdocs\VitaHome\database\migrations"
if (-not (Test-Path $migrationsDir)) {
    New-Item -ItemType Directory -Path $migrationsDir | Out-Null
}

$sql = @"
CREATE TABLE `payment_methods` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `provider_name` VARCHAR(50) NOT NULL COMMENT 'stripe, payu, mercadopago, manual',
    `type` VARCHAR(50) NOT NULL COMMENT 'credit_card, transfer, cash',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_intents` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `solicitud_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `currency` VARCHAR(3) NOT NULL DEFAULT 'COP',
    `status` VARCHAR(20) NOT NULL DEFAULT 'PENDING' COMMENT 'PENDING, REQUIRES_ACTION, SUCCEEDED, CANCELED',
    `provider_intent_id` VARCHAR(100) NULL COMMENT 'Stripe PaymentIntent ID or PayU orderId',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `payment_intent_id` INT UNSIGNED NOT NULL,
    `solicitud_id` INT UNSIGNED NOT NULL,
    `payment_method_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'AUTHORIZED' COMMENT 'AUTHORIZED, COMPLETED, FAILED, REFUNDED',
    `provider_reference` VARCHAR(100) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`payment_intent_id`) REFERENCES `payment_intents`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_transactions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `payment_id` INT UNSIGNED NOT NULL,
    `transaction_type` VARCHAR(20) NOT NULL COMMENT 'AUTHORIZATION, CAPTURE, REFUND, CHARGEBACK',
    `amount` DECIMAL(10,2) NOT NULL,
    `status` VARCHAR(20) NOT NULL COMMENT 'SUCCESS, FAILED',
    `provider_response` TEXT NULL COMMENT 'JSON response from gateway',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`payment_id`) REFERENCES `payments`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"@

Set-Content -Path "$migrationsDir\002_payment_domain.sql" -Value $sql -Encoding UTF8
