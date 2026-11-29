<?php
declare(strict_types=1);

namespace Icars\AI;

/** cURL transport: strict TLS verification, no redirects (the key is never forwarded elsewhere), capped response size. */
final class CurlHttpClient implements HttpClientInterface
{
    public function __construct(private string $caBundle = '', private int $maxResponseBytes = 2_000_000)
    {
    }

    public function send(HttpRequest $r): HttpResponse
    {
        if (!extension_loaded('curl')) {
            throw new AIException(AIException::CONFIG, 'The PHP cURL extension is not enabled. Enable extension=curl in php.ini and restart Apache.');
        }

        $headers  = [];
        $body     = '';
        $tooLarge = false;
        $max      = $this->maxResponseBytes;
        $flat     = [];
        foreach ($r->headers as $name => $value) {
            $flat[] = $name . ': ' . $value;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL               => $r->url,
            CURLOPT_POST              => true,
            CURLOPT_POSTFIELDS        => $r->body,
            CURLOPT_HTTPHEADER        => $flat,
            CURLOPT_CONNECTTIMEOUT_MS => (int)($r->connectTimeout * 1000),
            CURLOPT_TIMEOUT_MS        => max(1000, (int)($r->timeout * 1000)),
            CURLOPT_FOLLOWLOCATION    => false,
            CURLOPT_PROTOCOLS         => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER    => true,
            CURLOPT_SSL_VERIFYHOST    => 2,
            CURLOPT_ENCODING          => '',
            CURLOPT_NOSIGNAL          => true,
            CURLOPT_HEADERFUNCTION    => static function ($ch, string $line) use (&$headers): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION     => static function ($ch, string $chunk) use (&$body, &$tooLarge, $max): int {
                if (strlen($body) + strlen($chunk) > $max) {
                    $tooLarge = true;
                    return 0;                                  // abort the transfer
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        if ($this->caBundle !== '' && is_file($this->caBundle)) {
            curl_setopt($ch, CURLOPT_CAINFO, $this->caBundle);
        }

        curl_exec($ch);
        $errno  = curl_errno($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $ms     = (float)curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000;
        $err    = curl_error($ch);
        curl_close($ch);

        if ($tooLarge) {
            throw new AIException(AIException::TOO_LARGE);
        }
        if ($errno !== 0) {
            throw $this->transportError($errno, $err);
        }
        return new HttpResponse($status, $headers, $body, $ms);
    }

    private function transportError(int $errno, string $curlMessage): AIException
    {
        $details = ['curl_errno' => $errno, 'provider_message' => AIRedactor::excerpt($curlMessage, 200)];
        return match (true) {
            $errno === 28                                  => new AIException(AIException::TIMEOUT, null, null, $details),
            in_array($errno, [35, 51, 58, 59, 60, 64, 66, 77, 80, 83, 90], true)
                                                           => new AIException(AIException::SSL, null, null, $details + ['hint' => 'Set curl.cainfo (and openssl.cafile) in php.ini to a cacert.pem bundle, then restart Apache.']),
            default                                        => new AIException(AIException::CONNECT, null, null, $details),
        };
    }
}
