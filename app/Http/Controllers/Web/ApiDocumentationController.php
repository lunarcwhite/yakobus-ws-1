<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ApiDocumentationController extends Controller
{
    /**
     * Tampilkan halaman dokumentasi interaktif Scalar.
     */
    public function index(): View
    {
        return view('docs.api-scalar');
    }

    /**
     * Sajikan berkas spesifikasi OpenAPI YAML.
     */
    public function spec(): BinaryFileResponse
    {
        $path = base_path('docs/api/collections/openapi_ws1.yml');

        if (! file_exists($path)) {
            abort(404, 'Berkas spesifikasi OpenAPI tidak ditemukan.');
        }

        return response()->file($path, [
            'Content-Type' => 'text/yaml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-Requested-With',
        ]);
    }
}
