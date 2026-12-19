<?php

namespace WonderWp\Component\Mailing;

use WonderWp\Component\Mailing\Result\EmailResult;

interface MailerInterface
{
    /**
     * @return string
     */
    public function getSubject();

    /**
     * @param string $subject
     *
     * @return static
     */
    public function setSubject($subject);

    /**
     * @return array
     */
    public function getFrom();

    /**
     * @param string $email
     * @param string $name
     *
     * @return static
     */
    public function setFrom($email, $name = "");

    /**
     * Security: never pass a visitor-supplied address here. A recipient chosen by a visitor turns
     * the site into a spam relay. Addresses are sanitized (line breaks and separators removed),
     * not validated: check them with is_email() first.
     *
     * @param string $email
     * @param string $name
     *
     * @return static
     */
    public function addTo($email, $name = "");

    /**
     * @param array $tos
     *
     * @return static
     */
    public function addTos(array $tos);

    /**
     * @return mixed
     */
    public function getTo();

    /**
     * @param array $tos
     *
     * @return static
     */
    public function setTo(array $tos);

    /**
     * Security: use an address of the site. A visitor's address belongs here (after is_email()),
     * never in setFrom(): putting it there usurps the visitor and fails DMARC.
     *
     * @param string $email
     * @param string $name
     *
     * @return static
     */
    public function setReplyTo($email, $name = "");

    /**
     * @return mixed
     */
    public function getReplyTo();

    //Ccs

    /**
     * Security: never pass a visitor-supplied address here (see addTo()).
     *
     * @param string $email
     * @param string $name
     *
     * @return static
     */
    public function addCc($email, $name = "");

    /**
     * @param array $ccs
     *
     * @return static
     */
    public function addCcs(array $ccs);

    /**
     * @return mixed
     */
    public function getCc();

    /**
     * @param array $ccs
     *
     * @return static
     */
    public function setCc(array $ccs);

    //Bccs

    /**
     * Security: never pass a visitor-supplied address here (see addTo()).
     *
     * @param string $email
     * @param string $name
     *
     * @return static
     */
    public function addBcc($email, $name = "");

    /**
     * @param array $bccs
     *
     * @return static
     */
    public function addBccs(array $bccs);

    /**
     * @return static
     */
    public function getBcc();

    /**
     * @param array $bccs
     *
     * @return static
     */
    public function setBcc(array $bccs);

    /**
     * @return string
     */
    public function getBody();

    /**
     * Security: the body is sent as given. Escape every visitor value inserted in an HTML body
     * (esc_html(), esc_url(), esc_attr()).
     *
     * @param $body
     *
     * @return static
     */
    public function setBody($body);

    /**
     * @return string
     */
    public function getAltBody();

    /**
     * @param $alternativeBody
     *
     * @return static
     */
    public function setAltBody($alternativeBody);

    /**
     * @param string $path
     * @param null   $filename
     *
     * @return static
     */
    public function addAttachment($path, $filename = null);

    /**
     * @param array $opts
     *
     * @return EmailResult
     */
    public function send(array $opts = []);

}
