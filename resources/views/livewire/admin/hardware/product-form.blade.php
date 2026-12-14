@section('title', $productId ? 'ویرایش محصول' : 'افزودن محصول')

<div class="p-4">
    <div class="kp-page-header">
        <div><h4 class="kp-page-title">{{ $productId ? 'ویرایش محصول' : 'افزودن محصول سخت‌افزار' }}</h4></div>
        <a href="{{ route('hardware.products') }}" class="btn-kp-ghost">بازگشت</a>
    </div>
    @if(session('success'))<div class="kp-flash-item success mb-3">{{ session('success') }}</div>@endif
    @foreach($errors->all() as $error)<div class="kp-flash-item error mb-2">{{ $error }}</div>@endforeach

    <div class="mb-3 d-flex gap-2 flex-wrap">
        @foreach(['general'=>'عمومی','pricing'=>'قیمت','inventory'=>'موجودی','attributes'=>'ویژگی‌ها','variations'=>'تنوع‌ها','images'=>'تصاویر','seo'=>'سئو'] as $key=>$label)
            <button type="button" class="btn {{ $tab===$key?'btn-kp-primary':'btn-outline-secondary' }}" wire:click="$set('tab','{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    <div class="border rounded-3 bg-white p-3">
        @if($tab==='general')
            <input class="form-control mb-2" wire:model="name" placeholder="عنوان محصول">
            <input class="form-control mb-2" wire:model="slug" placeholder="نامک">
            <div class="row g-2 mb-2">
                <div class="col-md-4"><input class="form-control" wire:model="sku" placeholder="SKU"></div>
                <div class="col-md-4"><input class="form-control" wire:model="barcode" placeholder="بارکد"></div>
                <div class="col-md-4">
                    <select class="form-control" wire:model="brandId">
                        <option value="">بدون برند</option>
                        @foreach($brands as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <label class="form-label">دسته‌بندی‌ها</label>
            <select class="form-control mb-2" wire:model="categoryIds" multiple size="6">
                @foreach($categoryTree as $root)
                    <option value="{{ $root['id'] }}">{{ $root['name'] }}</option>
                    @foreach($root['children'] ?? [] as $child)
                        <option value="{{ $child['id'] }}">— {{ $child['name'] }}</option>
                    @endforeach
                @endforeach
            </select>
            <select class="form-control mb-2" wire:model="primaryCategoryId">
                <option value="">دسته اصلی</option>
                @foreach($categoryIds as $cid)<option value="{{ $cid }}">#{{ $cid }}</option>@endforeach
            </select>
            <textarea class="form-control mb-2" wire:model="shortDescription" placeholder="توضیح کوتاه"></textarea>
            <label class="form-label">توضیحات کامل</label>
            <livewire:components.ck-editor :model="'description'" :value="$description" :key="'hw-desc-'.($productId??'new')" />
            <div class="row g-2 mt-2">
                <div class="col-md-4">
                    <select class="form-control" wire:model="publishStatus">
                        <option value="draft">پیش‌نویس</option>
                        <option value="published">منتشرشده</option>
                        <option value="disabled">غیرفعال</option>
                    </select>
                </div>
                <div class="col-md-4"><label class="mt-2"><input type="checkbox" wire:model="showInShop"> نمایش در فروشگاه</label></div>
                <div class="col-md-4"><label class="mt-2"><input type="checkbox" wire:model="isFeatured"> ویژه</label></div>
            </div>
        @endif

        @if($tab==='pricing')
            <input class="form-control mb-2" wire:model="regularPrice" placeholder="قیمت عادی">
            <input class="form-control mb-2" wire:model="salePrice" placeholder="قیمت فروش ویژه">
            <label class="form-label">شروع فروش ویژه</label>
            <div class="mb-2"><x-jalali-picker time class="form-control" wire:model="saleStartsAt" /></div>
            <label class="form-label">پایان فروش ویژه</label>
            <div class="mb-2"><x-jalali-picker time class="form-control" wire:model="saleEndsAt" /></div>
        @endif

        @if($tab==='inventory')
            <label class="d-block mb-2"><input type="checkbox" wire:model="manageStock"> مدیریت موجودی</label>
            <input class="form-control mb-2" wire:model="stockQty" placeholder="تعداد موجودی">
            <select class="form-control mb-2" wire:model="stockStatus">
                <option value="in_stock">موجود</option>
                <option value="out_of_stock">ناموجود</option>
                <option value="on_backorder">پیش‌سفارش</option>
            </select>
            <label class="d-block mb-2"><input type="checkbox" wire:model="allowBackorder"> اجازه خرید در اتمام موجودی</label>
            <input class="form-control mb-2" wire:model="lowStockThreshold" placeholder="آستانه هشدار">
        @endif

        @if($tab==='attributes')
            <button type="button" class="btn-kp-ghost mb-2" wire:click="addAttributeRow">افزودن ویژگی</button>
            @foreach($attributeRows as $i => $row)
                <div class="border rounded p-2 mb-2">
                    <select class="form-control mb-2" wire:model="attributeRows.{{ $i }}.attribute_id">
                        <option value="">انتخاب ویژگی</option>
                        @foreach($attributes as $attr)<option value="{{ $attr->id }}">{{ $attr->name }}</option>@endforeach
                    </select>
                    @php $selected = $attributes->firstWhere('id', (int)($row['attribute_id'] ?? 0)); @endphp
                    @if($selected && in_array($selected->type, ['select','multi_select'], true))
                        <select class="form-control mb-2" wire:model="attributeRows.{{ $i }}.attribute_value_id">
                            <option value="">انتخاب مقدار</option>
                            @foreach($selected->values as $val)<option value="{{ $val->id }}">{{ $val->value }}</option>@endforeach
                        </select>
                    @else
                        <input class="form-control mb-2" wire:model="attributeRows.{{ $i }}.custom_value" placeholder="مقدار سفارشی">
                    @endif
                    <button type="button" class="btn btn-sm btn-outline-danger" wire:click="removeAttributeRow({{ $i }})">حذف</button>
                </div>
            @endforeach
        @endif

        @if($tab==='variations')
            @if(! $productId)
                <div class="alert alert-info">برای افزودن تنوع ابتدا محصول را ذخیره کنید.</div>
            @else
                <div class="row g-2 mb-3">
                    <div class="col-md-3"><input class="form-control" wire:model="variationLabel" placeholder="برچسب (مثلاً ۸ گیگ)"></div>
                    <div class="col-md-2"><input class="form-control" wire:model="variationSku" placeholder="SKU تنوع"></div>
                    <div class="col-md-2"><input class="form-control" wire:model="variationPrice" placeholder="قیمت"></div>
                    <div class="col-md-2"><input class="form-control" wire:model="variationSalePrice" placeholder="ویژه"></div>
                    <div class="col-md-2"><input class="form-control" wire:model="variationStock" placeholder="موجودی"></div>
                    <div class="col-md-1"><button type="button" class="btn-kp-primary w-100" wire:click="saveVariation">+</button></div>
                </div>
                <div class="kp-table-wrap"><table class="table-kp"><thead><tr><th>برچسب</th><th>SKU</th><th>قیمت</th><th>موجودی</th><th></th></tr></thead><tbody>
                    @forelse($variations as $v)
                        <tr>
                            <td>{{ $v->label }}</td>
                            <td>{{ $v->sku }}</td>
                            <td>{{ $v->price }}</td>
                            <td>{{ $v->stock_qty }}</td>
                            <td><button class="btn btn-sm btn-outline-danger" wire:click="deleteVariation({{ $v->id }})">حذف</button></td>
                        </tr>
                    @empty<tr><td colspan="5">تنوعی ثبت نشده.</td></tr>@endforelse
                </tbody></table></div>
            @endif
        @endif

        @if($tab==='images')
            <input type="file" class="form-control mb-3" wire:model="gallery" multiple accept="image/*">
            <div class="d-flex flex-wrap gap-2">
                @foreach($product?->images ?? [] as $img)
                    <div class="border rounded p-2 text-center" wire:key="img-{{ $img->id }}">
                        <img src="{{ asset('storage/'.$img->path) }}" width="100" height="100" style="object-fit:cover">
                        <div class="mt-1">
                            @if($img->is_primary)<span class="badge bg-success">اصلی</span>
                            @else<button class="btn btn-sm btn-outline-primary" wire:click="makePrimary({{ $img->id }})">اصلی</button>@endif
                            <button class="btn btn-sm btn-outline-danger" wire:click="deleteImage({{ $img->id }})">حذف</button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($tab==='seo')
            <input class="form-control mb-2" wire:model="metaTitle" placeholder="عنوان سئو">
            <textarea class="form-control mb-2" wire:model="metaDescription" placeholder="توضیحات متا"></textarea>
            <input class="form-control mb-2" wire:model="canonicalUrl" placeholder="Canonical URL">
        @endif
    </div>

    <div class="mt-3">
        <button
            type="button"
            class="btn-kp-primary"
            wire:loading.attr="disabled"
            x-data
            @click="window.KpRichEditor && await window.KpRichEditor.syncWire($wire); await $wire.save()"
        >ذخیره محصول</button>
    </div>
</div>

@script
<script>
    const syncDescription = ({ model, value }) => {
        if (model === 'description') $wire.set('description', value ?? '');
    };
    $wire.on('rich-editor-updated', syncDescription);
    $wire.on('ckeditor-updated', syncDescription);
</script>
@endscript
