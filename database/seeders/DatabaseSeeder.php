<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Booking;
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

        $this->seedBookings();
    }

    /**
     * Sample bookings spread over the last ~5 months so reports have data.
     */
    private function seedBookings(): void
    {
        $catalog = [
            ['key' => 'city', 'name' => 'City Heritage Tour'],
            ['key' => 'food', 'name' => 'Vintage Food Tour'],
            ['key' => 'thennow', 'name' => 'Then & Now Tour'],
            ['key' => 'sunset', 'name' => 'Sunset Escape Tour'],
        ];
        $price = 185;
        $rate = fn (int $g) => $g >= 5 ? 50 : ($g >= 3 ? 25 : ($g >= 2 ? 10 : 0));
        $statuses = ['pending', 'pending', 'confirmed', 'confirmed', 'confirmed', 'completed', 'completed', 'cancelled'];

        for ($i = 0; $i < 24; $i++) {
            $tours = fake()->randomElements($catalog, fake()->numberBetween(1, 2));
            $adults = fake()->numberBetween(1, 6);
            $children = fake()->numberBetween(0, 2);
            $guests = $adults + $children;
            $r = $rate($guests);
            $perTour = $guests * $price;
            $subtotal = count($tours) * $perTour;
            $discount = round($subtotal * $r / 100, 2);
            $created = now()->subDays(fake()->numberBetween(0, 150))->subHours(fake()->numberBetween(0, 23));

            $booking = new Booking([
                'reference' => 'RP-'.Str::upper(Str::random(6)),
                'customer_name' => fake()->name(),
                'customer_email' => fake()->safeEmail(),
                'phone_code' => '+84',
                'customer_phone' => fake()->numerify('9########'),
                'nationality' => fake()->randomElement(['Vietnam', 'United States', 'Australia', 'France', 'Japan']),
                'tour_date' => $created->copy()->addDays(fake()->numberBetween(2, 20))->toDateString(),
                'tour_time' => '6:30 PM – 10:00 PM',
                'adults' => $adults,
                'children' => $children,
                'tours' => array_values($tours),
                'price_per_person' => $price,
                'discount_rate' => $r,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $subtotal - $discount,
                'payment_method' => fake()->randomElement(['cash', 'cash', 'bank']),
                'notes' => fake()->boolean(30) ? fake()->sentence() : null,
                'status' => fake()->randomElement($statuses),
            ]);
            $booking->created_at = $created;
            $booking->updated_at = $created;
            $booking->timestamps = false;
            $booking->save();
        }
    }
}
