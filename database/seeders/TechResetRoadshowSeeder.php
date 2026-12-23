<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\FormField;
use App\Models\Prize;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Tech Reset Roadshow, 28 Dec 2026 to 3 Jan 2027.
 *
 *   php artisan db:seed --class=TechResetRoadshowSeeder --force
 *
 * Safe on production: it only adds this campaign and makes it the active one.
 * Accounts, players, other campaigns' data and settings are left alone, and
 * running it again changes nothing, so live stock can never be reset.
 */
class TechResetRoadshowSeeder extends Seeder
{
    public const SLUG = 'tech-reset-roadshow-2026';

    public function run(): void
    {
        if (Campaign::where('slug', self::SLUG)->exists()) {
            $this->command?->warn('Tech Reset Roadshow already exists. Nothing was changed; edit it in the admin panel.');

            return;
        }

        DB::transaction(function () {
            // Only one campaign may be active at a time.
            Campaign::where('active', true)->update(['active' => false]);

            $campaign = Campaign::create([
                'name' => 'Tech Reset Roadshow',
                'slug' => self::SLUG,
                'status' => Campaign::STATUS_ACTIVE,
                'active' => true,
                'prize_mode' => Campaign::MODE_WEIGHTED,
                'starts_at' => '2026-12-28 00:00:00',
                'ends_at' => '2027-01-03 23:59:59',
                'settings' => ['vouchers_expire_at_end' => true],
            ]);

            $this->seedPrizes($campaign);
            $this->seedFormFields($campaign);
            // No play rule on purpose: the invoice field gives one spin per invoice.
        });

        $this->command?->info('Tech Reset Roadshow added and set as the active campaign: 8 prizes, 370 items.');
    }

    private function seedPrizes(Campaign $campaign): void
    {
        // Name, quantity, voucher?, minimum spend (RM), rarity, confetti, colour.
        $prizes = [
            ['ZUS RM5 Voucher', 50, false, null, 'common', 'light', '#0e75bc'],
            ['Roadshow RM5 Voucher', 50, true, null, 'common', 'light', '#24b26b'],
            ['Roadshow RM10 Voucher', 50, true, null, 'uncommon', 'medium', '#7b5cff'],
            ['Roadshow RM15 Voucher', 30, true, 200, 'rare', 'strong', '#f2711c'],
            ['Roadshow RM20 Voucher', 20, true, 300, 'epic', 'heavy', '#12a5b0'],
            ['Roadshow RM50 Voucher', 20, true, 600, 'legendary', 'max', '#e01f25'],
            ['Brightstar Keycap', 50, false, null, 'common', 'light', '#f6c31c'],
            ['White Shopping Bag', 100, false, null, 'common', 'light', '#e94b96'],
        ];
        $total = array_sum(array_column($prizes, 1));

        foreach ($prizes as $i => [$name, $quantity, $isVoucher, $minSpend, $rarity, $confetti, $color]) {
            $terms = $minSpend ? "Minimum spend RM{$minSpend}." : 'No minimum spend.';

            Prize::create([
                'campaign_id' => $campaign->id,
                'name' => $name,
                'description' => $isVoucher ? $terms : null,
                'type' => $isVoucher ? Prize::TYPE_VOUCHER : Prize::TYPE_PHYSICAL,
                'rarity' => $rarity,
                'color' => $color,
                'confetti_level' => $confetti,
                // Odds match the stock, so every prize runs down at a similar pace.
                'weight' => $quantity,
                'win_percentage' => round($quantity / $total * 100, 4),
                'inventory_enabled' => true,
                'inventory_quantity' => $quantity,
                'redemption_message' => $isVoucher
                    ? 'Show this QR code and your invoice to our roadshow staff.'
                    : 'Show this screen and your invoice to our roadshow staff to collect your prize.',
                'staff_redemption_reminder' => $isVoucher
                    ? "Check the customer's invoice is RM300 or above. {$terms}"
                    : null,
                'is_active' => true,
                'sort_order' => $i,
            ]);
        }
    }

    private function seedFormFields(Campaign $campaign): void
    {
        $sources = [
            'facebook' => 'Facebook',
            'tiktok' => 'TikTok',
            'instagram' => 'Instagram',
            'xiaohongshu' => 'RedBook (XHS)',
            'places_malaysia' => 'Places Malaysia',
            'passing_by' => 'Passing by',
        ];

        // Key, label, type, placeholder, options.
        $fields = [
            ['full_name', 'Full name', 'text', 'As on your invoice', null],
            ['phone', 'Phone number', 'phone', '+60 12-345 6789', null],
            ['invoice_number', 'Invoice number (purchase of RM300 and above)', FormField::TYPE_INVOICE, 'As printed on your invoice', null],
            ['hear_about_us', 'How did you hear about us?', 'select', 'Select one', collect($sources)
                ->map(fn (string $label, string $value) => ['label' => $label, 'value' => $value])->values()->all()],
            ['consent', 'I agree to the terms and to be contacted about my prize', 'consent', null, null],
        ];

        foreach ($fields as $i => [$key, $label, $type, $placeholder, $options]) {
            FormField::create([
                'campaign_id' => $campaign->id,
                'field_key' => $key,
                'label' => $label,
                'field_type' => $type,
                'placeholder' => $placeholder,
                'options' => $options,
                'is_required' => true,
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }
    }
}
