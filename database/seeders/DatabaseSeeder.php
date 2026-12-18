<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Provider;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Demo seed data. Every name, branch, and account below is fictional and
 * exists only so the project can be explored immediately after setup.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        User::updateOrCreate(
            ['email' => 'admin@mawidi.test'],
            ['name' => 'مدير موعدي (تجريبي)', 'password' => $password, 'role' => 'admin']
        );

        $customer = User::updateOrCreate(
            ['email' => 'customer@mawidi.test'],
            ['name' => 'عميل تجريبي', 'password' => $password, 'role' => 'customer']
        );

        $branch = Branch::updateOrCreate(
            ['name' => 'مركز موعدي الطبي — جدة'],
            [
                'city' => 'جدة',
                'address' => 'حي الروضة، جدة (عنوان تجريبي)',
                'phone' => '+966 12 000 0000',
                'is_active' => true,
            ]
        );

        $services = collect([
            ['name' => 'كشف عام', 'description' => 'كشف طبي عام وتقييم أولي.', 'duration_minutes' => 30, 'buffer_minutes' => 10, 'price' => 150],
            ['name' => 'تنظيف أسنان', 'description' => 'تنظيف وتلميع الأسنان وإزالة الجير.', 'duration_minutes' => 45, 'buffer_minutes' => 10, 'price' => 250],
            ['name' => 'علاج طبيعي', 'description' => 'جلسة علاج طبيعي وتأهيل.', 'duration_minutes' => 60, 'buffer_minutes' => 15, 'price' => 300],
        ])->map(fn (array $data) => Service::updateOrCreate(['name' => $data['name']], $data + ['is_active' => true]));

        // Fictional demo providers.
        $providerData = [
            ['email' => 'provider@mawidi.test', 'name' => 'د. نورة العتيبي', 'title' => 'طبيبة عامة', 'services' => [0]],
            ['email' => 'provider2@mawidi.test', 'name' => 'د. خالد الشمري', 'title' => 'طبيب أسنان', 'services' => [1]],
            ['email' => 'provider3@mawidi.test', 'name' => 'أ. سارة القحطاني', 'title' => 'أخصائية علاج طبيعي', 'services' => [2, 0]],
        ];

        $providers = collect($providerData)->map(function (array $data) use ($password, $branch, $services) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'password' => $password, 'role' => 'provider']
            );

            $provider = Provider::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'branch_id' => $branch->id,
                    'title' => $data['title'],
                    'bio' => 'مقدم خدمة تجريبي ضمن بيانات العرض الخاصة بالمشروع.',
                    'is_active' => true,
                ]
            );

            $provider->services()->sync(
                collect($data['services'])->map(fn ($i) => $services[$i]->id)->all()
            );

            // Sunday–Thursday 09:00–17:00 (break 13:00–14:00),
            // Saturday 10:00–14:00, Friday off.
            foreach (range(0, 4) as $weekday) {
                WorkingHour::updateOrCreate(
                    ['provider_id' => $provider->id, 'weekday' => $weekday],
                    ['start_time' => '09:00', 'end_time' => '17:00', 'break_start' => '13:00', 'break_end' => '14:00']
                );
            }

            WorkingHour::updateOrCreate(
                ['provider_id' => $provider->id, 'weekday' => 6],
                ['start_time' => '10:00', 'end_time' => '14:00', 'break_start' => null, 'break_end' => null]
            );

            return $provider;
        });

        // A couple of upcoming demo appointments on the next working day.
        $day = Carbon::tomorrow();
        while ($day->dayOfWeek === Carbon::FRIDAY) {
            $day->addDay();
        }

        foreach ([[0, 0, '10:00'], [1, 1, '11:00']] as [$providerIndex, $serviceIndex, $time]) {
            $startsAt = $day->copy()->setTimeFromTimeString($time);
            $service = $services[$serviceIndex];

            Appointment::updateOrCreate(
                [
                    'provider_id' => $providers[$providerIndex]->id,
                    'starts_at' => $startsAt,
                ],
                [
                    'customer_id' => $customer->id,
                    'service_id' => $service->id,
                    'branch_id' => $branch->id,
                    'ends_at' => $startsAt->copy()->addMinutes($service->duration_minutes),
                    'status' => Appointment::STATUS_CONFIRMED,
                    'notes' => 'موعد تجريبي من بيانات البذر.',
                ]
            );
        }
    }
}
