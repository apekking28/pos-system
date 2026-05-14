<?php

namespace App\Exceptions;

use Exception;

class InvalidTransactionDataException extends Exception
{
    public function render()
    {
        return response()->json([
            'error' => 'Invalid Transaction Data',
            'message' => $this->getMessage()
        ], 422);
    }
}
