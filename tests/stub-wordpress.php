<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

// Minimal add_action()/remove_action() spy, enough to test that WpMailer
// registers and cleans up its temporary hooks (wp_mail_failed, phpmailer_init).
if (!function_exists('add_action')) {
    $GLOBALS['wwp_test_actions'] = [];

    function add_action(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): bool
    {
        $GLOBALS['wwp_test_actions'][$hook][] = $callback;

        return true;
    }

    function remove_action(string $hook, callable $callback, int $priority = 10): bool
    {
        foreach ($GLOBALS['wwp_test_actions'][$hook] ?? [] as $i => $registered) {
            if ($registered === $callback) {
                unset($GLOBALS['wwp_test_actions'][$hook][$i]);
            }
        }

        return true;
    }

    function has_action(string $hook, $callback = false)
    {
        return !empty($GLOBALS['wwp_test_actions'][$hook]);
    }

    function do_action(string $hook, ...$args): void
    {
        foreach ($GLOBALS['wwp_test_actions'][$hook] ?? [] as $callback) {
            $callback(...$args);
        }
    }
}

/**
 * wp_mail() spy: captures the arguments it was called with, fires
 * phpmailer_init with a fake PHPMailer-like object (as WordPress does
 * before actually sending), and returns a configurable result.
 */
if (!function_exists('wp_mail')) {
    $GLOBALS['wwp_test_wp_mail_calls']  = [];
    $GLOBALS['wwp_test_wp_mail_result'] = true;
    $GLOBALS['wwp_test_last_phpmailer'] = null;

    function wp_mail($to, $subject, $message, $headers = '', $attachments = []): bool
    {
        if (!empty($GLOBALS['wwp_test_wp_mail_throw'])) {
            throw new \RuntimeException('boom');
        }

        $phpmailer = new class {
            public string $AltBody = '';
            public string $Body    = '';
        };

        do_action('phpmailer_init', $phpmailer);

        $GLOBALS['wwp_test_last_phpmailer'] = $phpmailer;
        $GLOBALS['wwp_test_wp_mail_calls'][] = compact('to', 'subject', 'message', 'headers', 'attachments');

        return $GLOBALS['wwp_test_wp_mail_result'];
    }
}

function wwp_test_reset_wordpress_stubs(): void
{
    $GLOBALS['wwp_test_actions']          = [];
    $GLOBALS['wwp_test_wp_mail_calls']    = [];
    $GLOBALS['wwp_test_wp_mail_result']   = true;
    $GLOBALS['wwp_test_last_phpmailer']   = null;
}
