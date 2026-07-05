<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class Faculty
{
    private const API_URL = 'https://api.dinus.ac.id/api/v1/portal/list-fakultas';

    /**
     * Fetch all faculties from the external API (cached for 1 day).
     *
     * @return Collection<int, object{id: string, code: string, name: string}>
     */
    public static function all(): Collection
    {
        return Cache::remember('faculties_all', Carbon::now()->addDay(), function () {
            $response = Http::get(self::API_URL)->json('data', []);

            return collect($response)->map(fn (array $item) => (object) [
                'id' => $item['id'],
                'code' => $item['id'],
                'name' => $item['nama'],
            ]);
        });
    }

    /**
     * Find a faculty by its single-letter code.
     */
    public static function find(?string $code): ?object
    {
        return static::all()->where('id', $code)->first() ?? null;
    }

    /**
     * Filter faculties by a column/value pair.
     *
     * @return Collection<int, object{id: string, code: string, name: string}>
     */
    public static function where(string $column, string $value): Collection
    {
        return static::all()->filter(fn (object $f) => $f->{$column} === $value)->values();
    }

    /**
     * Pluck a single column (or keyed column) from all faculties.
     *
     * @return Collection<int|string, string>
     */
    public static function pluck(string $column, ?string $key = null): Collection
    {
        $items = static::all();

        if ($key === null) {
            return $items->pluck($column);
        }

        return $items->mapWithKeys(fn (object $f) => [$f->{$key} => $f->{$column}]);
    }

    /**
     * Resolve faculty from a NIM string.
     *
     * NIM format: {faculty_code}{YY}{sequence}
     * The first character maps to faculty id/code.
     */
    public static function resolveFromNim(string $nim): ?object
    {
        $code = strtoupper(substr($nim, 0, 1));

        return static::find($code);
    }
}
