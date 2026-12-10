/*
 * POS M-Pesa payment modes
 *
 * Adds support for two ways a vendor can receive POS STK push payments:
 *
 *   own_credentials    The vendor supplies their own Daraja consumer key,
 *                      consumer secret, shortcode and passkey.
 *   isokoni_shortcode  The vendor supplies only a till or paybill number.
 *                      The STK push is authenticated with the Isokoni
 *                      platform credentials (isk_payment_methods, slug mpesa)
 *                      and PartyB is set to the vendor's till or paybill.
 *
 * Also creates isk_pos_stk_requests (if missing) and adds the columns the
 * POS status polling and the Safaricom status-query fallback rely on.
 *
 * Run once against the shared Isokoni database.
 */

ALTER TABLE isk_pos_vendor_mpesa
    ADD COLUMN mode ENUM('own_credentials','isokoni_shortcode')
        NOT NULL DEFAULT 'own_credentials' AFTER vendor_id,
    ADD COLUMN shortcode_type ENUM('paybill','till')
        NOT NULL DEFAULT 'paybill' AFTER shortcode,
    ADD COLUMN till_number VARCHAR(20) NULL AFTER shortcode_type;

CREATE TABLE IF NOT EXISTS isk_pos_stk_requests (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendor_id            INT UNSIGNED    NOT NULL,
    checkout_request_id  VARCHAR(120)    NOT NULL UNIQUE,
    merchant_request_id  VARCHAR(120)    NULL,
    sale_number          VARCHAR(60)     NULL,
    phone                VARCHAR(20)     NOT NULL,
    amount               DECIMAL(12,2)   NOT NULL,
    status               ENUM('pending','confirmed','failed') NOT NULL DEFAULT 'pending',
    mpesa_receipt        VARCHAR(60)     NULL,
    result_desc          VARCHAR(255)    NULL,
    created_at           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                           ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_vendor (vendor_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE isk_pos_stk_requests
    ADD COLUMN mode ENUM('own_credentials','isokoni_shortcode')
        NOT NULL DEFAULT 'own_credentials' AFTER vendor_id,
    ADD COLUMN party_b              VARCHAR(20) NULL AFTER amount,
    ADD COLUMN paid_amount          DECIMAL(12,2) NULL AFTER mpesa_receipt,
    ADD COLUMN last_queried_at      DATETIME NULL AFTER result_desc,
    ADD COLUMN callback_received_at DATETIME NULL AFTER last_queried_at;

/*
 * POS payments inbox
 *
 * One row per confirmed M-Pesa payment a store received, from either:
 *   stk  STK push confirmed by callback or status query
 *   c2b  customer paid the till/paybill directly (C2B confirmation,
 *        own_credentials vendors with registered C2B URLs)
 *
 * The POS lists unclaimed rows so the cashier can pick the payment that
 * belongs to the customer at the counter. claimed_at locks a row to one
 * sale so the same payment cannot complete two checkouts.
 */
CREATE TABLE IF NOT EXISTS isk_pos_mpesa_payments (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendor_id            INT UNSIGNED  NOT NULL,
    source               ENUM('stk','c2b') NOT NULL,
    trans_id             VARCHAR(40)   NULL,
    checkout_request_id  VARCHAR(120)  NULL,
    amount               DECIMAL(12,2) NOT NULL,
    payer_name           VARCHAR(150)  NULL,
    phone                VARCHAR(40)   NULL,
    bill_ref             VARCHAR(60)   NULL,
    shortcode            VARCHAR(20)   NULL,
    sale_number          VARCHAR(60)   NULL,
    paid_at              DATETIME      NOT NULL,
    claimed_at           DATETIME      NULL,
    claimed_sale_number  VARCHAR(60)   NULL,
    claimed_order_id     BIGINT UNSIGNED NULL,
    claimed_by           INT UNSIGNED  NULL,
    raw_payload          TEXT          NULL,
    created_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
                           ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_trans_id (trans_id),
    UNIQUE KEY uniq_checkout (checkout_request_id),
    INDEX idx_vendor_unclaimed (vendor_id, claimed_at, paid_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE isk_pos_vendor_mpesa
    ADD COLUMN c2b_registered_at   DATETIME     NULL AFTER last_tested_at,
    ADD COLUMN c2b_register_result VARCHAR(255) NULL AFTER c2b_registered_at;
