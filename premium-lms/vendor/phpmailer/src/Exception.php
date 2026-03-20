<?php
/**
 * PHPMailer Exception class.
 * Minimal version for Aspire Visions LMS
 */
namespace PHPMailer\PHPMailer;

class Exception extends \Exception
{
    public function errorMessage()
    {
        return $this->getMessage();
    }
}
