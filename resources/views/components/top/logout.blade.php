@props(['logoutButton' => null])

@if (session()->has('sanka_participant_id') && $logoutButton)
    <form method="POST"
        action="{{ route('top.sanka.logout') }}"
        class="d-inline-block">
        @csrf

        <button type="submit" class="btn btn-outline-danger btn-lg">
            <span class="jp">{{ $logoutButton->label_ja }}</span>
        </button>
    </form>
@endif
