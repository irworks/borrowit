@extends('layouts.page')

@section('page-content')
    <h1>{{ __('item-stack.edit') }}</h1>

    <x-delete-section></x-delete-section>

    <div class="bg-white shadow-sm">
        <div class="bg-primary text-light p-3">
            <b class="fs-4">{{ $itemStack->name }}</b>
        </div>

        <div class="p-3">
            <form enctype="multipart/form-data" action="{{ route('itemStacks.update', ['itemStack' => $itemStack]) }}"
                  method="post">
                @csrf
                @method('PATCH')

                <div class="row">
                    <div class="col-6">
                        <div class="mb-3">
                            <label for="name" class="form-label">@lang('item-stack.name')</label>
                            <input type="text" class="form-control" id="name" name="name" placeholder="" value="{{ old('name') ?? $itemStack->name }}">
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">@lang('item-stack.description')</label>
                            <textarea name="description" class="form-control" id="description" rows="3">{{ old('description') ?? $itemStack->description }}</textarea>
                        </div>
                    </div>

                    <div class="col-6">
                        <div class="mb-3">
                            @if($itemStack->hasImage())
                                <div class="row align-items-end">
                                    <div class="col-6">
                                        <img class="item-stack-image" src="{{ $itemStack->image_uri }}" alt="{{ $itemStack->name }}">
                                    </div>
                                    <div class="col-6">
                            @endif

                            <label for="image" class="form-label">@lang('item-stack.image')</label>
                            <input class="form-control" type="file" id="image" name="image">

                            @if($itemStack->hasImage())
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="category_id" class="form-label">@lang('item-stack.category')</label>
                            <select class="form-select" id="category_id" aria-label="@lang('item-stack.category')" name="category_id">
                                @foreach($categories as $id => $category)
                                    <option @if($id == $itemStack->category_id) selected @endif value="{{ $id }}">{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="true" id="is_set" name="is_set" @if($itemStack->is_set) checked @endif>
                                <label class="form-check-label" for="is_set">
                                    @lang('item-stack.is-set')
                                </label>
                                <div class="form-text">@lang('item-stack.is-set-description')</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> @lang('item-stack.save')
                    </button>
                </div>
            </form>
        </div>

        <hr>

        <div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
                <h4 class="m-0">@lang('item-stack.items')</h4>
                @if($itemStack->items()->exists())
                    <a href="{{ route('itemStacks.qr', ['itemStack' => $itemStack]) }}" class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark-zip"></i> @lang('item-stack.download-all-qr')
                    </a>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-dark text-uppercase">
                    <th style="width: 3rem">#</th>
                    <th>@lang('item.name')</th>
                    <th style="width: 1%">@lang('item.is-intact')</th>
                    <th class="d-none d-lg-table-cell" style="width: 1%">@lang('general.created-at')</th>
                    <th style="width: 1%">@lang('general.action')</th>
                    </thead>

                    <tbody>
                    <x-item.form :item-stack="$itemStack"></x-item.form>
                    @foreach($itemStack->items as $item)
                        <x-item.form :item="$item" :item-stack="$itemStack"></x-item.form>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if($itemStack->items()->count() <= 0)
                <p class="p-3 text-center text-muted">@lang('item-stack.no-items')</p>
            @endif
        </div>
    </div>
@endsection
