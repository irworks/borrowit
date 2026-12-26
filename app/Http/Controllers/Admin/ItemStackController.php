<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ItemStackRequest;
use App\Models\Item;
use App\Models\ItemStack;
use App\Services\CategoryService;
use App\Services\ItemStackService;
use App\Services\QR\QRCodeService;
use chillerlan\QRCode\Data\QRCodeDataException;
use chillerlan\QRCode\Output\QRCodeOutputException;

class ItemStackController extends Controller
{
    public function index(CategoryService $categoryService)
    {
        $this->authorize('viewAny', ItemStack::class);

        return view('item-stacks.index', [
            'itemStacks' => ItemStack::filter(\Request::only(['name', 'category']))->get(),
            'categories' => $categoryService->selectArray()
        ]);
    }

    public function show(ItemStack $itemStack)
    {
        $this->authorize('view', $itemStack);

        if (request()->expectsJson()) {
            return response()->json([
                'data' => $itemStack
            ]);
        }
    }

    public function store(ItemStackRequest $request, ItemStackService $itemStackService)
    {
        $this->authorize('create', ItemStack::class);
        $data = $request->validated();
        $data['is_set'] = $request->boolean('is_set');

        $itemStack = ItemStack::create($data);
        $itemStack->items()->create([
            'name' => $itemStack->name,
            'is_intact' => true
        ]);

        // check for uploaded image
        if (($image = $request->file('image')) !== null && $image->isValid()) {
            $itemStackService->saveUploadedImage($image, $itemStack);
        }

        return redirect(route('itemStacks.index'));
    }

    public function edit(ItemStack $itemStack, CategoryService $categoryService)
    {
        $this->authorize('update', $itemStack);

        return view('item-stacks.edit', [
            'itemStack' => $itemStack, 'categories'  => $categoryService->selectArray()
        ]);
    }

    public function update(ItemStackRequest $request, ItemStack $itemStack, ItemStackService $itemStackService)
    {
        $this->authorize('update', $itemStack);
        $data = $request->validated();
        $data['is_set'] = $request->boolean('is_set');

        // check for uploaded image
        if (($image = $request->file('image')) !== null && $image->isValid()) {
            $itemStackService->saveUploadedImage($image, $itemStack);
        }

        $itemStack->update($data);

        return back();
    }

    public function destroy(ItemStack $itemStack)
    {
        $this->authorize('delete', $itemStack);

        $itemStack->delete();

        return back();
    }

    public function generateQrCode(ItemStack $itemStack, Item $item, QRCodeService $qrCodeService)
    {
        $this->authorize('update', $itemStack);

        try {
            $out = $qrCodeService->render(
                config('qr.url') . route('items.scan', ['item' => $item], false),
                "{$itemStack->name} ($item->name)"
            );
        } catch (QRCodeDataException|QRCodeOutputException $e) {
            return back()->withErrors([$e->getMessage()]);
        }

        return response()->make($out, 200)->header('Content-Type', 'image/png')
            ->header('Content-Disposition', "attachment; filename=item-{$item->id}.png");
    }

    /**
     * Download the QR codes of all items of an item stack as a ZIP archive.
     */
    public function downloadQrCodes(ItemStack $itemStack, QRCodeService $qrCodeService)
    {
        $this->authorize('update', $itemStack);

        $items = $itemStack->items()->orderBy('id')->get();
        if ($items->isEmpty()) {
            return back()->withErrors([__('item-stack.no-items')]);
        }

        $path = tempnam(sys_get_temp_dir(), 'qr');
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->withErrors([__('item-stack.qr-zip-failed')]);
        }

        try {
            foreach ($items as $item) {
                $png = $qrCodeService->render(
                    config('qr.url') . route('items.scan', ['item' => $item], false),
                    "{$itemStack->name} ($item->name)"
                );
                $zip->addFromString(sprintf('item-%d-%s.png', $item->id, \Str::slug($item->name ?: $itemStack->name)), $png);
            }
        } catch (QRCodeDataException|QRCodeOutputException $e) {
            $zip->close();
            @unlink($path);
            return back()->withErrors([$e->getMessage()]);
        }

        $zip->close();

        return response()->download($path, 'qr-codes-' . \Str::slug($itemStack->name) . '.zip', [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend();
    }
}
