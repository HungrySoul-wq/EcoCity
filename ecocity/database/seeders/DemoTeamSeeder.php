<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\TeamMembership;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoTeamSeeder extends Seeder
{
    public function run(): void
    {
        $users = [];
        for ($i = 1; $i <= 30; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $users[$i] = User::where('email', "user{$num}@ecocity.wsk")->firstOrFail();
        }

        $teamsSpec = [
            ['name' => 'Зелёный патруль', 'desc' => 'Активная волонтёрская команда по уборке парков и скверов.', 'members' => [1, 2, 3, 4, 5], 'disbanded' => false],
            ['name' => 'Чистый берег', 'desc' => 'Очищаем береговые линии рек и городских водоёмов.', 'members' => [6, 7, 8, 9, 10, 11, 12], 'disbanded' => false],
            ['name' => 'Эко-десант', 'desc' => 'Быстрое реагирование на загрязнённые городские участки.', 'members' => [13, 14, 15, 16, 17, 18, 19, 20], 'disbanded' => false],
            ['name' => 'Листопад', 'desc' => 'Озеленение дворов, скверов и уход за саженцами.', 'members' => [21, 22, 23], 'disbanded' => false],
            ['name' => 'Городские садовники', 'desc' => 'Посадка деревьев и благоустройство цветников.', 'members' => [24, 25], 'disbanded' => false],
            ['name' => 'Одиночка', 'desc' => 'Новая команда, набирающая участников.', 'members' => [26], 'disbanded' => false],
            ['name' => 'Старая гвардия', 'desc' => 'Архивная команда прошлого сезона.', 'members' => [], 'disbanded' => true],
        ];

        $createdTeams = [];
        foreach ($teamsSpec as $spec) {
            $creatorId = $spec['disbanded'] ? $users[27]->id : $users[$spec['members'][0]]->id;
            $team = Team::create([
                'name' => $spec['name'],
                'description' => $spec['desc'],
                'created_by' => $creatorId,
                'disbanded_at' => $spec['disbanded'] ? now('UTC')->subDays(20) : null,
                'disbanded_by' => $spec['disbanded'] ? $users[27]->id : null,
                'disband_reason' => $spec['disbanded'] ? 'Выход последнего участника' : null,
            ]);
            $createdTeams[$spec['name']] = $team;

            foreach ($spec['members'] as $idx => $uNum) {
                TeamMembership::create([
                    'team_id' => $team->id,
                    'user_id' => $users[$uNum]->id,
                    'is_captain' => $idx === 0,
                    'joined_at' => now('UTC')->subDays(15 - $idx),
                ]);
            }
        }

        // Historical memberships for disbanded team
        foreach ([27, 28] as $idx => $uNum) {
            TeamMembership::create([
                'team_id' => $createdTeams['Старая гвардия']->id,
                'user_id' => $users[$uNum]->id,
                'is_captain' => $idx === 0,
                'joined_at' => now('UTC')->subDays(60),
                'ended_at' => now('UTC')->subDays(20),
                'end_reason' => 'disbanded',
            ]);
        }

        // Invitations for "Чистый берег"
        $chistiyBereg = $createdTeams['Чистый берег'];
        TeamInvitation::create([
            'team_id' => $chistiyBereg->id,
            'created_by' => $users[6]->id,
            'token_hash' => hash('sha256', 'TESTINVITE0000000000000000000000000000001'),
            'max_uses' => 5,
            'uses_count' => 0,
            'expires_at' => now('UTC')->addHours(72),
        ]);

        TeamInvitation::create([
            'team_id' => $chistiyBereg->id,
            'created_by' => $users[6]->id,
            'token_hash' => hash('sha256', 'TESTINVITE0000000000000000000000000000002'),
            'max_uses' => 5,
            'uses_count' => 1,
            'expires_at' => now('UTC')->subHours(2),
        ]);
    }
}
