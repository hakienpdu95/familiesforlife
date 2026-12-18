<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Actions;

use App\Services\Media\MediaUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Ocop\Models\OcopProduct;
use Modules\TradePool\Features\SupplierOnboarding\Data\RecognitionData;
use Modules\TradePool\Models\TradeRecognition;
use Modules\TradePool\Models\TradeSupplierProfile;

class StoreRecognitionAction
{
    use AsAction;

    public function __construct(private readonly MediaUploadService $mediaUpload) {}

    /** @param array<int, UploadedFile> $certificates */
    public function handle(TradeSupplierProfile $profile, RecognitionData $data, array $certificates): TradeRecognition
    {
        if ($data->ocop_product_id !== null
            && ! OcopProduct::where('id', $data->ocop_product_id)->where('ocop_subject_id', $profile->ocop_subject_id)->exists()) {
            throw ValidationException::withMessages(['ocop_product_id' => __('Sản phẩm không thuộc cơ sở này.')]);
        }

        return DB::transaction(function () use ($profile, $data, $certificates) {
            $recognition = TradeRecognition::create([
                ...$data->toArray(),
                'ocop_subject_id' => $profile->ocop_subject_id,
                'created_by' => auth()->id(),
            ]);

            foreach (array_slice($certificates, 0, TradeRecognition::MAX_CERTIFICATES) as $file) {
                $this->mediaUpload->upload($file, $recognition, TradeRecognition::CERTIFICATE_COLLECTION);
            }

            return $recognition;
        });
    }
}
