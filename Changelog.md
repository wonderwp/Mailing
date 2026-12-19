# Changelog

## Unreleased

- **Fixed**: `setBcc()`/`addBccs()` sent their addresses as visible `Cc` copies instead of hidden `Bcc` ones.
- **/!\ Breaking**: display names are no longer HTML-escaped or base64-encoded by the package; `wp_mail()`/PHPMailer already do this correctly. A name with a comma or semicolon is now quoted instead of garbled.
- **Fixed**: a line starting with a dot was sent with two dots; the `Content-Type` charset is now `UTF-8` (was `utf8`), without a duplicate `Mime-Version` header.
- **/!\ Breaking**: the HTML/plain-text format is now declared (`AbstractMailer::setIsHtml()`) or guessed only from a tag at the very start of the body, not a `<body` found anywhere in it. With Mandrill, a plain-text body is now sent as `text`, not `html`, and `template::` only selects a template when the body starts with it.
- **Fixed**: `setReplyTo()` on the default mailer now returns the mailer (it returned nothing, a fatal error in a chained call); `getFrom()`/`getReplyTo()` now reflect what was set.
- **Fixed**: sending twice with the same mailer instance no longer duplicates the `Cc`/`Bcc`/`Content-Type` headers; `reset()` now also clears the reply-to, the alternative body and the declared HTML format.
- **Fixed**: `setAltBody()` is now actually sent to PHPMailer as the plain-text alternative, instead of only being stored.
- **Fixed**: the `wp_mail_failed` listener could stay attached to an instance if `wp_mail()` itself threw, letting it catch unrelated emails' failures later in the same request.
- **Added**: `addAttachment()` now works on the default mailer (stored paths are passed to `wp_mail()`, with a custom filename when given); it is a no-op on every other mailer.
- **Fixed**: the Mandrill gateway now actually sends `Cc`/`Bcc` copies and keeps the `Reply-To` name; `mandrill/mandrill` is declared in `suggest`; the deprecated `utf8_encode()` is replaced.
- **Fixed**: the Mandrill API key no longer appears in `computeJsonPayload()`'s public payload nor in a `print_r()`/`var_dump()` of the mailer.
- **Changed**: Mandrill's open/click tracking is now off by default and URLs are stripped of their query string (tokens included); re-enable per email through `$opts`.
- **/!\ Breaking**: `SwiftMailerMailer` and the `wwp.mailing.mailer.swift_transport` container key are removed. It never successfully sent an email on this branch and depended on an unmaintained library with a known CVE in its default transport. No real caller was found.
- **/!\ Breaking**: `EmailResult`'s JSON output now has only `code`, `data` and `msgKey` (`response`, `error` and `mailerInstance` are gone); exception JSON keeps only scalar `details`. The PHP getters (`getError()`, `getResponse()`, `getMailerInstance()`) are unchanged.
- `wonderwp/http-foundation` and `wonderwp/dependency-injection`, used at runtime, moved from `require-dev` to `require`; `prefer-stable: true`.
- `init.php` now guards against direct HTTP access (`ABSPATH`) and declares the right number of arguments for its `wonderwp.loader.load` callback.
- `MailerInterface`'s docblocks now document the security contract of `addTo()`/`addCc()`/`addBcc()`/`setReplyTo()`/`setBody()`.
- CI now sets `permissions: contents: read`; `phpunit.xml.dist` migrated to the PHPUnit 12 schema.

## 1.1.0

- Minor breaking change : Refactored the mandrill mailer for a cleaner constructor implementation. The api key must now be passed to the constructor, whereas before, the constructor looked for it in the container.
- Mandrill Mailer `computeJsonPayload` and `correctEncodingRecursive` method unit tests
- Removed the website entry from the metadata as it was project specific. It can be passed via the `$opts` parameter if you used it before.
