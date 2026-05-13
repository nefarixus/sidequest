@extends('admin.layouts.app')

@section('content')
<div class="container">
    <h1>Управление базой данных</h1>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    Статистика базы данных
                </div>
                <div class="card-body">
                    <div id="databaseStats">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Загрузка...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    Проверка индексов
                </div>
                <div class="card-body">
                    <div id="indexesCheck">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Загрузка...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    Проверка связей
                </div>
                <div class="card-body">
                    <div id="relationshipsCheck">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Загрузка...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    Проверка целостности
                </div>
                <div class="card-body">
                    <div id="orphanedCheck">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Загрузка...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Загрузка статистики при загрузке страницы
window.addEventListener('DOMContentLoaded', function() {
    loadDatabaseStats();
    loadIndexesCheck();
    loadRelationshipsCheck();
    loadOrphanedCheck();
});

function loadDatabaseStats() {
    fetch('{{ route("admin.database.stats") }}')
        .then(response => response.json())
        .then(data => {
            const html = `
                <table class="table table-striped">
                    <tbody>
                        <tr><td>Всего продуктов:</td><td>${data.stats.total_products}</td></tr>
                        <tr><td>Всего фильтров:</td><td>${data.stats.total_filters}</td></tr>
                        <tr><td>Всего категорий:</td><td>${data.stats.total_categories}</td></tr>
                        <tr><td>Продуктов с фильтрами:</td><td>${data.stats.products_with_filters}</td></tr>
                        <tr><td>Продуктов со скриншотами:</td><td>${data.stats.products_with_screenshots}</td></tr>
                    </tbody>
                </table>
            `;
            document.getElementById('databaseStats').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('databaseStats').innerHTML = '<div class="alert alert-danger">Ошибка загрузки статистики</div>';
        });
}

function loadIndexesCheck() {
    fetch('{{ route("admin.database.checkIndexes") }}')
        .then(response => response.json())
        .then(data => {
            let html = '<table class="table table-striped"><thead><tr><th>Таблица</th><th>Индекс</th><th>Тип</th></tr></thead><tbody>';
            data.indexes.forEach(index => {
                html += `<tr><td>${index.tablename}</td><td>${index.indexname}</td><td>${index.indexdef}</td></tr>`;
            });
            html += '</tbody></table>';
            document.getElementById('indexesCheck').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('indexesCheck').innerHTML = '<div class="alert alert-danger">Ошибка загрузки индексов</div>';
        });
}

function loadRelationshipsCheck() {
    fetch('{{ route("admin.database.checkRelationships") }}')
        .then(response => response.json())
        .then(data => {
            let html = '<table class="table table-striped"><thead><tr><th>Продукт</th><th>Фильтров</th><th>Скриншотов</th></tr></thead><tbody>';
            data.relationships.forEach(rel => {
                html += `<tr><td>${rel.product_name}</td><td>${rel.filter_count}</td><td>${rel.screenshot_count}</td></tr>`;
            });
            html += '</tbody></table>';
            document.getElementById('relationshipsCheck').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('relationshipsCheck').innerHTML = '<div class="alert alert-danger">Ошибка загрузки связей</div>';
        });
}

function loadOrphanedCheck() {
    fetch('{{ route("admin.database.checkOrphaned") }}')
        .then(response => response.json())
        .then(data => {
            const html = `
                <div class="alert alert-${data.orphaned_filters > 0 || data.orphaned_screenshots > 0 ? 'warning' : 'success'}">
                    <h4 class="alert-heading">Целостность данных</h4>
                    <p>Сиротских фильтров: ${data.orphaned_filters}</p>
                    <p>Сиротских скриншотов: ${data.orphaned_screenshots}</p>
                </div>
            `;
            document.getElementById('orphanedCheck').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('orphanedCheck').innerHTML = '<div class="alert alert-danger">Ошибка проверки целостности</div>';
        });
}
</script>
@endsection