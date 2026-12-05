<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WorkType;
use App\Services\ApprovalService;
use App\Services\AssignmentService;
use App\Services\CompletionService;
use App\Services\DiagnosisService;
use App\Services\RequestService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Синтетичні демонстраційні дані. Заявки проводяться через ті самі сервіси, що й у застосунку,
 * тому історія статусів, версії й суми узгоджені. Повторний запуск не створює дублікатів.
 */
class DatabaseSeeder extends Seeder
{
    private const PASSWORD = 'demo-password-2026!';

    public function run(): void
    {
        if (User::where('email', 'receptionist@example.test')->exists()) {
            $this->command?->warn('Демонстраційні дані вже створено — пропущено.');

            return;
        }

        $receptionist = $this->user('Олена Приймальник', 'receptionist@example.test', User::RECEPTIONIST);
        $executors = [
            $this->user('Максим Виконавець', 'executor1@example.test', User::EXECUTOR),
            $this->user('Ірина Майстер', 'executor2@example.test', User::EXECUTOR),
        ];
        $clients = [];
        foreach ([['Андрій Клієнт', 'client1@example.test'], ['Марія Клієнт', 'client2@example.test'], ['Петро Клієнт', 'client3@example.test']] as [$n, $e]) {
            $clients[] = $this->user($n, $e, User::CLIENT);
        }

        foreach ([
            ['Діагностика обладнання', 250], ['Заміна термопасти', 400], ['Заміна SSD', 300],
            ['Чистка від пилу', 350], ['Заміна матриці ноутбука', 1200], ['Перевстановлення ОС', 500],
            ['Заміна акумулятора', 450], ['Ремонт блоку живлення', 650],
        ] as [$name, $price]) {
            WorkType::create(['name' => $name, 'base_price' => number_format($price, 2, '.', ''), 'is_active' => true]);
        }
        $types = WorkType::pluck('id')->all();

        $requests = app(RequestService::class);
        $assign = app(AssignmentService::class);
        $diag = app(DiagnosisService::class);
        $appr = app(ApprovalService::class);
        $done = app(CompletionService::class);

        // Цілі стадії: 0 нова … 7 завершена, 8 відхилена. 33 заявки для фільтрів і пагінації.
        $stages = [0, 0, 0, 0, 1, 1, 1, 2, 2, 2, 3, 3, 3, 3, 4, 4, 5, 5, 5, 6, 6, 7, 7, 7, 7, 7, 7, 7, 8, 8, 8, 7, 3];
        $brands = [['Ноутбук', 'Lenovo', 'IdeaPad 3'], ['Ноутбук', 'ASUS', 'VivoBook 15'], ['Настільний ПК', 'Збірка', 'Office'], ['Монітор', 'Dell', 'P2422H'], ['Ноутбук', 'HP', 'Pavilion 15']];
        $faults = ['Не вмикається, індикатори не світяться.', 'Перегрівається та шумить вентилятор.', 'Не завантажується операційна система.', 'Тріснуто екран, потрібна заміна.', 'Швидко розряджається акумулятор.', 'Немає зображення на моніторі.'];

        foreach ($stages as $i => $stage) {
            $client = $clients[$i % 3];
            [$type, $brand, $model] = $brands[$i % 5];

            $sr = $requests->create($client, [
                'type' => $type, 'brand' => $brand, 'model' => $model, 'serial_number' => sprintf('SN%08d', 1000 + $i),
                'fault_description' => $faults[$i % 6], 'priority' => ['low', 'normal', 'high'][$i % 3],
            ]);
            $ex = $executors[$i % 2];

            if ($stage >= 1) { $assign->assign($sr->refresh(), $ex, $sr->version, $receptionist); }
            if ($stage >= 2) { $diag->start($sr->refresh(), $sr->version, $ex); }
            if ($stage >= 3) {
                $diag->saveDiagnosis($sr->refresh(), ['description' => 'Виявлено несправність, потрібен ремонт.', 'recommendation' => 'Виконати перелік робіт.'], $sr->version, $ex);
                $diag->addWork($sr->refresh(), ['work_type_id' => $types[0], 'quantity' => '1'], $sr->version, $ex);
                $diag->addWork($sr->refresh(), ['work_type_id' => $types[($i % 7) + 1], 'quantity' => '1.5'], $sr->version, $ex);
                $diag->submitForApproval($sr->refresh(), $sr->version, $ex);
            }
            if ($stage === 8) { $appr->decline($sr->refresh(), $sr->version, $client); continue; }
            if ($stage >= 4) { $appr->approve($sr->refresh(), $sr->version, $client); }
            if ($stage >= 5) { $diag->startWork($sr->refresh(), $sr->version, $ex); }
            if ($stage >= 6) { $done->saveResult($sr->refresh(), ['result_description' => 'Роботи виконано, обладнання перевірено.'], $sr->version, $ex); }
            if ($stage >= 7) { $done->complete($sr->refresh(), $sr->version, $ex); }
        }
    }

    private function user(string $name, string $email, string $role): User
    {
        $u = new User(['name' => $name, 'email' => $email, 'password' => self::PASSWORD]);
        $u->role = $role;
        $u->is_active = true;
        $u->save();

        return $u;
    }
}
