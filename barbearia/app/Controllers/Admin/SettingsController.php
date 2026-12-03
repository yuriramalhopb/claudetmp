<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Models\Setting;
use App\Services\Phone;

final class SettingsController extends AdminController
{
    public function index(): string
    {
        $values = [];
        foreach (array_keys(Setting::DEFAULTS) as $k) {
            if (!in_array($k, Setting::SECRETS, true) && !str_starts_with($k, 'wa_')) {
                $values[$k] = (string)Setting::get($k, '');
            }
        }
        return $this->view('admin/settings', ['title' => 'Configurações', 'nav' => 'config', 's' => $values]);
    }

    public function save(): never
    {
        $r = $this->req;
        $url = '/admin/configuracoes';
        $v = [];
        foreach (['shop_name', 'shop_tagline', 'shop_address', 'shop_phone', 'shop_instagram', 'loyalty_reward'] as $k) {
            $v[$k] = mb_substr($r->str($k), 0, 190);
        }
        if (mb_strlen($v['shop_name']) < 2) {
            $this->fail('Informe o nome da barbearia.', $url);
        }
        $v['shop_about'] = mb_substr($r->str('shop_about'), 0, 1000);
        $v['shop_hours_text'] = mb_substr($r->str('shop_hours_text'), 0, 500);
        $v['shop_instagram'] = ltrim($v['shop_instagram'], '@ ');
        $maps = $r->str('shop_maps_url');
        if ($maps !== '' && !preg_match('#^https://#i', $maps)) {
            $this->fail('O link do mapa deve começar com https://', $url);
        }
        $v['shop_maps_url'] = $maps;
        foreach (['shop_whatsapp', 'staff_notify_phone'] as $k) {
            $raw = $r->str($k);
            $n = $raw !== '' ? Phone::normalize($raw) : '';
            if ($raw !== '' && !$n) {
                $this->fail('Número de WhatsApp inválido (' . $k . ').', $url);
            }
            $v[$k] = (string)$n;
        }
        $color = $r->str('brand_color', '#c9a24b');
        $v['brand_color'] = preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#c9a24b';

        $step = $r->int('slot_step', 30);
        $v['slot_step'] = (string)(in_array($step, [10, 15, 20, 30, 45, 60], true) ? $step : 30);
        $v['min_notice_min'] = (string)max(0, min(1440, $r->int('min_notice_min', 60)));
        $v['max_days_ahead'] = (string)max(1, min(180, $r->int('max_days_ahead', 30)));
        $v['cancel_limit_hours'] = (string)max(0, min(72, $r->int('cancel_limit_hours', 2)));
        $v['max_active_per_phone'] = (string)max(1, min(20, $r->int('max_active_per_phone', 3)));
        $v['reminder1_hours'] = (string)max(0, min(168, $r->int('reminder1_hours', 24)));
        $v['reminder2_hours'] = (string)max(0, min(48, $r->int('reminder2_hours', 2)));
        $v['review_delay_min'] = (string)max(0, min(2880, $r->int('review_delay_min', 60)));
        $v['reactivation_days'] = (string)max(0, min(365, $r->int('reactivation_days', 45)));
        $v['loyalty_goal'] = (string)max(2, min(100, $r->int('loyalty_goal', 10)));
        foreach (['quiet_start', 'quiet_end'] as $k) {
            $t = $r->str($k);
            $v[$k] = is_valid_time($t) ? $t : (string)Setting::DEFAULTS[$k];
        }
        foreach (['auto_confirm', 'review_enabled', 'birthday_enabled', 'loyalty_enabled', 'staff_notify'] as $k) {
            $v[$k] = $r->bool($k) ? '1' : '0';
        }
        Setting::setMany($v);
        Audit::log('settings.save');
        flash('ok', 'Configurações salvas.');
        $this->redirect($url);
    }
}
