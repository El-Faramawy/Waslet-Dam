<form id="form" enctype="multipart/form-data" method="POST" action="{{ route('cities.store') }}">
    @csrf
    <div class="row mt-0">
        <x-form.input class="col-sm-6" title="الاسم" :required="true">
            <input type="text" class="form-control form-control-solid" placeholder="اسم المدينة / المحافظة" name="name"/>
        </x-form.input>

        <x-form.input class="col-sm-6" title="العاصمة / المركز" :required="false">
            <input type="text" class="form-control form-control-solid" placeholder="مثال: المنصورة" name="capital_city"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="خط العرض (Lat)" :required="false">
            <input type="number" step="0.000001" class="form-control form-control-solid" placeholder="30.0444" name="lat"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="خط الطول (Lng)" :required="false">
            <input type="number" step="0.000001" class="form-control form-control-solid" placeholder="31.2357" name="lng"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الترتيب" :required="false">
            <input type="number" class="form-control form-control-solid numbersOnly" placeholder="الترتيب" name="sort_order" value="0"/>
        </x-form.input>

        <x-form.input class="col-sm-12" title="الحالة" :required="true">
            <select name="is_active" class="form-control form-control-solid">
                <option value="1">مفعل</option>
                <option value="0">غير مفعل</option>
            </select>
        </x-form.input>
    </div>
</form>
