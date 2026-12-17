<?php

namespace App\Http\Requests;

use App\Models\EventPhoto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Validator;

/** The event's photographs in their new order: every one of them, each once. */
class EventPhotoOrderRequest extends JsonRequest
{
    private Collection $photos;

    public function rules(): array
    {
        return ['ids' => ['required', 'list'], 'ids.*' => ['integer:strict', 'distinct']];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $event = $this->route('event');
            $ids = $validator->getData()['ids'];
            $this->photos = EventPhoto::where('event_id', $event->id)->get()->keyBy('id');
            if (count($ids) !== $this->photos->count() || $this->photos->keys()->diff($ids)->isNotEmpty()) {
                $validator->errors()->add('ids', "ids must list every photograph of event #{$event->id}");
            }
        }];
    }

    /**
     * The photographs the ids were checked against, by id: the controller
     * reorders these, not a second reading that a delete could have changed.
     */
    public function photos(): Collection
    {
        return $this->photos;
    }
}
