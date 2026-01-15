<?php

namespace App\Exceptions;

use Exception;

class InvalidInvoiceStateException extends Exception
{
    /**
     * Create a new exception instance.
     */
    public function __construct(string $message = 'Invalid invoice state')
    {
        parent::__construct($message);
    }

    /**
     * Render the exception as an HTTP response.
     */
    public function render()
    {
        return response()->json([
            'message' => $this->message,
        ], 422);
    }
}
