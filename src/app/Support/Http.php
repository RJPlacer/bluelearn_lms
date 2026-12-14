<?php
// A4: shared HTTP primitives. Legacy names remain in page helpers.
function bl_http_escape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function bl_http_abort(int $status, string $message): void {
    http_response_code($status);
    exit($message);
}
