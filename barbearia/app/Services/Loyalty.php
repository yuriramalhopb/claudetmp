<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Models\Setting;

/** Cartão fidelidade: a cada N atendimentos pagos, o próximo ganha desconto. */
final class Loyalty
{
    /**
     * @return array{enabled:bool,goal:int,visits:int,cycle:int,earned:int,redeemed:int,available:int,reward:string,remaining:int}
     */
    public static function progress(int $customerId): array
    {
        $goal = max(1, Setting::int('loyalty_goal', 10));
        $visits = (int)DB::val("SELECT COUNT(*) FROM appointments WHERE customer_id = ? AND status = 'done' AND loyalty_used = 0", [$customerId]);
        $redeemed = (int)DB::val('SELECT loyalty_redeemed FROM customers WHERE id = ?', [$customerId]);
        $earned = intdiv($visits, $goal);
        $cycle = $visits % $goal;
        return [
            'enabled' => Setting::bool('loyalty_enabled'),
            'goal' => $goal,
            'visits' => $visits,
            'cycle' => $cycle,
            'earned' => $earned,
            'redeemed' => $redeemed,
            'available' => max(0, $earned - $redeemed),
            'reward' => (string)Setting::get('loyalty_reward', '1 corte grátis'),
            'remaining' => $goal - $cycle,
        ];
    }
}
