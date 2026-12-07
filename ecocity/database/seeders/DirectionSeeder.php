<?php

namespace Database\Seeders;

use App\Models\Direction;
use Illuminate\Database\Seeder;

class DirectionSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'slug' => 'parks',
                'name' => 'Уборка парков и скверов',
                'description' => 'Очистка парковых зон, аллей, лесополос и скверов от бытового мусора, сухостоя и листвы, установка табличек бережного отношения к природе.',
                'placeholder_path' => 'assets/images/event-park.jpg',
            ],
            [
                'slug' => 'water',
                'name' => 'Очистка берегов водоёмов',
                'description' => 'Экологические акции по очистке набережных, береговых линий рек и озёр, сортировка собранного пластика и стекла для переработки.',
                'placeholder_path' => 'assets/images/event-river.jpg',
            ],
            [
                'slug' => 'streets',
                'name' => 'Уборка городских улиц',
                'description' => 'Субботники на улицах, во дворах и общественных пространствах города, ликвидация несанкционированных скоплений отходов.',
                'placeholder_path' => 'assets/images/event-street.jpg',
            ],
            [
                'slug' => 'greening',
                'name' => 'Озеленение территорий',
                'description' => 'Посадка саженцев деревьев и кустарников, разбивка городских клумб, уход за молодыми насаждениями и полив.',
                'placeholder_path' => 'assets/images/event-greening.jpg',
            ],
        ];

        foreach ($items as $item) {
            Direction::updateOrCreate(['slug' => $item['slug']], $item);
        }
    }
}
