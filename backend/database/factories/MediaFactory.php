<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Bird;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    protected $model = Media::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'model_type' => Bird::class,
            'model_id' => Bird::factory(),
            'disk' => config('media.disk', 'r2'),
            'path' => 'media/'.$this->faker->uuid().'.jpg',
            'original_filename' => 'photo.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => $this->faker->numberBetween(10_000, 500_000),
            'width' => 1024,
            'height' => 768,
            'is_primary' => false,
            'position' => 0,
            'uploaded_by_user_id' => User::factory(),
        ];
    }
}
