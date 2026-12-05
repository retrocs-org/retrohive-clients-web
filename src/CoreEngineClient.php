<?php
declare(strict_types=1);

/**
 * The web application's only connection to the data.
 *
 * Every other file in this application - every controller, every template -
 * is forbidden from calling one(), all(), q(), insert_row() or any other
 * database function, because none of those functions exist here. This class
 * is the single place an HTTP request leaves this process. It is the PHP
 * equivalent of `APIClient` in the iOS app: same bearer token scheme,
 * same JSON envelope, same server underneath.
 *
 * That is not a coincidence to be tidied away later - it is the point. The
 * web application is a fourth client of the core engine, alongside iOS,
 * Android and anything else that gets built. It happens to render HTML
 * instead of SwiftUI views, and it happens to run in the same process as the
 * engine today for convenience, but it could be pointed at a copy of the
 * engine running on a different machine with a one-line config change, and
 * nothing else here would need to know.
 */
final class CoreEngineClient
{
    private string $baseUrl;
    private ?string $token;

    public function __construct(string $baseUrl, ?string $token)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->token   = $token;
    }

    /** A client carrying this session's own token, once somebody has signed in. */
    public static function forSession(): self
    {
        return new self(
            (string) (getenv('CORE_ENGINE_URL') ?: 'http://127.0.0.1/api/v1'),
            $_SESSION['api_token'] ?? null
        );
    }

    /** @return array{0: array, 1: int} the decoded body, and the HTTP status. */
    public function get(string $path, array $query = []): array
    {
        return $this->request('GET', $path, $query);
    }

    public function post(string $path, array $body = [], ?string $idempotencyKey = null): array
    {
        return $this->request('POST', $path, [], $body, $idempotencyKey);
    }

    public function patch(string $path, array $body = []): array
    {
        return $this->request('PATCH', $path, [], $body);
    }

    public function put(string $path, array $body = []): array
    {
        return $this->request('PUT', $path, [], $body);
    }

    public function delete(string $path): array
    {
        return $this->request('DELETE', $path);
    }

    /**
     * Uploads a file the way the mobile clients do: multipart, not JSON. curl's
     * CURLFile is what makes that a real multipart body rather than a base64
     * string pretending to be one.
     */
    /**
     * @param array<string, string> $fields Anything to send beside the file.
     *
     *        The engine reads a picture's caption from the form rather than from
     *        the query string - one `image_captions[]` per file, in the order the
     *        browser sent them - so a caption has to travel here rather than in
     *        the path like the kind and the provenance do.
     */
    public function upload(string $path, string $field, string $tmpPath, string $filename,
                           array $fields = []): array
    {
        return $this->send($this->baseUrl . $path, 'POST', 60, $this->headers(false),
            $fields + [$field => new \CURLFile($tmpPath, null, $filename)]);
    }

    private function request(string $method, string $path, array $query = [], ?array $body = null, ?string $idempotencyKey = null): array
    {
        $url = $this->baseUrl . $path;
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        $headers = $this->headers($body !== null);
        if ($idempotencyKey !== null) {
            $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
        }
        return $this->send($url, $method, 15, $headers,
            $body === null ? null : json_encode($body));
    }

    private function send(string $url, string $method, int $timeout, array $headers,
                          string|array|false|null $payload): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
        ]);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        if ($raw === false) {
            // The engine is unreachable, not that it refused the request - a
            // controller needs to tell those two apart to show the right
            // message, so this is not folded into a 500-shaped response.
            throw new CoreEngineUnreachable($error);
        }

        $decoded = json_decode($raw, true);

        // A 5xx means the engine itself is broken, which in practice almost
        // always means its database is not answering.
        //
        // Thrown rather than returned, and that is a deliberate change. Every
        // controller handled this the same way: flash an error and render the
        // page anyway - so a database outage produced a fully drawn interface,
        // menus and library switcher and all, with one red line at the top. The
        // menus are themselves built from API calls, so each one either failed
        // silently or drew empty, and the result looked like a catalogue that
        // had lost its contents rather than a server that could not be asked.
        // Forty-three call sites cannot each be trusted to get that right; one
        // throw caught in one place can.
        //
        // 4xx is left exactly as it was. A 404 or a 403 is an answer, and the
        // page that asked knows what to do with it.
        if ($status >= 500) {
            throw new CoreEngineUnavailable(
                // Kept for the log, never for the page. An engine crash message
                // can carry a DSN, a host name or a query, and none of that
                // belongs in front of whoever happened to be browsing.
                (string) ($decoded['error']['message'] ?? ('HTTP ' . $status)),
                $status
            );
        }

        // A credential the engine has rejected outright.
        //
        // `token_invalid` is the engine saying this token is revoked, expired,
        // or belongs to a closed account - not "you are not signed in", which is
        // the other 401 and is what a signed-out visitor gets. Only the first
        // ends the session, so a request made before signing in cannot log
        // somebody out of a session they were about to start.
        //
        // Thrown centrally, for the reason above the 5xx branch: seventeen
        // controllers checked for a 401 and the rest did not, so whether a
        // revoked token signed somebody out or left them on a page of error
        // messages depended on which screen they happened to be looking at.
        if ($status === 401 && ($decoded['error']['code'] ?? '') === 'token_invalid') {
            throw new CoreEngineSignedOut(
                (string) ($decoded['error']['message'] ?? 'That session has ended.')
            );
        }

        return [$decoded ?? [], $status];
    }

    private function headers(bool $json): array
    {
        $h = [];
        if ($this->token !== null) {
            $h[] = 'Authorization: Bearer ' . $this->token;
        }
        if ($json) {
            $h[] = 'Content-Type: application/json';
        }
        return $h;
    }
}

/** The engine did not answer at all - a different problem from a 4xx or 5xx. */
final class CoreEngineUnreachable extends \RuntimeException
{
}

/**
 * The engine answered, and what it said was that it is broken.
 *
 * Separate from CoreEngineUnreachable because the two are genuinely different
 * faults - one is "nothing is listening", the other is "something is listening
 * and its database is not" - and an operator reading the log wants to know
 * which. Both end at the same page, because to the person looking at it there
 * is no useful difference.
 */
final class CoreEngineUnavailable extends \RuntimeException
{
}

/**
 * The credential this session holds has been rejected by the engine.
 *
 * Revoked from App access, expired, or belonging to an account since closed. Not
 * "not signed in" - that is the other 401, and treating the two alike would sign
 * somebody out of a session they had not started yet.
 *
 * Its own class rather than a status code passed around, because the only
 * sensible response is the same everywhere: end the session and ask them to sign
 * in. A controller that has to decide that for itself is a controller that can
 * forget.
 */
final class CoreEngineSignedOut extends \RuntimeException
{
}
