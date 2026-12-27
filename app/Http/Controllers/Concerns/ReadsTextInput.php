<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait ReadsTextInput
{
    /**
     * Ambil nilai query sebagai teks. Nilai berbentuk array (mis. ?q[]=x)
     * diabaikan agar tidak memicu error 500.
     */
    protected function textInput(Request $request, string $key): ?string
    {
        $value = $request->input($key);

        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
