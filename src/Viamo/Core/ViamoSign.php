<?php

namespace Omnipay\Viamo\Core;

class ViamoSign
{
    public function sign($input, #[\SensitiveParameter] $secret)
    {
        $hash = substr(hash('sha256', $input), 0, 32);
        // hex2bin() warns on a malformed key with the key among the arguments of its stack frame, which
        // #[\SensitiveParameter] cannot redact, so such a key never reaches it.
        $key = (string) $secret;
        if (strlen($key) % 2 !== 0 || ($key !== '' && !ctype_xdigit($key))) {
            trigger_error('The Viamo key is not a hexadecimal string', E_USER_WARNING);
            $key = '';
        }
        $sign = openssl_encrypt(hex2bin($hash), 'aes-128-ecb', hex2bin($key), OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING);
        return strtoupper(bin2hex($sign));
    }
}
