<?php

namespace App\Enums;

enum ActivityEvent: string
{
    case REGISTER = 'register';
    case LOGIN = 'login';
    case LOGOUT = 'logout';
    case PRODUCT_STORED = 'product_stored';
    case PRODUCT_UPDATED = 'product_updated';
    case PRODUCT_DELETED = 'product_deleted';
    case PRODUCT_IMPORT_SUCCESS = 'product_import_success';
    case PRODUCT_IMPORT_FAILED = 'product_import_failed';
    case PRODUCT_IMPORT_IN_PROGRESS = 'product_import_in_progress';
    case PRODUCT_IMPORT_TEMPLATE_NOT_FOUND = 'product_import_template_not_found';
    case PRODUCT_EXPORT_IN_PROGRESS = 'product_export_in_progress';
    case PRODUCT_EXPORT_FAILED = 'product_export_failed';
    case PRODUCT_EXPORT_SUCCESS = 'product_export_success';

    /**
     * Get the human-readable name of the event
     */
    public function getName(): string
    {
        return match ($this) {
            self::REGISTER => 'User Registration',
            self::LOGIN => 'User Login',
            self::LOGOUT => 'User Logout',
            self::PRODUCT_STORED => 'Product Created',
            self::PRODUCT_UPDATED => 'Product Updated',
            self::PRODUCT_DELETED => 'Product Deleted',
            self::PRODUCT_IMPORT_SUCCESS => 'Product Import Success',
            self::PRODUCT_IMPORT_FAILED => 'Product Import Failed',
            self::PRODUCT_IMPORT_IN_PROGRESS => 'Product Import In Progress',
            self::PRODUCT_IMPORT_TEMPLATE_NOT_FOUND => 'Product Import Template Not Found',
            self::PRODUCT_EXPORT_SUCCESS => 'Product Export Success',
            self::PRODUCT_EXPORT_FAILED => 'Product Export Failed',
        };
    }

    /**
     * Get the Arabic name of the event
     */
    public function getArabicName(): string
    {
        return match ($this) {
            self::REGISTER => 'تسجيل المستخدم',
            self::LOGIN => 'تسجيل الدخول',
            self::LOGOUT => 'تسجيل الخروج',
            self::PRODUCT_STORED => 'إنشاء المنتج',
            self::PRODUCT_UPDATED => 'تحديث المنتج',
            self::PRODUCT_DELETED => 'حذف المنتج',
            self::PRODUCT_IMPORT_SUCCESS => 'نجاح استيراد المنتجات',
            self::PRODUCT_IMPORT_FAILED => 'فشل استيراد المنتجات',
            self::PRODUCT_IMPORT_IN_PROGRESS => 'جاري استيراد المنتجات',
            self::PRODUCT_IMPORT_TEMPLATE_NOT_FOUND => 'القالب غير موجود',
            self::PRODUCT_EXPORT_SUCCESS => 'نجاح تصدير المنتجات',
            self::PRODUCT_EXPORT_FAILED => 'فشل تصدير المنتجات',
        };
    }
}
