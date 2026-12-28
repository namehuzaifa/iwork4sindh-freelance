<?php

namespace App\Support;

use App\Services\ImageStore;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Checks what an admin entered for a group of fields of config/site.php and turns it into the values to save. */
class SiteForm
{
    private const MAX_QUESTIONS = 40;

    public function __construct(private Site $site, private ImageStore $images) {}

    /**
     * @param  array<string, array>  $fields  key => [type, label, default, options]
     * @return array<string, mixed> key => value
     */
    public function read(Request $request, array $fields): array
    {
        $this->prepare($request, $fields);
        $rules = $names = [];
        foreach ($fields as $key => [$type, $label]) {
            $rules += $this->rules($key, $type, $fields[$key][3] ?? []);
            $names += $type === 'faq' ? ["{$key}.*.q" => 'question', "{$key}.*.a" => 'answer'] : [$key => "“{$label}”"];
        }
        $request->validate($rules, [
            '*.regex' => 'This does not look right. Please check it.',
            '*.required' => 'Please fill in this field.',
            '*.url' => 'Please enter a full address that starts with https://',
            '*.*.q.required' => 'Please write the question.',
            '*.*.a.required' => 'Please write the answer.',
        ], $names);

        return array_filter(collect($fields)->map(fn ($field, $key) => $this->value($request, $key, $field))->all(), fn ($value) => $value !== $this);
    }

    /** Deletes uploaded pictures that these values replace. Call it after the values were saved. */
    public function deleteReplaced(array $before, array $after): void
    {
        foreach ($before as $key => $path) {
            if ($path && array_key_exists($key, $after) && $after[$key] !== $path) {
                $this->images->delete($path);
            }
        }
    }

    /** The text the editor starts with: what was saved, or the text that came with the site. */
    public function richText(string $key, array $options): string
    {
        return (string) ($this->site->get($key) ?: $this->builtIn($options));
    }

    private function builtIn(array $options): ?string
    {
        return isset($options['view']) ? RichText::clean(view($options['view'])->render()) : null;
    }

    /** What people type in other ways than the site needs it. */
    private function prepare(Request $request, array $fields): void
    {
        foreach ($fields as $key => $field) {
            [$type, $options] = [$field[0], $field[3] ?? []];
            $value = $request->input($key);
            if ($type === 'rich') {
                RichText::prepare($request, [$key]);
            } elseif ($type === 'faq') {
                // Empty rows go. The others keep their number, so a mistake is shown at the right one
                $request->merge([$key => array_filter(is_array($value) ? $value : [], fn ($row) => is_array($row) && (filled($row['q'] ?? '') || RichText::clean(is_string($row['a'] ?? null) ? $row['a'] : null)))]);
                RichText::prepare($request, ["{$key}.*.a"]);
            } elseif (is_string($value)) {
                $value = trim(str_replace("\r\n", "\n", $value));
                if ($type === 'url' && $value !== '' && ! preg_match('#^[a-z][a-z0-9+.-]*:#i', $value)) {
                    $value = 'https://'.ltrim($value, '/');
                }
                if (($options['code'] ?? null) && preg_match('/\b'.$options['code'].'\s*=\s*["\']([^"\']+)["\']/i', $value, $found)) {
                    $value = $found[1]; // the whole tag was pasted
                }
                $request->merge([$key => $value === '' ? null : ($type === 'color' ? strtoupper($value) : $value)]);
            }
        }
    }

    private function rules(string $key, string $type, array $options): array
    {
        $first = ! empty($options['required']) ? 'required' : 'nullable';
        $max = 'max:'.($options['max'] ?? 255);

        return match ($type) {
            'toggle' => [$key => ['required', 'boolean']],
            'number' => [$key => ['required', empty($options['step']) ? 'integer' : 'numeric', 'min:'.$options['min'], 'max:'.$options['max']]],
            'email' => [$key => [$first, 'email', $max]],
            'url' => [$key => [$first, 'url:http,https', $max]],
            'tel' => [$key => [$first, 'regex:/^[0-9+() -]{5,30}$/']],
            'color' => [$key => ['required', 'regex:/^#[0-9A-F]{6}$/', function (string $attribute, mixed $value, Closure $fail) {
                if (preg_match('/^#[0-9A-F]{6}$/', (string) $value) && Theme::contrastWithWhite($value) < 3) {
                    $fail('This colour is too light: white text on it cannot be read. Please choose a darker one.');
                }
            }]],
            'select' => [$key => ['required', Rule::in(array_map('strval', array_keys($options['choices'])))]],
            'font' => [$key => [isset($options['empty']) ? 'nullable' : 'required', Rule::in(array_keys(config('site.fonts')))]],
            'image' => [$key => ['nullable', ...ImageStore::RULES], "remove_{$key}" => ['nullable', 'boolean']],
            'faq' => [$key => ['array', 'max:'.self::MAX_QUESTIONS], "{$key}.*.q" => ['required', 'string', 'max:200'], "{$key}.*.a" => ['required', 'string', 'max:3000']],
            'rich' => [$key => [$first, 'string', $max]],
            default => [$key => [$first, 'string', $max, ...match (true) {
                isset($options['pattern']) => ['regex:'.$options['pattern']],
                isset($options['code']) => ['regex:/^[\w.=-]+$/'],
                ! empty($options['link']) => ['regex:#^(/(?!/)|https?://)\S*$#i'],
                default => [],
            }]],
        };
    }

    /** The original questions are plain text; the editor sends them back as HTML. That is not a change. */
    private function questions(array $rows, array $default): array
    {
        return $rows === array_map(fn ($row) => ['q' => $row['q'], 'a' => RichText::clean($row['a'])], $default) ? $default : $rows;
    }

    /** The value to save. A picture that was neither sent nor removed stays as it is: then $this, which read() leaves out. */
    private function value(Request $request, string $key, array $field): mixed
    {
        [$type, $default, $options] = [$field[0], $field[2], $field[3] ?? []];
        $value = $request->input($key);

        return match ($type) {
            'toggle' => $request->boolean($key),
            'number' => (float) $value == (int) $value ? (int) $value : (float) $value,
            'image' => match (true) {
                $request->hasFile($key) => $this->images->put($request->file($key), 'site', $options['width'], $key, null, $options['format'] ?? 'webp'),
                $request->boolean("remove_{$key}") => '',
                default => $this,
            },
            'faq' => $this->questions(array_map(fn ($row) => ['q' => trim($row['q']), 'a' => $row['a']], array_values($value)), $default),
            'rich' => (string) $value === (string) ($this->builtIn($options) ?? RichText::clean($default)) ? $default : (string) $value,
            default => (string) $value,
        };
    }
}
