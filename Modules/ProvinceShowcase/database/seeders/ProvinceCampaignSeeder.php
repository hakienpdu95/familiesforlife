<?php

namespace Modules\ProvinceShowcase\Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Modules\ProvinceShowcase\Models\ProvinceCampaign;

class ProvinceCampaignSeeder extends Seeder
{
    public function run(): void
    {
        $province = Province::query()->where('slug', 'quang-tri')->first();

        if (! $province) {
            return;
        }

        $exists = ProvinceCampaign::query()->where('province_id', $province->id)->where('year', 2027)->exists();

        if ($exists) {
            return;
        }

        $hasSpotlight = ProvinceCampaign::query()->where('is_spotlight', true)->exists();

        ProvinceCampaign::create([
            'province_id' => $province->id,
            'year' => 2027,
            'badge' => 'Năm Du lịch quốc gia 2027',
            'name_vi' => 'Năm Du lịch quốc gia - Quảng Trị 2027',
            'name_en' => 'Visit Viet Nam Year - Quang Tri 2027',
            'theme_vi' => 'Quảng Trị - Rực rỡ miền kỳ quan, Linh thiêng vùng đất lửa',
            'theme_en' => 'Quang Tri - Land of Spectacular Wonders and Sacred Heritage',
            'intro' => 'Hội tụ Di sản thiên nhiên thế giới Phong Nha - Kẻ Bàng, 564 di tích đã xếp hạng và hành trình điểm đến hòa bình theo hành lang DMZ - Thành cổ Quảng Trị - Đôi bờ Hiền Lương - Bến Hải.',
            'palette' => [
                'primary' => '#11534c',
                'secondary' => '#236e80',
                'accent' => '#d94327',
                'highlight' => '#c58a42',
                'surface' => '#faf4e9',
            ],
            'stats' => [
                ['label' => 'Lượt khách năm 2026', 'value' => '10,61 triệu', 'kind' => 'actual'],
                ['label' => 'Lượt khách năm 2027', 'value' => '12–13,5 triệu', 'kind' => 'target'],
                ['label' => 'Khách quốc tế năm 2027', 'value' => '1–1,2 triệu', 'kind' => 'target'],
            ],
            'milestones' => [
                ['title' => 'Họp báo giới thiệu Năm Du lịch quốc gia - Quảng Trị 2027', 'starts_on' => '2026-10-01', 'ends_on' => '2026-12-31', 'date_label' => 'Quý IV/2026', 'venue' => 'Hà Nội', 'host' => 'UBND tỉnh Quảng Trị', 'is_tentative' => false],
                ['title' => 'Khai mạc Năm Du lịch quốc gia - Quảng Trị 2027 và Diễn đàn Du lịch Việt Nam', 'starts_on' => '2027-03-13', 'ends_on' => null, 'date_label' => null, 'venue' => 'Tỉnh Quảng Trị', 'host' => 'UBND tỉnh Quảng Trị', 'is_tentative' => true],
                ['title' => 'Quảng bá tại Hội chợ ITB Berlin', 'starts_on' => '2027-03-01', 'ends_on' => '2027-03-31', 'date_label' => 'Tháng 3/2027', 'venue' => 'Berlin, CHLB Đức', 'host' => 'Cục Du lịch Quốc gia Việt Nam', 'is_tentative' => false],
                ['title' => 'Lễ hội Hang động Quảng Trị 2027', 'starts_on' => '2027-03-24', 'ends_on' => '2027-03-30', 'date_label' => null, 'venue' => 'Đồng Hới, Phong Nha - Kẻ Bàng', 'host' => 'UBND tỉnh Quảng Trị', 'is_tentative' => true],
                ['title' => 'Giải chạy VnExpress Marathon Quảng Trị', 'starts_on' => '2027-04-18', 'ends_on' => null, 'date_label' => null, 'venue' => 'Phường Đồng Hới', 'host' => 'Báo VnExpress', 'is_tentative' => false],
                ['title' => 'Lễ hội Du lịch biển - Quảng Trị 2027', 'starts_on' => '2027-04-24', 'ends_on' => '2027-04-30', 'date_label' => null, 'venue' => 'Tỉnh Quảng Trị', 'host' => 'UBND tỉnh Quảng Trị', 'is_tentative' => false],
                ['title' => 'Ngày hội KOLs du lịch tại Quảng Trị', 'starts_on' => '2027-05-10', 'ends_on' => '2027-05-15', 'date_label' => null, 'venue' => 'Các điểm đến tỉnh Quảng Trị', 'host' => 'UBND tỉnh Quảng Trị', 'is_tentative' => false],
                ['title' => 'Quảng bá tại World Expo 2027', 'starts_on' => '2027-05-01', 'ends_on' => '2027-08-31', 'date_label' => 'Tháng 5 – 8/2027', 'venue' => 'Belgrade, Serbia', 'host' => 'Cục Hợp tác quốc tế', 'is_tentative' => false],
                ['title' => 'Chuỗi hoạt động Kỷ niệm 80 năm Ngày Thương binh - Liệt sĩ', 'starts_on' => '2027-07-01', 'ends_on' => '2027-07-31', 'date_label' => 'Tháng 7/2027', 'venue' => 'Tỉnh Quảng Trị', 'host' => 'Tỉnh ủy, UBND tỉnh Quảng Trị', 'is_tentative' => false],
                ['title' => 'Giải vô địch Cờ vua xuất sắc quốc gia', 'starts_on' => '2027-08-21', 'ends_on' => '2027-08-31', 'date_label' => null, 'venue' => 'Tỉnh Quảng Trị', 'host' => 'Cục Thể dục thể thao Việt Nam', 'is_tentative' => false],
                ['title' => 'Liên hoan Ca, Múa, Nhạc chuyên nghiệp toàn quốc', 'starts_on' => '2027-09-01', 'ends_on' => '2027-09-30', 'date_label' => 'Tháng 9/2027', 'venue' => 'Tỉnh Quảng Trị', 'host' => 'Cục Nghệ thuật biểu diễn', 'is_tentative' => true],
                ['title' => 'Festival Nhiếp ảnh quốc tế Việt Nam lần thứ 4', 'starts_on' => '2027-10-01', 'ends_on' => '2027-10-31', 'date_label' => 'Tháng 10/2027', 'venue' => 'Tỉnh Quảng Trị', 'host' => 'Cục Mỹ thuật, Nhiếp ảnh và Triển lãm', 'is_tentative' => true],
                ['title' => 'Đêm hòa nhạc giao hưởng Việt Nam', 'starts_on' => '2027-11-01', 'ends_on' => '2027-11-30', 'date_label' => 'Tháng 11/2027', 'venue' => 'Tỉnh Quảng Trị', 'host' => 'Cục Nghệ thuật biểu diễn', 'is_tentative' => true],
                ['title' => 'Bế mạc Năm Du lịch quốc gia - Quảng Trị 2027', 'starts_on' => '2027-12-01', 'ends_on' => '2027-12-31', 'date_label' => 'Cuối tháng 12/2027', 'venue' => 'Tỉnh Quảng Trị', 'host' => 'UBND tỉnh Quảng Trị', 'is_tentative' => true],
                ['title' => 'Chương trình đếm ngược chào đón năm mới 2028', 'starts_on' => '2027-12-24', 'ends_on' => '2027-12-31', 'date_label' => null, 'venue' => 'Tỉnh Quảng Trị', 'host' => 'UBND tỉnh Quảng Trị', 'is_tentative' => false],
            ],
            'legal_reference' => 'Quyết định số 3497/QĐ-BVHTTDL ngày 11/12/2026 của Bộ trưởng Bộ Văn hóa, Thể thao và Du lịch phê duyệt Đề án tổ chức Năm Du lịch quốc gia - Quảng Trị 2027',
            'legal_url' => null,
            'directing_agencies' => 'Bộ Văn hóa, Thể thao và Du lịch; Tỉnh ủy Quảng Trị',
            'source_note' => 'Số liệu 2026 là ước đạt, số liệu 2027 là mục tiêu theo Đề án; thời gian sự kiện có thể điều chỉnh.',
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-12-31',
            'is_spotlight' => ! $hasSpotlight,
        ]);

        Cache::forget(ProvinceCampaign::CACHE_KEY);
    }
}
