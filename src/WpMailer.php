<?php

namespace WonderWp\Component\Mailing;

use Throwable;
use WonderWp\Component\Mailing\Exception\MailerDeliveryException;
use WonderWp\Component\Mailing\Result\EmailResult;
use WP_Error;

class WpMailer extends AbstractMailer
{
    /** @var WP_Error */
    private $wpMailFailedError = null;

    /** @inheritdoc */
    public function addTo($email, $name = "")
    {
        $this->to[$email] = $this->formatHeader((string)$email, (string)$name);

        return $this;
    }

    /** @inheritdoc */
    public function addCc($email, $name = "")
    {
        $this->cc[] = $this->formatHeader((string)$email, (string)$name);

        return $this;
    }

    /** @inheritdoc */
    public function addBcc($email, $name = "")
    {
        $this->bcc[] = $this->formatHeader((string)$email, (string)$name);

        return $this;
    }

    /** @inheritdoc */
    public function setBody($body)
    {
        // PHPMailer / the SMTP transport already double a leading dot themselves; doing it here too
        // damaged content such as a ".foo {" CSS rule in an HTML body.
        $this->body = apply_filters('wwp.mailer.setBody', (string)$body);

        return $this;
    }

    /** @inheritdoc */
    public function send(array $opts = [])
    {
        //Check for any validation errors
        $error = $this->checkForValidationError($opts);
        if (!empty($error)) {
            return $this->returnValidationError($error);
        }

        //Then try to send
        try {
            //Wp provides a filter we can listen to, to provide better email delivery error explanations
            $this->setupErrorListener();
            $this->setupAltBodyInjector();

            $headers  = $this->prepareHeaders();
            $to       = !(empty($this->to)) ? join(', ', $this->to) : '';
            $sent     = wp_mail($to, $this->subject, $this->body, $headers, $this->attachments);
            $code     = $sent ? EmailResult::SuccessCode : 500;
            $msgKey   = $sent ? EmailResult::MailSentMsgKey : EmailResult::MailNotSentMsgKey;
            $response = $sent;
            $error    = null;

            if (!$sent && !empty($this->wpMailFailedError)) {
                $error = new MailerDeliveryException(
                    $this->wpMailFailedError->get_error_message(),
                    500,
                    null,
                    [$this->wpMailFailedError]
                );
            }

            $result = new EmailResult($code, $msgKey, $response, [], $error, $this);
        } catch (Throwable $e) {
            $result = new EmailResult(500, EmailResult::MailNotSentMsgKey, null, [], $e, $this);
        } finally {
            // Always unhook, even if wp_mail() itself threw: otherwise this instance keeps
            // listening and would catch the failures of unrelated emails sent later in the request.
            $this->removeEventListener();
            $this->removeAltBodyInjector();
        }

        return apply_filters(static::SendResultFilterName, $result);
    }

    /**
     * Builds the header block from the mailer's current state. Computed fresh on every call
     * (nothing is appended to $this->headers here), so sending twice with the same instance never
     * duplicates nor carries over a header; see AbstractMailer::reset() to start a new email.
     *
     * @return string
     */
    public function prepareHeaders()
    {
        $headers = $this->headers; // only what addMailHeader() added explicitly

        if (!empty($this->from)) {
            $headers[] = sprintf('%s: %s', (string)'From', $this->formatHeader((string)$this->from[0], (string)$this->from[1]));
        }
        if (!empty($this->replyTo)) {
            $headers[] = sprintf('%s: %s', (string)'Reply-To', $this->formatHeader((string)$this->replyTo[0], (string)$this->replyTo[1]));
        }
        if (!empty($this->cc)) {
            $headers[] = sprintf('%s: %s', (string)'Cc', join(',', $this->cc));
        }
        if (!empty($this->bcc)) {
            $headers[] = sprintf('%s: %s', (string)'Bcc', join(',', $this->bcc));
        }
        if ($this->isHtmlBody()) {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
        }

        return !empty($headers) ? join(PHP_EOL, $headers) : '';
    }

    /**
     * Sends setAltBody() to PHPMailer for the duration of this send, through the same phpmailer_init
     * hook WordPress already fires before sending: AbstractMailer has no PHPMailer instance of its
     * own to set AltBody on directly.
     */
    protected function setupAltBodyInjector(): void
    {
        if (empty($this->altBody)) {
            return;
        }

        add_action('phpmailer_init', [$this, 'injectAltBody']);
    }

    /**
     * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer
     */
    public function injectAltBody($phpmailer): void
    {
        $phpmailer->AltBody = (string)$this->altBody;
    }

