<?php

namespace App\Services;

use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductImageStorage
{
    public function store(UploadedFile $file, int $productId): array
    {
        $directory = 'products/'.$productId;
        Storage::disk('public')->makeDirectory($directory);
        $name = (string) Str::uuid();
        $binary = @file_get_contents($file->getRealPath());
        $source = (is_string($binary) && function_exists('imagecreatefromstring'))
            ? @imagecreatefromstring($binary)
            : false;

        if ($source !== false) {
            $detail = $this->fit($source, 1600);
            $thumb = $this->fit($source, 400);
            imagedestroy($source);
            $path = $directory.'/'.$name.'.jpg';
            $thumbPath = $directory.'/'.$name.'-thumb.jpg';
            Storage::disk('public')->put($path, $this->jpeg($detail, 85));
            Storage::disk('public')->put($thumbPath, $this->jpeg($thumb, 82));
            imagedestroy($detail);
            imagedestroy($thumb);

            return ['path' => $path, 'thumb_path' => $thumbPath];
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $path = $directory.'/'.$name.'.'.$extension;
        Storage::disk('public')->putFileAs($directory, $file, $name.'.'.$extension);

        return ['path' => $path, 'thumb_path' => null];
    }

    public function copy(ProductImage $image, int $productId): array
    {
        if (str_starts_with($image->path, 'http')) {
            return ['path' => $image->path, 'thumb_path' => $image->thumb_path];
        }

        $directory = 'products/'.$productId;
        Storage::disk('public')->makeDirectory($directory);
        $name = (string) Str::uuid();
        $extension = pathinfo($image->path, PATHINFO_EXTENSION) ?: 'jpg';
        $path = $directory.'/'.$name.'.'.$extension;
        Storage::disk('public')->copy($image->path, $path);
        $thumbPath = null;
        if ($image->thumb_path && Storage::disk('public')->exists($image->thumb_path)) {
            $thumbPath = $directory.'/'.$name.'-thumb.jpg';
            Storage::disk('public')->copy($image->thumb_path, $thumbPath);
        }

        return ['path' => $path, 'thumb_path' => $thumbPath];
    }

    public function deleteFiles(ProductImage $image): void
    {
        foreach ([$image->path, $image->thumb_path] as $path) {
            if ($path && ! str_starts_with($path, 'http')) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private function fit(\GdImage $source, int $maxWidth): \GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $targetWidth = $width > $maxWidth ? $maxWidth : $width;
        $targetHeight = $width > $maxWidth ? (int) round($height * ($maxWidth / $width)) : $height;
        $targetHeight = max(1, $targetHeight);
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        return $canvas;
    }

    private function jpeg(\GdImage $image, int $quality): string
    {
        ob_start();
        imagejpeg($image, null, $quality);

        return (string) ob_get_clean();
    }
}
