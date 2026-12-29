## The application

Start at: {!! $project->app_url !!}

@if ($project->instructions)
The owner of the application gave these instructions:

{!! $project->instructions !!}
@endif

@if ($credentials->isNotEmpty())
## Accounts you can sign in with

Each account has two secrets. To type one into a field, pass the secret NAME exactly as written as the text to type; the browser swaps in the real value. You will never see the values and must not try to read them.

@foreach ($credentials as $credential)
- "{!! $credential->name !!}": username secret `{!! $credential->secretPrefix() !!}_USERNAME`, password secret `{!! $credential->secretPrefix() !!}_PASSWORD`@if ($credential->notes). {!! $credential->notes !!}@endif

@endforeach
@else
No accounts were provided. Test only what is reachable without signing in.
@endif
