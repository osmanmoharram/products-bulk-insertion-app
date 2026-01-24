<?php

namespace App\Actions;

class SanitizeInput
{
    /**
     * Sanitize the given content by removing dangerous patterns.
     */
    public static function execute(?string $content): ?string
    {
        if (is_null($content)) {
            return null;
        }

        $dangerousPatterns = [
            '/<script\b[^>]*>([\s\S]*?)<\/script>/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<iframe\b[^>]*>([\s\S]*?)<\/iframe>/i',
            '/<object\b[^>]*>([\s\S]*?)<\/object>/i',
            '/<embed\b[^>]*>([\s\S]*?)<\/embed>/i',
        ];

        return preg_replace($dangerousPatterns, '', $content);
    }
}
