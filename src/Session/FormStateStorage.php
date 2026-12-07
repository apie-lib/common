<?php
namespace Apie\Common\Session;

use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Remembers the filled in values and validation errors of a form that failed to submit. This is stored per form
 * (identified by the uri of the form), so errors of one form do not show up in another form.
 *
 * The amount of remembered forms is limited, the least recently stored form is forgotten first.
 */
final class FormStateStorage
{
    public const SESSION_KEY = '_form_states';

    public const DEFAULT_MAX_ENTRIES = 10;

    private readonly int $maxEntries;

    public function __construct(int $maxEntries = self::DEFAULT_MAX_ENTRIES)
    {
        $this->maxEntries = max(1, $maxEntries);
    }

    /**
     * Creates a key for a form based on the path and query string of the form uri.
     */
    public static function createFormKey(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $query = parse_url($uri, PHP_URL_QUERY);

        return $query ? $path . '?' . $query : $path;
    }

    /**
     * @param array<string|int, mixed> $filledIn
     * @param array<string|int, mixed> $validationErrors
     */
    public function store(SessionInterface $session, string $formKey, array $filledIn, array $validationErrors): void
    {
        $states = $this->getStates($session);
        // removing first makes sure an updated form is seen as the most recent one.
        unset($states[$formKey]);
        $states[$formKey] = [
            'filled_in' => $filledIn,
            'validation_errors' => $validationErrors,
        ];
        $session->set(self::SESSION_KEY, array_slice($states, -$this->maxEntries, null, true));
    }

    /**
     * @return array{filled_in: array<string|int, mixed>, validation_errors: array<string|int, mixed>}
     */
    public function load(SessionInterface $session, string $formKey): array
    {
        $state = $this->getStates($session)[$formKey] ?? [];

        return [
            'filled_in' => $state['filled_in'] ?? [],
            'validation_errors' => $state['validation_errors'] ?? [],
        ];
    }

    public function has(SessionInterface $session, string $formKey): bool
    {
        return isset($this->getStates($session)[$formKey]);
    }

    public function forget(SessionInterface $session, string $formKey): void
    {
        $states = $this->getStates($session);
        if (isset($states[$formKey])) {
            unset($states[$formKey]);
            $session->set(self::SESSION_KEY, $states);
        }
    }

    /**
     * @return array<string, array{filled_in?: array<string|int, mixed>, validation_errors?: array<string|int, mixed>}>
     */
    private function getStates(SessionInterface $session): array
    {
        $states = $session->get(self::SESSION_KEY, []);

        return is_array($states) ? $states : [];
    }
}
