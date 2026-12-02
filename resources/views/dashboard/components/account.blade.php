<div class="dash-account d-flex align-items-center">
    <span class="disc disc-md disc-calm" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->username, 0, 1)) }}</span>
    <span class="flex-grow-1 min-w-0">
        <span class="d-block fw-bold text-truncate dash-user-name">{{ auth()->user()->username }}</span>
        <span class="d-block fs-8 text-body-secondary">Sessão iniciada</span>
    </span>
    <form method="post" action="{{ route('logout', absolute: false) }}">
        @csrf
        <button class="btn btn-icon btn-ghost" type="submit" title="Sair" aria-label="Sair">
            <x-icon name="log-out"/>
        </button>
    </form>
</div>
