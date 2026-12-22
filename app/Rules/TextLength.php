<?php

namespace App\Rules;

use App\Support\RichText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The length a reader sees of text from the editor, without its formatting. Use it after RichText::prepare(),
 * in place of min: and max:. The saved HTML may be a few times longer than the words, but not without limit.
 */
class TextLength implements ValidationRule
{
    public function __construct(private int $min = 0, private int $max = 5000, private ?string $tooShort = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Please write some text.');

            return;
        }
        $length = RichText::length($value);
        if ($length < $this->min) {
            $fail($this->tooShort ?? "Please write at least {$this->min} characters.");
        } elseif ($length > $this->max) {
            $fail('This can be up to '.number_format($this->max).' characters. You wrote '.number_format($length).'.');
        } elseif (strlen($value) > $this->max * 4 + 2000) {
            $fail('This text has too much formatting. Please simplify it.');
        }
    }
}
