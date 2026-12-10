@props(['users', 'events'])
<form class="card grid gap-2 sm:grid-cols-5">
    <select name="user_id" class="input" aria-label="Staff member"><option value="">All staff</option>@foreach ($users as $user)<option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>@endforeach</select>
    <select name="event" class="input" aria-label="Event"><option value="">All events</option>@foreach ($events as $event)<option @selected(request('event') === $event)>{{ $event }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="input" aria-label="From">
    <input type="date" name="to" value="{{ request('to') }}" class="input" aria-label="To">
    <button class="btn btn-secondary">Filter</button>
</form>
