<form id="form" enctype="multipart/form-data" method="POST" action="{{ route('admins.update', $admin->id) }}">
    @csrf
    @method('PUT')
    <div class="row mt-0">
        <x-form.input class="col-sm-12" title="الإسم" :required="true">
            <input type="text" class="form-control form-control-solid" placeholder="الإسم" name="name" value="{{ $admin->name }}"/>
        </x-form.input>

        <x-form.input class="col-sm-12" title="البريد الالكترونى" :required="true">
            <input type="email" class="form-control form-control-solid" placeholder="البريد الالكترونى" name="email" value="{{ $admin->email }}"/>
        </x-form.input>

        <x-form.input class="col-sm-12" title="رقم الهاتف" :required="false">
            <input type="text" class="form-control form-control-solid numbersOnly" placeholder="رقم الهاتف" name="phone" value="{{ $admin->phone }}"/>
        </x-form.input>

        <div class="col-sm-12 d-flex align-items-center my-2">
            <input type="hidden" name="is_active" value="0">
            <label class="custom-control custom-switch mb-0">
                <input class="custom-control-input" type="checkbox" name="is_active" value="1" id="admin_is_active_edit" {{ $admin->is_active ? 'checked' : '' }}>
                <span class="custom-control-label font-weight-bold">حساب مفعل</span>
            </label>
        </div>

        <x-form.input class="col-sm-12" title="كلمة المرور" :required="false">
            <input type="password" class="form-control form-control-solid" placeholder="كلمة المرور" name="password" value=""/>
        </x-form.input>
    </div>
</form>
