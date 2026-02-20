# An opinionated client for easily interacting with ComfyUI backends 

[![Latest Version on Packagist](https://img.shields.io/packagist/v/molbal/opinionated-comfyui-client.svg?style=flat-square)](https://packagist.org/packages/molbal/opinionated-comfyui-client)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/molbal/opinionated-comfyui-client/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/molbal/opinionated-comfyui-client/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/molbal/opinionated-comfyui-client/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/molbal/opinionated-comfyui-client/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/molbal/opinionated-comfyui-client.svg?style=flat-square)](https://packagist.org/packages/molbal/opinionated-comfyui-client)

This is where your description should go. Limit it to a paragraph or two. Consider adding a small example.

## Support us

[<img src="https://github-ads.s3.eu-central-1.amazonaws.com/opinionated-comfyui-client.jpg?t=1" width="419px" />](https://spatie.be/github-ad-click/opinionated-comfyui-client)

We invest a lot of resources into creating [best in class open source packages](https://spatie.be/open-source). You can support us by [buying one of our paid products](https://spatie.be/open-source/support-us).

We highly appreciate you sending us a postcard from your hometown, mentioning which of our package(s) you are using. You'll find our address on [our contact page](https://spatie.be/about-us). We publish all received postcards on [our virtual postcard wall](https://spatie.be/open-source/postcards).

## Installation

You can install the package via composer:

```bash
composer require molbal/opinionated-comfyui-client
```

You can publish and run the migrations with:

```bash
php artisan vendor:publish --tag="opinionated-comfyui-client-migrations"
php artisan migrate
```

You can publish the config file with:

```bash
php artisan vendor:publish --tag="opinionated-comfyui-client-config"
```

This is the contents of the published config file:

```php
return [
];
```

Optionally, you can publish the views using

```bash
php artisan vendor:publish --tag="opinionated-comfyui-client-views"
```

## Usage

```php
$comfyClient = new Molbal\ComfyClient();
echo $comfyClient->echoPhrase('Hello, Molbal!');
```

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [molbal](https://github.com/molbal)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
