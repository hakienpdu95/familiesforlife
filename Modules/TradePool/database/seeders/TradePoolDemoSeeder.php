<?php

namespace Modules\TradePool\Database\Seeders;

use App\Models\User;
use App\Shared\Traceability\Models\QrIdentity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Modules\Ocop\Models\OcopProduct;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Enums\AccessLinkChannel;
use Modules\TradePool\Enums\AccessLinkParty;
use Modules\TradePool\Enums\ConfirmationParty;
use Modules\TradePool\Enums\DropReason;
use Modules\TradePool\Enums\FollowupCheckpoint;
use Modules\TradePool\Enums\FollowupStatus;
use Modules\TradePool\Features\AccessLinks\Actions\IssueAccessLinkAction;
use Modules\TradePool\Features\AccessLinks\Actions\IssueDealLinkAction;
use Modules\TradePool\Features\Alerts\Actions\SyncTradeAlertsAction;
use Modules\TradePool\Features\Deals\Actions\CreateDealAction;
use Modules\TradePool\Features\Deals\Actions\DropDealItemAction;
use Modules\TradePool\Features\Deals\Actions\ReplaceDealItemAction;
use Modules\TradePool\Features\Deals\Data\DealData;
use Modules\TradePool\Features\Followups\Actions\AnswerFollowupAction;
use Modules\TradePool\Features\Milestones\Actions\ConfirmMilestoneAction;
use Modules\TradePool\Features\Milestones\Actions\RecordMilestoneAction;
use Modules\TradePool\Features\Milestones\Data\ConfirmationData;
use Modules\TradePool\Features\Milestones\Data\MilestoneData;
use Modules\TradePool\Features\Quotes\Actions\CreateQuoteAction;
use Modules\TradePool\Features\Reliability\Actions\ComputeSupplierReliabilityAction;
use Modules\TradePool\Models\BuyerProfile;
use Modules\TradePool\Models\DealFollowup;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Models\DealMilestone;
use Modules\TradePool\Models\SupplyHeadroom;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\TradeSupplierProfile;
use Modules\TradePool\Models\WholesalePriceTier;
use Modules\TradePool\Support\DemoData;

class TradePoolDemoSeeder extends Seeder
{
    /** @var array<string, string> */
    public array $links = [];

    private User $admin;

    /** @var array<string, OcopProduct> */
    private array $products = [];

    public function run(): void
    {
        if (DemoData::exists()) {
            $this->command?->warn(__('Dữ liệu demo Trade-Pool đã có. Chạy với --fresh để tạo lại.'));

            return;
        }

        $admin = User::role('super-admin')->where('is_active', true)->orderBy('id')->first();

        if ($admin === null) {
            $this->command?->error(__('Cần ít nhất một tài khoản super-admin đang hoạt động.'));

            return;
        }

        $this->admin = $admin;
        auth()->setUser($admin);
        Mail::fake();
        Notification::fake();

        DB::transaction(function () {
            $this->suppliers();
            $buyers = $this->buyers();
            $this->deals($buyers);
        });

        ComputeSupplierReliabilityAction::make()->handle(DemoData::subjectIds());
        SyncTradeAlertsAction::make()->handle(notify: false);
    }

