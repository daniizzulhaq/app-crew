{{-- Tabel laporan generik. Butuh: $headings, $rows, $numericFrom (index kolom angka pertama) --}}
<div class="card">
    <div class="table-responsive">
        <table class="table table-sm table-hover">
            <thead><tr>@foreach ($headings as $i => $h)<th class="{{ $i >= $numericFrom ? 'text-end' : '' }}">{{ __($h) }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $i => $cell)
                        <td class="{{ $i >= $numericFrom ? 'text-end' : '' }}">{{ is_float($cell) || (is_numeric($cell) && $i >= $numericFrom) ? number_format((float) $cell, 2) : $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headings) }}"><div class="empty-state">{{ __('Tidak ada data pada filter ini.') }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
