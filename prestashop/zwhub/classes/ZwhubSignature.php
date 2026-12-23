<?php

/**
 * Verifica della firma delle chiamate che arrivano dall'hub.
 *
 * Nessuna dipendenza da PrestaShop: lo stesso schema è prodotto dall'hub in
 * app/Hub/Signing/RequestSigner.php. I due file cambiano insieme.
 */
class ZwhubSignature
{
    const VERSION = 'v1';

    const TOLERANCE = 300;

    /**
     * @param  string  $secret
     * @param  int  $timestamp
     * @param  string  $nonce
     * @param  string  $body
     * @return string
     */
    public static function compute($secret, $timestamp, $nonce, $body)
    {
        return hash_hmac('sha256', implode("\n", [self::VERSION, (int) $timestamp, $nonce, $body]), $secret);
    }

    /**
     * @param  string  $secret
     * @param  string  $timestamp
     * @param  string  $nonce
     * @param  string  $signature
     * @param  string  $body
     * @param  int|null  $now
     * @return string|null null se la firma è valida, altrimenti il motivo del rifiuto
     */
    public static function reject($secret, $timestamp, $nonce, $signature, $body, $now = null)
    {
        if (! is_string($secret) || strlen($secret) < 32) {
            return 'secret_not_configured';
        }

        if (! is_string($timestamp) || ! ctype_digit($timestamp)) {
            return 'bad_timestamp';
        }

        if (! is_string($nonce) || ! preg_match('/^[a-f0-9]{32}$/', $nonce)) {
            return 'bad_nonce';
        }

        if (! is_string($signature) || ! preg_match('/^[a-f0-9]{64}$/', $signature)) {
            return 'bad_signature';
        }

        $now = $now === null ? time() : (int) $now;

        if (abs($now - (int) $timestamp) > self::TOLERANCE) {
            return 'expired';
        }

        if (! hash_equals(self::compute($secret, (int) $timestamp, $nonce, $body), $signature)) {
            return 'signature_mismatch';
        }

        return null;
    }
}
