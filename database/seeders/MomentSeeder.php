<?php

namespace Database\Seeders;

use App\Models\Moment;
use Illuminate\Database\Seeder;

class MomentSeeder extends Seeder
{
    public function run(): void
    {
        if (Moment::query()->exists()) {
            return;
        }

        // Reuse an existing uploaded image so the strip isn't empty out of the box.
        $image = 'tours/9/gmpSXiOTeTR9U9Fhl37TJT4puhRIWoaTK9xKOIkJ.webp';
        $captions = [
            'From our journeys',
            'Saigon streets',
            'Golden hour ride',
            'Old town charm',
            'Coffee break',
            'Sunset escape',
        ];

        foreach ($captions as $i => $caption) {
            Moment::query()->create([
                'image' => $image,
                'caption' => $caption,
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }
    }
}
