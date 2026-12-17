{{-- The header's slots are filled by the script that opens it: a disc or thumbnail, an eyebrow, the title. --}}
<div class="modal fade dash-modal" id="{{ $id }}" tabindex="-1"
     aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable {{ $size ?? 'modal-lg' }}">
        <div class="modal-content">
            <div class="modal-header">
                <div class="dash-modal-lead" data-modal-lead hidden></div>
                <div class="min-w-0">
                    <p class="eyebrow mb-1" data-modal-eyebrow hidden></p>
                    <h2 class="modal-title h2" id="{{ $id }}-title" data-modal-title>{{ $title }}</h2>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal"
                        aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
            </div>
            <div class="modal-footer">
            </div>
        </div>
    </div>
</div>
