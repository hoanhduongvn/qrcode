<?php

namespace App\Libraries;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeService
{
    public const ALLOWED_STYLES = [
        'rounded_finder',
        'dots_square_finder',
        'classic',
        'connected',
        'full_dots',
    ];

    private const SVG_CACHE_PREFIX = 'qr_svg_v1_';
    private const SVG_CACHE_TTL    = 86400; // 24 giờ

    /**
     * Cache trong RAM theo vòng đời request (tránh render trùng cùng 1 QR trong 1 trang).
     *
     * @var array<string, string>
     */
    private static array $memoryCache = [];

    public static function normalizeStyle(?string $style): string
    {
        $style = trim((string) $style);
        return in_array($style, self::ALLOWED_STYLES, true) ? $style : 'rounded_finder';
    }

    public static function sanitizeFileName(string $str): string
    {
        $str = mb_strtolower($str, 'UTF-8');
        $str = preg_replace('/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/u', 'a', $str);
        $str = preg_replace('/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/u', 'e', $str);
        $str = preg_replace('/(ì|í|ị|ỉ|ĩ)/u', 'i', $str);
        $str = preg_replace('/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/u', 'o', $str);
        $str = preg_replace('/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/u', 'u', $str);
        $str = preg_replace('/(ỳ|ý|ỵ|ỷ|ỹ)/u', 'y', $str);
        $str = preg_replace('/(đ)/u', 'd', $str);
        $str = preg_replace('/[^a-z0-9\s-]/', '', $str);
        $str = preg_replace('/\s+/', '-', trim((string) $str));

        return $str ?: 'qrcode';
    }

    public static function generateSvg(string $content, ?string $style = 'rounded_finder'): string
    {
        $style    = self::normalizeStyle($style);
        $cacheKey = self::SVG_CACHE_PREFIX . md5($style . '|' . $content);

        if (isset(self::$memoryCache[$cacheKey])) {
            return self::$memoryCache[$cacheKey];
        }

        try {
            $cachedSvg = cache($cacheKey);
            if (is_string($cachedSvg) && $cachedSvg !== '') {
                self::$memoryCache[$cacheKey] = $cachedSvg;
                return $cachedSvg;
            }
        } catch (\Throwable $e) {
            log_message('warning', 'QrCodeService cache read failed: ' . $e->getMessage());
        }

        $optionsConfig = [
            'versionMin'       => 1,
            'versionMax'       => 40,
            'eccLevel'         => EccLevel::M,
            'outputBase64'     => false,
            'scale'            => 10,
            'quietzoneSize'    => 4,
            'addQuietzone'     => true,
            'drawLightModules' => false,
            'imageTransparent' => true,
        ];

        switch ($style) {
            case 'classic':
                $optionsConfig['outputInterface'] = QRMarkupSVG::class;
                break;
            case 'dots_square_finder':
                $optionsConfig['outputInterface']     = QRMarkupSVG::class;
                $optionsConfig['drawCircularModules'] = true;
                $optionsConfig['circleRadius']        = 0.4;
                $optionsConfig['keepAsSquare']        = [QRMatrix::M_FINDER_DARK, QRMatrix::M_FINDER_DOT];
                break;
            case 'connected':
                $optionsConfig['outputInterface'] = QRMarkupSVG::class;
                $optionsConfig['connectPaths']    = true;
                break;
            case 'full_dots':
                $optionsConfig['outputInterface']     = QRMarkupSVG::class;
                $optionsConfig['drawCircularModules'] = true;
                $optionsConfig['circleRadius']        = 0.4;
                break;
            case 'rounded_finder':
            default:
                $optionsConfig['outputInterface']     = QRSvgRoundedFinder::class;
                $optionsConfig['drawCircularModules'] = true;
                $optionsConfig['circleRadius']        = 0.4;
                $optionsConfig['connectPaths']        = true;
                $optionsConfig['keepAsSquare']        = [QRMatrix::M_FINDER_DARK, QRMatrix::M_FINDER_DOT];
                break;
        }

        $options = new QROptions($optionsConfig);
        $qrcode  = new QRCode($options);
        $svg     = (string) $qrcode->render($content);

        self::$memoryCache[$cacheKey] = $svg;

        try {
            cache()->save($cacheKey, $svg, self::SVG_CACHE_TTL);
        } catch (\Throwable $e) {
            log_message('warning', 'QrCodeService cache write failed: ' . $e->getMessage());
        }

        return $svg;
    }
}
