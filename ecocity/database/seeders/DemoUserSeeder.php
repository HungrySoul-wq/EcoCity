<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin1 = User::firstOrNew(['email' => 'admin@ecocity.wsk']);
        $admin1->name = 'Администратор EcoCity';
        $admin1->phone = '+77010000001';
        $admin1->password = Hash::make('adminpass');
        $admin1->is_admin = true;
        $admin1->must_change_password = false;
        $admin1->blocked_at = null;
        $admin1->block_reason = null;
        $admin1->save();

        $admin2 = User::firstOrNew(['email' => 'admin2@ecocity.wsk']);
        $admin2->name = 'Второй администратор';
        $admin2->phone = '+77010000002';
        $admin2->password = Hash::make('adminpass2');
        $admin2->is_admin = true;
        $admin2->must_change_password = false;
        $admin2->blocked_at = null;
        $admin2->block_reason = null;
        $admin2->save();

        $names = [
            1 => 'Айдар Сериков',
            2 => 'Алина Нурланова',
            3 => 'Данияр Касымов',
            4 => 'Мадина Ахметова',
            5 => 'Ерлан Жумабаев',
            6 => 'Камила Оспанова',
            7 => 'Тимур Абдуллин',
            8 => 'Сабина Ибрагимова',
            9 => 'Руслан Сагинтаев',
            10 => 'Диана Тулегенова',
            11 => 'Арман Бекмухамбетов',
            12 => 'Жанар Сулейменова',
            13 => 'Нурлан Кенжебаев',
            14 => 'Асель Мухамеджанова',
            15 => 'Бауыржан Досмагамбетов',
            16 => 'Айгерим Рахимова',
            17 => 'Максим Ким',
            18 => 'Екатерина Смирнова',
            19 => 'Олжас Байжанов',
            20 => 'Зарина Алиева',
            21 => 'Илья Морозов',
            22 => 'Динара Есенова',
            23 => 'Санжар Токтаров',
            24 => 'Анастасия Волкова',
            25 => 'Алмас Садыков',
            26 => 'Виктория Попова',
            27 => 'Темирлан Куанышев',
            28 => 'Гульнара Исаева',
            29 => 'Артём Новиков',
            30 => 'Денис Громов',
        ];

        $sharedUserPassword = Hash::make('userpass1');

        for ($i = 1; $i <= 30; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $user = User::firstOrNew(['email' => "user{$num}@ecocity.wsk"]);
            $user->name = $names[$i];
            $user->phone = '+770100001' . $num;
            $user->password = $sharedUserPassword;
            $user->is_admin = false;
            $user->must_change_password = false;
            if ($i === 30) {
                $user->blocked_at = now('UTC')->subDays(3);
                $user->block_reason = 'Нарушение правил сообщества';
            } else {
                $user->blocked_at = null;
                $user->block_reason = null;
            }
            $user->save();
        }
    }
}
