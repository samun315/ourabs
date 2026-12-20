@php
    $updatedLabel = $updatedAt ?? \Carbon\Carbon::now('Asia/Dhaka')->format('d/m/Y H:i:s') . ' (GMT+06:00)';
@endphp

<section class="abs-dash__panel">
    <div class="abs-dash__card abs-dash__balance">
        @if (!empty($profile))
            <div class="abs-dash__profile">
                <img class="abs-dash__avatar" src="{{ $profile['avatar'] }}" alt="Profile Image">
                <div>
                    <p class="abs-dash__profile-name">{{ $profile['name'] }}</p>
                    <p class="abs-dash__profile-email">{{ $profile['email'] }}</p>
                </div>
            </div>
        @endif

        @if (!empty($heroUrl))
            <a class="abs-dash__amount-row" href="{{ $heroUrl }}">
        @else
            <div class="abs-dash__amount-row">
        @endif
            <span class="abs-dash__gem" aria-hidden="true">
                <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7 5h18l5 8L16 28 2 13l5-8z" fill="#1a1a1a"/>
                    <path d="M7 5h18L16 13 7 5z" fill="#4a4a4a"/>
                    <path d="M2 13h28L16 28 2 13z" fill="#000000"/>
                    <path d="M11.2 13L16 5l4.8 8H11.2z" fill="#6b6b6b"/>
                </svg>
            </span>
            @if ($heroValue !== null && $heroValue !== '')
                <span class="abs-dash__amount">{{ $heroValue }}</span>
            @else
                <span class="abs-dash__hero-title">Dashboard</span>
            @endif
        @if (!empty($heroUrl))
            </a>
        @else
            </div>
        @endif

        <a class="abs-dash__refresh" href="{{ route('dashboard') }}">
            Refresh for diamond balance
            <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                <path d="M13.2 8A5.2 5.2 0 1 1 11.1 3.4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                <path d="M11 1.6v2.4h2.4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
    </div>

    @if (!empty($actions))
        <div class="abs-dash__card abs-dash__actions">
            @foreach ($actions as $action)
                <a class="abs-dash__action" href="{{ $action['url'] }}">
                    <span class="abs-dash__icon abs-dash__icon--{{ $action['tone'] }}">
                        <i class="{{ $action['icon'] }}" aria-hidden="true"></i>
                    </span>
                    <span class="abs-dash__action-label">
                        {{ $action['label'] }}
                        @if (isset($action['count']))
                            <span class="abs-dash__count">({{ $action['count'] }})</span>
                        @endif
                    </span>
                    <span class="abs-dash__chevron" aria-hidden="true"></span>
                </a>
            @endforeach
        </div>
    @endif

    <div class="abs-dash__updated">
        <span class="abs-dash__updated-label">Update Time</span>
        <time datetime="{{ \Carbon\Carbon::now('Asia/Dhaka')->toIso8601String() }}">{{ $updatedLabel }}</time>
    </div>

    @if (!empty($columns) && !empty($rows))
        <div class="abs-dash__table-scroll">
            <table class="abs-dash__table">
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
