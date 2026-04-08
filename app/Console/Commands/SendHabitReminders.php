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
                            {--force : Kirim reminder tanpa filter jam (untuk testing)}';
    protected $description = 'Kirim email reminder untuk habits yang waktunya sudah tiba';

    public function handle(): void
    {
        ini_set('default_socket_timeout', 30);

        $now = Carbon::now();
        $today = $now->toDateString();
        $force = (bool) $this->option('force');

        $this->info("Mengecek reminders untuk jam: {$now->format('H:i')} (timezone: {$now->timezoneName})");

        $baseHabits = Habit::with('user')
            ->where('is_active', true)
            ->where('reminder_enabled', true)
            ->whereNotNull('reminder_time')
            ->get();

        $this->line("Total habit aktif + reminder aktif: {$baseHabits->count()}");

        $timeFilteredHabits = $force
            ? $baseHabits
            : $baseHabits->filter(function ($habit) use ($now) {
                $reminderTime = Carbon::parse($habit->reminder_time);
                $reminderHour = (int) $reminderTime->format('H');
                $reminderMinute = (int) $reminderTime->format('i');

                $todayReminder = Carbon::today()->setHour($reminderHour)->setMinute($reminderMinute)->setSecond(0);

                $diffMinutes = $now->diffInMinutes($todayReminder, false);

                return $diffMinutes >= -5 && $diffMinutes <= 0;
            });

        if ($force) {
            $this->line('Mode force aktif: melewati filter jam reminder.');
        } else {
            $this->line("Habit dalam window 5 menit terakhir: {$timeFilteredHabits->count()}");
        }

        $habits = $timeFilteredHabits->filter(fn($h) => !$h->isLoggedToday());
        $this->line("Habit yang belum check-in hari ini: {$habits->count()}");

        $count = 0;
        foreach ($habits as $habit) {
            if (!$force) {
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
