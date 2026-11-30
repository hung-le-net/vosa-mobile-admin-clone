<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Enums\UserRoles;
use app\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Traits\ResponseHandlerTrait;
use App\Http\Requests\File\FileUploadRequest;
use App\Services\File\IFileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class FileController extends ApiController
{
    use ResponseHandlerTrait;

    protected IFileService $fileService;

    public function __construct(IFileService $fileService)
    {
        $this->fileService = $fileService;
    }

    public static function registerRoutes(string $role = null): void
    {
        $root = 'file';
        if ($role == UserRoles::USER) {
            Route::post($root . '/upload', [FileController::class, 'upload']);
        }
        Route::get('/image', [FileController::class, 'image']);

    }

    public function upload(FileUploadRequest $request)
    {
        $validated = $request->validated();
        $file = $validated['file'];
        $path = $this->fileService->uploadFile($file);
        return $this->getResponseHandler()->send($path);
    }

    public function image(Request $request)
    {
        $path = $request->path;
        $file = public_path($path);

        if (!file_exists($file)) {
            abort(404);
        }

        return response()->file($file);
    }
}
