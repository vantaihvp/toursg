<?php

namespace Database\Seeders;

use App\Models\Slide;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class SlideSeeder extends Seeder
{
    public function run(): void
    {
        if (Slide::query()->exists()) {
            return;
        }

        // Seed the existing static hero image so the slideshow works out of the box.
        $source = public_path('images/home/sl1.webp');
        if (! File::exists($source)) {
            return;
        }

        Storage::disk('public')->makeDirectory('slides');
        $target = 'slides/sl1-seed.webp';
        Storage::disk('public')->put($target, File::get($source));

        Slide::query()->create([
            'image' => $target,
            'caption' => 'Explore Saigon the retro way',
            'sort_order' => 0,
            'is_active' => true,
        ]);
    }
}
