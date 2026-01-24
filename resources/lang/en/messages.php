<?php

return [
    'logout' => 'Logged out',   
    'product_deleted' => 'Product deleted successfully',
    'product_import_notification' => [
        'subject' => [
            'success' => 'Product import success',
            'failed' => 'Product import failed'
        ],
        'greeting' => 'Hello',
        'details' => [
            'total' => 'Total rows: {total}',
            'created' => 'Created products: {created}',
            'updated' => 'Updated products: {updated}',
            'failed' => 'Failed rows: {failed}',
            'errors' => 'Errors: {errors}',
        ] 
    ],
    'product_import_success' => 'File processed successfully',
    'product_import_in_progress' => 'Product import in progress! We will send you an email once the process is complete.',
    'product_import_template_not_found' => 'The template file is currently unavailable. Please try again later or contact support.',
    'product_import_failed' => [
        'invalid_file_format' => 'Invalid file format. Please upload a CSV file.',
        'invalid_file_template' => 'Invalid file template. Please use a valid file template for upload.',
        'invalid_file_template' => 'Invalid file template. Please make sure the file contains all the required columns: sku, weight, weight_unit, name_ar, price, currency',
        'file_not_found' => 'File does not exists or is not in csv format',
        'user_not_found' => 'User not found',
        'notification' => [
            'subject' => 'Product import failed'
        ]
    ],
    'log' => [
        'user_logged_out' => 'User logged out at {time}',
        'user_logged_in' => 'User logged in at {time}',
        'user_registered' => 'New user registered at {time}',
        'product_stored' => 'Product was created at {time}',
        'product_updated' => 'Product was updated at {time}',
        'product_deleted' => 'Product was deleted at {time}',
        'product_import_success' => 'File processed successfully',
        'product_import_in_progress' => 'Product import in progress',
        'product_import_template_not_found' => 'Product import template not found',
        'product_import_failed' => [
            'label' => 'Product import failure',
            'invalid_file_format' => 'Invalid file format',
            'invalid_file_template' => 'Invalid file template',
            'file_not_found' => [
                'label' => 'File not found',
                'error' => 'File does not exists or is not in csv format',
            ],
            'user_not_found' => 'User not found',
        ],
    ]
];
