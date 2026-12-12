<?php

namespace App\Services;

use App\Models\DiningTable;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    public function svgForUrl(string $url, int $size = 220): string
    {
        $fill = Fill::uniformColor(
            new Rgb(255, 253, 248),
            new Rgb(28, 25, 23),
        );

        $renderer = new ImageRenderer(
            new RendererStyle($size, 1, null, null, $fill),
            new SvgImageBackEnd(),
        );

        return (new Writer($renderer))->writeString($url);
    }

    public function svgForTable(DiningTable $table, int $size = 220): string
    {
        return $this->svgForUrl($table->qrUrl(), $size);
    }
}
