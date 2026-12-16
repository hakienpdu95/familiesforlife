<?php

namespace Modules\ProvinceShowcase\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\ProvinceShowcase\Features\CampaignActivities\Actions\ImportCampaignActivitiesAction;
use Modules\ProvinceShowcase\Models\CampaignActivity;
use Modules\ProvinceShowcase\Models\CampaignActivityGroup;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class CampaignActivitySeeder extends Seeder
{
    private const LEGAL = 'Quyết định số 3497/QĐ-BVHTTDL ngày 11/12/2026 của Bộ trưởng Bộ Văn hóa, Thể thao và Du lịch phê duyệt Đề án tổ chức Năm Du lịch quốc gia - Quảng Trị 2027';

    private const ABROAD = ['Lào', 'Singapore', 'Đức', 'Úc', 'Mỹ'];

    private const TAGS = [
        'Thể thao' => ['giải', 'marathon', 'trail', 'chạy', 'bơi', 'đua xe', 'bóng chuyền', 'run'],
        'Xúc tiến' => ['xúc tiến', 'hội chợ', 'hội nghị', 'diễn đàn', 'itb', 'vitm', 'travex', 'imex', 'ite'],
        'Lễ hội' => ['lễ hội', 'festival', 'lễ ', 'carnaval', 'tết', 'ngày hội', 'trung thu'],
        'Ẩm thực' => ['ẩm thực', 'đồ uống', 'bánh', 'cà phê'],
        'Văn hóa' => ['tuần văn hóa', 'triển lãm', 'áo dài', 'di sản', 'kỷ niệm', 'giỗ tổ', 'hùng vương'],
    ];

    public function run(): void
    {
        $campaign = ProvinceCampaign::query()->where('year', 2027)->whereHas('province', fn ($q) => $q->where('slug', 'quang-tri'))->first();

        if (! $campaign) {
            return;
        }

        if ($campaign->legal_reference === 'Đề án tổ chức Năm Du lịch quốc gia - Quảng Trị 2027 (Bộ Văn hóa, Thể thao và Du lịch)') {
            $campaign->update(['legal_reference' => self::LEGAL]);
        }

        if (CampaignActivityGroup::where('campaign_id', $campaign->id)->where('code', 'PL03')->exists()) {
            return;
        }

        $group = CampaignActivityGroup::create([
            'campaign_id' => $campaign->id,
            'code' => 'PL03',
            'name' => 'Hoạt động hưởng ứng do các địa phương tổ chức',
            'description' => 'Phụ lục 03 kèm theo '.self::LEGAL.'.',
            'sort_order' => 3,
        ]);

        $before = CampaignActivity::where('campaign_id', $campaign->id)->max('id') ?? 0;

        app(ImportCampaignActivitiesAction::class)->handle($campaign, $this->rows(), $group->id, null, 'Phụ lục 03');

        CampaignActivity::where('campaign_id', $campaign->id)->where('id', '>', $before)->get()->each(function (CampaignActivity $a) {
            $title = mb_strtolower($a->title).' ';
            $tags = collect(self::TAGS)->filter(fn ($words) => collect($words)->contains(fn ($w) => str_contains($title, $w)))->keys()->values()->all();
            $a->forceFill([
                'venue_country' => in_array($a->venue_text, self::ABROAD, true) ? $a->venue_text : null,
                'tags' => $tags ?: null,
            ])->saveQuietly();
        });
    }

    private function rows(): array
    {
        $hn = 'Sở Văn hóa, Thể thao và Du lịch Hà Nội';
        $hcm = 'Sở Du lịch Thành phố Hồ Chí Minh';
        $ld = 'Sở Văn hóa, Thể thao và Du lịch Lâm Đồng';
        $ldp = 'Các cơ quan, đơn vị, địa phương liên quan';
        $ldp2 = 'Các cơ quan, đơn vị, địa phương có liên quan';
        $lq = 'Các cơ quan, đơn vị liên quan';
        $qn = 'UBND tỉnh Quảng Ngãi';
        $nb = 'Sở Văn hóa, Thể thao và Du lịch Ninh Bình';
        $nbp = 'Các sở, ban ngành và UBND các xã, phường có liên quan; Hiệp hội Du lịch tỉnh';

        return [
            ['Hà Nội', 'Chương trình Happy Tết năm 2027', 'Tháng 2/2027', 'Hà Nội', $hn, $lq],
            ['Hà Nội', 'Lễ hội Du lịch năm 2027', 'Tháng 3/2027', 'Hà Nội', $hn, $lq],
            ['Hà Nội', 'Tham gia Hội chợ Du lịch Quốc tế Việt Nam - VITM Hanoi năm 2027', 'Tháng 4/2027', 'Hà Nội', $hn, $lq],
            ['Hà Nội', 'Lễ hội Quà tặng Du lịch năm 2027', 'Tháng 4/2027', 'Hà Nội', $hn, $lq],
            ['Hà Nội', 'Lễ hội Sen Hà Nội năm 2027', 'Tháng 6/2027', 'Hà Nội', $hn, $lq],
            ['Hà Nội', 'Festival Hoa Quốc tế năm 2027', 'Quý IV/2027', 'Hà Nội', $hn, $lq],
            ['Hà Nội', 'Lễ hội đồ uống Hà Nội năm 2027', 'Tháng 8/2027', 'Hà Nội', $hn, $lq],
            ['Hà Nội', 'Festival Thu Hà Nội năm 2027', 'Tháng 9/2027', 'Hà Nội', $hn, $lq],
            ['Hà Nội', 'Lễ hội Áo dài Hà Nội năm 2027', 'Tháng 10/2027', 'Hà Nội', $hn, $lq],
            ['Hà Nội', 'Liên hoan Ẩm thực và du lịch Làng nghề, phố nghề Hà Nội năm 2027', 'Tháng 11/2027', 'Hà Nội', $hn, $lq],
            ['Tp. Hồ Chí Minh', 'Lễ hội Áo dài Thành phố Hồ Chí Minh lần thứ 13 năm 2027', 'Tháng 03/2027', 'TP. Hồ Chí Minh', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Ngày hội Du lịch Thành phố Hồ Chí Minh lần thứ 23 năm 2027', 'Tháng 4/2027', 'TP. Hồ Chí Minh', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Lễ hội Sông nước Thành phố Hồ Chí Minh lần thứ 3 năm 2027', 'Quý II hoặc Quý III năm 2027', 'TP. Hồ Chí Minh', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Chương trình Lễ hội Biển năm 2027', 'Quý II hoặc Quý III năm 2027', 'TP. Hồ Chí Minh', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Hội chợ Du lịch Quốc tế Thành phố Hồ Chí Minh lần thứ 21 năm 2027 (ITE HCMC 2027)', 'Quý III năm 2027', 'TP. Hồ Chí Minh', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Tuần lễ Du lịch Thành phố Hồ Chí Minh lần thứ 7 năm 2027', 'Tháng 12/2027', 'TP. Hồ Chí Minh', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Giải Marathon Quốc tế Thành phố Hồ Chí Minh lần thứ 10 năm 2027', 'Tháng 12/2027', 'TP. Hồ Chí Minh', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Tổ chức các hoạt động xúc tiến du lịch Thành phố Hồ Chí Minh tại Lào năm 2027', 'Dự kiến Quý I năm 2027', 'Lào', 'Trung tâm Xúc tiến Thương mại và Đầu tư Tp. Hồ Chí Minh', $hcm],
            ['Tp. Hồ Chí Minh', 'Chương trình tham gia Diễn đàn Du lịch ASEAN và Hội chợ TRAVEX tại Singapore 2027', 'Dự kiến Quý I năm 2027', 'Singapore', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Chương trình xúc tiến du lịch Việt Nam - Thành phố Hồ Chí Minh tại Đức năm 2027', 'Dự kiến Quý II năm 2027', 'Đức', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Chương trình xúc tiến du lịch Việt Nam - Tp. Hồ Chí Minh tại Úc năm 2027', 'Dự kiến Quý II năm 2027', 'Úc', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Chương trình xúc tiến du lịch Việt Nam - Tp. Hồ Chí Minh tại Mỹ và tham dự Hội chợ IMEX America', 'Dự kiến tháng 10 năm 2027', 'Mỹ', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Chương trình xúc tiến du lịch Việt Nam - Tp. Hồ Chí Minh tại Hội chợ ITB Asia', 'Dự kiến tháng 10 năm 2027', 'Singapore', $hcm, $lq],
            ['Tp. Hồ Chí Minh', 'Kế hoạch xúc tiến du lịch TP. Hồ Chí Minh trong chuỗi hoạt động của Tổ chức Xúc tiến Du lịch các thành phố toàn cầu (TPO)', 'Cả năm', '', $hcm, $lq],
            ['Cao Bằng', 'Ngày hội Du lịch Non nước Cao Bằng tại thành phố Đà Nẵng', 'Tháng 8/2027', 'Thành phố Đà Nẵng', 'UBND tỉnh Cao Bằng', 'Sở VHTTDL và các tổ chức, đơn vị liên quan'],
            ['Cao Bằng', 'Tuần Văn hóa, Thể thao và Du lịch', 'Tháng 10/2027', 'Tỉnh Cao Bằng', 'Sở VHTTDL Cao Bằng, UBND phường Thục Phán', 'Các cơ quan, đơn vị, địa phương liên quan'],
            ['Cần Thơ', 'Lễ hội Bánh dân gian Nam Bộ lần thứ XIV năm 2027', 'Quý II/2027', 'Thành phố Cần Thơ', 'Sở Văn hóa, Thể thao và Du lịch Cần Thơ', 'Sở Văn hóa, Thể thao và Du lịch các tỉnh, thành và các đơn vị liên quan'],
            ['Đắk Lắk', 'Lễ hội Cà phê Buôn Ma Thuột lần thứ 10 năm 2027', 'Tháng 3/2027', 'Tỉnh Đắk Lắk', 'UBND tỉnh Đắk Lắk', 'Bộ VHTTDL, các bộ, ngành Trung ương, các sở, ban, ngành; các đơn vị liên quan'],
            ['Đắk Lắk', 'Tổ chức Hội nghị giới thiệu, xúc tiến quảng bá du lịch Đắk Lắk tại tỉnh Quảng Trị', 'Quý I/2027', 'Tỉnh Quảng Trị', 'Sở Văn hóa, Thể thao và Du lịch Đắk Lắk', 'Sở VHTTDL tỉnh Quảng Trị; Cục Du lịch Quốc gia Việt Nam; Hiệp hội Du lịch Việt Nam; Hiệp hội Du lịch Đắk Lắk; Hiệp hội Du lịch Quảng Trị; doanh nghiệp du lịch, cơ quan truyền thông, các đơn vị liên quan'],
            ['Lai Châu', 'Tuần Du lịch - Văn hóa gắn với Lễ hội Hoa Đỗ Quyên, Lễ hội Sâm Lai Châu', 'Dự kiến Quý III/2027', 'Tỉnh Lai Châu', 'UBND tỉnh Lai Châu', 'Bộ VHTTDL, UBND các tỉnh/Tp'],
            ['Lai Châu', 'Lễ hội Đền thờ Vua Lê Thái Tổ', 'Từ ngày 11 - 13 tháng Giêng', 'Tỉnh Lai Châu', 'UBND tỉnh Lai Châu', 'Sở VHTTDL và các đơn vị liên quan'],
            ['Lai Châu', 'Lễ Then Kin Pang', 'Ngày 10/3 (âm lịch)', 'Tỉnh Lai Châu', 'UBND tỉnh Lai Châu', 'Sở VHTTDL và các đơn vị liên quan'],
            ['Lai Châu', 'Tết Độc lập 02/9', 'Tháng 9/2027', 'Tỉnh Lai Châu', 'UBND tỉnh Lai Châu', 'Sở VHTTDL và các đơn vị liên quan'],
            ['Lạng Sơn', 'Lễ hội Du lịch sắc đông Xứ Lạng', 'Tháng 11/2027', 'Tỉnh Lạng Sơn', 'Sở Văn hóa, Thể thao và Du lịch Lạng Sơn', 'Trung tâm Xúc tiến đầu tư, Thương mại và Du lịch, UBND các xã, phường và các đơn vị liên quan'],
            ['Lâm Đồng', 'Chương trình đón du khách đầu tiên năm 2027', 'Tháng 01/2027', 'Tỉnh Lâm Đồng', $ld, $ldp2],
            ['Lâm Đồng', 'Giải Vietnam Hightland trail', 'Tháng 01/2027', 'Tỉnh Lâm Đồng', $ld, $ldp],
            ['Lâm Đồng', 'Giải Việt Nam Festival 2027 (Bơi - Đạp xe - Chạy bộ)', 'Tháng 03/2027', 'Tỉnh Lâm Đồng', $ld, 'UBND xã Hòa Thắng, Phan Rí Cửa và các cơ quan, đơn vị liên quan'],
            ['Lâm Đồng', 'Giải siêu marathon địa hình Dalat Utrail Trail 2027', 'Tháng 03/2027', 'Tỉnh Lâm Đồng', $ld, $ldp2],
            ['Lâm Đồng', 'Lễ hội Giỗ tổ Hùng Vương năm 2027', 'Tháng 3 Âm lịch', 'Tỉnh Lâm Đồng', $ld, $ldp2],
            ['Lâm Đồng', 'Chuỗi hoạt động "Mùa du lịch hè năm 2027"', 'Tháng 4-8/2027', 'Tỉnh Lâm Đồng', $ld, $ldp2],
            ['Lâm Đồng', 'Tổ chức Ngày Lữ hành Việt Nam lần thứ III năm 2027', 'Dự kiến Tháng 6/2027', 'Tỉnh Lâm Đồng', 'Hiệp hội Du lịch Việt Nam, Sở VHTTDL Lâm Đồng', 'Hiệp hội Du lịch các tỉnh và các đơn vị có liên quan'],
            ['Lâm Đồng', 'Giải chạy Đà Lạt Music Night Run và Chương trình Đại nhạc hội Quốc tế', 'Tháng 6/2027', 'Tỉnh Lâm Đồng', $ld, $ldp],
            ['Lâm Đồng', 'Lễ hội Dinh Thầy Thím', 'Ngày 14 - 16/7 Âm lịch', 'Tỉnh Lâm Đồng', 'UBND xã Tân Hải, tỉnh Lâm Đồng', $ldp],
            ['Lâm Đồng', 'Lễ hội Trung thu', 'Rằm tháng 8 Âm lịch', 'Tỉnh Lâm Đồng', $ld, $ldp],
            ['Lâm Đồng', 'Lễ hội Katê', 'Tháng 10/2027', 'Tỉnh Lâm Đồng', $ld, $ldp],
            ['Lâm Đồng', 'Giải Lam Dong trail', 'Tháng 11/2027', 'Tỉnh Lâm Đồng', $ld, $ldp],
            ['Lâm Đồng', 'Giải đua xe đạp các Câu lạc bộ toàn quốc 2027', 'Tháng 11/2027', 'Tỉnh Lâm Đồng', $ld, $ldp],
            ['Lâm Đồng', 'Giải đua xe đạp chuyên nghiệp vòng quanh Lâm Đồng năm 2027', 'Tháng 12/2027', 'Tỉnh Lâm Đồng', 'Đài PTTH, Sở VHTTDL Lâm Đồng', $ldp],
            ['Lâm Đồng', 'Giải Prenn Submid Trail 2027', 'Tháng 12/2027', 'Tỉnh Lâm Đồng', $ld, 'Các cơ quan, đơn vị địa phương liên quan'],
            ['Ninh Bình', 'Tuần Du lịch Ninh Bình Năm 2027', 'Tháng 5/2027', 'Tỉnh Ninh Bình', $nb, $nbp],
            ['Ninh Bình', 'Liên hoan Ẩm thực Du lịch Ninh Bình', 'Tháng 12/2027', 'Tỉnh Ninh Bình', $nb, $nbp],
            ['Phú Thọ', 'Chương trình Giỗ tổ Hùng Vương - Tuần Văn hóa Du lịch đất Tổ năm Đinh Mùi 2027', 'Tháng 4/2027', 'Tỉnh Phú Thọ', 'UBND tỉnh Phú Thọ', 'Sở Văn hóa, Thể thao và Du lịch'],
            ['Phú Thọ', 'Lễ hội khai hạ dân tộc Mường tỉnh Phú Thọ năm 2027', 'Tháng 2/2027', 'Tỉnh Phú Thọ', 'UBND tỉnh Phú Thọ', 'Sở Văn hóa, Thể thao và Du lịch'],
            ['Phú Thọ', 'Lễ hội Tây Thiên', 'Tháng 3 năm 2027', 'Tỉnh Phú Thọ', 'UBND xã Đại Đình', 'Sở Văn hóa, Thể thao và Du lịch'],
            ['Phú Thọ', 'Giải Marathon về nguồn', 'Tháng 3/2027', 'Tỉnh Phú Thọ', 'Sở Văn hóa, Thể thao và Du lịch Phú Thọ', 'Công ty TNHH Vì Tương lai VN'],
            ['Phú Thọ', 'Giải Bóng chuyền Cúp Hùng Vương', 'Tháng 4/2027', 'Tỉnh Phú Thọ', 'Sở Văn hóa, Thể thao và Du lịch Phú Thọ', 'Liên đoàn Bóng chuyền Việt Nam'],
            ['Quảng Ninh', 'Tuần Văn hóa, Thể thao và Du lịch Quảng Ninh năm 2027 - Carnaval Hạ Long 2027', 'Cuối tháng 4 - đầu tháng 5 năm 2027', 'Tp. Quảng Ninh', 'Sở Văn hóa, Thể thao và Du lịch Quảng Ninh', 'Các Sở, ban ngành, địa phương Quảng Ninh; doanh nghiệp liên quan'],
            ['Quảng Ninh', 'Chương trình Liên hoan ẩm thực năm 2027', 'Quý IV/2027', 'Tp. Quảng Ninh', 'Sở VHTTDL Quảng Ninh', 'Hiệp hội Du lịch Quảng Ninh; các đơn vị liên quan'],
            ['Quảng Ngãi', 'Lễ hội hoa anh đào Măng Đen năm 2027', 'Tháng 01/2027', 'Tỉnh Quảng Ngãi', $qn, 'UBND xã Măng Đen; các sở, ban, ngành, địa phương, đơn vị liên quan'],
            ['Quảng Ngãi', 'Tuần Văn hóa - Du lịch Măng Đen năm 2027', 'Tháng 3/2027', 'Tỉnh Quảng Ngãi', $qn, 'UBND xã Măng Đen; các sở, ban, ngành, địa phương, đơn vị liên quan'],
            ['Quảng Ngãi', 'Lễ hội du lịch biển đảo Quảng Ngãi năm 2027', 'Từ tháng 4-6/2027', 'Tỉnh Quảng Ngãi', $qn, 'Sở VHTTDL và các sở, ban, ngành, địa phương, đơn vị liên quan'],
            ['Quảng Ngãi', 'Giải Bơi vượt biển Lý Sơn Cross Island 2027', 'Tháng 6/2027', 'Tỉnh Quảng Ngãi', $qn, 'UBND đặc khu Lý Sơn và các sở, ban, ngành, địa phương, đơn vị liên quan'],
            ['Quảng Ngãi', 'Lễ Khao lề thế Lính Hoàng Sa và Hội đua thuyền truyền thống tứ linh', 'Ngày 24/7/2027', 'Tỉnh Quảng Ngãi', $qn, 'UBND đặc khu Lý Sơn và các sở, ban, ngành, địa phương, đơn vị liên quan'],
            ['Quảng Ngãi', 'Giải chạy Half Marathon', 'Tháng 7/2027', 'Tỉnh Quảng Ngãi', $qn, 'UBND đặc khu Lý Sơn và các sở, ban, ngành, địa phương, đơn vị liên quan'],
            ['Quảng Ngãi', 'Triển lãm Sắc màu di sản Quảng Ngãi', 'Năm 2027', 'Tỉnh Quảng Trị', $qn, 'Sở VHTTDL, các sở, ban, ngành, đơn vị liên quan'],
            ['Thanh Hóa', 'Lễ kỷ niệm 120 năm du lịch Sầm Sơn và khai mạc Lễ hội du lịch biển năm 2027', 'Tháng 4/2027', 'Tỉnh Thanh Hóa', 'Sở Văn hóa, Thể thao và Du lịch Thanh Hóa', 'UBND phường Sầm Sơn, các sở, ngành, đơn vị liên quan'],
        ];
    }
}
