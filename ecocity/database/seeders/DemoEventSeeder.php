<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventAttendance;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\EventStatusHistory;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoEventSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@ecocity.wsk')->firstOrFail();
        $dirs = Direction::all()->keyBy('slug');
        $teams = Team::all()->keyBy('name');
        $now = now('UTC');

        $registerTeam = function (Event $event, Team $team, RegistrationStatus $status, ?int $queuePos = null, bool $withAttendance = false) use ($admin) {
            $members = $team->activeMemberships()->with('user')->get();
            $reg = new EventRegistration();
            $reg->event_id = $event->id;
            $reg->team_id = $team->id;
            $reg->registered_by = $members->first()->user_id;
            $reg->status = $status;
            $reg->people_count = $members->count();
            $reg->waitlisted_at = $status === RegistrationStatus::Waitlist ? now('UTC')->subMinutes(30 - ($queuePos ?? 1)) : null;
            $reg->queue_position = $queuePos;
            $reg->save();

            foreach ($members as $idx => $m) {
                $snap = EventRegistrationMember::create([
                    'event_registration_id' => $reg->id,
                    'user_id' => $m->user_id,
                    'name' => $m->user->name,
                    'email' => $m->user->email,
                    'phone' => $m->user->phone,
                ]);
                if ($withAttendance) {
                    EventAttendance::create([
                        'event_registration_member_id' => $snap->id,
                        'attended' => $idx !== ($members->count() - 1),
                        'marked_by' => $admin->id,
                        'marked_at' => now('UTC')->subDay(),
                    ]);
                }
            }
        };

        // 1. Draft
        $e1 = new Event([
            'direction_id' => $dirs['parks']->id,
            'title' => 'Осенняя уборка Ботанического сада',
            'description' => 'Планируемая экологическая акция по очистке дорожек и газонов Ботанического сада от опавшей листвы и бытового мусора.',
            'starts_at' => $now->copy()->addDays(20)->setTime(4, 0),
            'ends_at' => $now->copy()->addDays(20)->setTime(8, 0),
            'registration_starts_at' => $now->copy()->addDays(5)->setTime(4, 0),
            'registration_ends_at' => $now->copy()->addDays(19)->setTime(12, 0),
            'location' => 'г. Астана, пр. Кабанбай батыра, 38 (Ботанический сад)',
            'max_participants' => 30,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $e1->status = EventStatus::RegistrationOpen;
        $e1->save();
        EventStatusHistory::create(['event_id' => $e1->id, 'actor_id' => $admin->id, 'from_status' => null, 'to_status' => 'draft', 'comment' => 'Создание черновика']);

        // 2. Registration open with free seats (25 max, 12 occupied)
        $e2 = new Event([
            'direction_id' => $dirs['water']->id,
            'title' => 'Чистый берег реки Есиль',
            'description' => 'Совместная уборка правобережной набережной реки Есиль с раздельным сбором пластика, металла и стекла. Перчатки и мешки выдаются на месте.',
            'starts_at' => $now->copy()->addDays(10)->setTime(4, 0),
            'ends_at' => $now->copy()->addDays(10)->setTime(7, 30),
            'registration_starts_at' => $now->copy()->subDays(3),
            'registration_ends_at' => $now->copy()->addDays(9)->setTime(12, 0),
            'location' => 'г. Астана, Набережная реки Есиль, причал №2',
            'max_participants' => 25,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $e2->status = EventStatus::RegistrationOpen;
        $e2->save();
        EventStatusHistory::create(['event_id' => $e2->id, 'actor_id' => $admin->id, 'from_status' => 'draft', 'to_status' => 'registration_open']);
        $registerTeam($e2, $teams['Зелёный патруль'], RegistrationStatus::Confirmed);
        $registerTeam($e2, $teams['Чистый берег'], RegistrationStatus::Confirmed);

        // 3. Registration open with waitlist (15 max, 15 occupied: 7 + 8 = 15, waitlist: Листопад #1, Городские садовники #2)
        $e3 = new Event([
            'direction_id' => $dirs['streets']->id,
            'title' => 'Большой городской субботник на проспекте Республики',
            'description' => 'Масштабная очистка пешеходных зон, остановочных павильонов и прилегающих скверов вдоль проспекта Республики.',
            'starts_at' => $now->copy()->addDays(7)->setTime(5, 0),
            'ends_at' => $now->copy()->addDays(7)->setTime(9, 0),
            'registration_starts_at' => $now->copy()->subDays(5),
            'registration_ends_at' => $now->copy()->addDays(6)->setTime(14, 0),
            'location' => 'г. Астана, пр. Республики, 45 (площадь перед Дворцом молодёжи)',
            'max_participants' => 15,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $e3->status = EventStatus::RegistrationOpen;
        $e3->save();
        EventStatusHistory::create(['event_id' => $e3->id, 'actor_id' => $admin->id, 'from_status' => 'draft', 'to_status' => 'registration_open']);
        $registerTeam($e3, $teams['Чистый берег'], RegistrationStatus::Confirmed);
        $registerTeam($e3, $teams['Эко-десант'], RegistrationStatus::Confirmed);
        $registerTeam($e3, $teams['Листопад'], RegistrationStatus::Waitlist, 1);
        $registerTeam($e3, $teams['Городские садовники'], RegistrationStatus::Waitlist, 2);

        // 4. Registration closed (soon starts)
        $e4 = new Event([
            'direction_id' => $dirs['greening']->id,
            'title' => 'Аллея молодых сосен в Триатлон-парке',
            'description' => 'Посадка хвойных саженцев и устройство приствольных лунок в Триатлон-парке под руководством дендрологов.',
            'starts_at' => $now->copy()->addDays(2)->setTime(4, 30),
            'ends_at' => $now->copy()->addDays(2)->setTime(8, 30),
            'registration_starts_at' => $now->copy()->subDays(10),
            'registration_ends_at' => $now->copy()->subHours(6),
            'location' => 'г. Астана, Триатлон-парк, вход со стороны ул. Сарайшык',
            'max_participants' => 20,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $e4->status = EventStatus::RegistrationClosed;
        $e4->save();
        EventStatusHistory::create(['event_id' => $e4->id, 'actor_id' => $admin->id, 'from_status' => 'registration_open', 'to_status' => 'registration_closed']);
        $registerTeam($e4, $teams['Зелёный патруль'], RegistrationStatus::Confirmed);
        $registerTeam($e4, $teams['Листопад'], RegistrationStatus::Confirmed);

        // 5. Completed (ended 2 days ago — attendance editable!)
        $e5 = new Event([
            'direction_id' => $dirs['parks']->id,
            'title' => 'Весенняя генеральная уборка Центрального парка',
            'description' => 'Ежегодный городской эко-фестиваль и уборка центральной аллеи и береговой зоны парка.',
            'starts_at' => $now->copy()->subDays(2)->setTime(4, 0),
            'ends_at' => $now->copy()->subDays(2)->setTime(8, 0),
            'registration_starts_at' => $now->copy()->subDays(14),
            'registration_ends_at' => $now->copy()->subDays(3),
            'location' => 'г. Астана, Центральный парк культуры и отдыха, центральный вход',
            'max_participants' => 25,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $e5->status = EventStatus::Completed;
        $e5->save();
        EventStatusHistory::create(['event_id' => $e5->id, 'actor_id' => $admin->id, 'from_status' => 'registration_closed', 'to_status' => 'completed']);
        $registerTeam($e5, $teams['Зелёный патруль'], RegistrationStatus::Confirmed, null, true);
        $registerTeam($e5, $teams['Эко-десант'], RegistrationStatus::Confirmed, null, true);

        // 6. Completed (ended 20 days ago — attendance locked)
        $e6 = new Event([
            'direction_id' => $dirs['greening']->id,
            'title' => 'Зелёный пояс микрорайона Самал',
            'description' => 'Высадка 120 саженцев берёзы и сирени вдоль пешеходного бульвара.',
            'starts_at' => $now->copy()->subDays(20)->setTime(4, 0),
            'ends_at' => $now->copy()->subDays(20)->setTime(7, 0),
            'registration_starts_at' => $now->copy()->subDays(35),
            'registration_ends_at' => $now->copy()->subDays(21),
            'location' => 'г. Астана, мкр. Самал, бульвар у школы №16',
            'max_participants' => 20,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $e6->status = EventStatus::Completed;
        $e6->save();
        EventStatusHistory::create(['event_id' => $e6->id, 'actor_id' => $admin->id, 'from_status' => 'registration_closed', 'to_status' => 'completed']);
        $registerTeam($e6, $teams['Чистый берег'], RegistrationStatus::Confirmed, null, true);
        $registerTeam($e6, $teams['Городские садовники'], RegistrationStatus::Confirmed, null, true);

        // 7. Cancelled
        $e7 = new Event([
            'direction_id' => $dirs['water']->id,
            'title' => 'Очистка русла ручья Акбулак',
            'description' => 'Экологическая акция вдоль набережной ручья Акбулак.',
            'starts_at' => $now->copy()->addDays(4)->setTime(5, 0),
            'ends_at' => $now->copy()->addDays(4)->setTime(8, 0),
            'registration_starts_at' => $now->copy()->subDays(6),
            'registration_ends_at' => $now->copy()->addDays(3),
            'location' => 'г. Астана, набережная ручья Акбулак, мост по ул. Амман',
            'max_participants' => 20,
            'cancel_reason' => 'Неблагоприятные погодные условия и штормовое предупреждение МЧС.',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);
        $e7->status = EventStatus::Cancelled;
        $e7->save();
        EventStatusHistory::create([
            'event_id' => $e7->id,
            'actor_id' => $admin->id,
            'from_status' => 'registration_open',
            'to_status' => 'cancelled',
            'comment' => $e7->cancel_reason,
        ]);
    }
}
