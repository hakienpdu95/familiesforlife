<?php

namespace Modules\TradePool\Enums;

use Modules\TradePool\Concerns\HasOptions;

enum BuyerType: string
{
    use HasOptions;

    case CLEAN_FOOD_CHAIN = 'clean_food_chain';
    case MINI_MART = 'mini_mart';
    case SPECIALTY_DISTRIBUTOR = 'specialty_distributor';
    case CORPORATE_GIFT = 'corporate_gift';
    case CANTEEN = 'canteen';
    case RESTAURANT = 'restaurant';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::CLEAN_FOOD_CHAIN => __('Chuỗi cửa hàng thực phẩm sạch'),
            self::MINI_MART => __('Siêu thị mini'),
            self::SPECIALTY_DISTRIBUTOR => __('Đại lý đặc sản vùng miền'),
            self::CORPORATE_GIFT => __('Công ty quà tặng doanh nghiệp'),
            self::CANTEEN => __('Bếp ăn tập thể'),
            self::RESTAURANT => __('Nhà hàng'),
            self::OTHER => __('Khác'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::CLEAN_FOOD_CHAIN => 'badge-ghost',
            self::MINI_MART => 'badge-ghost',
            self::SPECIALTY_DISTRIBUTOR => 'badge-ghost',
            self::CORPORATE_GIFT => 'badge-ghost',
            self::CANTEEN => 'badge-ghost',
            self::RESTAURANT => 'badge-ghost',
            self::OTHER => 'badge-ghost',
        };
    }
}
