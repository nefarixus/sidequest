@extends('admin.layouts.app')

@section('content')
<div class="container">
    <h1>Создать фильтр</h1>
    
    <form action="{{ route('admin.filters.store') }}" method="POST">
        @csrf
        
        <div class="form-group">
            <label for="name">Название</label>
            <input type="text" name="name" id="name" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="description">Описание</label>
            <textarea name="description" id="description" class="form-control" rows="3"></textarea>
        </div>
        
        <button type="submit" class="btn btn-primary mt-3">Создать</button>
    </form>
</div>
@endsection