Omnipay Viamo module
====================


Work in progress

`purchase()` refuses a value that contains `*`, the field separator of the Viamo request string, by throwing
`Omnipay\Common\Exception\InvalidRequestException`. Remove `*` from messages built from customer input.

Security fixes only on this line; see [CHANGELOG.md](CHANGELOG.md).

