<?php

namespace Modules\TradePool\Features\Milestones\Actions;

use App\Services\Media\MediaUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\TradePool\Models\DealMilestone;

class StoreMilestoneMediaAction
{
    use AsAction;

    public function __construct(private readonly MediaUploadService $mediaUpload) {}

    /**
     * @param  array<int, UploadedFile>  $evidence
     * @param  array<int, UploadedFile>  $photos
     */
    public function handle(DealMilestone $milestone, array $evidence = [], array $photos = []): void
    {
        foreach ([DealMilestone::EVIDENCE_COLLECTION => $evidence, DealMilestone::PHOTO_COLLECTION => $photos] as $collection => $files) {
            if ($files === []) {
                continue;
            }

            if ($milestone->getMedia($collection)->count() + count($files) > DealMilestone::MAX_FILES) {
                throw ValidationException::withMessages([$collection => __('Mỗi mốc tối đa :max file mỗi loại.', ['max' => DealMilestone::MAX_FILES])]);
            }

            foreach ($files as $file) {
                $this->mediaUpload->upload($file, $milestone, $collection);
            }
        }
    }
}