    protected function removeAltBodyInjector(): void
    {
        remove_action('phpmailer_init', [$this, 'injectAltBody']);
    }

    /**
     * addMailHeader
     *
     * @param string $header The header to add.
     * @param string $email The email to add.
     * @param string $name The name to add.
     *
     * @return $this
     */
    public function addMailHeader($header, $email = null, $name = null)
    {
        $address         = $this->formatHeader((string)$email, (string)$name);
        $this->headers[] = sprintf('%s: %s', (string)$header, $address);

        return $this;
    }

    /**
     * formatHeader
     *
     * Formats a display address for emails according to RFC2822 e.g.
     * Name <address@domain.tld>
     *
     * @param string $email The email address.
     * @param string $name The display name.
     *
     * @return string
     */
    public function formatHeader($email, $name = null)
    {
        $email = $this->filterEmail($email);
        if (empty($name)) {
            return $email;
        }

        // Left as plain text: wp_mail()/PHPMailer already encode non-ASCII display names
        // (RFC 2047) and escape the header, so encoding it here a second time produced
        // garbled, double-encoded names (see encodeUtf8*, now unused and deprecated below).
        $name = $this->filterName($name);

        // A comma or semicolon in the name would otherwise be read as a second address.
        if (preg_match('/[,;]/', $name) === 1) {
            return sprintf('"%s" <%s>', $name, $email);
        }

        return sprintf('%s <%s>', $name, $email);
    }

    /**
     * encodeUtf8
     *
     * @deprecated unused since formatHeader() lets wp_mail()/PHPMailer encode display names.
     *
     * @param string $value The value to encode.
     *
     * @return string
     */
    public function encodeUtf8($value)
    {
        $value = trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');
        if ($value === '') {
            return '';
        }

        // Encode the whole display-name as one encoded-word.
        // Splitting on spaces and concatenating encoded-words without linear
        // whitespace produced invalid RFC 2047 headers (e.g. "?==?UTF-8?B?"),
        // which some SMTP providers accept then silently drop.
        return $this->encodeUtf8Word($value);
    }

    /**
     * encodeUtf8Word
     *
     * @deprecated unused since formatHeader() lets wp_mail()/PHPMailer encode display names.
     *
     * @param string $value The word to encode.
     *
     * @return string
     */
    public function encodeUtf8Word($value)
    {
        return sprintf('=?UTF-8?B?%s?=', base64_encode($value));
    }

    /**
     * encodeUtf8Words
     *
     * @deprecated unused since formatHeader() lets wp_mail()/PHPMailer encode display names.
     *
     * @param string $value The words to encode.
     *
     * @return string
     */
    public function encodeUtf8Words($value)
    {
        $words = preg_split('/\s+/u', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words === []) {
            return '';
        }

        $encoded = [];
        foreach ($words as $word) {
            $encoded[] = $this->encodeUtf8Word($word);
        }

        // RFC 2047: encoded-words must be separated by linear whitespace.
        // Spaces themselves are kept as their own encoded-word so decoding
        // preserves them.
        return implode(' ' . $this->encodeUtf8Word(' ') . ' ', $encoded);
    }

    /**
     * filterEmail
     *
     * Removes any carriage return, line feed, tab, double quote, comma
     * and angle bracket characters before sanitizing the email address.
     *
     * @param string $email The email to filter.
     *
     * @return string
     */
    public function filterEmail($email)
    {
        $rule  = [
            "\r" => '',
            "\n" => '',
            "\t" => '',
            '"'  => '',
            ','  => '',
            '<'  => '',
            '>'  => '',
        ];
        $email = strtr($email, $rule);
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);

        return $email;
    }

    /**
     * filterName
     *
     * Removes any carriage return, line feed or tab characters. Replaces
     * double quotes with single quotes and angle brackets with square
     * brackets, so the name can never break out of the header it is placed in.
     *
     * @param string $name The name to filter.
     *
     * @return string
     */
    public function filterName($name)
    {
        $rule = [
            "\r" => '',
            "\n" => '',
            "\t" => '',
            '"'  => "'",
            '<'  => '[',
            '>'  => ']',
        ];

        return trim(strtr((string)$name, $rule));
    }

    protected function setupErrorListener()
    {
        //Reset any previously set error
        $this->wpMailFailedError = null;

        add_action('wp_mail_failed', [$this, 'setWpMailFailedError']);
    }

    public function setWpMailFailedError($error)
    {
        $this->wpMailFailedError = $error;
    }

    protected function removeEventListener()
    {
        //Reset any previously set error
        $this->wpMailFailedError = null;

        remove_action('wp_mail_failed', [$this, 'setWpMailFailedError']);
    }
}
