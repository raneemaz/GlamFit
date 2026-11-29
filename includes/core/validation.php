<?php
/**
 * Reusable input validation, shared by HTML forms and the JSON API.
 *
 *   $data = Validator::of($_POST)
 *     ->email('email', 'Email')
 *     ->str('name', 'Name', ['max' => 100])
 *     ->int('age', 'Age', 12, 100)
 *     ->validate();   // returns clean values, or throws ValidationError with one message per field
 */
final class Validator {
  private array $input;
  private array $clean = [];
  private array $errors = [];

  private function __construct(array $input) {
    $this->input = $input;
  }

  public static function of(array $input): self {
    return new self($input);
  }

  private function raw(string $field) {
    return $this->input[$field] ?? null;
  }

  private function addError(string $field, string $message): void {
    if (!isset($this->errors[$field])) {
      $this->errors[$field] = $message;
    }
  }

  /**
   * Text. Options: required (true), min, max (255), pattern (regex), message (for pattern),
   * trim (true), multiline (false: line breaks and control characters are refused).
   */
  public function str(string $field, string $label, array $o = []): self {
    $o += ['required' => true, 'min' => 0, 'max' => 255, 'pattern' => null, 'message' => null, 'trim' => true, 'multiline' => false];
    $v = $this->raw($field);
    $v = is_scalar($v) ? (string)$v : '';
    if ($o['trim']) $v = trim($v);

    if ($v === '') {
      if ($o['required']) $this->addError($field, "$label is required.");
      $this->clean[$field] = '';
      return $this;
    }
    // Broken UTF-8 would also break JSON output; control characters have no place in text fields,
    // and one-line fields (names, emails, phones) must never carry line breaks (header injection).
    $controls = $o['multiline'] ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    if (!mb_check_encoding($v, 'UTF-8') || preg_match($controls, $v)) {
      $this->addError($field, $o['multiline'] ? "$label contains characters that are not allowed." : "$label must be a single line of plain text.");
      $this->clean[$field] = '';
      return $this;
    }
    $len = mb_strlen($v);
    if ($len < $o['min']) {
      $this->addError($field, "$label must be at least {$o['min']} characters.");
    } elseif ($len > $o['max']) {
      $this->addError($field, "$label must be at most {$o['max']} characters.");
    } elseif ($o['pattern'] && !preg_match($o['pattern'], $v)) {
      $this->addError($field, $o['message'] ?? "Please enter a valid " . strtolower($label) . ".");
    }
    $this->clean[$field] = $v;
    return $this;
  }

  /** A person's name: letters, spaces, apostrophes and hyphens. */
  public function name(string $field, string $label, int $max = 100): self {
    return $this->str($field, $label, [
      'max' => $max,
      'pattern' => "/^[\p{L}][\p{L} '\-]*$/u",
      'message' => "$label can only contain letters, spaces, apostrophes and hyphens.",
    ]);
  }

  public function email(string $field, string $label = 'Email', bool $required = true): self {
    $this->str($field, $label, ['required' => $required, 'max' => 255]);
    $v = $this->clean[$field] ?? '';
    if ($v !== '' && !isset($this->errors[$field]) && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
      $this->addError($field, 'Please enter a valid email.');
    }
    return $this;
  }

  /** Raw password (not trimmed). */
  public function password(string $field, string $label = 'Password', int $min = 8, int $max = 72): self {
    return $this->str($field, $label, ['min' => $min, 'max' => $max, 'trim' => false]);
  }

  public function int(string $field, string $label, ?int $min = null, ?int $max = null, bool $required = true): self {
    $v = $this->raw($field);
    if ($v === null || $v === '') {
      if ($required) $this->addError($field, "$label is required.");
      $this->clean[$field] = null;
      return $this;
    }
    if (!is_scalar($v) || !preg_match('/^-?\d+$/', trim((string)$v))) {
      $this->addError($field, "$label must be a whole number.");
      $this->clean[$field] = null;
      return $this;
    }
    $n = (int)$v;
    if (($min !== null && $n < $min) || ($max !== null && $n > $max)) {
      $range = $min !== null && $max !== null ? "between $min and $max" : ($min !== null ? "at least $min" : "at most $max");
      $this->addError($field, "$label must be $range.");
    }
    $this->clean[$field] = $n;
    return $this;
  }

  /** One of a fixed list of values. */
  public function in(string $field, string $label, array $allowed, bool $required = true): self {
    $v = $this->raw($field);
    $v = is_scalar($v) ? trim((string)$v) : '';
    if ($v === '' && !$required) {
      $this->clean[$field] = '';
      return $this;
    }
    if (!in_array($v, $allowed, true)) {
      $this->addError($field, "Please choose a valid " . strtolower($label) . ".");
    }
    $this->clean[$field] = $v;
    return $this;
  }

  /** Several values from a fixed list (e.g. checkboxes), kept in the list's order. */
  public function many(string $field, string $label, array $allowed, int $minCount = 1): self {
    $v = $this->raw($field);
    $picked = is_array($v) ? $v : [];
    $clean = array_values(array_filter($allowed, fn($a) => in_array($a, $picked, true)));
    if (count($clean) < $minCount) {
      $this->addError($field, $minCount === 1 ? "Please select at least one " . strtolower($label) . "." : "Please select at least $minCount " . strtolower($label) . ".");
    }
    $this->clean[$field] = $clean;
    return $this;
  }

  public function bool(string $field): self {
    $v = $this->raw($field);
    $this->clean[$field] = in_array($v, [true, 1, '1', 'on', 'true', 'yes'], true);
    return $this;
  }

  /** Adds an error when $ok is false (for rules that need other fields or the database). */
  public function rule(bool $ok, string $field, string $message): self {
    if (!$ok) $this->addError($field, $message);
    return $this;
  }

  public function errors(): array {
    return $this->errors;
  }

  public function value(string $field) {
    return $this->clean[$field] ?? null;
  }

  /** Clean values, or a ValidationError whose message joins every field message. */
  public function validate(): array {
    if ($this->errors) {
      throw new ValidationError(implode(' ', array_values($this->errors)), $this->errors);
    }
    return $this->clean;
  }
}
