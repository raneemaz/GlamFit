<?php
/**
 * Application errors. Anything thrown as an AppError carries a message that is safe to show
 * to the user and an HTTP status; anything else is treated as an internal error (logged, generic reply).
 */

class AppError extends RuntimeException {
  public int $status = 400;
  public string $errorCode = 'bad_request';
  /** @var array<string,string> field => message */
  public array $fields = [];

  public function __construct(string $message, array $fields = []) {
    parent::__construct($message);
    $this->fields = $fields;
  }
}

/** Input did not pass validation (422). $fields holds one message per invalid field. */
class ValidationError extends AppError {
  public int $status = 422;
  public string $errorCode = 'validation_failed';
}

/** Wrong email or password (401). Extends ValidationError so login forms show it like any form error. */
class InvalidCredentialsError extends ValidationError {
  public int $status = 401;
  public string $errorCode = 'invalid_credentials';
}

/** Login locked after too many failed attempts (429). */
class TooManyAttemptsError extends ValidationError {
  public int $status = 429;
  public string $errorCode = 'too_many_attempts';
}

/** A business rule blocked the action, e.g. a full session or a second membership (409). */
class BookingError extends AppError {
  public int $status = 409;
  public string $errorCode = 'conflict';
}

class NotFoundError extends AppError {
  public int $status = 404;
  public string $errorCode = 'not_found';
}

class AuthRequiredError extends AppError {
  public int $status = 401;
  public string $errorCode = 'auth_required';
}

class ForbiddenError extends AppError {
  public int $status = 403;
  public string $errorCode = 'forbidden';
}

/** True while serving an /api/ request (JSON in, JSON out). */
function is_api_request(): bool {
  return defined('GF_API') && GF_API;
}

/** Turns any uncaught exception into a JSON error (API) or a friendly error page (HTML). */
function gf_exception_handler(Throwable $ex): void {
  $isApp = $ex instanceof AppError;
  if (!$isApp) {
    error_log('[GlamFit] ' . get_class($ex) . ': ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
  }
  $status  = $isApp ? $ex->status : 500;
  $message = $isApp ? $ex->getMessage() : 'Something went wrong. Please try again in a moment.';

  if (!headers_sent()) {
    http_response_code($status);
  }

  if (is_api_request()) {
    if (!headers_sent()) {
      header('Content-Type: application/json; charset=utf-8');
    }
    $error = ['code' => $isApp ? $ex->errorCode : 'server_error', 'message' => $message];
    if ($isApp && $ex->fields) {
      $error['fields'] = $ex->fields;
    }
    if (!$isApp && app_debug()) {
      $error['debug'] = $ex->getMessage() . ' @ ' . basename($ex->getFile()) . ':' . $ex->getLine();
    }
    echo json_encode(['ok' => false, 'error' => $error]);
    exit;
  }

  echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>' . e($isApp ? 'Error' : 'Something went wrong') . '</title></head>'
     . '<body style="font-family:system-ui,sans-serif;padding:40px;text-align:center;background:#0b0b0b;color:#fff">'
     . '<h1>' . e($isApp ? 'Sorry' : 'Something went wrong') . '</h1><p>' . e($message) . '</p>';
  if (!$isApp && app_debug()) {
    echo '<pre style="text-align:left;white-space:pre-wrap">' . e($ex->getMessage() . "\n" . $ex->getFile() . ':' . $ex->getLine()) . '</pre>';
  }
  echo '<p><a style="color:#ff4d4d" href="javascript:history.back()">Go back</a></p></body></html>';
  exit;
}
