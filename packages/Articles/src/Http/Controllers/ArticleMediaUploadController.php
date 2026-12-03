<?php

namespace Packages\Articles\Http\Controllers;

use App\Http\Controllers\Controller;
use Packages\Articles\Services\ArticleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArticleMediaUploadController extends Controller
{
    public function __invoke(Request $request, ArticleService $service): JsonResponse
    {
        $request->validate([
            'file' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
        ], [
            'file.required' => 'فایل تصویر الزامی است.',
            'file.image' => 'فایل باید تصویر باشد.',
            'file.mimes' => 'فرمت مجاز: JPG، PNG، WebP یا GIF.',
            'file.max' => 'حجم تصویر حداکثر ۴ مگابایت است.',
        ]);

        $media = $service->storeEditorImage($request->file('file'), $request->user());

        return response()->json([
            'location' => $media->url(),
        ]);
    }
}
