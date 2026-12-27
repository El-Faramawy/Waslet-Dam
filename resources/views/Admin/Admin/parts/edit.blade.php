<form id="form" enctype="multipart/form-data" method="POST" action="{{ route('admins.update', $admin->id) }}">
    @csrf
    @method('PUT')
    <div class="row mt-0">
        <x-form.input class="col-sm-12" title="الإسم" :required="true">
            <input type="text" class="form-control form-control-solid" placeholder="الإسم" name="name" value="{{ $admin->name }}"/>
        </x-form.input>

        <x-form.input class="col-sm-12" title="البريد الإلكتروني" :required="true">
            <input type="email" class="form-control form-control-solid" placeholder="example@domain.com" name="email" value="{{ $admin->email }}" dir="ltr"/>
        </x-form.input>

        <x-form.input class="col-sm-12" title="رقم الهاتف" :required="false">
            <input type="text" class="form-control form-control-solid numbersOnly" placeholder="010xxxxxxxx" name="phone" value="{{ $admin->phone }}" dir="ltr"/>
        </x-form.input>

        <div class="col-sm-12 my-2">
            <input type="hidden" name="is_active" value="0">
            <label class="toggle-switch-card {{ $admin->is_active ? 'is-checked' : '' }} d-flex align-items-center justify-content-between px-3 py-3" for="admin_is_active_edit">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <span class="toggle-status-icon">
                        <i class="fe fe-user-check"></i>
                    </span>
                    <div>
                        <div class="font-weight-bold text-dark" style="font-size: 14px; line-height: 1.3;">حساب مفعل</div>
                        <small class="text-muted" style="font-size: 12px;">السماح لهذا المشرف بتسجيل الدخول إلى لوحة التحكم</small>
                    </div>
                </div>
                <div class="custom-switch-btn">
                    <input class="switch-btn-input" type="checkbox" name="is_active" value="1" id="admin_is_active_edit" {{ $admin->is_active ? 'checked' : '' }}>
                    <span class="switch-btn-slider"></span>
                </div>
            </label>
        </div>

        <x-form.input class="col-sm-12" title="كلمة المرور" :required="false">
            <input type="password" class="form-control form-control-solid" placeholder="اتركها فارغة لعدم التغيير" name="password" value=""/>
        </x-form.input>
    </div>
</form>
