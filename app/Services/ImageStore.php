<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves uploaded pictures. The file type is read from the picture itself, never
 * from its name, and the stored name is random, so an upload can never become a
 * script on the server. SVG is refused because it can carry scripts.
 *
 * The picture is drawn again as a small WebP. That keeps pages fast and drops hidden
 * data, such as the place where a phone took the photo. It needs PHP's GD, and the
 * owner can switch it off in Admin > Settings. Without it the file is kept as it is.
 */
class ImageStore
{
    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=8200,max_height=8200'];

    private const TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    /** What the owner can choose in Admin > Settings. */
    public const QUALITIES = [65 => 'Smallest files', 82 => 'Balanced', 92 => 'Best looking'];

    public const SIDES = [1200 => '1200 pixels', 1600 => '1600 pixels', 2000 => '2000 pixels'];

    public function __construct(private readonly ShopSettings $settings) {}

    public static function canCompress(): bool
    {
        return function_exists('imagewebp');
    }

    public function put(UploadedFile $file, string $folder): string
    {
        $type = (@getimagesize($file->getRealPath()) ?: [])[2] ?? 0;
        if (! isset(self::TYPES[$type])) {
            $this->refuse();
        }
        $name = $folder.'/'.Str::random(40);
        if (! self::canCompress() || ! $this->settings->get('pictures.webp')) {
            return $file->storeAs('', $name.'.'.self::TYPES[$type], 'public');
        }
        Storage::disk('public')->put($name.'.webp', $this->small($file->getRealPath(), $type));

        return $name.'.webp';
    }

    public function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }

    private function small(string $path, int $type): string
    {
        $picture = @imagecreatefromstring((string) file_get_contents($path)) ?: $this->refuse();
        [$width, $height] = [imagesx($picture), imagesy($picture)];
        $scale = min(1, $this->settings->get('pictures.longest_side') / max($width, $height));
        [$newWidth, $newHeight] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];

        $small = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagecopyresampled($small, $picture, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagewebp($type === IMAGETYPE_JPEG ? $this->upright($small, $path) : $small, null, $this->settings->get('pictures.quality'));

        return (string) ob_get_clean();
    }

    /** Phones save a photo lying down and add a note about which side is up. */
    private function upright(GdImage $picture, string $path): GdImage
    {
        $note = function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        $turn = [3 => 180, 6 => -90, 8 => 90][$note] ?? 0;

        return $turn === 0 ? $picture : imagerotate($picture, $turn, 0);
    }

    private function refuse(): never
    {
        throw ValidationException::withMessages(['images' => 'Upload a JPG, PNG or WebP picture.']);
    }
}
