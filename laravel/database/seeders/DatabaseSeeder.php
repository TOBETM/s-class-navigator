<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Angkatan;
use App\Models\Club;
use App\Models\EventAttendance;
use App\Models\EventQuestion;
use App\Models\TrainingEvent;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'nim' => 'ADMIN001',
            'name' => 'Administrator',
            'email' => 'admin@binus.ac.id',
            'password' => 'Admin@123456',
        ]);

        $ang23 = Angkatan::create(['name' => '2023']);
        $ang24 = Angkatan::create(['name' => '2024']);

        $mobile23 = Club::create(['name' => 'Mobile Programming', 'angkatan_id' => $ang23->id]);
        $data23 = Club::create(['name' => 'Data Science', 'angkatan_id' => $ang23->id]);
        $mobile24 = Club::create(['name' => 'Mobile Programming', 'angkatan_id' => $ang24->id]);
        $ai24 = Club::create(['name' => 'AI Engineer', 'angkatan_id' => $ang24->id]);

        $andi = User::factory()->mustChangePassword()->create([
            'nim' => '2540001',
            'name' => 'Andi Wijaya',
            'email' => 'andi.wijaya@binus.ac.id',
            'password' => '2540001',
            'angkatan_id' => $ang23->id,
            'club_id' => $mobile23->id,
        ]);

        $bella = User::factory()->create([
            'nim' => '2540002',
            'name' => 'Bella Kartika',
            'email' => 'bella.kartika@binus.ac.id',
            'password' => '2540002',
            'must_change_password' => false,
            'angkatan_id' => $ang23->id,
            'club_id' => $data23->id,
        ]);

        $chris = User::factory()->create([
            'nim' => '2540003',
            'name' => 'Chris Pratama',
            'email' => 'chris.pratama@binus.ac.id',
            'password' => '2540003',
            'must_change_password' => false,
            'angkatan_id' => $ang23->id,
            'club_id' => $mobile23->id,
        ]);

        $dinda = User::factory()->create([
            'nim' => '2640001',
            'name' => 'Dinda Ayu',
            'email' => 'dinda.ayu@binus.ac.id',
            'password' => '2640001',
            'must_change_password' => false,
            'angkatan_id' => $ang24->id,
            'club_id' => $mobile24->id,
        ]);

        $eko = User::factory()->create([
            'nim' => '2640002',
            'name' => 'Eko Saputra',
            'email' => 'eko.saputra@binus.ac.id',
            'password' => '2640002',
            'must_change_password' => false,
            'angkatan_id' => $ang24->id,
            'club_id' => $ai24->id,
        ]);

        $today = now()->toDateString();

        $eventFlutter = TrainingEvent::create([
            'title' => 'Training Flutter Dasar',
            'date' => $today,
            'time' => '09:00:00',
            'speaker' => 'Bpk. Rudi Hartono',
            'angkatan_id' => $ang23->id,
            'club_id' => $mobile23->id,
            'clock_in_open' => true,
            'clock_out_open' => false,
        ]);

        $eventWorkshop = TrainingEvent::create([
            'title' => 'Workshop State Management',
            'date' => now()->subDays(7)->toDateString(),
            'time' => '13:00:00',
            'speaker' => 'Ibu Dewi Lestari',
            'angkatan_id' => $ang23->id,
            'club_id' => $mobile23->id,
            'clock_in_open' => false,
            'clock_out_open' => false,
        ]);

        TrainingEvent::create([
            'title' => 'Workshop Data Wrangling',
            'date' => now()->addDays(3)->toDateString(),
            'time' => '09:00:00',
            'speaker' => 'Ibu Sari Melati',
            'angkatan_id' => $ang23->id,
            'club_id' => $data23->id,
        ]);

        TrainingEvent::create([
            'title' => 'Intro to Large Language Model',
            'date' => now()->addDays(9)->toDateString(),
            'time' => '15:30:00',
            'speaker' => 'Bpk. Kevin Tan',
            'angkatan_id' => $ang24->id,
            'club_id' => $ai24->id,
        ]);

        $flutterQuestions = [
            ['Apa kepanjangan dari HTML?', ['Hyper Text Markup Language', 'High Text Machine Language', 'Hyper Tabular Markup Language', 'Home Tool Markup Language'], 0],
            ['Manakah yang termasuk bahasa pemrograman?', ['HTTP', 'Kotlin', 'JPEG', 'PNG'], 1],
            ['Struktur data yang menggunakan prinsip FIFO adalah...', ['Stack', 'Queue', 'Tree', 'Graph'], 1],
        ];

        foreach ($flutterQuestions as $i => [$text, $options, $correct]) {
            EventQuestion::create([
                'event_id' => $eventFlutter->id,
                'text' => $text,
                'options' => $options,
                'correct_index' => $correct,
                'position' => $i + 1,
            ]);
        }

        $stateQuestions = [
            ['Widget yang menyimpan state di Flutter disebut...', ['StatelessWidget', 'StatefulWidget', 'Container', 'Scaffold'], 1],
            ['Method untuk memperbarui UI setelah state berubah adalah...', ['build()', 'setState()', 'initState()', 'dispose()'], 1],
            ['Package state management berikut yang benar adalah...', ['Riverpod', 'Pandas', 'NumPy', 'Flask'], 0],
        ];

        foreach ($stateQuestions as $i => [$text, $options, $correct]) {
            EventQuestion::create([
                'event_id' => $eventWorkshop->id,
                'text' => $text,
                'options' => $options,
                'correct_index' => $correct,
                'position' => $i + 1,
            ]);
        }

        EventAttendance::create([
            'event_id' => $eventWorkshop->id,
            'user_id' => $andi->id,
            'clock_in' => now()->subDays(7)->setTime(13, 3),
            'clock_out' => now()->subDays(7)->setTime(15, 20),
            'pre_answers' => ['1' => 1, '2' => 0, '3' => 0],
            'pre_score' => 67,
            'pre_submitted_at' => now()->subDays(7)->setTime(13, 8),
            'post_answers' => ['1' => 1, '2' => 1, '3' => 0],
            'post_score' => 100,
            'post_submitted_at' => now()->subDays(7)->setTime(15, 10),
            'clock_out_form' => ['refleksi' => 'Materi bagus'],
            'clock_out_form_submitted_at' => now()->subDays(7)->setTime(15, 20),
        ]);

        Achievement::create([
            'user_id' => $andi->id,
            'type' => 'competition',
            'name' => 'Hackathon Nasional 2025',
            'sub' => 'Mobile App',
            'web_url' => 'https://hack.id',
            'scale' => 'nasional',
            'status' => 'juara 1',
            'state' => 'accepted',
            'points' => 50,
            'note' => 'Juara 1 tingkat nasional',
            'submitted_at' => now()->subDays(9)->setTime(10, 12),
            'reviewed_at' => now()->subDays(8)->setTime(9, 0),
        ]);

        Achievement::create([
            'user_id' => $andi->id,
            'type' => 'competition',
            'name' => 'Kompetisi UI/UX Regional',
            'scale' => 'nasional',
            'status' => 'partisipan',
            'state' => 'rejected',
            'points' => 0,
            'note' => 'Bukti mengikuti lomba tidak valid',
            'submitted_at' => now()->subDays(26)->setTime(9, 40),
            'reviewed_at' => now()->subDays(25)->setTime(10, 0),
        ]);

        Achievement::create([
            'user_id' => $bella->id,
            'type' => 'competition',
            'name' => 'Data Competition BINUS',
            'sub' => 'Data Mining',
            'web_url' => 'https://dc.binus.ac.id',
            'scale' => 'internal',
            'status' => 'finalis',
            'state' => 'pending',
            'points' => 0,
            'note' => null,
            'submitted_at' => now()->subDay()->setTime(14, 20),
        ]);

        Achievement::create([
            'user_id' => $chris->id,
            'type' => 'paper',
            'name' => 'Prediksi Churn Pelanggan dengan Random Forest',
            'sub' => 'Seminar Nasional Informatika',
            'scale' => 'nasional',
            'status' => 'accepted',
            'state' => 'accepted',
            'points' => 30,
            'note' => 'Sesuai skala: accepted × nasional',
            'submitted_at' => now()->subDays(15)->setTime(11, 0),
            'reviewed_at' => now()->subDays(14)->setTime(9, 0),
        ]);

        Achievement::create([
            'user_id' => $dinda->id,
            'type' => 'product',
            'name' => 'Aplikasi Kasir UMKM',
            'sub' => 'Aplikasi kasir untuk warung',
            'web_url' => 'https://kasir.example.id',
            'scale' => null,
            'status' => 'dirilis',
            'state' => 'accepted',
            'points' => 25,
            'note' => 'Sesuai skala: dirilis',
            'submitted_at' => now()->subDays(12)->setTime(16, 45),
            'reviewed_at' => now()->subDays(11)->setTime(10, 0),
        ]);

        Achievement::create([
            'user_id' => $eko->id,
            'type' => 'competition',
            'name' => 'AI Challenge 2026',
            'sub' => 'NLP',
            'scale' => 'internasional',
            'status' => 'partisipan',
            'state' => 'pending',
            'points' => 0,
            'note' => null,
            'submitted_at' => now()->subHours(5),
        ]);
    }
}
