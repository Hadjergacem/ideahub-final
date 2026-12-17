<?php
// Small helper functions used across the site.

/** Escape a value before printing it inside HTML. */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build a relative link from the running page to a file in the project root,
 * so the project works from any folder (for example /IdeaHub/ or /IdeaHub/cscc/).
 */
function url($path = '')
{
    static $prefix = null;

    if ($prefix === null) {
        $root = str_replace('\\', '/', realpath(dirname(__DIR__)));
        $script = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME']));
        $relative = ltrim(substr($script, strlen($root)), '/');
        $prefix = str_repeat('../', substr_count($relative, '/'));
    }

    return $prefix . $path;
}

function redirect($path)
{
    header('Location: ' . url($path));
    exit;
}

function is_post()
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** A POST field exactly as typed. Arrays and invalid UTF-8 become "". */
function post_raw($key)
{
    $value = $_POST[$key] ?? '';

    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }

    return $value;
}

/** A trimmed POST field with normalised line endings. */
function post_text($key)
{
    return trim(str_replace("\r\n", "\n", post_raw($key)));
}

/** A positive integer from $_GET or $_POST, or 0 when missing or invalid. */
function int_param(array $source, $key)
{
    $value = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $value === false ? 0 : $value;
}

/** Save a one-time message that is shown on the next page. */
function flash($type, $message)
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes()
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

function format_date($value, $format = 'M d, Y')
{
    return $value ? date($format, strtotime($value)) : '';
}

/** First letter of a name. Multibyte safe, so Arabic names work. */
function initial($name)
{
    return mb_strtoupper(mb_substr((string) $name, 0, 1));
}
