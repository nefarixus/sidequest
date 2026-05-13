@extends('admin.layouts.app')

@section('content')
<div class="container">
    <h1>Редактировать фильтр</h1>
    
    <form action="{{ route('admin.filters.update', $filter->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="form-group">
            <label for="name">Название</label>
            <input type="text" name="name" id="name" class="form-control" value="{{ $filter->name }}" required>
        </div>
        
        <div class="form-group">
            <label for="description">Описание</label>
            <textarea name="description" id="description" class="form-control" rows="3">{{ $filter->description }}</textarea>
        </div>
        
        <button type="submit" class="btn btn-primary mt-3">Обновить</button>
    </form>
</div>
@endsection