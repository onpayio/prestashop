<?php
/**
 * @author OnPay.io
 * @copyright 2026 OnPay.io
 * @license MIT
 *
 * MIT License
 *
 * Copyright (c) 2026 OnPay.io
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 * in the Software without restriction, including without limitation the rights
 * to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
 * copies of the Software, and to permit persons to whom the Software is
 * furnished to do so, subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in all
 * copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
 * IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
 * FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
 * AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
 * LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
 * OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
 * SOFTWARE.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

use OnPay\AuthStateStorageInterface;

/**
 * Persists the short-lived OAuth CSRF `state` and PKCE `code_verifier` across
 * the redirect from OnPay's authorize URL back to the module's configuration page.
 *
 * Uses PrestaShop configuration values with a 15-minute expiry stored alongside the value.
 */
class AuthStateStorage implements AuthStateStorageInterface
{
    const TTL_SECONDS = 900; // 15 minutes; the OAuth code exchange has to happen in this window.
    const STATE_KEY = 'ONPAY_OAUTH_STATE';
    const VERIFIER_KEY = 'ONPAY_OAUTH_VERIFIER';

    public function saveState(string $state): void
    {
        $this->set(self::STATE_KEY, $state);
    }

    public function getState(): ?string
    {
        return $this->get(self::STATE_KEY);
    }

    public function saveCodeVerifier(string $codeVerifier): void
    {
        $this->set(self::VERIFIER_KEY, $codeVerifier);
    }

    public function getCodeVerifier(): ?string
    {
        return $this->get(self::VERIFIER_KEY);
    }

    public function clear(): void
    {
        Configuration::deleteByName(self::STATE_KEY);
        Configuration::deleteByName(self::VERIFIER_KEY);
    }

    /**
     * Stored as "<expires>|<value>". State and verifier are base64url encoded, so they never contain "|".
     */
    private function set(string $key, string $value): void
    {
        Configuration::updateValue($key, (time() + self::TTL_SECONDS) . '|' . $value);
    }

    private function get(string $key): ?string
    {
        $raw = Configuration::get($key);
        if (!is_string($raw) || false === strpos($raw, '|')) {
            return null;
        }
        list($expires, $value) = explode('|', $raw, 2);
        if ((int) $expires <= time() || '' === $value) {
            return null;
        }
        return $value;
    }
}
