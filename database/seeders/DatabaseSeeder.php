<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Post;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@tour.test',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
        ]);

        User::factory()->create([
            'name' => 'Editor',
            'email' => 'editor@tour.test',
            'password' => Hash::make('password'),
            'role' => UserRole::Editor,
        ]);

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        Tour::factory(12)->create();

        $posts = [
            ['title' => '5 địa điểm vintage nhất định phải ghé ở Sài Gòn', 'category' => 'Cẩm nang', 'tags' => ['saigon', 'vintage', 'cẩm nang'], 'excerpt' => 'Từ Bưu điện Thành phố đến những con hẻm cà phê xưa — bản đồ retro cho chuyến đi của bạn.'],
            ['title' => 'Ẩm thực đường phố Sài Gòn nhìn từ chiếc Vespa cổ', 'category' => 'Ẩm thực', 'tags' => ['food', 'street food'], 'excerpt' => 'Hành trình vị giác qua những món ăn địa phương chỉ dân bản xứ mới biết.'],
            ['title' => 'Vì sao nên khám phá thành phố bằng xe cổ?', 'category' => 'Trải nghiệm', 'tags' => ['vintage rides'], 'excerpt' => 'Chậm lại một nhịp để cảm nhận linh hồn của Sài Gòn qua từng vòng bánh xe.'],
        ];

        foreach ($posts as $i => $p) {
            Post::create([
                'user_id' => $admin->id,
                'title' => $p['title'],
                'slug' => Str::slug($p['title']),
                'excerpt' => $p['excerpt'],
                'content' => "<p>{$p['excerpt']}</p><p>Sài Gòn luôn có điều gì đó khiến người ta muốn quay lại. Trên những chiếc xe cổ được phục dựng tỉ mỉ, mỗi con phố kể một câu chuyện riêng.</p><h2>Điểm nhấn của hành trình</h2><p>Chúng tôi đưa bạn đến những nơi mà chỉ người địa phương mới biết — nơi thời gian như chậm lại.</p>",
                'category' => $p['category'],
                'tags' => $p['tags'],
                'status' => 'published',
                'published_at' => now()->subDays(($i + 1) * 3),
                'meta_title' => $p['title'],
                'meta_description' => $p['excerpt'],
                'focus_keyword' => $p['tags'][0] ?? null,
            ]);
        }
    }
}
