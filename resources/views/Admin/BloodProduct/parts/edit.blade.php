<form id="form" method="POST" action="{{ route('blood-products.update', $product->id) }}">
    @csrf
    @method('PUT')
    <div class="row mt-0">
        <x-form.input class="col-sm-4" title="الكود (فريد)" :required="true">
            <input type="text" class="form-control form-control-solid" name="code" value="{{ $product->code }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الاسم بالعربية" :required="true">
            <input type="text" class="form-control form-control-solid" name="label" value="{{ $product->label }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الاسم بالإنجليزية" :required="true">
            <input type="text" class="form-control form-control-solid" name="label_en" value="{{ $product->label_en }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الاسم المختصر" :required="true">
            <input type="text" class="form-control form-control-solid" name="short_label" value="{{ $product->short_label }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الوحدة" :required="true">
            <input type="text" class="form-control form-control-solid" name="unit" value="{{ $product->unit }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="المجموعة" :required="true">
            <select name="group" class="form-control form-control-solid">
                <option value="blood" {{ $product->group === 'blood' ? 'selected' : '' }}>دم</option>
                <option value="plasma" {{ $product->group === 'plasma' ? 'selected' : '' }}>بلازما / كرايو</option>
                <option value="platelets" {{ $product->group === 'platelets' ? 'selected' : '' }}>صفائح دموية</option>
            </select>
        </x-form.input>

        <x-form.input class="col-sm-4" title="السعر الأساسي (ج)" :required="true">
            <input type="number" min="0" class="form-control form-control-solid numbersOnly" name="base_price" value="{{ $product->base_price }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الترتيب" :required="false">
            <input type="number" min="0" class="form-control form-control-solid numbersOnly" name="sort_order" value="{{ $product->sort_order }}"/>
        </x-form.input>

        <x-form.input class="col-sm-4" title="الأيقونة (Bootstrap Icon)" :required="false">
            <input type="text" class="form-control form-control-solid" name="icon" value="{{ $product->icon }}"/>
        </x-form.input>

        <x-form.input class="col-sm-12" title="الحالة" :required="true">
            <select name="is_active" class="form-control form-control-solid">
                <option value="1" {{ $product->is_active ? 'selected' : '' }}>مفعل</option>
                <option value="0" {{ ! $product->is_active ? 'selected' : '' }}>غير مفعل</option>
            </select>
        </x-form.input>
    </div>
</form>
