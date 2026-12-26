<?php

namespace App\Services\QR;

use App\Models\Setting;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Common\Version;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Generates the QR codes for items. The design (logo, subtitle) can be
 * configured in the admin settings; the .env values are used as defaults.
 */
class QRCodeService
{
    public const LOGO_DIRECTORY = 'qr';

    public function showLogo(): bool
    {
        return (bool) Setting::get('qr_logo_show', config('qr.logo.show'));
    }

    public function showSubtitle(): bool
    {
        return (bool) Setting::get('qr_subtitle_show', config('qr.subtitle.show'));
    }

    /**
     * Absolute path of the logo, which is placed in the center of the QR code.
     * A custom uploaded logo replaces the default logo from the configuration.
     */
    public function logoPath(): ?string
    {
        $customLogo = Setting::get('qr_logo_path');
        if (!empty($customLogo) && Storage::disk('local')->exists($customLogo)) {
            return Storage::disk('local')->path($customLogo);
        }

        return config('qr.logo.path');
    }

    public function hasCustomLogo(): bool
    {
        $customLogo = Setting::get('qr_logo_path');
        return !empty($customLogo) && Storage::disk('local')->exists($customLogo);
    }

    public function storeLogo(UploadedFile $file): void
    {
        $this->removeLogo();

        $path = $file->storeAs(self::LOGO_DIRECTORY, 'logo-' . time() . '.' . $file->extension(), 'local');
        Setting::set('qr_logo_path', $path);
    }

    public function removeLogo(): void
    {
        $customLogo = Setting::get('qr_logo_path');
        if (!empty($customLogo)) {
            Storage::disk('local')->delete($customLogo);
        }

        Setting::set('qr_logo_path', null);
    }

    public function saveOptions(bool $showLogo, bool $showSubtitle): void
    {
        Setting::set('qr_logo_show', $showLogo);
        Setting::set('qr_subtitle_show', $showSubtitle);
    }

    /**
     * Render a QR code as PNG.
     * @throws \chillerlan\QRCode\Output\QRCodeOutputException
     * @throws \chillerlan\QRCode\Data\QRCodeDataException
     */
    public function render(string $content, ?string $subtitle): string
    {
        $options = new QROptions;

        $options->version             = Version::AUTO;
        $options->outputBase64        = false;
        $options->scale               = 24;
        $options->imageTransparent    = false;
        $options->drawCircularModules = false;
        $options->circleRadius        = 0.45;
        $options->keepAsSquare        = [
            QRMatrix::M_FINDER,
            QRMatrix::M_FINDER_DOT,
        ];

        // ecc level H is required for logo space
        $options->eccLevel            = EccLevel::H;
        $options->addLogoSpace        = true;
        $options->logoSpaceWidth      = 13;
        $options->logoSpaceHeight     = 5;

        $qrcode = new QRCode($options);
        $qrcode->addByteSegment($content);

        $output = new QRImageWithLogo($options, $qrcode->getQRMatrix());

        return $output->dump(
            null,
            $this->showLogo() ? $this->logoPath() : null,
            $this->showSubtitle() ? $subtitle : null
        );
    }
}
