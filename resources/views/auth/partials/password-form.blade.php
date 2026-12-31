<form id="password-change-form" method="POST" action="{{ route('password.update') }}" data-single-submit novalidate>
    @csrf
    @method('PATCH')

    <div class="mb-3">
        <label class="form-label required" for="current_password">Mật khẩu hiện tại</label>
        <div class="input-group input-group-flat auth-password-group @error('current_password') is-invalid @enderror">
            <input
                type="password"
                name="current_password"
                id="current_password"
                class="form-control @error('current_password') is-invalid @enderror"
                placeholder="Nhập mật khẩu hiện tại"
                autocomplete="current-password"
                maxlength="255"
                required
                autofocus
                @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror
            >
            <span class="input-group-text">
                <button
                    type="button"
                    class="btn btn-link link-secondary p-0 auth-password-toggle"
                    data-password-toggle="current_password"
                    aria-label="Hiện mật khẩu hiện tại"
                    aria-pressed="false"
                >
                    <i class="ti ti-eye" aria-hidden="true"></i>
                </button>
            </span>
        </div>
        @error('current_password')
            <div id="current-password-error" class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label class="form-label required" for="new_password">Mật khẩu mới</label>
        <div class="input-group input-group-flat auth-password-group @error('password') is-invalid @enderror">
            <input
                type="password"
                name="password"
                id="new_password"
                class="form-control @error('password') is-invalid @enderror"
                placeholder="Nhập mật khẩu mới"
                autocomplete="new-password"
                maxlength="72"
                required
                @error('password') aria-invalid="true" aria-describedby="new-password-error" @enderror
            >
            <span class="input-group-text">
                <button
                    type="button"
                    class="btn btn-link link-secondary p-0 auth-password-toggle"
                    data-password-toggle="new_password"
                    aria-label="Hiện mật khẩu mới"
                    aria-pressed="false"
                >
                    <i class="ti ti-eye" aria-hidden="true"></i>
                </button>
            </span>
        </div>
        @error('password')
            <div id="new-password-error" class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label class="form-label required" for="password_confirmation">Xác nhận mật khẩu mới</label>
        <div class="input-group input-group-flat auth-password-group @error('password_confirmation') is-invalid @enderror">
            <input
                type="password"
                name="password_confirmation"
                id="password_confirmation"
                class="form-control @error('password_confirmation') is-invalid @enderror"
                placeholder="Nhập lại mật khẩu mới"
                autocomplete="new-password"
                maxlength="72"
                required
                @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror
            >
            <span class="input-group-text">
                <button
                    type="button"
                    class="btn btn-link link-secondary p-0 auth-password-toggle"
                    data-password-toggle="password_confirmation"
                    aria-label="Hiện xác nhận mật khẩu mới"
                    aria-pressed="false"
                >
                    <i class="ti ti-eye" aria-hidden="true"></i>
                </button>
            </span>
        </div>
        @error('password_confirmation')
            <div id="password-confirmation-error" class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="auth-support-note mb-4">
        <i class="ti ti-shield-lock me-1" aria-hidden="true"></i>
        Mật khẩu mới phải có tối thiểu 8 ký tự (tối đa 72 byte) và khác mật khẩu hiện tại. Sau khi đổi mật khẩu, các phiên đăng nhập cũ trên thiết bị khác sẽ tự động hết hiệu lực.
    </div>

    @if ($isForced)
        <x-ui.button
            type="submit"
            variant="primary"
            icon="ti-key"
            class="w-100"
            data-submit-btn
            data-loading-text="Đang cập nhật mật khẩu..."
        >
            Xác nhận đổi mật khẩu
        </x-ui.button>
    @else
        <div class="d-flex justify-content-end gap-2">
            @if ($cancelUrl)
                <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">
                    Hủy
                </a>
            @endif
            <x-ui.button
                type="submit"
                variant="primary"
                icon="ti-device-floppy"
                data-submit-btn
                data-loading-text="Đang lưu thay đổi..."
            >
                Lưu thay đổi
            </x-ui.button>
        </div>
    @endif
</form>
