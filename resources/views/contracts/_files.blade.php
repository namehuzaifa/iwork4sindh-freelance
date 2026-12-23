{{-- Files of a submission, a report or a contract, each to view or download. $files: a collection of files --}}
@if ($files->isNotEmpty())
  <div class="fl-files">
    @foreach ($files as $file)
      <x-file-card :file="$file" />
    @endforeach
  </div>
@endif
