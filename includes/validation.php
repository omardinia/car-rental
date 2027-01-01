<?php
/**
 * Server‑Side Validation Helpers
 *
 * Provides a Validator class with static methods for validating input.
 * Each method returns an error message string on failure, or null on success.
 */

class Validator
{
    public static function required($value, string $fieldName): ?string
    {
        if (is_array($value)) {
            return empty($value) ? "{$fieldName} is required." : null;
        }
        return (trim((string)$value) === '') ? "{$fieldName} is required." : null;
    }

    public static function email($value, string $fieldName): ?string
    {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return "{$fieldName} must be a valid email address.";
        }
        return null;
    }

    public static function phone($value, string $fieldName): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string)$value);
        if (strlen($digits) < 7) {
            return "{$fieldName} must contain at least 7 digits.";
        }
        return null;
    }

    public static function date($value, string $fieldName, string $format = 'Y-m-d'): ?string
    {
        if (!$value) {
            return "{$fieldName} is required.";
        }
        $d = DateTime::createFromFormat($format, $value);
        if (!$d || $d->format($format) !== $value) {
            return "{$fieldName} must be a valid date in the format {$format}.";
        }
        return null;
    }

    public static function integer($value, string $fieldName): ?string
    {
        if (!filter_var($value, FILTER_VALIDATE_INT)) {
            return "{$fieldName} must be a whole number.";
        }
        return null;
    }

    public static function numeric($value, string $fieldName): ?string
    {
        if (!is_numeric($value)) {
            return "{$fieldName} must be a number.";
        }
        return null;
    }

    public static function id($value, string $fieldName): ?string
    {
        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($int === false) {
            return "{$fieldName} must be a valid positive integer.";
        }
        return null;
    }

    public static function minLength($value, string $fieldName, int $min): ?string
    {
        if (mb_strlen(trim((string)$value)) < $min) {
            return "{$fieldName} must be at least {$min} characters.";
        }
        return null;
    }

    public static function maxLength($value, string $fieldName, int $max): ?string
    {
        if (mb_strlen(trim((string)$value)) > $max) {
            return "{$fieldName} must not exceed {$max} characters.";
        }
        return null;
    }

    public static function inArray($value, string $fieldName, array $allowed): ?string
    {
        if (!in_array($value, $allowed, true)) {
            $list = implode(', ', $allowed);
            return "{$fieldName} must be one of: {$list}.";
        }
        return null;
    }

    public static function bookingDates(string $pickupDate, string $returnDate, bool $allowPast = false): array
    {
        $errors = [];
        $pickupErr = self::date($pickupDate, 'Pickup date');
        if ($pickupErr) $errors['pickup_date'] = $pickupErr;
        $returnErr = self::date($returnDate, 'Return date');
        if ($returnErr) $errors['return_date'] = $returnErr;
        if (empty($errors['pickup_date']) && empty($errors['return_date'])) {
            $pickup = new DateTime($pickupDate);
            $return = new DateTime($returnDate);
            if ($pickup >= $return) $errors['return_date'] = 'Return date must be after pickup date.';
            if (!$allowPast) {
                $today = new DateTime('today');
                if ($pickup < $today) $errors['pickup_date'] = 'Pickup date cannot be in the past.';
            }
        }
        return $errors;
    }

    /**
     * Validate vehicle form data.
     * Category is now required for both create and update.
     */
    public static function vehicleData(array $data, bool $isUpdate = false): array
    {
        $errors = [];

        // Required fields for creation
        if (!$isUpdate) {
            if (self::required($data['brand'] ?? null, 'Brand')) $errors['brand'] = self::required($data['brand'] ?? null, 'Brand');
            if (self::required($data['model'] ?? null, 'Model')) $errors['model'] = self::required($data['model'] ?? null, 'Model');
            if (self::required($data['registration_number'] ?? null, 'Registration number')) $errors['registration_number'] = self::required($data['registration_number'] ?? null, 'Registration number');
        }

        // Category validation (required)
        if (empty($data['category_id'])) {
            $errors['category_id'] = 'Category is required.';
        } elseif (self::id($data['category_id'], 'Category ID')) {
            $errors['category_id'] = self::id($data['category_id'], 'Category ID');
        }

        // Year validation
        if (!empty($data['year'])) {
            $year = filter_var($data['year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => (int)date('Y')+1]]);
            if ($year === false) {
                $errors['year'] = 'Year must be between 2000 and ' . ((int)date('Y')+1) . '.';
            }
        } elseif (!$isUpdate) {
            $errors['year'] = 'Year is required.';
        }

        // Daily price
        if (!empty($data['daily_price'])) {
            $price = filter_var($data['daily_price'], FILTER_VALIDATE_FLOAT);
            if ($price === false || $price < 0) {
                $errors['daily_price'] = 'Daily price must be a positive number.';
            }
        } elseif (!$isUpdate) {
            $errors['daily_price'] = 'Daily price is required.';
        }

        // Status
        if (!empty($data['status'])) {
            $allowed = ['active', 'maintenance', 'inactive'];
            if (!in_array($data['status'], $allowed, true)) {
                $errors['status'] = 'Invalid vehicle status.';
            }
        }

        return $errors;
    }

    public static function customerData(array $data, bool $isUpdate = false): array
    {
        $errors = [];
        $requiredFields = ['first_name', 'last_name', 'email'];
        foreach ($requiredFields as $field) {
            if (empty($data[$field]) && !$isUpdate) {
                $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
            }
        }
        if (!empty($data['email'])) {
            if (self::email($data['email'], 'Email')) $errors['email'] = self::email($data['email'], 'Email');
        }
        if (!empty($data['phone'])) {
            if (self::phone($data['phone'], 'Phone')) $errors['phone'] = self::phone($data['phone'], 'Phone');
        }
        if (!empty($data['driving_license_expiry'])) {
            $dateErr = self::date($data['driving_license_expiry'], 'License expiry');
            if ($dateErr) $errors['driving_license_expiry'] = $dateErr;
        }
        if (!empty($data['verification_status'])) {
            $allowed = ['pending', 'verified', 'rejected'];
            if (!in_array($data['verification_status'], $allowed, true)) {
                $errors['verification_status'] = 'Invalid verification status.';
            }
        }
        return $errors;
    }
}