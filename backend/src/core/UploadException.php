<?php

namespace App\core;

use \Exception;

/**
 * Exception thrown during a file upload, carrying a machine-readable
 * type alongside the human-readable message.
 */
class UploadException extends Exception
{
    /** @var string */
    private $type;

    public function __construct(string $type, string $message)
    {
        parent::__construct($message);
        $this->type = $type;
    }

    public function getType(): string
    {
        return $this->type;
    }
}
