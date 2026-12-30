The application is tested at: {!! $project->app_url !!}

## Files in the repository

{!! implode("\n", $paths) !!}

## Contents of the most relevant files

@foreach ($files as $path => $content)
--- {!! $path !!}
{!! $content !!}

@endforeach
Write the tester's notes now.
