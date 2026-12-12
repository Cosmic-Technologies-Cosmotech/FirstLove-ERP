@props(['selected' => null, 'bacentaId' => null, 'ministryId' => null, 'name' => 'bacenta_leader_id'])
<select id="{{ $name }}" name="{{ $name }}" data-member-search="{{ route('member.search', array_filter(['bacenta_id' => $bacentaId, 'ministry_id' => $ministryId])) }}">
    <option value="">No leader assigned</option>
    @if($selected)<option value="{{ $selected->id }}" selected>{{ $selected->first_name }} {{ $selected->last_name }} (#{{ $selected->id }})</option>@endif
</select>
<noscript><p>Enable JavaScript to search for a member.</p></noscript>
