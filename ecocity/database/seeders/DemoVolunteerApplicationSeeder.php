<?php

namespace Database\Seeders;

use App\Enums\VolunteerApplicationStatus;
use App\Models\Direction;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Models\VolunteerApplicationAvailability;
use Illuminate\Database\Seeder;

class DemoVolunteerApplicationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $dirs = Direction::all()->keyBy('slug');

        $apps = [
            [
                'full_name' => 'Мария Соколова',
                'email' => 'maria.sokolova@example.kz',
                'phone' => '+77021112233',
                'participation_format' => 'individual',
                'team_name' => null,
                'direction_id' => $dirs['parks']->id,
                'comment' => 'Хочу участвовать в субботниках по выходным.',
                'status' => VolunteerApplicationStatus::Pending,
                'slots' => ['weekends', 'mornings'],
            ],
            [
                'full_name' => 'Талгат Ермеков',
                'email' => 'talgat.ermekov@example.kz',
                'phone' => '+77021112244',
                'participation_format' => 'team',
                'team_name' => 'Эко-старт',
                'direction_id' => $dirs['greening']->id,
                'comment' => 'Готовы участвовать группой студентов 4 человека.',
                'status' => VolunteerApplicationStatus::Pending,
                'slots' => ['weekends', 'weekdays_evening'],
            ],
            [
                'full_name' => 'Айдар Сериков',
                'email' => 'user01@ecocity.wsk',
                'phone' => '+77010000101',
                'participation_format' => 'team',
                'team_name' => 'Зелёный патруль',
                'direction_id' => $dirs['parks']->id,
                'comment' => 'Регистрация капитана команды.',
                'status' => VolunteerApplicationStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now('UTC')->subDays(16),
                'slots' => ['weekends'],
            ],
            [
                'full_name' => 'Роман Петров',
                'email' => 'roman.petrov@example.kz',
                'phone' => '+77021112255',
                'participation_format' => 'individual',
                'team_name' => null,
                'direction_id' => $dirs['streets']->id,
                'comment' => 'Заявка без подтверждения контактов.',
                'status' => VolunteerApplicationStatus::Rejected,
                'reject_reason' => 'Не удалось связаться по указанному номеру телефона для подтверждения.',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now('UTC')->subDays(5),
                'slots' => ['flexible'],
            ],
        ];

        foreach ($apps as $item) {
            $slots = $item['slots'];
            unset($item['slots']);
            $status = $item['status'];
            unset($item['status']);

            $app = new VolunteerApplication($item);
            $app->status = $status;
            $app->save();

            foreach ($slots as $slot) {
                VolunteerApplicationAvailability::create([
                    'volunteer_application_id' => $app->id,
                    'time_slot' => $slot,
                ]);
            }
        }
    }
}
