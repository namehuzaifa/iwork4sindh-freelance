<?php

namespace App\Support;

use App\Models\ProjectAttachment;
use App\Rules\SafeFile;
use Illuminate\Contracts\Validation\Validator;

/** What people may upload: a few files of the accepted types, checked inside (SafeFile), and a limit for all of them together. */
class FileRules
{
    /** One file. $types and $mb: for a form that accepts less than the usual. */
    public static function file(array $types = ProjectAttachment::EXTENSIONS, ?int $mb = null): array
    {
        return ['bail', 'file', 'extensions:'.implode(',', $types), 'max:'.($mb ?? config('marketplace.limits.files_mb')) * 1024, new SafeFile];
    }

    public static function rules(): array
    {
        $limits = config('marketplace.limits');

        return [
            'files' => ['nullable', 'array', "max:{$limits['files']}"],
            'files.*' => self::file(),
        ];
    }

    public static function messages(): array
    {
        $limits = config('marketplace.limits');

        return [
            'files.max' => "You can attach up to {$limits['files']} files.",
            'files.*.extensions' => 'One of the files has a type we do not accept. Use PDF, Word, Excel, PowerPoint, text, image or ZIP files.',
            'files.*.max' => "A file can be up to {$limits['files_mb']} MB.",
            'files.*.uploaded' => 'A file could not be uploaded. It may be too large.',
        ];
    }

    /** $kept: files that are already saved and stay. */
    public static function check(Validator $validator, array $new, int $kept = 0): void
    {
        $limits = config('marketplace.limits');
        $new = array_filter($new, 'is_object');

        if ($kept + count($new) > $limits['files']) {
            $validator->errors()->add('files', "You can attach up to {$limits['files']} files.");
        }
        if (array_sum(array_map(fn ($file) => $file->getSize(), $new)) > $limits['files_mb'] * 1024 * 1024) {
            $validator->errors()->add('files', "The files are too large. Together they can be up to {$limits['files_mb']} MB.");
        }
    }
}
