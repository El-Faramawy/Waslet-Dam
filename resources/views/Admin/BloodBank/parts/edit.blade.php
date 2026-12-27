<form id="form" method="POST" action="{{ route('blood-banks.update', $bank->id) }}">
    @csrf
    @method('PUT')
    <div class="row mt-0">
        <x-form.input class="col-sm-4" title="كود البنك (للدخول)" :required="true">
            <input type="text" class="form-control form-control-solid" name="code" value="{{ $bank->code }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="اسم البنك" :required="true">
            <input type="text" class="form-control form-control-solid" name="name" value="{{ $bank->name }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="اسم المستشفى / الجهة" :required="true">
            <input type="text" class="form-control form-control-solid" name="hospital_name" value="{{ $bank->hospital_name }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="النوع" :required="true">
            <select name="kind" class="form-control form-control-solid">
                <option value="hospital" {{ $bank->kind === 'hospital' ? 'selected' : '' }}>مستشفى</option>
                <option value="bank" {{ $bank->kind === 'bank' ? 'selected' : '' }}>بنك دم</option>
                <option value="center" {{ $bank->kind === 'center' ? 'selected' : '' }}>مركز طبي</option>
            </select>
        </x-form.input>

        <x-form.input class="col-sm-4" title="المحافظة" :required="true">
            <select name="city_id" class="form-control form-control-solid select2-basic">
                @foreach($cities as $city)
                    <option value="{{ $city->id }}" {{ $bank->city_id === $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                @endforeach
            </select>
        </x-form.input>

        <x-form.input class="col-sm-4" title="ساعات العمل" :required="true">
            <input type="text" class="form-control form-control-solid" name="hours" value="{{ $bank->hours }}"/>
        </x-form.input>

        <x-form.input class="col-sm-12" title="العنوان" :required="true">
            <input type="text" class="form-control form-control-solid" name="address" value="{{ $bank->address }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الهاتف الأساسي" :required="true">
            <input type="text" class="form-control form-control-solid" name="phone" value="{{ $bank->phone }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="هاتف إضافي" :required="false">
            <input type="text" class="form-control form-control-solid" name="phone_alt" value="{{ $bank->phone_alt }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="البريد الإلكتروني" :required="true">
            <input type="email" class="form-control form-control-solid" name="email" value="{{ $bank->email }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="كلمة مرور جديدة (اختياري)" :required="false">
            <input type="password" class="form-control form-control-solid" name="password" placeholder="اتركها فارغة بدون تغيير"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="نظام التغطية" :required="true">
            <select name="coverage_mode" class="form-control form-control-solid">
                <option value="gov" {{ $bank->coverage_mode === 'gov' ? 'selected' : '' }}>محافظات محددة</option>
                <option value="radius" {{ $bank->coverage_mode === 'radius' ? 'selected' : '' }}>نطاق بالكيلومتر</option>
            </select>
        </x-form.input>

        <x-form.input class="col-sm-4" title="نطاق الكيلومتر" :required="true">
            <input type="number" min="5" max="500" class="form-control form-control-solid" name="radius_km" value="{{ $bank->radius_km }}"/>
        </x-form.input>

        <x-form.input class="col-sm-6" title="خط العرض GPS (Latitude)" :required="false">
            <input type="number" step="0.000001" class="form-control form-control-solid" placeholder="مثال: 30.0315" name="lat" value="{{ $bank->lat }}"/>
        </x-form.input>

        <x-form.input class="col-sm-6" title="خط الطول GPS (Longitude)" :required="false">
            <input type="number" step="0.000001" class="form-control form-control-solid" placeholder="مثال: 31.2279" name="lng" value="{{ $bank->lng }}"/>
        </x-form.input>

        <x-form.input class="col-sm-6" title="حالة التوثيق" :required="true">
            <select name="is_verified" class="form-control form-control-solid">
                <option value="1" {{ $bank->is_verified ? 'selected' : '' }}>موثّق</option>
                <option value="0" {{ ! $bank->is_verified ? 'selected' : '' }}>غير موثّق</option>
            </select>
        </x-form.input>

        <x-form.input class="col-sm-6" title="حالة الحساب" :required="true">
            <select name="is_active" class="form-control form-control-solid">
                <option value="1" {{ $bank->is_active ? 'selected' : '' }}>مفعل</option>
                <option value="0" {{ ! $bank->is_active ? 'selected' : '' }}>موقوف</option>
            </select>
        </x-form.input>

        <x-form.input class="col-sm-12" title="شروط عامة للبنك" :required="false">
            <textarea class="form-control form-control-solid" rows="2" name="terms_text">{{ $bank->terms_text }}</textarea>
        </x-form.input>
    </div>
</form>
