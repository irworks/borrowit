<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\NotificationSettingsRequest;
use App\Http\Requests\OpeningHoursRequest;
use App\Http\Requests\StoreRegisterDomainRequest;
use App\Models\RegisterDomain;
use App\Services\OpeningHoursService;
use App\Services\SettingsService;
use App\Services\QR\QRCodeService;
use App\Http\Requests\QRSettingsRequest;
use chillerlan\QRCode\Data\QRCodeDataException;
use chillerlan\QRCode\Output\QRCodeOutputException;

class AdminSettingsController extends Controller
{
    public function index(SettingsService $settingsService, OpeningHoursService $openingHoursService, QRCodeService $qrCodeService)
    {
        $this->authorize('viewAny', RegisterDomain::class);

        return view('settings.index', [
            'domains' => $settingsService->domains(),
            'openingHours' => $openingHoursService->hours(),
            'notificationEmail' => $settingsService->notificationEmail(),
            'qr' => [
                'showLogo' => $qrCodeService->showLogo(),
                'showSubtitle' => $qrCodeService->showSubtitle(),
                'hasCustomLogo' => $qrCodeService->hasCustomLogo(),
            ],
        ]);
    }

    public function storeQr(QRSettingsRequest $request, QRCodeService $qrCodeService)
    {
        $this->authorize('viewAny', RegisterDomain::class);

        if ($request->hasFile('logo')) {
            $qrCodeService->storeLogo($request->file('logo'));
        } elseif ($request->boolean('reset_logo')) {
            $qrCodeService->removeLogo();
        }

        $qrCodeService->saveOptions($request->boolean('show_logo'), $request->boolean('show_subtitle'));

        return back()->with('success', [__('settings.qr-saved')]);
    }

    /**
     * Preview of the QR code design with the current settings.
     */
    public function qrPreview(QRCodeService $qrCodeService)
    {
        $this->authorize('viewAny', RegisterDomain::class);

        try {
            $out = $qrCodeService->render(config('qr.url') . '/items/0/scan', __('settings.qr-preview-subtitle'));
        } catch (QRCodeDataException|QRCodeOutputException $e) {
            abort(500, $e->getMessage());
        }

        return response()->make($out, 200)
            ->header('Content-Type', 'image/png')
            ->header('Cache-Control', 'no-store');
    }

    public function storeNotifications(NotificationSettingsRequest $request, SettingsService $settingsService)
    {
        $this->authorize('viewAny', RegisterDomain::class);

        $settingsService->setNotificationEmail($request->validated()['notification_email'] ?? null);

        return back()->with('success', [__('settings.notifications-saved')]);
    }

    public function storeOpeningHours(OpeningHoursRequest $request, OpeningHoursService $openingHoursService)
    {
        $this->authorize('viewAny', RegisterDomain::class);

        $openingHoursService->save($request->validated()['hours'] ?? []);

        return back()->with('success', [__('settings.opening-hours-saved')]);
    }

    public function storeDomain(StoreRegisterDomainRequest $domainRequest, SettingsService $settingsService)
    {
        $this->authorize('viewAny', RegisterDomain::class);

        $data = $domainRequest->validated();
        $settingsService->createDomain($data['domain']);

        return back()->with('success', [__('domain.created')]);
    }

    public function updateDomain(RegisterDomain $domain, StoreRegisterDomainRequest $domainRequest)
    {
        $this->authorize('viewAny', RegisterDomain::class);

        $data = $domainRequest->validated();
        $data['active'] = $domainRequest->has('active');
        $domain->update($data);

        return back()->with('success', [__('domain.updated')]);
    }

    public function deleteDomain(RegisterDomain $domain)
    {
        $this->authorize('viewAny', RegisterDomain::class);

        $domain->delete();

        return back()->with('success', [__('domain.deleted')]);
    }
}
