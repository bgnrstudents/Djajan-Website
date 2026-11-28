<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_upload_images_are_served_via_both_file_gambar_and_uploads_routes(): void
    {
        $dir = public_path('uploads/produk');
        File::ensureDirectoryExists($dir);
        $filename = 'test_route_probe_' . uniqid() . '.jpg';
        $path = $dir . DIRECTORY_SEPARATOR . $filename;
        File::put($path, 'fake-jpg-bytes');

        try {
            $this->get("/file_gambar/produk/{$filename}")->assertOk();
            $this->get("/uploads/produk/{$filename}")->assertOk();
            $this->get("/uploads/rahasia/{$filename}")->assertNotFound();
        } finally {
            @unlink($path);
        }
    }
}
