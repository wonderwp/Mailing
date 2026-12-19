<?php

namespace WonderWp\Component\Mailing\Exception;

use Exception;
use JsonSerializable;
use Throwable;

abstract class AbstractEmailException extends Exception implements JsonSerializable
{
    /** @var array */
    protected $details;

    /**
     * @param string $message
     * @param int $code
     * @param Throwable|null $previous
     * @param array $details
     */
    public function __construct($message = "", $code = 0, ?Throwable $previous = null, array $details = [])
    {
        parent::__construct($message, $code, $previous);
        $this->details = $details;
    }

    /**
     * @return array
     */
    public function getDetails(): array
    {
        return $this->details;
    }

    /**
     * Only the message, the code, the scalar details and the exception type: a WP_Error or a
     * provider payload stored in $details can carry the whole failed email (recipients, subject,
     * body), so objects and arrays are never serialized here (MAIL-002). Use getDetails() server side
     * for the full details.
     */
    public function jsonSerialize(): mixed
    {
        $frags = explode('\\', static::class);

        return [
            'message' => $this->getMessage(),
            'code'    => $this->getCode(),
            'details' => array_values(array_filter($this->details, 'is_scalar')),
            'type'    => 'Mailing/' . end($frags),
        ];
    }

    /**
     * @return string
     */
    public function __toString()
    {
        return json_encode($this);
    }

    /**
     * @return array
     */
    public function toArray()
    {
        return json_decode(json_encode($this), true);
    }
}
