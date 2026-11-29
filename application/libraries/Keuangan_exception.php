<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Domain exception with a stable JSON API status and error code. */
class Keuangan_exception extends RuntimeException
{
    protected $httpStatus;
    protected $errorCode;

    public function __construct(string $message, int $httpStatus = 422, string $errorCode = 'VALIDATION_ERROR')
    {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
        $this->errorCode = $errorCode;
    }

    public function httpStatus(): int { return $this->httpStatus; }
    public function errorCode(): string { return $this->errorCode; }
}
