<?php

namespace App\Models;

use App\Support\SiteContent\SiteContentSchema;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Conteúdo público editável no painel.
 *
 * O valor é guardado como texto; o tipo vem do registo em
 * {@see SiteContentSchema}. Chaves em falta ou vazias usam o fallback.
 */
#[Fillable(['key', 'value', 'edited_by'])]
class SiteContent extends Model
{
    public const CACHE_KEY = 'site-content.values';

    private const REQUEST_ATTRIBUTE = 'laudi.site-content.values';

    protected static function booted(): void
    {
        static::saved(fn () => self::flushCache());
        static::deleted(fn () => self::flushCache());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);

        if (app()->bound('request')) {
            request()->attributes->remove(self::REQUEST_ATTRIBUTE);
        }
    }

    /**
     * Valor efectivo de uma chave, com fallback do registo.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return self::values()[$key] ?? $default;
    }

    /**
     * Todos os valores efectivos, já tipados e com fallback.
     *
     * @return array<string, mixed>
     */
    public static function values(): array
    {
        $request = app()->bound('request') ? request() : null;

        if ($request?->attributes->has(self::REQUEST_ATTRIBUTE)) {
            /** @var array<string, mixed> $memo */
            $memo = $request->attributes->get(self::REQUEST_ATTRIBUTE);

            return $memo;
        }

        $fingerprint = hash('xxh128', serialize(SiteContentSchema::definitions()));
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint) {
            $values = $cached['values'];
        } else {
            $stored = self::query()->pluck('value', 'key')->all();
            $values = [];

            foreach (SiteContentSchema::definitions() as $key => $definition) {
                $values[$key] = self::resolveValue(
                    $definition,
                    $stored[$key] ?? null,
                    array_key_exists($key, $stored),
                );
            }

            Cache::forever(self::CACHE_KEY, [
                'fingerprint' => $fingerprint,
                'values' => $values,
            ]);
        }

        $request?->attributes->set(self::REQUEST_ATTRIBUTE, $values);

        return $values;
    }

    /**
     * Valores no formato dos campos do painel.
     *
     * @return array<string, mixed>
     */
    public static function formValues(): array
    {
        $values = [];

        foreach (self::values() as $key => $value) {
            $values[SiteContentSchema::fieldName($key)] = $value;
        }

        return $values;
    }

    /**
     * Grava uma chave. Valores vazios ou iguais ao fallback apagam o override,
     * para que futuras alterações ao código continuem a chegar ao site.
     */
    public static function put(string $key, mixed $value, ?User $editor = null): ?self
    {
        $definition = SiteContentSchema::definition($key);

        if ($definition === null) {
            throw new InvalidArgumentException("Chave de SiteContent desconhecida: {$key}");
        }

        $existing = self::query()->where('key', $key)->first();

        if (self::matchesDefault($definition, $value)) {
            $existing?->delete();

            return null;
        }

        return self::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => self::encode($key, $value),
                'edited_by' => $editor?->getKey(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function putMany(array $values, ?User $editor = null): void
    {
        DB::transaction(function () use ($values, $editor): void {
            foreach ($values as $key => $value) {
                self::put($key, $value, $editor);
            }
        });

        self::flushCache();
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private static function matchesDefault(array $definition, mixed $value): bool
    {
        // Um campo vazio remove sempre o override, mesmo quando o fallback
        // não é nulo: o código continua a ser a fonte de verdade.
        if ($value === null) {
            return true;
        }

        if (is_string($value) && trim($value) === '') {
            return true;
        }

        if (is_array($value) && $value === []) {
            return true;
        }

        $default = $definition['default'];

        if ($definition['type'] === 'boolean') {
            return (bool) $value === (bool) $default;
        }

        if (is_array($value) || is_array($default)) {
            return $value === $default;
        }

        return (string) $value === (string) $default;
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private static function resolveValue(array $definition, ?string $raw, bool $stored): mixed
    {
        $default = $definition['default'];

        if (! $stored) {
            return $default;
        }

        if ($definition['type'] === 'boolean') {
            return $raw === null ? $default : filter_var($raw, FILTER_VALIDATE_BOOL);
        }

        if ($raw === null || trim($raw) === '') {
            return $default;
        }

        if ($definition['type'] === 'json') {
            $decoded = json_decode($raw, true);

            if (! is_array($decoded)) {
                return $default;
            }

            if ($decoded === [] && $default !== []) {
                return $default;
            }

            return $decoded;
        }

        return $raw;
    }

    private static function encode(string $key, mixed $value): ?string
    {
        $definition = SiteContentSchema::definition($key);
        $type = $definition['type'];

        if ($type === 'boolean') {
            return $value ? '1' : '0';
        }

        if ($type === 'json') {
            if (! is_array($value) || $value === []) {
                return null;
            }

            return json_encode(
                $value,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            );
        }

        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        return (string) $value;
    }
}
