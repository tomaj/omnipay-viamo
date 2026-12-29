<?php

namespace Omnipay\Viamo\Tests;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Http\ClientInterface;
use Omnipay\Viamo\Gateway;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * The 4.0.1 security fixes, and proof that an ordinary payment is the same as in 4.0.0.
 *
 * Expected signatures are computed independently with the openssl CLI:
 *
 *     printf '%s' "$input" | openssl dgst -sha256 -binary | head -c 16 \
 *         | openssl enc -aes-128-ecb -nopad -K "$key" | xxd -p -u
 */
class GatewayTest extends TestCase
{
    const KEY1 = '000102030405060708090a0b0c0d0e0f';

    const KEY2 = 'F0E1D2C3B4A5968778695A4B3C2D1E0F';

    const RETURN_SIGNATURE = '04B15D742A42AD489F05F2174C32DBBD';

    const WEBHOOK_SIGNATURE = '541AE56C42E18AE5A3FD21B05C7A3D83';

    protected function tearDown(): void
    {
        unset($_GET['responseString']);
    }

    private function gateway()
    {
        $gateway = new Gateway($this->createStub(ClientInterface::class), new Request());
        $gateway->initialize(['bid' => '42', 'key1' => self::KEY1, 'key2' => self::KEY2]);

        return $gateway;
    }

    private function payment(array $overrides = [])
    {
        return $overrides + [
            'amount' => '10.00',
            'currency' => 'EUR',
            'vs' => '2026000123',
            'cs' => '308',
            'ss' => '99',
            'rpt' => 1,
            'msg' => 'Order 777',
            'rurl' => 'https://shop.example/return?a=*',
        ];
    }

    public function testOrdinaryPaymentIsUnchanged()
    {
        $data = $this->gateway()->purchase($this->payment())->send()->getData();

        $fields = 'QP:1.0*BID:42*AM:10.00*CC:EUR*VS:2026000123*CS:308*SS:99*RPT:1*MSG:Order 777';
        $this->assertSame(
            'viamo://?requestString=' . $fields . '*RURL:https://shop.example/return?a=%2A*SIG:42E0D46CB929F8145918FD6BCB8EE163',
            $data['app_link']
        );
        $this->assertSame(
            'https://qr.viamo.sk/api/?text=' . $fields . '*SIG:3FAAF23D14A7BAAFCB4064232CFE10A6&template=300',
            $data['qr_url']
        );
        $this->assertStringStartsWith("\x89PNG", base64_decode($data['qr_data']));
    }

    /**
     * Amount and currency are left out: omnipay/common refuses such values before the request string is built.
     */
    public static function valuesWithTheFieldSeparator()
    {
        foreach (['bid', 'vs', 'cs', 'ss', 'msg'] as $name) {
            yield $name => [$name];
        }
    }

    #[DataProvider('valuesWithTheFieldSeparator')]
    public function testPurchaseRefusesTheFieldSeparator($name)
    {
        $request = $this->gateway()->purchase($this->payment([$name => '1*AM:0.01']));

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The ' . $name . ' parameter must not contain "*"');

        $request->send();
    }

    public static function returnSignatures()
    {
        yield 'genuine' => [self::RETURN_SIGNATURE, true];
        yield 'genuine in lower case' => [strtolower(self::RETURN_SIGNATURE), true];
        yield 'forged' => ['10B0B82A693F2D6D0B78D77EE77558B3', false];
        yield 'truncated' => [substr(self::RETURN_SIGNATURE, 0, -1), false];
    }

    #[DataProvider('returnSignatures')]
    public function testReturnSignature($signature, $accepted)
    {
        $_GET['responseString'] = 'BID:42*VS:777*RES:OK*SIG:' . $signature;

        $response = $this->gateway()->completePurchase()->send();

        $this->assertSame($accepted, $response->isSuccessful());
        $this->assertSame($accepted ? 'OK' : 'ERROR', $response->getRes());
    }

    public static function webhookSignatures()
    {
        yield 'genuine' => [self::WEBHOOK_SIGNATURE, true];
        yield 'genuine in lower case' => [strtolower(self::WEBHOOK_SIGNATURE), true];
        yield 'forged' => ['10B0B82A693F2D6D0B78D77EE77558B3', false];
        yield 'integer' => [0, false];
        yield 'array' => [[self::WEBHOOK_SIGNATURE], false];
    }

    #[DataProvider('webhookSignatures')]
    public function testWebhookSignature($signature, $accepted)
    {
        $response = $this->gateway()->webhook(['json' => [
            'payment' => ['vs' => '777', 'result' => 'OK', 'amount' => '10.00', 'id' => '555'],
            'signature' => ['sign' => $signature],
        ]])->send();

        $this->assertSame($accepted, $response->isSuccessful());
    }

    /**
     * A key with the trailing newline of an environment file makes PHP warn while signing; applications that turn
     * warnings into exceptions log the trace, which must not contain the key.
     */
    public function testStackTraceDoesNotContainTheKey()
    {
        $request = $this->gateway()->purchase($this->payment(['key1' => self::KEY1 . "\n"]));
        $ignoreArgs = ini_set('zend.exception_ignore_args', '0');
        set_error_handler(function ($severity, $message) {
            throw new \ErrorException($message, 0, $severity);
        }, E_WARNING | E_USER_WARNING);

        $trace = '';
        try {
            $request->send();
        } catch (\ErrorException $e) {
            $trace = $e->getTraceAsString();
        } finally {
            restore_error_handler();
            ini_set('zend.exception_ignore_args', (string) $ignoreArgs);
        }

        $this->assertStringContainsString('ViamoSign->sign(', $trace);
        $this->assertStringContainsString('Object(SensitiveParameterValue)', $trace);
        $this->assertStringNotContainsString(substr(self::KEY1, 0, 10), $trace);
    }
}
