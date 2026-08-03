@extends('layouts.app')

@section('title', 'Контроль выполнения процессов')

@section('content')
    <h1>Контроль выполнения процессов</h1>

    <table>
        <thead>
        <tr>
            <th>Дата процесса</th>
            <th>Время запуска</th>
            <th>Время выполнения</th>
            <th>Идентификатор процесса</th>
            <th>Статус процесса</th>
            <th>Имя файла</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($processes as $process)
            <tr @class(['process-failed' => $process->hasFailed()])>
                <td>{{ $process->startedAt->format('d.m.Y') }}</td>
                <td>{{ $process->startedAt->format('H:i:s') }}</td>
                <td>
                    @if ($process->execTime === null)
                        <span class="muted">—</span>
                    @else
                        {{ number_format($process->execTime, 3, '.', '') }} с
                    @endif
                </td>
                <td>{{ $process->pid }}</td>
                <td>{{ $process->statusName }}</td>
                <td>
                    @if ($process->isDownloadable())
                        <a href="{{ route('processes.download', $process->id) }}">{{ $process->fileName() }}</a>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td class="empty" colspan="6">Процессы ещё не запускались.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    {{ $processes->links('pagination.default') }}
@endsection
