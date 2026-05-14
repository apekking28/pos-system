<?php

namespace App\Exceptions;

use Exception;

class InsufficientStockException extends Exception
{
    protected $product;
    protected $requested;
    protected $available;

    public function __construct($message, $product = null, $requested = 0, $available = 0)
    {
        parent::__construct($message);
        $this->product = $product;
        $this->requested = $requested;
        $this->available = $available;
    }

    public function getProduct()
    {
        return $this->product;
    }

    public function getRequested()
    {
        return $this->requested;
    }

    public function getAvailable()
    {
        return $this->available;
    }

    public function render()
    {
        return response()->json([
            'error' => 'Insufficient Stock',
            'message' => $this->getMessage(),
            'available' => $this->available,
            'requested' => $this->requested
        ], 400);
    }
}
