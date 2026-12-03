<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Rombel;
use App\Models\Student;
use App\Notifications\MonisaNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// #[Signature('app:send-attendance-reminder-notifications')]
// #[Description('Command description')]
class SendAttendanceReminderNotifications extends Command
{
    protected $signature = 'monisa:attendance-reminder-notifications';

    protected $description = 'Mengirim pengingat presensi kepada siswa';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Presensi hanya diingatkan pada hari sekolah (Senin-Jumat)
        if (now()->isWeekend()) {
            $this->info('Hari ini bukan hari sekolah. Pengingat presensi tidak dikirim.');

            return self::SUCCESS;
        }

        // Ambil rombel yang masih aktif
        $activeRombelIds = Rombel::where('is_active', true)->pluck('id');

        // Ambil siswa dari rombel aktif
        $students = Student::query()
            ->whereIn('rombel_id', $activeRombelIds)
            ->with('user')
            ->get();

        foreach ($students as $student) {
            $user = $student->user;

            if (!$user) {
                continue;
            }

            // Siswa yang sudah presensi hari ini tidak perlu diingatkan
            $alreadyAttendance = Attendance::where('student_id', $student->id)
                ->whereDate('tanggal', today())
                ->exists();

            if ($alreadyAttendance) {
                continue;
            }

            // Cegah notifikasi berulang pada tanggal yang sama
            $alreadyNotified = $user->notifications()
                ->where('data->type', 'attendance_reminder')
                ->where('data->context->student_id', $student->id)
                ->where('data->context->tanggal', today()->toDateString())
                ->exists();

            if ($alreadyNotified) {
                continue;
            }

            $rombel = Rombel::find($student->rombel_id);

            $user->notify(new MonisaNotification([
                'type' => 'attendance_reminder',
                'title' => 'Pengingat Presensi',
                'message' => 'Presensi hari ini sudah dibuka. Jangan lupa melakukan presensi sebelum kegiatan belajar dimulai.',
                'actor' => [
                    'id' => null,
                    'name' => 'MONISA',
                    'role' => 'system',
                ],
                'context' => [
                    'student_id' => $student->id,
                    'student_name' => $user->name,
                    'rombel_id' => $student->rombel_id,
                    'rombel_name' => $rombel?->name,
                    'tanggal' => today()->toDateString(),
                ],
                'action' => [
                    'screen' => 'attendance',
                ],
            ]));

            $this->info(
                "Pengingat presensi dikirim kepada siswa {$student->id}."
            );
        }

        $this->info('Pemeriksaan pengingat presensi selesai.');

        return self::SUCCESS;
    }
}
