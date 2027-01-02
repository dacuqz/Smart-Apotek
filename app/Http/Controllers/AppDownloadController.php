<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AppDownloadController extends Controller
{
    private function getVersionMeta(): array
    {
        $jsonPath = public_path('downloads/version.json');
        $meta = [
            'version_name'                 => (string) config('app.version', '1.0.0'),
            'version_code'                 => (int) config('app.version_code', 1),
            'min_supported_version_code'   => 0,
            'apk_file'                     => 'maranatha-pos.apk',
            'release_notes'                => 'Rilis terbaru Maranatha POS.',
            'force_update'                 => false,
            'updated_at'                   => date('Y-m-d'),
        ];

        if (file_exists($jsonPath)) {
            $decoded = json_decode(file_get_contents($jsonPath), true);
            if (is_array($decoded)) {
                $meta = array_merge($meta, $decoded);
            }
        }

        $apkPath = public_path('downloads/' . basename($meta['apk_file']));
        $exists = file_exists($apkPath);

        $meta['file_exists']  = $exists;
        $meta['file_size_mb'] = $exists ? round(filesize($apkPath) / 1048576, 2) : 0;
        $meta['updated_at']   = $exists ? date('Y-m-d H:i', filemtime($apkPath)) : $meta['updated_at'];
        $meta['download_url'] = url('/downloads/maranatha-pos/file');
        $meta['apk_url']      = url('/downloads/maranatha-pos/file');

        return $meta;
    }

    public function index()
    {
        $meta = $this->getVersionMeta();
        return view('app-download', compact('meta'));
    }

    public function download()
    {
        $meta = $this->getVersionMeta();
        $apkPath = public_path('downloads/' . basename($meta['apk_file']));

        if (!file_exists($apkPath)) {
            abort(404, 'File APK Maranatha POS belum tersedia di server.');
        }

        $downloadName = 'Maranatha-POS-v' . $meta['version_name'] . '.apk';

        return response()->download($apkPath, $downloadName, [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    public function apiLogo()
    {
        $logoPath = storage_path('app/public/branding/logo.png');
        $exists = file_exists($logoPath);
        $themeTemplate = \App\Models\Setting::value('theme_template') ?? 'vision_ui';

        return response()->json([
            'success'        => true,
            'logo_url'       => $exists ? asset('storage/branding/logo.png') . '?v=' . filemtime($logoPath) : null,
            'theme_template' => $themeTemplate,
        ]);
    }

    public function apiVersion()
    {
        $meta = $this->getVersionMeta();

        return response()->json([
            'success'                    => true,
            'app_name'                   => 'Maranatha POS',
            'version_name'               => (string) $meta['version_name'],
            'version_code'               => (int) $meta['version_code'],
            'min_supported_version_code' => (int) ($meta['min_supported_version_code'] ?? 0),
            'force_update'               => (bool) $meta['force_update'],
            'release_notes'              => (string) $meta['release_notes'],
            'file_size_mb'               => $meta['file_size_mb'],
            'updated_at'                 => $meta['updated_at'],
            'download_url'               => $meta['download_url'],
            'apk_url'                    => $meta['apk_url'],
            'file_exists'                => $meta['file_exists'],
        ]);
    }
}
