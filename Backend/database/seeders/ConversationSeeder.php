<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ConversationSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {

            $users = range(1, 20);
            $now = now();

            $chatVariations = [
                // 🔥 short
                "Gas?",
                "Jadi?",
                "Oke nih",
                "Mantap",
                "Siap",

                // 🔥 medium
                "Lu jadi ambil slot yang ini ya?",
                "Ini jadwalnya cocok sih buat gue",
                "Tempatnya dimana persisnya?",
                "Jam segitu masih oke",
                "Gue bisa sih hari itu",

                // 🔥 long natural
                "Oke gue liat dari open sparring lu, kayaknya cocok sih. Gue ambil ya slotnya",
                "Ini mainnya santai aja kan? Gue lagi pengen cari yang ga terlalu kompetitif",
                "Lokasinya agak jauh dari gue tapi masih oke sih, paling berangkat lebih awal aja",
                "Kalau misalnya nanti ada perubahan jadwal kabarin ya biar gue bisa adjust",
                "Gue biasanya main sore sih, tapi kalau harus siang juga masih bisa diatur",

                // 🔥 casual banget
                "wkwk gas aja sih",
                "yoi ini oke",
                "aman bro",
                "gue ikut aja dah",
                "bebas sih",

                // 🔥 semi detail
                "Gue cek lokasi sama jadwalnya udah oke, tinggal eksekusi aja ini",
                "Kita main berdua aja atau ada tambahan orang lagi nanti?",
                "Gue bawa raket sendiri ya, bola disana ada kan?",
                "Kalau hujan gimana? indoor kah ini tempatnya?",
            ];

            $conversations = [];
            $participants = [];
            $messages = [];
            $sparrings = [];

            $conversationId = 1;
            $sparringIdCounter = 1;

            foreach ($users as $userA) {
                foreach ($users as $userB) {

                    if ($userA >= $userB) continue;
                    if (rand(0,100) > 60) continue;

                    $startTime = $now->copy()
                        ->subDays(rand(0, 5))
                        ->subHours(rand(0, 10));

                    // ======================
                    // CONVERSATION
                    // ======================

                    $conversations[] = [
                        'id' => $conversationId,
                        'created_at' => $startTime,
                        'updated_at' => $startTime,
                    ];

                    $participants[] = [
                        'conversation_id' => $conversationId,
                        'user_id' => $userA
                    ];
                    $participants[] = [
                        'conversation_id' => $conversationId,
                        'user_id' => $userB
                    ];

                    // ======================
                    // 🔥 AMBIL OPEN SPARRING DARI LAWAN
                    // ======================

                    $openSparring = DB::table('open_sparrings')
                        ->where('user_id', $userB)
                        ->inRandomOrder()
                        ->first();

                    $sparringId = null;
                    $hasSparring = false;

                    if ($openSparring) {

                        $datelist = DB::table('open_sparring_datelists')
                            ->where('open_sparring_id', $openSparring->id)
                            ->inRandomOrder()
                            ->first();

                        if ($datelist) {

                            // ✅ INSERT LANGSUNG (AMBIL ID REAL)
                            $sparringId = DB::table('sparrings')->insertGetId([
                                'open_sparring_id' => $openSparring->id,
                                'user_id' => $userA,
                                'open_sparring_datelist_id' => $datelist->id,
                                'status' => 'Pending',
                                'created_at' => $startTime,
                                'updated_at' => $startTime,
                            ]);

                            $hasSparring = true;
                        }
                    }

                    // ======================
                    // MESSAGES
                    // ======================

                    $currentTime = $startTime->copy();
                    $totalMessages = rand(15, 25);
                    $currentSender = rand(0,1) ? $userA : $userB;

                    $sparringInserted = false;

                    for ($i = 0; $i < $totalMessages; $i++) {

                        if ($currentTime->gt($now)) {
                            $currentTime = $now->copy()->subMinutes(rand(1,5));
                        }

                        // 🔥 inject sparring message sekali
                        if ($hasSparring && !$sparringInserted && rand(0,100) < 10) {

                            $messages[] = [
                                'conversation_id' => $conversationId,

                                // 🔥 FIX: HARUS YANG JOIN (userA)
                                'sender_id' => $userA,

                                'type' => 'text',
                                'message' => null,
                                'sparring_id' => $sparringId,
                                'is_read' => true,
                                'created_at' => $currentTime->copy(),
                                'updated_at' => $currentTime->copy(),
                            ];

                            $sparringInserted = true;

                            // 🔥 OPTIONAL: setelah kirim sparring, biasanya lawan reply
                            $currentSender = $userB;

                            continue;
                        } else {

                            $text = $chatVariations[array_rand($chatVariations)];

                            if (rand(0,100) < 30) {
                                $text .= " " . $chatVariations[array_rand($chatVariations)];
                            }

                            $messages[] = [
                                'conversation_id' => $conversationId,
                                'sender_id' => $currentSender,
                                'type' => 'text',
                                'message' => $text,
                                'sparring_id' => null,
                                'is_read' => true,
                                'created_at' => $currentTime->copy(),
                                'updated_at' => $currentTime->copy(),
                            ];
                        }

                        if (rand(0,100) < 40) {
                            $currentSender = $currentSender === $userA ? $userB : $userA;
                        }

                        $currentTime->addSeconds(rand(30,120));

                        if (rand(0,100) < 20) {
                            $currentTime->addHours(rand(1,4));
                        }
                    }

                    // ======================
                    // UNREAD
                    // ======================

                    $unread = rand(0,4);
                    $lastIndex = count($messages) - 1;

                    for ($i = $lastIndex; $i > $lastIndex - $unread; $i--) {
                        if (isset($messages[$i])) {
                            $messages[$i]['is_read'] = false;
                        }
                    }

                    $conversationId++;
                }
            }

            // ======================
            // BULK INSERT
            // ======================

            DB::table('conversations')->insert($conversations);
            DB::table('conversation_participants')->insert($participants);

            if (!empty($sparrings)) {
                DB::table('sparrings')->insert($sparrings);
            }

            DB::table('messages')->insert($messages);
        });
    }
}