<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Throwable;

class BannerManagementController extends Controller
{
    public function index(): JsonResponse
    {
        $banners = DB::table('banners')
            ->select('id', 'image', 'sort_order', 'is_active')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json(['success' => true, 'data' => $banners]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'sort_order' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ]);

        $imagePath = $this->storeImage($request);
        try {
            $id = DB::table('banners')->insertGetId([
                'image' => $imagePath,
                'sort_order' => (int) $validated['sort_order'],
                'is_active' => (bool) $validated['is_active'],
            ]);
        } catch (Throwable $error) {
            $this->removeImageFile($imagePath);
            throw $error;
        }

        return response()->json(['success' => true, 'data' => ['id' => $id]], 201);
    }

    public function update(Request $request, int $banner): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['sometimes', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ]);
        $existing = DB::table('banners')->where('id', $banner)->first();
        abort_if(!$existing, 404, 'Không tìm thấy banner.');

        $changes = [];
        if (array_key_exists('sort_order', $validated)) $changes['sort_order'] = (int) $validated['sort_order'];
        if (array_key_exists('is_active', $validated)) $changes['is_active'] = (bool) $validated['is_active'];

        $newImagePath = null;
        if ($request->hasFile('image')) {
            $newImagePath = $this->storeImage($request);
            $changes['image'] = $newImagePath;
        }

        try {
            if ($changes) DB::table('banners')->where('id', $banner)->update($changes);
        } catch (Throwable $error) {
            if ($newImagePath) $this->removeImageFile($newImagePath);
            throw $error;
        }

        if ($newImagePath) $this->removeImageWhenUnused((string) $existing->image);
        return response()->json(['success' => true]);
    }

    public function destroy(int $banner): JsonResponse
    {
        $existing = DB::table('banners')->where('id', $banner)->first();
        abort_if(!$existing, 404, 'Không tìm thấy banner.');
        DB::table('banners')->where('id', $banner)->delete();
        $this->removeImageWhenUnused((string) $existing->image);

        return response()->json(['success' => true]);
    }

    private function storeImage(Request $request): string
    {
        $file = $request->file('image');
        $extension = match ($file->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw ValidationException::withMessages(['image' => 'Ảnh phải có định dạng JPG, PNG hoặc WEBP.']),
        };

        $directory = base_path('../frontend/assets/images/banner');
        File::ensureDirectoryExists($directory);
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
        $file->move($directory, $fileName);

        return 'frontend/assets/images/banner/' . $fileName;
    }

    private function removeImageWhenUnused(string $path): void
    {
        if (DB::table('banners')->where('image', $path)->exists()) return;
        $this->removeImageFile($path);
    }

    private function removeImageFile(string $path): void
    {
        if (!preg_match('~\Afrontend/assets/images/banner/[A-Za-z0-9][A-Za-z0-9._-]*\z~', $path)) return;
        $file = base_path('../' . $path);
        if (is_file($file)) @unlink($file);
    }
}
