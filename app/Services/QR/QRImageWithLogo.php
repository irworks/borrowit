<?php

namespace App\Services\QR;

use chillerlan\QRCode\Output\QRCodeOutputException;
use chillerlan\QRCode\Output\QRGdImagePNG;

class QRImageWithLogo extends QRGdImagePNG
{

    /**
     * @param string|null $file
     * @param string|null $logo
     * @param string|null $subtitle
     * @return string
     * @throws QRCodeOutputException
     * @throws \ErrorException
     */
    public function dump(?string $file = null, ?string $logo = null, ?string $subtitle = null): string
    {
        // set returnResource to true to skip further processing for now
        $this->options->returnResource = true;

        // there's no need to save the result of dump() into $this->image here
        parent::dump($file);

        // get the qrcode size
        $ql = ($this->matrix->getSize() * $this->options->scale);

        if (!empty($logo)) {
            if (!is_file($logo) || !is_readable($logo)) {
                throw new QRCodeOutputException('invalid logo');
            }

            // supports PNG, JPEG, GIF and WebP
            $im = imagecreatefromstring(file_get_contents($logo));
            if ($im === false) {
                throw new QRCodeOutputException('invalid logo');
            }

            // get logo image size
            $w = imagesx($im);
            $h = imagesy($im);

            // available logo space, leave a border of 1 module
            $maxW = (($this->options->logoSpaceWidth - 2) * $this->options->scale);
            $maxH = (($this->options->logoSpaceHeight - 2) * $this->options->scale);

            // scale the logo proportionally into the logo space and center it
            $ratio = min($maxW / $w, $maxH / $h);
            $lw = (int) round($w * $ratio);
            $lh = (int) round($h * $ratio);

            imagecopyresampled($this->image, $im, (int) (($ql - $lw) / 2), (int) (($ql - $lh) / 2), 0, 0, $lw, $lh, $w, $h);
        }

        if (!empty($subtitle)) {
            // set subtitle textColor
            $textColor = imagecolorallocatealpha($this->image, 0, 0, 0, 0);
            $fontSize = 21;
            $marginX = 10;
            $marginY = $ql - $marginX * 2 - $fontSize * 2;
            $fontPath = resource_path('/fonts/Roboto-Black.ttf');

            do {
                $fontSize--;

                $typeSpace = imagettfbbox($fontSize, 0, $fontPath, $subtitle);
                // Determine image width and height, 10 pixels are added for 5 pixels padding:
                $maxTextWidth = abs($typeSpace[4] - $typeSpace[0]) + 10;
            } while($maxTextWidth > $ql);

            $marginX = (int) round(($ql / 2) - ($maxTextWidth / 2));
            // apply text
            imagettftext($this->image, $fontSize, 0,
                $marginX, $fontSize + $marginY,
                $textColor, $fontPath, $subtitle
            );
        }

        $imageData = $this->dumpImage();

        $this->saveToFile($imageData, $file);

        if ($this->options->outputBase64) {
            $imageData = $this->toBase64DataURI($imageData);
        }

        return $imageData;
    }
}
