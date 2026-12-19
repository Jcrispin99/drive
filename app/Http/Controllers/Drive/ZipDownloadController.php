<?php

namespace App\Http\Controllers\Drive;

use App\Actions\Drive\BuildZipManifestAction;
use App\Actions\Drive\WriteZipArchiveAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Drive\ZipDownloadRequest;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ZipDownloadController extends Controller
{
    /**
     * Download the selected folders and files together as one .zip.
     */
    public function __invoke(
        ZipDownloadRequest $request,
        BuildZipManifestAction $build,
        WriteZipArchiveAction $write,
    ): BinaryFileResponse {
        $manifest = $build->execute($request->selectedFolders(), $request->selectedFiles());

        abort_if($manifest['directories'] === [] && $manifest['entries'] === [], 404);

        $response = response()
            ->download($write->execute($manifest), $manifest['filename'])
            ->deleteFileAfterSend();

        if ($token = $request->validated('token')) {
            $response->headers->setCookie(cookie('drive_download_token', $token, 1, httpOnly: false));
        }

        return $response;
    }
}
