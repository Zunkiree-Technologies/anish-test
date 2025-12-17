<?php
/**
 * Prime Tiles - Input Validator
 * Simple validation utility
 */

class Validator {
    private $data;
    private $errors = [];

    public function __construct($data) {
        $this->data = $data;
    }

    /**
     * Check if a field is required
     */
    public function required($field, $message = null) {
        $value = $this->getValue($field);

        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            $this->errors[$field] = $message ?? "$field is required";
        }

        return $this;
    }

    /**
     * Check minimum length
     */
    public function minLength($field, $min, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && strlen($value) < $min) {
            $this->errors[$field] = $message ?? "$field must be at least $min characters";
        }

        return $this;
    }

    /**
     * Check maximum length
     */
    public function maxLength($field, $max, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && strlen($value) > $max) {
            $this->errors[$field] = $message ?? "$field must be at most $max characters";
        }

        return $this;
    }

    /**
     * Validate email format
     */
    public function email($field, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = $message ?? "$field must be a valid email address";
        }

        return $this;
    }

    /**
     * Validate numeric value
     */
    public function numeric($field, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && $value !== '' && !is_numeric($value)) {
            $this->errors[$field] = $message ?? "$field must be numeric";
        }

        return $this;
    }

    /**
     * Validate integer value
     */
    public function integer($field, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_INT)) {
            $this->errors[$field] = $message ?? "$field must be an integer";
        }

        return $this;
    }

    /**
     * Validate URL format
     */
    public function url($field, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) {
            $this->errors[$field] = $message ?? "$field must be a valid URL";
        }

        return $this;
    }

    /**
     * Validate value is in array
     */
    public function in($field, $values, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && $value !== '' && !in_array($value, $values)) {
            $this->errors[$field] = $message ?? "$field must be one of: " . implode(', ', $values);
        }

        return $this;
    }

    /**
     * Validate minimum value
     */
    public function min($field, $min, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && is_numeric($value) && $value < $min) {
            $this->errors[$field] = $message ?? "$field must be at least $min";
        }

        return $this;
    }

    /**
     * Validate maximum value
     */
    public function max($field, $max, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && is_numeric($value) && $value > $max) {
            $this->errors[$field] = $message ?? "$field must be at most $max";
        }

        return $this;
    }

    /**
     * Validate using regex pattern
     */
    public function pattern($field, $pattern, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && $value !== '' && !preg_match($pattern, $value)) {
            $this->errors[$field] = $message ?? "$field format is invalid";
        }

        return $this;
    }

    /**
     * Validate phone number (basic)
     */
    public function phone($field, $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && $value !== '') {
            $cleaned = preg_replace('/[^0-9+]/', '', $value);
            if (strlen($cleaned) < 10 || strlen($cleaned) > 15) {
                $this->errors[$field] = $message ?? "$field must be a valid phone number";
            }
        }

        return $this;
    }

    /**
     * Validate date format
     */
    public function date($field, $format = 'Y-m-d', $message = null) {
        $value = $this->getValue($field);

        if ($value !== null && $value !== '') {
            $date = DateTime::createFromFormat($format, $value);
            if (!$date || $date->format($format) !== $value) {
                $this->errors[$field] = $message ?? "$field must be a valid date";
            }
        }

        return $this;
    }

    /**
     * Custom validation callback
     */
    public function custom($field, $callback, $message = null) {
        $value = $this->getValue($field);

        if (!$callback($value, $this->data)) {
            $this->errors[$field] = $message ?? "$field is invalid";
        }

        return $this;
    }

    /**
     * Get value from data (supports nested keys with dot notation)
     */
    private function getValue($field) {
        $keys = explode('.', $field);
        $value = $this->data;

        foreach ($keys as $key) {
            if (is_array($value) && array_key_exists($key, $value)) {
                $value = $value[$key];
            } else {
                return null;
            }
        }

        return $value;
    }

    /**
     * Check if validation passes
     */
    public function passes() {
        return empty($this->errors);
    }

    /**
     * Check if validation fails
     */
    public function fails() {
        return !$this->passes();
    }

    /**
     * Get validation errors
     */
    public function errors() {
        return $this->errors;
    }

    /**
     * Get first error
     */
    public function firstError() {
        return !empty($this->errors) ? reset($this->errors) : null;
    }

    /**
     * Add a custom error
     */
    public function addError($field, $message) {
        $this->errors[$field] = $message;
        return $this;
    }

    /**
     * Sanitize string input
     */
    public static function sanitize($value) {
        if (is_string($value)) {
            return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
        }
        return $value;
    }

    /**
     * Sanitize array recursively
     */
    public static function sanitizeArray($data) {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = self::sanitizeArray($value);
            } else {
                $sanitized[$key] = self::sanitize($value);
            }
        }

        return $sanitized;
    }
}
