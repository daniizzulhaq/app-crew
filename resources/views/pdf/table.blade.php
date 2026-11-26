@extends('pdf.layout')

@section('title', __($title))
@section('subtitle', $subtitle ?? '')

@section('content')
    <table class="grid">
        <thead><tr><th class="center" width="18">#</th>@foreach ($headings as $h)<th>{{ __($h) }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($rows as $i => $row)
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                @foreach ($row as $cell)
                    <td class="{{ is_float($cell) || is_int($cell) ? 'right' : '' }}">{{ is_float($cell) ? number_format($cell, 2) : $cell }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($headings) + 1 }}" class="center muted">{{ __('Tidak ada data.') }}</td></tr>
        @endforelse
        @foreach ($footer ?? [] as $f)
            <tr class="total">
                <td></td>
                @foreach ($f as $cell)<td class="{{ is_numeric($cell) ? 'right' : '' }}">{{ is_numeric($cell) ? number_format((float) $cell, 2) : $cell }}</td>@endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
