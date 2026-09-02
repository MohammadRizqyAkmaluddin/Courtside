<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\User;
use App\Models\OpenSparring;
use App\Models\OpenSparringDatelist;
use App\Models\Sparring;

class SparringSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::pluck('id')->toArray();
        $sportTypes = DB::table('sport_types')->pluck('id')->toArray();
        $cities = DB::table('cities')->pluck('id')->toArray();

        // 🔥 ambil semua venue sekali (anti N+1)
        $venuesData = DB::table('venues')
            ->whereBetween('id', [1, 30])
            ->get()
            ->keyBy('id');

        $venues = $venuesData->keys()->toArray();

        // 🔥 levels
        $levels = DB::table('levels')->pluck('id')->toArray();

        $total = rand(50, 60);
        $closedCount = (int) round($total * 0.2);

        $openSparrings = [];
        $usersWithOpen = [];

        // 🔥 STEP 1: Create Open Sparrings
        for ($i = 0; $i < $total; $i++) {

            $userId = fake()->randomElement($users);

            $status = $i < $closedCount ? 'Closed' : 'Open';

            // 🚫 cegah user punya lebih dari 1 Open
            if ($status === 'Open' && in_array($userId, $usersWithOpen)) {
                $status = 'Closed';
            }

            // ✅ tandai user yang punya Open
            if ($status === 'Open') {
                $usersWithOpen[] = $userId;
            }

            $venueId = fake()->optional(0.7)->randomElement($venues);

            if ($venueId) {
                $cityId = $venuesData[$venueId]->city_id;
            } else {
                $cityId = fake()->randomElement($cities);
            }

            // 🔥 description yang lebih meaningful
            $description = fake()->randomElement([
                'Cari temen sparring santai aja, yang penting seru.',
                'Lagi pengen sparring, siapa aja boleh join.',
                'Butuh lawan buat latihan minggu ini, gaskeun.',
                'Main santai tapi tetep serius dikit lah 😄',
                'Cari partner buat improve skill bareng.',
                'Siapa yang mau sparring? Lagi kosong nih.',
                'Pingin cari lawan baru biar ga itu-itu aja.',
                'Sparring tipis-tipis, yang penting keringetan 😂',
                'Lagi pengen latihan, sekalian sparring yuk.',
                'Butuh partner yang selevel, biar enak mainnya.',
                'Gas sparring weekend ini, siapa cepat dia dapat.',
                'Main fun aja, ga usah terlalu serius.',
                'Lagi prepare buat turnamen, butuh lawan nih.',
                'Cari temen sparring yang santai tapi niat.',
                'Yuk sparring, sekalian nambah jam terbang.',
                'Lagi pengen tanding kecil-kecilan aja.',
                'Butuh lawan buat ngisi waktu luang.',
                'Sparring santai sore-sore enak kayaknya.',
                'Ayo yang mau sparring, open slot nih.',
                'Cari lawan yang siap capek bareng 💪',
            ]);

            $createdAt = fake()->dateTimeBetween('-1 month', 'now');

            $openSparrings[] = OpenSparring::create([
                'user_id' => $userId,
                'status' => $status,
                'venue_id' => $venueId,
                'sport_type_id' => fake()->randomElement($sportTypes),
                'city_id' => $cityId,
                'level_id' => fake()->randomElement($levels), // ✅ NEW
                'description' => $description, // ✅ NEW
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        foreach ($openSparrings as $open) {

            $start = Carbon::today()->subDays(30);
            $end   = Carbon::today()->addDays(30);

            $dates = [];

            for ($date = $start->copy(); $date <= $end; $date->addDay()) {

                // 🔥 bedain behaviour past vs future
                if ($date->lt(Carbon::today())) {

                    // 🔥 PAST → lebih sering muncul (biar banyak historical)
                    if (rand(1, 100) <= 70) {
                        $dates[] = $date->copy();
                    }

                } else {

                    // 🔥 FUTURE → lebih jarang
                    if (
                        in_array($date->dayOfWeek, [Carbon::FRIDAY, Carbon::SATURDAY, Carbon::SUNDAY]) &&
                        rand(1, 100) <= 60
                    ) {
                        $dates[] = $date->copy();
                    } elseif (rand(1, 100) <= 20) {
                        $dates[] = $date->copy();
                    }
                }
            }

            // safety kalau kosong
            if (empty($dates)) {
                $dates[] = Carbon::today()->subDays(rand(1, 10)); // 🔥 fallback ke past
            }

            $dates = collect($dates)->shuffle()->take(rand(3, 6));

            foreach ($dates as $d) {
                OpenSparringDatelist::create([
                    'open_sparring_id' => $open->id,
                    'date' => $d->toDateString(),
                ]);
            }
        }

       $userFutureCount = [];

$closedOpenSparrings = collect($openSparrings)->where('status', 'Closed');

foreach ($closedOpenSparrings as $open) {

    $availableUsers = array_diff($users, [$open->user_id]);
    if (count($availableUsers) === 0) continue;

    $userId = fake()->randomElement($availableUsers);

    // init counter
    if (!isset($userFutureCount[$userId])) {
        $userFutureCount[$userId] = 0;
    }

    $datelists = OpenSparringDatelist::where('open_sparring_id', $open->id)->get();
    if ($datelists->isEmpty()) continue;

    $today = Carbon::today()->toDateString();

    $futureDates = $datelists->where('date', '>=', $today);
    $pastDates   = $datelists->where('date', '<', $today);

    // =========================
    // 🔥 CORE LOGIC
    // =========================

    if ($userFutureCount[$userId] >= 2) {

        // ✅ paksa ke past
        if ($pastDates->isEmpty()) continue;

        $datelist = $pastDates->random();

    } else {

        // 🔥 peluang kecil ambil future (biar ga numpuk)
        if ($futureDates->isNotEmpty() && rand(0,100) < 30) {

            $datelist = $futureDates->random();
            $userFutureCount[$userId]++;

        } elseif ($pastDates->isNotEmpty()) {

            $datelist = $pastDates->random();

        } else {

            $datelist = $datelists->random();
        }
    }

    Sparring::create([
        'open_sparring_id' => $open->id,
        'user_id' => $userId,
        'status' => fake()->randomElement(['Pending', 'Accepted']),
        'open_sparring_datelist_id' => $datelist->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}
    }
}