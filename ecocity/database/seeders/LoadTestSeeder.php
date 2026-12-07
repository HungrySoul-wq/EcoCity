<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('loadpass1');
        $now = now('UTC');
        $directions = Direction::pluck('id')->all();

        $users = [];
        for ($i = 1; $i <= 2000; $i++) {
            $users[] = User::create([
                'name' => "Волонтёр Нагрузки #{$i}",
                'email' => "load_user_{$i}@ecocity.wsk",
                'phone' => '+7777' . str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                'password' => $password,
            ]);
        }

        $teams = [];
        for ($t = 0; $t < 300; $t++) {
            $captain = $users[$t * 5];
            $team = Team::create([
                'name' => 'Нагрузочная команда #' . ($t + 1),
                'description' => 'Тестовая команда для проверки производительности.',
                'created_by' => $captain->id,
            ]);
            $teams[] = $team;

            for ($m = 0; $m < 5; $m++) {
                TeamMembership::create([
                    'team_id' => $team->id,
                    'user_id' => $users[$t * 5 + $m]->id,
                    'is_captain' => $m === 0,
                    'joined_at' => $now->copy()->subDays(10),
                ]);
            }
        }

        for ($e = 1; $e <= 200; $e++) {
            $status = match ($e % 4) {
                0 => EventStatus::Completed,
                1 => EventStatus::RegistrationOpen,
                2 => EventStatus::RegistrationClosed,
                default => EventStatus::Draft,
            };

            $start = $status === EventStatus::Completed
                ? $now->copy()->subDays(10 + ($e % 30))->setTime(4, 0)
                : $now->copy()->addDays(5 + ($e % 40))->setTime(4, 0);

            $event = new Event([
                'direction_id' => $directions[$e % count($directions)],
                'title' => "Нагрузочное мероприятие #{$e}",
                'description' => 'Описание тестового мероприятия для проверки пагинации и отчётов.',
                'starts_at' => $start,
                'ends_at' => $start->copy()->addHours(3),
                'registration_starts_at' => $start->copy()->subDays(10),
                'registration_ends_at' => $start->copy()->subHours(4),
                'location' => "г. Астана, участок №{$e}",
                'max_participants' => 50,
            ]);
            $event->status = $status;
            $event->save();

            if ($status !== EventStatus::Draft) {
                for ($r = 0; $r < 3; $r++) {
                    $team = $teams[($e + $r) % 300];
                    $members = $team->activeMemberships()->with('user')->get();
                    $reg = new EventRegistration([
                        'event_id' => $event->id,
                        'team_id' => $team->id,
                        'registered_by' => $members->first()->user_id,
                        'people_count' => $members->count(),
                    ]);
                    $reg->status = RegistrationStatus::Confirmed;
                    $reg->save();

                    foreach ($members as $mem) {
                        EventRegistrationMember::create([
                            'event_registration_id' => $reg->id,
                            'user_id' => $mem->user_id,
                            'name' => $mem->user->name,
                            'email' => $mem->user->email,
                            'phone' => $mem->user->phone,
                        ]);
                    }
                }
            }
        }
    }
}
