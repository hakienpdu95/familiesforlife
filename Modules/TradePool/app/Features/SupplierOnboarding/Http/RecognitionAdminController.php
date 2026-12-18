<?php

namespace Modules\TradePool\Features\SupplierOnboarding\Http;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Modules\TradePool\Features\SupplierOnboarding\Actions\DeleteRecognitionAction;
use Modules\TradePool\Features\SupplierOnboarding\Actions\StoreRecognitionAction;
use Modules\TradePool\Features\SupplierOnboarding\Data\RecognitionData;
use Modules\TradePool\Features\SupplierOnboarding\Http\Requests\RecognitionRequest;
use Modules\TradePool\Models\TradeRecognition;
use Modules\TradePool\Models\TradeSupplierProfile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecognitionAdminController extends Controller
{
    public function store(RecognitionRequest $request, TradeSupplierProfile $supplier, StoreRecognitionAction $action): RedirectResponse
    {
        $validated = $request->validated();

        $action->handle($supplier, RecognitionData::from(Arr::except($validated, ['certificates'])), $request->file('certificates', []));

        return back()->with('success', __('Đã thêm công nhận.'));
    }

    public function destroy(TradeSupplierProfile $supplier, TradeRecognition $recognition, DeleteRecognitionAction $action): RedirectResponse
    {
        abort_unless($recognition->ocop_subject_id === $supplier->ocop_subject_id, 404);

        $action->handle($recognition);

        return back()->with('success', __('Đã xoá công nhận.'));
    }

    public function certificate(TradeRecognition $recognition, string $media): StreamedResponse
    {
        /** @var Media $file */
        $file = $recognition->media()
            ->where('collection_name', TradeRecognition::CERTIFICATE_COLLECTION)
            ->where('uuid', $media)
            ->firstOrFail();

        return Storage::disk($file->disk)->response($file->getPathRelativeToRoot(), $file->file_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
