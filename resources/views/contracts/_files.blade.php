{{-- Files of a submission or a contract, each with a download button. $files: ContractFile collection --}}
@if ($files->isNotEmpty())
  <div class="fl-files">
    @foreach ($files as $file)
      <a class="fl-file" href="{{ $file->url }}"><i class="bi {{ $file->icon }}"></i><div class="break-anywhere"><strong>{{ $file->name }}</strong><small>{{ $file->size_label }}</small></div><span class="btn btn-ghost btn-sm"><i class="bi bi-download"></i><span class="fl-file__dl">Download</span></span></a>
    @endforeach
  </div>
@endif
