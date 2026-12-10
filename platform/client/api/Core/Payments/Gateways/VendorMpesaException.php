<?php

/*
 * VendorMpesaException
 *
 * Raised by the POS M-Pesa gateway and settings service for problems whose
 * message is safe to show to the vendor or cashier: missing or incomplete
 * settings, invalid phone numbers, and errors returned by Safaricom.
 * Any other exception type is treated as internal and never shown verbatim.
 */

declare(strict_types=1);

namespace Isokoni\Api\Core\Payments\Gateways;

use Exception;

class VendorMpesaException extends Exception
{
}
