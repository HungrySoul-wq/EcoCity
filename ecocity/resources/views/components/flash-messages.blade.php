@if(session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

@if(session('warning'))
    <div class="alert alert-warning" role="status">{{ session('warning') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Проверьте корректность данных:</strong>
        <ul style="margin:6px 0 0 18px; padding:0;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
