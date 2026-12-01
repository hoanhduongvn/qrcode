<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

if (!function_exists('asset_url')) {
    /**
     * Trả về URL tài nguyên tĩnh kèm tham số phiên bản ?v=<filemtime>
     * để trình duyệt cache lâu dài nhưng tự động tải bản mới ngay khi tệp thay đổi.
     */
    function asset_url(string $relativePath): string
    {
        static $versionCache = [];

        $normalized = ltrim($relativePath, '/');
        $url        = base_url($normalized);

        if (!array_key_exists($normalized, $versionCache)) {
            $fullPath                  = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $mtime                     = is_file($fullPath) ? @filemtime($fullPath) : false;
            $versionCache[$normalized] = $mtime !== false ? (string) $mtime : '';
        }

        return $versionCache[$normalized] !== '' ? $url . '?v=' . $versionCache[$normalized] : $url;
    }
}
