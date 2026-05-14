<?php

return [

    /*
    |--------------------------------------------------------------------------
    | POS Settings
    |--------------------------------------------------------------------------
    |
    | General POS configuration settings
    |
    */

    'company_name' => env('POS_COMPANY_NAME', config('app.name')),
    'address' => env('POS_ADDRESS', 'Jl. Example No. 123'),
    'phone' => env('POS_PHONE', '081234567890'),
    'tax_rate' => (float) env('POS_TAX_RATE', 0), // Tax rate in percentage
    
    /*
    |--------------------------------------------------------------------------
    | Receipt Printer Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for thermal receipt printer
    |
    */
    
    'receipt_printer' => env('RECEIPT_PRINTER', 'TM-T82'),
    'printer_type' => env('PRINTER_TYPE', 'windows'), // windows, network, file
    'printer_ip' => env('PRINTER_IP', '192.168.1.100'),
    'printer_port' => env('PRINTER_PORT', 9100),
    'paper_width' => (int) env('PAPER_WIDTH', 32), // 32 = 80mm, 48 = 58mm
    
    /*
    |--------------------------------------------------------------------------
    | Barcode Settings
    |--------------------------------------------------------------------------
    |
    | Barcode generation settings
    |
    */
    
    'barcode_country_code' => env('BARCODE_COUNTRY_CODE', '62'), // Indonesia
    'barcode_prefix' => env('BARCODE_PREFIX', ''),
    
    /*
    |--------------------------------------------------------------------------
    | Customer Points System
    |--------------------------------------------------------------------------
    |
    | Customer loyalty points configuration
    |
    */
    
    'points_enabled' => env('POINTS_ENABLED', true),
    'points_per_currency' => (int) env('POINTS_PER_CURRENCY', 1000), // 1 point per X amount
    'point_value' => (float) env('POINT_VALUE', 0), // Monetary value of 1 point
    
    /*
    |--------------------------------------------------------------------------
    | SKU Generation
    |--------------------------------------------------------------------------
    |
    | Automatic SKU generation settings
    |
    */
    
    'sku_auto_generate' => env('SKU_AUTO_GENERATE', true),
    'sku_prefix' => env('SKU_PREFIX', ''),
    'sku_separator' => env('SKU_SEPARATOR', '-'),
    
    /*
    |--------------------------------------------------------------------------
    | Stock Alerts
    |--------------------------------------------------------------------------
    |
    | Low stock alert settings
    |
    */
    
    'low_stock_alert_enabled' => env('LOW_STOCK_ALERT_ENABLED', true),
    'low_stock_threshold_days' => (int) env('LOW_STOCK_THRESHOLD_DAYS', 7),
    
    /*
    |--------------------------------------------------------------------------
    | Payment Methods
    |--------------------------------------------------------------------------
    |
    | Available payment methods
    |
    */
    
    'payment_methods' => [
        'cash' => 'Cash',
        'qris' => 'QRIS',
        'transfer' => 'Bank Transfer',
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Transaction Settings
    |--------------------------------------------------------------------------
    |
    | Transaction processing settings
    |
    */
    
    'transaction_prefix' => env('TRANSACTION_PREFIX', 'TRX'),
    'transaction_number_length' => (int) env('TRANSACTION_NUMBER_LENGTH', 4),
    
    /*
    |--------------------------------------------------------------------------
    | Image Upload Settings
    |--------------------------------------------------------------------------
    |
    | Product image upload configuration
    |
    */
    
    'max_image_size' => (int) env('MAX_IMAGE_SIZE', 2048), // KB
    'allowed_image_types' => ['jpeg', 'png', 'webp'],
    'image_quality' => (int) env('IMAGE_QUALITY', 80),
    
];
