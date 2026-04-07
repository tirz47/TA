<?php

namespace App\Console\Commands;

use App\Mail\HabitReminderMail;
use App\Models\Habit;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendHabitReminders extends Command
{
    protected $signature = 'habits:send-reminders
                            {--force : Kirim reminder tanpa filter jam (untuk testing)}
                            {--window= : Toleransi menit setelah reminder_time (opsional)}';
    protected $description = 'Kirim email reminder untuk habits yang waktunya sudah tiba';

    public function handle(): void
    {
        ini_set('default_socket_timeout', 15);

        $now = Carbon::now();
        $today = $now->toDateString();
        $currentTime = $now->format('H:i');
        $force = (bool) $this->option('force');
        $windowOption = $this->option('window');
        $window = is_numeric($windowOption) ? max((int) $windowOption, 0) : null;

        $this->info("Mengecek reminders untuk jam: {$currentTime}");

        $baseHabits = Habit::with('user')
            ->where('is_active', true)
            ->where('reminder_enabled', true)
            ->whereNotNull('reminder_time')
            ->get();

        $this->line("Total habit aktif + reminder aktif: {$baseHabits->count()}");

        $timeFilteredHabits = $force
            ? $baseHabits
            : $baseHabits->filter(function ($habit) use ($now, $window) {
                $reminderTime = Carbon::parse($habit->reminder_time)->format('H:i');
                $todayReminder = Carbon::today()->setTimeFromTimeString($reminderTime);

                $diffMinutes = $todayReminder->diffInMinutes($now, false);

                if (is_null($window)) {
                    return $diffMinutes >= 0;
                }

                return $diffMinutes >= 0 && $diffMinutes <= $window;
            });

        if ($force) {
            $this->line('Mode force aktif: melewati filter jam reminder.');
        } elseif (is_null($window)) {
            $this->line('Mode catch-up aktif: reminder tetap dikirim jika jamnya sudah lewat hari ini.');
            $this->line("Habit yang sudah melewati jam reminder: {$timeFilteredHabits->count()}");
        } else {
            $this->line("Habit yang masuk window waktu ({$window} menit): {$timeFilteredHabits->count()}");
        }

        $habits = $timeFilteredHabits->filter(fn($h) => !$h->isLoggedToday());
        $this->line("Habit yang belum check-in hari ini: {$habits->count()}");

        $count = 0;
        foreach ($habits as $habit) {
            if (!$force) {
                // Insert dulu — jika berhasil (1), kita yang "menang" lock, kirim email.
                // Jika gagal (0) karena UNIQUE constraint, proses lain sudah kirim hari ini.
                $acquired = DB::table('reminder_logs')->insertOrIgnore([
                    'habit_id'      => $habit->id,
                    'user_id'       => $habit->user_id,
                    'reminder_date' => $today,
                    'sent_at'       => $now->toDateTimeString(),
                ]);

                if ($acquired === 0) {
                    $this->line("Lewati {$habit->name}: reminder sudah pernah terkirim hari ini.");
                    continue;
                }
            }

            try {
                Mail::to($habit->user->email)->send(new HabitReminderMail($habit));
                $count++;
                $this->info("Sent reminder to {$habit->user->email} for: {$habit->name}");
            } catch (\Throwable $exception) {
                // Kirim gagal — hapus log supaya bisa retry nanti
                if (!$force) {
                    DB::table('reminder_logs')
                        ->where('habit_id', $habit->id)
                        ->where('user_id', $habit->user_id)
                        ->where('reminder_date', $today)
                        ->delete();
                }
                report($exception);
                $this->error("Gagal kirim ke {$habit->user->email} untuk {$habit->name}: {$exception->getMessage()}");
            }
        }

        $this->info("Selesai! {$count} reminder terkirim.");
    }
}
