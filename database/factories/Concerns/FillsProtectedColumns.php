<?php

namespace Database\Factories\Concerns;

use Illuminate\Database\Eloquent\Model;

trait FillsProtectedColumns
{
    /**
     * Isi kolom yang sengaja tidak fillable (`role`, `status`, `nim`,
     * `published_at`, `hidden_*`, `verified_*`) tanpa melemahkan proteksi
     * mass assignment di kode aplikasi. Dipakai HANYA oleh factory.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function withProtected(array $attributes): static
    {
        return $this->afterMaking(function (Model $model) use ($attributes): void {
            $model->forceFill($attributes);
        });
    }
}
