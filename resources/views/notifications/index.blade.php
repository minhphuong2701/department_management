@extends('layouts.app')

@section('title', 'Thông báo cá nhân')

@section('breadcrumbs')
    <ol class="breadcrumb breadcrumb-arrows mb-0">
        <li class="breadcrumb-item">
            <a href="{{ Route::has('dashboard.index') ? route('dashboard.index') : route('home') }}">Tổng quan</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">Thông báo cá nhân</li>
    </ol>
@endsection

@section('content')
    <x-ui.page-header
        title="Thông báo cá nhân"
        pretitle="Trung tâm thông báo"
        description="Theo dõi thông báo công việc, nhiệm vụ phòng ban, lịch họp và nhắc hạn."
    />

    <x-ui.card bodyClass="p-0">
        <x-slot:header>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 w-100">
                <ul class="nav nav-pills card-header-pills">
                    <li class="nav-item">
                        <a href="{{ route('notifications.index') }}"
                           class="nav-link {{ $tab === 'all' ? 'active' : '' }}">
                            Tất cả
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('notifications.index', ['tab' => 'unread']) }}"
                           class="nav-link {{ $tab === 'unread' ? 'active' : '' }}">
                            Chưa đọc
                            @if ($unreadCount > 0)
                                <x-ui.badge variant="warning" class="ms-1">{{ $unreadCount }}</x-ui.badge>
                            @endif
                        </a>
                    </li>
                </ul>
            </div>
        </x-slot:header>

        @if ($notifications->isEmpty())
            <x-ui.empty-state
                icon="ti-bell-off"
                title="{{ $tab === 'unread' ? 'Không có thông báo chưa đọc' : 'Chưa có thông báo nào' }}"
                description="Khi có nhiệm vụ, công việc, lịch họp hoặc nhắc hạn liên quan đến bạn, thông báo sẽ hiển thị tại đây."
            />
        @else
            <div class="list-group list-group-flush">
                @foreach ($notifications as $notification)
                    @php
                        $targetUrl = $notification->targetUrl();
                        $displayTime = $notification->created_at
                            ? $notification->created_at
                                ->copy()
                                ->timezone(config('app.display_timezone', 'Asia/Ho_Chi_Minh'))
                                ->format('d/m/Y H:i')
                            : '';
                    @endphp

                    <div class="list-group-item {{ $notification->isRead() ? '' : 'bg-light' }}">
                        <div class="row align-items-start g-3">
                            <div class="col-auto">
                                <span class="avatar avatar-sm rounded {{ $notification->isRead() ? 'bg-secondary-lt text-secondary' : 'bg-primary-lt text-primary' }}">
                                    <i class="{{ $notification->displayIcon() }}" aria-hidden="true"></i>
                                </span>
                            </div>

                            <div class="col min-width-0">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="fw-semibold text-body">{{ $notification->title }}</span>
                                    @if (! $notification->isRead())
                                        <x-ui.badge variant="primary">Chưa đọc</x-ui.badge>
                                    @endif
                                    <x-ui.badge variant="secondary">{{ $notification->targetLabel() }}</x-ui.badge>
                                </div>

                                <div class="text-secondary small mb-1">{{ $notification->summary }}</div>

                                <div class="text-secondary" style="font-size: 0.78rem;">
                                    <i class="ti ti-clock me-1" aria-hidden="true"></i>
                                    {{ $displayTime }}
                                </div>
                            </div>

                            <div class="col-auto align-self-center">
                                @if ($targetUrl)
                                    <a href="{{ $targetUrl }}" class="btn btn-sm btn-outline-primary">
                                        Xem chi tiết
                                        <i class="ti ti-chevron-right ms-1" aria-hidden="true"></i>
                                    </a>
                                @else
                                    <span class="text-secondary small">Liên kết sẽ mở khi module đích hoàn tất</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($notifications->hasPages())
            <x-slot:footer>
                <div class="d-flex justify-content-end">
                    {{ $notifications->links() }}
                </div>
            </x-slot:footer>
        @endif
    </x-ui.card>
@endsection
