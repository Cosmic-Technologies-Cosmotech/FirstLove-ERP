@props(['selected' => null, 'bacentaId' => null])
<select id="bacenta_leader_id" name="bacenta_leader_id" data-member-search="{{ route('member.search', array_filter(['bacenta_id' => $bacentaId])) }}">
    <option value="">No leader assigned</option>
    @if($selected)<option value="{{ $selected->id }}" selected>{{ $selected->first_name }} {{ $selected->last_name }} (#{{ $selected->id }})</option>@endif
</select>
<noscript><p>Enable JavaScript to search for a member.</p></noscript>