    private function suppliers(): void
    {
        $suppliers = [
            'tea' => [
                'name' => 'HTX Chè Shan tuyết Suối Giàng (Demo)', 'province' => ['15', 'Lào Cai', '02647', 'Phường Lào Cai'], 'star' => 4,
                'type' => 'cooperative', 'ocop_expiry' => 400, 'attp_expiry' => 300, 'eligibility' => 'eligible', 'contact' => ['Anh Giàng A Pao', '0912000101'],
                'products' => [
                    'tea_box' => ['Chè Shan tuyết Suối Giàng hộp 200g', 16, 4, 'Hộp giấy 200g', 'hộp', 20, 1500, 540, [3, 4, 5, 8, 9, 10], 5, 'ambient', [[20, 99, 118000], [100, null, 105000]], 'low', 120],
                    'tea_bud' => ['Chè búp bạc Shan tuyết 100g', 16, 4, 'Túi zip 100g', 'túi', 30, 800, 365, [3, 4, 9, 10], 5, 'ambient', [[30, null, 165000]], 'available', 300],
                ],
            ],
            'honey' => [
                'name' => 'HTX Mật ong Bạc Hà Mộc Châu (Demo)', 'province' => ['14', 'Sơn La', '03646', 'Phường Tô Hiệu'], 'star' => 4,
                'type' => 'cooperative', 'ocop_expiry' => 500, 'attp_expiry' => 45, 'eligibility' => 'eligible', 'contact' => ['Chị Lò Thị Hoa', '0912000202'],
                'products' => [
                    'honey_500' => ['Mật ong hoa bạc hà chai 500ml', 8, 4, 'Chai thủy tinh 500ml', 'chai', 24, 600, 730, [10, 11, 12], 7, 'ambient', [[24, 119, 185000], [120, null, 172000]], 'out_of_season', null],
                    'honey_1l' => ['Mật ong rừng nguyên sáp 1 lít', 8, 3, 'Can nhựa thực phẩm 1L', 'can', 12, 200, 730, [4, 5, 6], 10, 'ambient', [[12, null, 320000]], 'stale', 80],
                ],
            ],
            'coffee' => [
                'name' => 'Công ty TNHH Cà phê Cầu Đất (Demo)', 'province' => ['68', 'Lâm Đồng', '22918', 'Phường Mũi Né'], 'star' => 5,
                'type' => 'enterprise', 'ocop_expiry' => 20, 'attp_expiry' => 500, 'eligibility' => 'eligible', 'contact' => ['Anh Nguyễn Văn Đạt', '0912000303'],
                'products' => [
                    'coffee_ground' => ['Cà phê Arabica Cầu Đất rang xay 500g', 19, 5, 'Túi van 1 chiều 500g', 'túi', 50, 3000, 270, [], 4, 'ambient', [[50, 199, 210000], [200, null, 195000]], 'available', 1200],
                    'coffee_bean' => ['Cà phê hạt Robusta Honey 1kg', 19, 4, 'Túi kraft 1kg', 'túi', 20, 1000, 365, [], 4, 'ambient', [[20, null, 260000]], 'low', 60],
                ],
            ],
            'backup_tea' => [
                'name' => 'HTX Chè Tà Xùa Điện Biên (Demo)', 'province' => ['11', 'Điện Biên', '03127', 'Phường Điện Biên Phủ'], 'star' => 3,
                'type' => 'cooperative', 'ocop_expiry' => 600, 'attp_expiry' => 400, 'eligibility' => 'eligible', 'contact' => ['Anh Vàng A Lử', '0912000404'],
                'products' => [
                    'taxua' => ['Chè Tà Xùa túi 200g', 16, 3, 'Túi giấy 200g', 'túi', 20, 900, 540, [3, 4, 5, 9, 10], 6, 'ambient', [[20, null, 112000]], 'available', 500],
                ],
            ],
            'pending' => [
                'name' => 'Hộ kinh doanh Chả mực Hà Tu (Demo)', 'province' => ['22', 'Quảng Ninh', '06652', 'Phường Hà Tu'], 'star' => 3,
                'type' => 'household', 'ocop_expiry' => 300, 'attp_expiry' => null, 'eligibility' => 'pending', 'contact' => ['Chị Phạm Thu Hà', '0912000505'],
                'products' => [
                    'squid' => ['Chả mực Hạ Long 500g', 8, 3, 'Khay hút chân không 500g', 'khay', 10, 400, 180, [], 3, 'frozen', [[10, null, 210000]], null, null],
                ],
            ],
        ];

        foreach ($suppliers as $key => $s) {
            $subject = new OcopSubject([
                'uuid' => (string) Str::uuid(),
                'name' => $s['name'],
                'slug' => DemoData::SLUG_PREFIX.$key.'-'.Str::lower(Str::random(5)),
                'organization_type' => $s['type'],
                'province_code' => $s['province'][0],
                'province_name' => $s['province'][1],
                'ward_code' => $s['province'][2],
                'ward_name' => $s['province'][3],
                'address' => $s['province'][3].', '.$s['province'][1],
                'ocop_star' => $s['star'],
                'ocop_cert_expiry' => now()->addDays($s['ocop_expiry'])->toDateString(),
                'is_food_business' => $s['attp_expiry'] !== null,
                'hotline' => $s['contact'][1],
                'story' => __('Dữ liệu demo cho Trade-Pool B2B — có thể xoá bằng lệnh tradepool:demo --purge.'),
                'is_active' => true,
                'created_by' => $this->admin->id,
            ]);
            $subject->saveQuietly();
            QrIdentity::issueFor($subject);

            TradeSupplierProfile::create([
                'ocop_subject_id' => $subject->id,
                'eligibility' => $s['eligibility'],
                'can_issue_einvoice' => $s['type'] !== 'household',
                'food_safety_cert_no' => $s['attp_expiry'] !== null ? 'ATTP-DEMO-'.strtoupper($key) : null,
                'food_safety_cert_expiry' => $s['attp_expiry'] !== null ? now()->addDays($s['attp_expiry'])->toDateString() : null,
                'contact_name' => $s['contact'][0],
                'contact_phone' => $s['contact'][1],
                'contact_email' => $key.DemoData::EMAIL_DOMAIN,
                'reminder_cycle_days' => 14,
                'approved_by' => $s['eligibility'] === 'eligible' ? $this->admin->id : null,
                'approved_at' => $s['eligibility'] === 'eligible' ? now()->subDays(120) : null,
                'created_by' => $this->admin->id,
            ]);

            foreach ($s['products'] as $pKey => [$name, $category, $star, $pack, $unit, $moq, $capacity, $shelf, $season, $lead, $storage, $tiers, $headroom, $qty]) {
                $product = new OcopProduct([
                    'uuid' => (string) Str::uuid(),
                    'category_id' => $category,
                    'ocop_subject_id' => $subject->id,
                    'name' => $name,
                    'slug' => DemoData::SLUG_PREFIX.Str::slug($name).'-'.Str::lower(Str::random(4)),
                    'star_rating' => $star,
                    'province_code' => $s['province'][0],
                    'province_name' => $s['province'][1],
                    'producer_name' => $s['name'],
                    'status' => 'draft',
                    'created_by' => $this->admin->id,
                ]);
                $product->saveQuietly();
                QrIdentity::issueFor($product);
                $this->products[$pKey] = $product;

                TradeProductProfile::create([
                    'ocop_product_id' => $product->id, 'ocop_subject_id' => $subject->id, 'is_listed' => true,
                    'pack_spec' => $pack, 'unit' => $unit, 'moq' => $moq, 'monthly_capacity' => $capacity,
                    'shelf_life_days' => $shelf, 'season_months' => $season, 'lead_time_days' => $lead,
                    'storage_class' => $storage, 'created_by' => $this->admin->id,
                ]);

                foreach ($tiers as [$min, $max, $price]) {
                    WholesalePriceTier::create([
                        'ocop_product_id' => $product->id, 'min_qty' => $min, 'max_qty' => $max, 'unit_price' => $price,
                        'price_basis' => 'ex_works', 'effective_from' => now()->subDays(100)->toDateString(), 'created_by' => $this->admin->id,
                    ]);
                }

                if ($headroom !== null) {
                    $stale = $headroom === 'stale';
                    $row = SupplyHeadroom::create([
                        'ocop_product_id' => $product->id, 'ocop_subject_id' => $subject->id,
                        'availability' => $stale ? 'available' : $headroom, 'available_qty' => $qty, 'unit' => $unit,
                        'valid_until' => now()->addDays(30)->toDateString(), 'data_quality' => 'estimated', 'source' => 'admin',
                        'recorded_by' => $this->admin->id, 'note' => __('Số liệu demo'),
                    ]);
                    $row->forceFill(['created_at' => now()->subDays($stale ? 70 : 3)])->saveQuietly();
                }
            }
        }
    }

