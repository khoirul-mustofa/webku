<?php

namespace App\Mcp\Tools;

use App\Support\ImageUploader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\UploadedFile;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RuntimeException;

#[Name('upload_image')]
#[Description('Unggah gambar JPG, PNG, atau WebP (base64, maks 5 MB). Hasil: path untuk cover_image dan url untuk Markdown ![teks alternatif](url). Gambar yang tidak dipakai artikel dihapus otomatis.')]
class UploadImageTool extends ContentTool
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(private ImageUploader $uploader) {}

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'image_base64' => ['required', 'string', 'max:'.(int) ceil(self::MAX_BYTES * 4 / 3) + 100],
        ]);

        $encoded = preg_replace('#^data:image/[a-z]+;base64,#i', '', $data['image_base64']);
        $binary = base64_decode((string) $encoded, true);

        if ($binary === false || $binary === '' || strlen($binary) > self::MAX_BYTES) {
            return Response::error('Gambar harus base64 yang valid dengan ukuran maksimal 5 MB.');
        }

        $temporary = tempnam(sys_get_temp_dir(), 'mcp-img');

        try {
            file_put_contents($temporary, $binary);
            $stored = $this->uploader->store(new UploadedFile($temporary, 'image', null, null, true));
        } catch (RuntimeException $exception) {
            return Response::error($exception->getMessage().' Gunakan JPG, PNG, atau WebP.');
        } finally {
            @unlink($temporary);
        }

        return Response::json([
            'path' => $stored['path'],
            'url' => $stored['url'],
            'width' => $stored['width'],
            'height' => $stored['height'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'image_base64' => $schema->string()->description('Isi file gambar dalam base64 (boleh dengan awalan data:image/...;base64,).')->required(),
        ];
    }
}
