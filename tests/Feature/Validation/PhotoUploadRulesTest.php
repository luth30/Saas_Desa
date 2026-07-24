<?php

namespace Tests\Feature\Validation;

use App\Validation\PhotoUploadRules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Tests for the centralised photo upload validation rules
 * (Requirement 25.4 + 27.5).
 */
class PhotoUploadRulesTest extends TestCase
{
    private function validate(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make($data, PhotoUploadRules::rules());
    }

    public function test_accepts_valid_jpeg(): void
    {
        $validator = $this->validate([
            'photos' => [UploadedFile::fake()->image('a.jpg')],
        ]);

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public function test_accepts_valid_png(): void
    {
        $validator = $this->validate([
            'photos' => [UploadedFile::fake()->image('a.png')],
        ]);

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public function test_accepts_valid_webp(): void
    {
        $validator = $this->validate([
            'photos' => [UploadedFile::fake()->image('a.webp')],
        ]);

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public function test_rejects_more_than_five_photos(): void
    {
        $photos = [];
        for ($i = 0; $i < 6; $i++) {
            $photos[] = UploadedFile::fake()->image("a{$i}.jpg");
        }

        $validator = $this->validate(['photos' => $photos]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('photos', $validator->errors()->toArray());
    }

    public function test_accepts_exactly_five_photos(): void
    {
        $photos = [];
        for ($i = 0; $i < 5; $i++) {
            $photos[] = UploadedFile::fake()->image("a{$i}.jpg");
        }

        $validator = $this->validate(['photos' => $photos]);

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public function test_rejects_photo_larger_than_5mb(): void
    {
        // UploadedFile::fake()->image() takes size in kilobytes.
        // 5121 KB just exceeds the 5 MB cap.
        $oversized = UploadedFile::fake()->image('big.jpg')->size(5121);

        $validator = $this->validate(['photos' => [$oversized]]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('photos.0', $validator->errors()->toArray());
    }

    public function test_accepts_photo_at_5mb_boundary(): void
    {
        $atLimit = UploadedFile::fake()->image('boundary.jpg')->size(5120);

        $validator = $this->validate(['photos' => [$atLimit]]);

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }

    public function test_rejects_executable_file(): void
    {
        // create() builds a generic uploaded file (not an image), so the
        // mime check must reject it.
        $exe = UploadedFile::fake()->create('virus.exe', 100, 'application/x-msdownload');

        $validator = $this->validate(['photos' => [$exe]]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('photos.0', $validator->errors()->toArray());
    }

    public function test_rejects_pdf_file(): void
    {
        $pdf = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');

        $validator = $this->validate(['photos' => [$pdf]]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('photos.0', $validator->errors()->toArray());
    }

    public function test_rejects_gif_file(): void
    {
        // GIF is a real image format but is not in the allowed list.
        $gif = UploadedFile::fake()->image('animation.gif');

        $validator = $this->validate(['photos' => [$gif]]);

        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('photos.0', $validator->errors()->toArray());
    }

    public function test_photos_field_is_optional(): void
    {
        $validator = $this->validate([]);

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }
}