    /** @return array<string, BuyerProfile> */
    private function buyers(): array
    {
        $rows = [
            'chain' => ['Chuỗi Bác Tôm Organic (Demo)', 'clean_food_chain', 12, 'Chị Trần Mai Anh', '0987000101', '01', 'verified', false],
            'mart' => ['Siêu thị mini FoodMart (Demo)', 'mini_mart', 3, 'Anh Lê Quốc Bảo', '0987000202', '79', 'verified', true],
            'gift' => ['Công ty Quà tặng Việt Lộc (Demo)', 'corporate_gift', 1, 'Chị Hoàng Ngọc Lan', '0987000303', '01', 'verified', false],
            'restaurant' => ['Nhà hàng Hương Rừng (Demo)', 'restaurant', 2, 'Anh Đỗ Minh Khôi', '0987000404', '46', 'verified', false],
            'canteen' => ['Bếp ăn KCN Thăng Long (Demo)', 'canteen', 1, 'Chị Vũ Thị Nga', '0987000505', '01', 'pending', false],
        ];

        $buyers = [];

        foreach ($rows as $key => [$name, $type, $outlets, $contact, $phone, $province, $status, $public]) {
            $buyers[$key] = BuyerProfile::create([
                'organization_name' => $name, 'buyer_type' => $type, 'outlet_count' => $outlets,
                'contact_name' => $contact, 'phone' => $phone, 'email' => 'buyer-'.$key.DemoData::EMAIL_DOMAIN,
                'province_code' => $province, 'address' => __('Địa chỉ demo'), 'status' => $status,
                'verified_by' => $status === 'verified' ? $this->admin->id : null,
                'verified_at' => $status === 'verified' ? now()->subDays(110) : null,
                'allow_public_reference' => $public,
                'public_reference_consented_at' => $public ? now()->subDays(100) : null,
                'public_reference_recorded_by' => $public ? $this->admin->id : null,
                'public_reference_note' => $public ? __('Đồng ý qua email (demo)') : null,
                'created_by' => $this->admin->id,
            ]);
        }

        return $buyers;
    }

