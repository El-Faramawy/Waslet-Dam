<form id="form" method="POST" action="{{ route('chronic-conditions.update', $condition->id) }}">
    @csrf
    @method('PUT')
    <div class="row mt-0">
        <x-form.input class="col-sm-6" title="الكود (فريد)" :required="true">
            <input type="text" class="form-control form-control-solid" name="code" value="{{ $condition->code }}"/>
        </x-form.input>

        <x-form.input class="col-sm-6" title="الاسم" :required="true">
            <input type="text" class="form-control form-control-solid" name="label" value="{{ $condition->label }}"/>
        </x-form.input>

        <x-form.input class="col-sm-6" title="الترتيب" :required="false">
            <input type="number" min="0" class="form-control form-control-solid numbersOnly" name="sort_order" value="{{ $condition->sort_order }}"/>
        </x-form.input>

        <x-form.input class="col-sm-6" title="الحالة" :required="true">
            <select name="is_active" class="form-control form-control-solid">
                <option value="1" {{ $condition->is_active ? 'selected' : '' }}>مفعل</option>
                <option value="0" {{ ! $condition->is_active ? 'selected' : '' }}>غير مفعل</option>
            </select>
        </x-form.input>
    </div>
</form>
