@if (session('status'))
    <p role="status" class="rounded-lg border border-green-200 bg-green-50 px-4 py-2 text-sm text-green-800">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <ul role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">
        @foreach ($errors->all() as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