    /** @param  array<string, BuyerProfile>  $buyers */
    private function deals(array $buyers): void
    {
        $campaignId = DB::table('campaign_activities')->orderByDesc('starts_on')->value('id');
        $profileUuid = fn (string $key) => TradeProductProfile::where('ocop_product_id', $this->products[$key]->id)->value('uuid');

        $quote = CreateQuoteAction::make()->handle($buyers['chain'], [$profileUuid('tea_box') => 200, $profileUuid('coffee_ground') => 60], __('Giao tại kho Hà Nội, thanh toán 30 ngày (demo).'));

        $d1 = CreateDealAction::make()->handle($buyers['chain'], DealData::from([
            'owner_id' => $this->admin->id, 'campaign_activity_id' => $campaignId,
            'mou_signed_on' => now()->subDays(100)->toDateString(), 'note' => __('Thương vụ demo đầy đủ vòng đời'),
        ]), $quote, [$this->products['honey_500']->id]);

        $tea = $this->item($d1, 'tea_box');
        $this->milestone($tea, 'sample_sent', 95, ['note' => 'Gửi 10 hộp mẫu']);
        $this->milestone($tea, 'sample_feedback', 90, ['note' => 'Khách thử nếm đạt']);
        $this->milestone($tea, 'agreement', 85);
        $trial = $this->order($tea, 80, 200, 200, 0, 105000, 'paid');
        $this->confirm($trial, ConfirmationParty::BUYER, 5);
        $this->confirm($trial, ConfirmationParty::SUPPLIER);
        $second = $this->order($tea, 50, 150, 150, 0, 105000, 'paid');
        $this->confirm($second, ConfirmationParty::BUYER, 4);
        $this->answer($tea, FollowupCheckpoint::DAY_30, true);
        $latest = $this->order($tea, 12, 180, 180, 0, 105000, 'partially_paid', 0.6);
        $this->links[__('Bên mua xác nhận đơn gần nhất (chè)')] = $this->dealLink($latest, AccessLinkParty::BUYER);

        $coffee = $this->item($d1, 'coffee_ground');
        $this->milestone($coffee, 'sample_sent', 55);
        $this->milestone($coffee, 'agreement', 50);
        $cTrial = $this->order($coffee, 45, 60, 60, 5, 195000, 'paid');
        $this->confirm($cTrial, ConfirmationParty::BUYER, 3);
        $f = $this->followup($coffee, FollowupCheckpoint::DAY_30);
        $this->dealLink($f, AccessLinkParty::BUYER);
        $f->forceFill(['status' => FollowupStatus::OVERDUE, 'sent_at' => now()->subDays(12)])->saveQuietly();

        $honey = $this->item($d1, 'honey_500');
        $honey->update(['agreed_unit_price' => 172000]);
        $hTrial = $this->order($honey, 62, 120, 120, 0, 172000, 'paid');
        $this->confirm($hTrial, ConfirmationParty::BUYER, 4);
        $hRepeat = $this->order($honey, 22, 120, 120, 0, 172000, 'partially_paid', 0.6);
        $this->confirm($hRepeat, ConfirmationParty::SUPPLIER, null, true, __('Bên mua mới thanh toán 60%, còn nợ 8.256.000 đ'));
        $hf = $this->followup($honey, FollowupCheckpoint::DAY_30);
        $this->links[__('Bên mua trả lời theo dõi 30 ngày (mật ong)')] = $this->dealLink($hf, AccessLinkParty::BUYER);
        $hf->forceFill(['status' => FollowupStatus::SENT, 'sent_at' => now()->subDays(2)])->saveQuietly();

        $d2 = CreateDealAction::make()->handle($buyers['mart'], DealData::from(['owner_id' => $this->admin->id, 'success_fee_rate' => 4]), null, [$this->products['taxua']->id, $this->products['coffee_bean']->id]);
        $tx = $this->item($d2, 'taxua');
        $tx->update(['agreed_unit_price' => 112000]);
        $this->milestone($tx, 'sample_sent', 10);
        $this->milestone($tx, 'sample_feedback', 4, ['note' => 'Đang chờ chốt giá']);
        $bean = $this->item($d2, 'coffee_bean');
        $bean->update(['agreed_unit_price' => 255000, 'success_fee_rate' => 6]);
        $bTrial = $this->order($bean, 35, 40, 40, 0, 255000, 'paid');
        $this->confirm($bTrial, ConfirmationParty::BUYER, 5);
        $this->confirm($bTrial, ConfirmationParty::SUPPLIER);
        $bRepeat = $this->order($bean, 6, 60, 60, 0, 255000, 'paid');
        $this->confirm($bRepeat, ConfirmationParty::BUYER, 5);

        $d3 = CreateDealAction::make()->handle($buyers['gift'], DealData::from(['owner_id' => $this->admin->id, 'campaign_activity_id' => $campaignId, 'note' => __('Quà Tết doanh nghiệp')]), null, [$this->products['honey_1l']->id]);
        $h1 = $this->item($d3, 'honey_1l');
        $h1->update(['agreed_unit_price' => 320000]);
        $g = $this->order($h1, 70, 100, 100, 20, 320000, 'paid');
        $this->confirm($g, ConfirmationParty::BUYER, 2, false, __('20 can bị kết tinh, vỏ móp'));
        $this->answer($h1, FollowupCheckpoint::DAY_30, false, 'quality', __('Chất lượng lô đầu không đồng đều'));
        ReplaceDealItemAction::make()->handle($h1->refresh(), $this->products['tea_bud'], DropReason::QUALITY, __('Đổi sang chè búp bạc làm quà Tết'), 165000);

        $d4 = CreateDealAction::make()->handle($buyers['restaurant'], DealData::from(['owner_id' => $this->admin->id]), null, [$this->products['honey_500']->id]);
        $r = $this->item($d4, 'honey_500');
        $this->milestone($r, 'sample_sent', 30);
        DropDealItemAction::make()->handle($r->refresh(), DropReason::OUT_OF_SEASON, __('Hết vụ hoa bạc hà, hẹn lại tháng 10'));

        $headroomProfile = TradeSupplierProfile::where('ocop_subject_id', $this->products['honey_500']->ocop_subject_id)->first();
        $this->links[__('Cơ sở cập nhật dư địa (mật ong)')] = IssueAccessLinkAction::make()->handle($headroomProfile, AccessLinkChannel::MANUAL_COPY, $this->admin->id)['url'];
    }

