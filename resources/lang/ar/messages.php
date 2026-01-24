<?php

return [
    'logout' => 'تم تسجيل الخروج',
    'product_deleted' => 'تم حذف المنتج بنجاح',
    'product_import_notification' => [
        'subject' => [
            'success' => 'تم معالجة الملف بنجاح',
            'failed' => 'فشل استيراد المنتجات',
        ],
        'greeting' => 'مرحباً',
        'details' => [
            'total' => 'إجمالي الصفوف: {total}',
            'created' => 'المنتجات التي تم إنشاؤها: {created}',
            'updated' => 'المنتجات التي تم تحديثها: {updated}',
            'failed' => 'الصفوف الفاشلة: {failed}',
            'errors' => 'الأخطاء: {errors}',
        ],
    ],
    'product_import_success' => 'تم معالجة الملف بنجاح',
    'product_import_in_progress' => 'تم إرسال طلب استيراد المنتجات بنجاح! سيتم إرسال رسالة إلى بريدك الإلكتروني عند الانتهاء.',
    'product_import_template_not_found' => 'قالب الملف غير متوفر حالياً. يرجى المحاولة مرة أخرى لاحقاً أو التواصل مع الدعم الفني.',
    'product_import_failed' => [
        'invalid_file_format' => 'عذراً، الملف الذي تم رفعه ليس ملف CSV.',
        'invalid_file_template' => 'عذراً، الملف الذي تم رفعه لا يتطابق مع القالب المطلوب. يرجى التأكد من أن الملف يحتوي على جميع الأعمدة المطلوبة: sku, weight, weight_unit, name_ar, price, currency',
        'file_not_found' => 'فشل في معالجة الملف: الملف غير موجود أو صيغة الملف غير صحيحة',
        'user_not_found' => 'المستخدم غير موجود',
        'notification' => [
            'subject' => 'فشل استيراد المنتجات',
        ],
    ],
    'log' => [
        'user_registered' => 'تم تسجيل المستخدم الجديد في {time}',
        'user_logged_in' => 'تم تسجيل دخول المستخدم في {time}',
        'user_logged_out' => 'تم تسجيل خروج المستخدم في {time}',
        'product_stored' => 'تم إنشاء المنتج في {time}',
        'product_updated' => 'تم تحديث المنتج في {time}',
        'product_deleted' => 'تم حذف المنتج في {time}',
        'product_import_success' => 'تم معالجة الملف بنجاح',
        'product_import_in_progress' => 'تم إرسال طلب لإستيراد المنتجات',
        'product_import_template_not_found' => 'قالب الملف غير متوفر موجود',
        'product_import_failed' => [
            'label' => 'فشل في معالجة الملف',
            'invalid_file_format' => 'الملف الذي تم رفعه ليس ملف CSV.',
            'invalid_file_template' => 'القالب المستخدم للرفع غير صحيح',
            'file_not_found' => [
                'label' => 'فشل في معالجة الملف',
                'error' => 'الملف غير موجود أو ليس في صيغة csv',
            ],
            'user_not_found' => 'المستخدم غير موجود',
        ],
    ],
];
