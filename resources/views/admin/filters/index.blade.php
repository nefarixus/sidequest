@extends('admin.layouts.app')

@section('content')
<div class="container">
    <h1>Управление фильтрами</h1>
    
    <a href="{{ route('admin.filters.create') }}" class="btn btn-primary mb-3">Создать фильтр</a>
    
    @if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
    @endif
    
    <table class="table table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Название</th>
                <th>Slug</th>
                <th>Описание</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @foreach($filters as $filter)
            <tr>
                <td>{{ $filter->id }}</td>
                <td>{{ $filter->name }}</td>
                <td>{{ $filter->slug }}</td>
                <td>{{ Str::limit($filter->description ?? '', 50) }}</td>
                <td>
                    <a href="{{ route('admin.filters.edit', $filter->id) }}" class="btn btn-sm btn-info">Редактировать</a>
                    <form action="{{ route('admin.filters.destroy', $filter->id) }}" method="POST" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Вы уверены?')">Удалить</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection