<form id="form" method="POST" action="{{ route('blood-products.store') }}">
    @csrf
    <div class="row mt-0">
        <x-form.input class="col-sm-4" title="الكود (فريد)" :required="true">
            <input type="text" class="form-control form-control-solid" placeholder="مثال: blood" name="code"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الاسم بالعربية" :required="true">
            <input type="text" class="form-control form-control-solid" placeholder="أكياس دم كاملة" name="label"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الاسم بالإنجليزية" :required="true">
            <input type="text" class="form-control form-control-solid" placeholder="Whole Blood" name="label_en"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الاسم المختصر" :required="true">
            <input type="text" class="form-control form-control-solid" placeholder="دم" name="short_label"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الوحدة" :required="true">
            <input type="text" class="form-control form-control-solid" placeholder="كيس" name="unit" value="كيس"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="المجموعة" :required="true">
            <select name="group" class="form-control form-control-solid">
                <option value="blood">دم</option>
                <option value="plasma">بلازما / كرايو</option>
                <option value="platelets">صفائح دموية</option>
            </select>
        </x-form.input>

        <x-form.input class="col-sm-4" title="السعر الأساسي (ج)" :required="true">
            <input type="number" min="0" class="form-control form-control-solid numbersOnly" name="base_price" value="0"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الترتيب" :required="false">
            <input type="number" min="0" class="form-control form-control-solid numbersOnly" name="sort_order" value="0"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الأيقونة (Bootstrap Icon)" :required="false">
            <input type="text" class="form-control form-control-solid" name="icon" value="bi-droplet-fill"/>
        </x-form.input>

        <x-form.input class="col-sm-12" title="الحالة" :required="true">
            <select name="is_active" class="form-control form-control-solid">
                <option value="1">مفعل</option>
                <option value="0">غير مفعل</option>
            </select>
        </x-form.input>
    </div>
</form>