    private function item($deal, string $productKey): DealItem
    {
        return $deal->items()->where('ocop_product_id', $this->products[$productKey]->id)->firstOrFail();
    }

    private function milestone(DealItem $item, string $type, int $daysAgo, array $extra = []): DealMilestone
    {
        return RecordMilestoneAction::make()->handle($item->refresh(), MilestoneData::from([
            'type' => $type, 'occurred_on' => now()->subDays($daysAgo)->toDateString(), ...$extra,
        ]));
    }

    private function order(DealItem $item, int $daysAgo, float $ordered, float $delivered, float $rejected, float $price, string $payment, float $paidRatio = 1.0): DealMilestone
    {
        $amount = $ordered * $price;
        $paid = $payment === 'unpaid' ? 0 : round(($delivered - $rejected) * $price * ($payment === 'paid' ? 1 : $paidRatio));

        return $this->milestone($item, 'order', $daysAgo, [
            'ordered_qty' => $ordered, 'delivered_qty' => $delivered, 'rejected_qty' => $rejected ?: null, 'amount' => $amount,
            'delivery_status' => $delivered >= $ordered ? 'delivered' : 'partially_delivered',
            'payment_status' => $payment, 'paid_amount' => $paid,
        ]);
    }

    private function confirm(DealMilestone $milestone, ConfirmationParty $party, ?int $rating = null, bool $disputed = false, ?string $comment = null): void
    {
        $link = IssueDealLinkAction::make()->handle($milestone, $party === ConfirmationParty::BUYER ? AccessLinkParty::BUYER : AccessLinkParty::SUPPLIER, AccessLinkChannel::MANUAL_COPY, $this->admin->id)['link'];

        ConfirmMilestoneAction::make()->handle($milestone->refresh(), $party, ConfirmationData::from([
            'decision' => $disputed ? 'disputed' : 'confirmed',
            'confirmed_qty' => $milestone->delivered_qty,
            'confirmed_amount' => $disputed ? null : $milestone->paid_amount,
            'quality_rating' => $rating,
            'comment' => $comment,
        ]), $link, ['ip' => '127.0.0.1', 'user_agent' => 'TradePool demo seeder', 'access_link_id' => $link->id]);
    }

    private function followup(DealItem $item, FollowupCheckpoint $checkpoint): DealFollowup
    {
        return $item->followups()->where('checkpoint', $checkpoint)->firstOrFail();
    }

    private function answer(DealItem $item, FollowupCheckpoint $checkpoint, bool $reordered, ?string $blocker = null, ?string $note = null): void
    {
        $followup = $this->followup($item->refresh(), $checkpoint);
        $link = IssueDealLinkAction::make()->handle($followup, AccessLinkParty::BUYER, AccessLinkChannel::MANUAL_COPY, $this->admin->id)['link'];
        $followup->forceFill(['status' => FollowupStatus::SENT, 'sent_at' => Carbon::parse($followup->due_on)])->saveQuietly();

        AnswerFollowupAction::make()->handle($followup->refresh(), ConfirmationParty::BUYER, $reordered, $blocker, $note, $link, ['ip' => '127.0.0.1', 'user_agent' => 'TradePool demo seeder', 'access_link_id' => $link->id]);
    }

    private function dealLink(DealMilestone|DealFollowup $target, AccessLinkParty $party): string
    {
        return IssueDealLinkAction::make()->handle($target, $party, AccessLinkChannel::MANUAL_COPY, $this->admin->id)['url'];
    }
}
