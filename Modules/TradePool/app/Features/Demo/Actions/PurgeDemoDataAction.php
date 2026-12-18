<?php

namespace Modules\TradePool\Features\Demo\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Ocop\Models\OcopProduct;
use Modules\OcopSubject\Models\OcopSubject;
use Modules\TradePool\Models\BuyerProfile;
use Modules\TradePool\Models\Deal;
use Modules\TradePool\Models\DealFollowup;
use Modules\TradePool\Models\DealItem;
use Modules\TradePool\Models\DealMilestone;
use Modules\TradePool\Models\MilestoneConfirmation;
use Modules\TradePool\Models\SupplyHeadroom;
use Modules\TradePool\Models\TradeAccessLink;
use Modules\TradePool\Models\TradeAlert;
use Modules\TradePool\Models\TradeProductProfile;
use Modules\TradePool\Models\TradeQuote;
use Modules\TradePool\Models\TradeRecognition;
use Modules\TradePool\Models\TradeSupplierProfile;
use Modules\TradePool\Models\WholesalePriceTier;
use Modules\TradePool\Support\DemoData;

class PurgeDemoDataAction
{
    use AsAction;

    /** @return array<string, int> */
    public function handle(): array
    {
        $subjects = DemoData::subjectIds();
        $buyers = DemoData::buyerIds();
        $products = DB::table('ocop_products')->whereIn('ocop_subject_id', $subjects)->pluck('id')->all();
        $deals = DB::table('deals')->whereIn('buyer_profile_id', $buyers)
            ->orWhereIn('id', DB::table('deal_items')->whereIn('ocop_subject_id', $subjects)->select('deal_id'))
            ->pluck('id')->all();
        $items = DB::table('deal_items')->whereIn('deal_id', $deals)->pluck('id')->all();
        $milestones = DB::table('deal_milestones')->whereIn('deal_item_id', $items)->pluck('id')->all();
        $followups = DB::table('deal_followups')->whereIn('deal_item_id', $items)->pluck('id')->all();
        $confirmations = DB::table('milestone_confirmations')->whereIn('deal_milestone_id', $milestones)->pluck('id')->all();
        $links = DB::table('trade_access_links')
            ->whereIn('ocop_subject_id', $subjects)->orWhereIn('buyer_profile_id', $buyers)
            ->orWhereIn('deal_milestone_id', $milestones)->orWhereIn('deal_followup_id', $followups)
            ->pluck('id')->all();
        $alerts = DB::table('trade_alerts')->whereIn('ocop_subject_id', $subjects)->orWhereIn('deal_item_id', $items)->pluck('id')->all();
        $headrooms = DB::table('supply_headrooms')->whereIn('ocop_product_id', $products)->pluck('id')->all();
        $tiers = DB::table('wholesale_price_tiers')->whereIn('ocop_product_id', $products)->pluck('id')->all();
        $productProfiles = DB::table('trade_product_profiles')->whereIn('ocop_product_id', $products)->pluck('id')->all();
        $supplierProfiles = DB::table('trade_supplier_profiles')->whereIn('ocop_subject_id', $subjects)->pluck('id')->all();
        $recognitions = DB::table('trade_recognitions')->whereIn('ocop_subject_id', $subjects)->pluck('id')->all();
        $quotes = DB::table('trade_quotes')->whereIn('buyer_profile_id', $buyers)->pluck('id')->all();

        DealMilestone::withTrashed()->whereIn('id', $milestones)->get()->each(fn (DealMilestone $m) => $m->media()->get()->each->delete());
        TradeRecognition::withTrashed()->whereIn('id', $recognitions)->get()->each(fn (TradeRecognition $r) => $r->media()->get()->each->delete());

        $logged = [
            OcopSubject::class => $subjects, OcopProduct::class => $products, BuyerProfile::class => $buyers, Deal::class => $deals,
            DealItem::class => $items, DealMilestone::class => $milestones, DealFollowup::class => $followups,
            MilestoneConfirmation::class => $confirmations, TradeAccessLink::class => $links, TradeAlert::class => $alerts,
            SupplyHeadroom::class => $headrooms, WholesalePriceTier::class => $tiers, TradeProductProfile::class => $productProfiles,
            TradeSupplierProfile::class => $supplierProfiles, TradeRecognition::class => $recognitions, TradeQuote::class => $quotes,
        ];

        DB::transaction(function () use ($subjects, $buyers, $products, $deals, $items, $milestones, $followups, $links, $alerts, $logged) {
            DB::table('trade_alerts')->whereIn('id', $alerts)->delete();
            DB::table('milestone_confirmations')->whereIn('deal_milestone_id', $milestones)->delete();
            DB::table('trade_access_links')->whereIn('id', $links)->delete();
            DB::table('deal_followups')->whereIn('id', $followups)->delete();
            DB::table('deal_milestones')->whereIn('id', $milestones)->delete();
            DB::table('deal_items')->whereIn('id', $items)->update(['replaced_by_item_id' => null]);
            DB::table('deal_items')->whereIn('id', $items)->delete();
            DB::table('deals')->whereIn('id', $deals)->delete();
            DB::table('trade_quotes')->whereIn('buyer_profile_id', $buyers)->delete();
            DB::table('supply_headrooms')->whereIn('ocop_product_id', $products)->delete();
            DB::table('wholesale_price_tiers')->whereIn('ocop_product_id', $products)->delete();
            DB::table('trade_product_profiles')->whereIn('ocop_product_id', $products)->delete();
            DB::table('trade_recognitions')->whereIn('ocop_subject_id', $subjects)->delete();
            DB::table('trade_supplier_profiles')->whereIn('ocop_subject_id', $subjects)->delete();
            DB::table('buyer_profiles')->whereIn('id', $buyers)->delete();
            DB::table('qr_identities')->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('target_type', (new OcopSubject)->getMorphClass())->whereIn('target_id', $subjects))
                ->orWhere(fn ($w) => $w->where('target_type', (new OcopProduct)->getMorphClass())->whereIn('target_id', $products)))
                ->delete();
            DB::table('ocop_products')->whereIn('id', $products)->delete();
            DB::table('ocop_subjects')->whereIn('id', $subjects)->delete();

            foreach ($logged as $class => $ids) {
                foreach (array_chunk($ids, 500) as $chunk) {
                    DB::table('activity_log')->where('subject_type', $class)->whereIn('subject_id', $chunk)->delete();
                }
            }
        });

        return ['subjects' => count($subjects), 'products' => count($products), 'buyers' => count($buyers), 'deals' => count($deals), 'items' => count($items), 'milestones' => count($milestones), 'links' => count($links), 'alerts' => count($alerts)];
    }
}
