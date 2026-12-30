A change was deployed and failed its browser test. Find the cause and fix it.

The report sits between the markers <{{ $delimiter }}> and </{{ $delimiter }}>.

<{{ $delimiter }}>
Change: {!! $title !!}
What happened: {!! $summary !!}

@foreach ($steps as $step)
- [{!! $step['status'] !!}] {!! $step['title'] !!}: {!! $step['detail'] !!}
@endforeach

Files the change touched:
@foreach ($files as $file)
- {!! $file !!}
@endforeach
</{{ $delimiter }}>
